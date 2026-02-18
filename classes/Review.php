<?php
require_once 'Database.php';

class Review {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // Create new review
    public function create($data) {
        // Check if already reviewed
        $this->db->query('SELECT id FROM reviews WHERE client_id = :client_id AND lawyer_id = :lawyer_id AND case_id = :case_id');
        $this->db->bind(':client_id', $data['client_id']);
        $this->db->bind(':lawyer_id', $data['lawyer_id']);
        $this->db->bind(':case_id', $data['case_id'] ?? null);
        
        if ($this->db->rowCount() > 0) {
            return ['success' => false, 'message' => 'You have already reviewed this case'];
        }
        
        $this->db->query('INSERT INTO reviews (client_id, lawyer_id, case_id, rating, comment, status, created_at) 
                         VALUES (:client_id, :lawyer_id, :case_id, :rating, :comment, "pending", NOW())');
        
        $this->db->bind(':client_id', $data['client_id']);
        $this->db->bind(':lawyer_id', $data['lawyer_id']);
        $this->db->bind(':case_id', $data['case_id'] ?? null);
        $this->db->bind(':rating', $data['rating']);
        $this->db->bind(':comment', $data['comment']);
        
        if ($this->db->execute()) {
            $review_id = $this->db->lastInsertId();
            
            // Update lawyer rating
            $this->updateLawyerRating($data['lawyer_id']);
            
            return ['success' => true, 'message' => 'Review submitted successfully', 'id' => $review_id];
        }
        
        return ['success' => false, 'message' => 'Failed to submit review'];
    }
    
    // Get review by ID
    public function getById($id) {
        $this->db->query('SELECT r.*, 
                         u.full_name as client_name, u.email as client_email,
                         l.full_name as lawyer_name,
                         c.case_number, c.title as case_title
                         FROM reviews r 
                         JOIN users u ON r.client_id = u.id 
                         JOIN users l ON r.lawyer_id = l.id 
                         LEFT JOIN cases c ON r.case_id = c.id
                         WHERE r.id = :id');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }
    
    // Get reviews by lawyer
    public function getByLawyer($lawyer_id, $limit = 10, $offset = 0, $approved_only = true) {
        $sql = 'SELECT r.*, u.full_name as client_name, u.profile_image,
                c.case_number
                FROM reviews r 
                JOIN users u ON r.client_id = u.id 
                LEFT JOIN cases c ON r.case_id = c.id
                WHERE r.lawyer_id = :lawyer_id';
        
        if ($approved_only) {
            $sql .= ' AND r.status = "approved"';
        }
        
        $sql .= ' ORDER BY r.created_at DESC
                 LIMIT :limit OFFSET :offset';
        
        $this->db->query($sql);
        $this->db->bind(':lawyer_id', $lawyer_id);
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        
        return $this->db->resultSet();
    }
    
    // Get reviews by client
    public function getByClient($client_id, $limit = 10, $offset = 0) {
        $this->db->query('SELECT r.*, l.full_name as lawyer_name, l2.specialization,
                         c.case_number
                         FROM reviews r 
                         JOIN users l ON r.lawyer_id = l.id 
                         JOIN lawyers l2 ON r.lawyer_id = l2.id
                         LEFT JOIN cases c ON r.case_id = c.id
                         WHERE r.client_id = :client_id
                         ORDER BY r.created_at DESC
                         LIMIT :limit OFFSET :offset');
        
        $this->db->bind(':client_id', $client_id);
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        
        return $this->db->resultSet();
    }
    
    // Get pending reviews (for admin)
    public function getPending($limit = 20, $offset = 0) {
        $this->db->query('SELECT r.*, 
                         u1.full_name as client_name,
                         u2.full_name as lawyer_name,
                         c.case_number
                         FROM reviews r 
                         JOIN users u1 ON r.client_id = u1.id 
                         JOIN users u2 ON r.lawyer_id = u2.id 
                         LEFT JOIN cases c ON r.case_id = c.id
                         WHERE r.status = "pending"
                         ORDER BY r.created_at ASC
                         LIMIT :limit OFFSET :offset');
        
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        
        return $this->db->resultSet();
    }
    
    // Approve review
    public function approve($id) {
        $this->db->query('UPDATE reviews SET status = "approved" WHERE id = :id');
        $this->db->bind(':id', $id);
        
        if ($this->db->execute()) {
            // Get lawyer ID to update rating
            $review = $this->getById($id);
            $this->updateLawyerRating($review['lawyer_id']);
            return true;
        }
        
        return false;
    }
    
    // Reject review
    public function reject($id) {
        $this->db->query('UPDATE reviews SET status = "rejected" WHERE id = :id');
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }
    
    // Delete review
    public function delete($id) {
        // Get lawyer ID before deleting
        $review = $this->getById($id);
        $lawyer_id = $review['lawyer_id'];
        
        $this->db->query('DELETE FROM reviews WHERE id = :id');
        $this->db->bind(':id', $id);
        
        if ($this->db->execute()) {
            $this->updateLawyerRating($lawyer_id);
            return true;
        }
        
        return false;
    }
    
    // Update lawyer rating
    public function updateLawyerRating($lawyer_id) {
        $this->db->query('SELECT AVG(rating) as avg_rating, COUNT(*) as count 
                         FROM reviews 
                         WHERE lawyer_id = :lawyer_id AND status = "approved"');
        $this->db->bind(':lawyer_id', $lawyer_id);
        $result = $this->db->single();
        
        $avg_rating = round($result['avg_rating'] ?? 0, 2);
        $review_count = $result['count'] ?? 0;
        
        $this->db->query('UPDATE lawyers SET rating = :rating, review_count = :count WHERE id = :id');
        $this->db->bind(':rating', $avg_rating);
        $this->db->bind(':count', $review_count);
        $this->db->bind(':id', $lawyer_id);
        
        return $this->db->execute();
    }
    
    // Get rating distribution
    public function getRatingDistribution($lawyer_id) {
        $this->db->query('SELECT rating, COUNT(*) as count 
                         FROM reviews 
                         WHERE lawyer_id = :lawyer_id AND status = "approved"
                         GROUP BY rating 
                         ORDER BY rating DESC');
        $this->db->bind(':lawyer_id', $lawyer_id);
        
        $results = $this->db->resultSet();
        $distribution = [];
        
        foreach ($results as $row) {
            $distribution[$row['rating']] = $row['count'];
        }
        
        // Fill in missing ratings
        for ($i = 5; $i >= 1; $i--) {
            if (!isset($distribution[$i])) {
                $distribution[$i] = 0;
            }
        }
        
        krsort($distribution);
        return $distribution;
    }
    
    // Check if client can review lawyer
    public function canReview($client_id, $lawyer_id) {
        // Check if client has had a case with this lawyer
        $this->db->query('SELECT id FROM cases WHERE client_id = :client_id AND lawyer_id = :lawyer_id');
        $this->db->bind(':client_id', $client_id);
        $this->db->bind(':lawyer_id', $lawyer_id);
        
        if ($this->db->rowCount() == 0) {
            return false;
        }
        
        // Check if already reviewed
        $this->db->query('SELECT id FROM reviews WHERE client_id = :client_id AND lawyer_id = :lawyer_id');
        $this->db->bind(':client_id', $client_id);
        $this->db->bind(':lawyer_id', $lawyer_id);
        
        return $this->db->rowCount() == 0;
    }
}
?>