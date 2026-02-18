<?php
require_once 'Database.php';
require_once 'User.php';

class Lawyer {
    private $db;
    private $user;
    
    public function __construct() {
        $this->db = new Database();
        $this->user = new User();
    }
    
    // Get lawyer by ID
    public function getLawyerById($id) {
        $this->db->query('SELECT l.*, u.full_name, u.email, u.phone, u.address, u.profile_image 
                         FROM lawyers l 
                         JOIN users u ON l.user_id = u.id 
                         WHERE l.id = :id');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }
    
    // Get lawyer by user ID
    public function getLawyerByUserId($user_id) {
        $this->db->query('SELECT * FROM lawyers WHERE user_id = :user_id');
        $this->db->bind(':user_id', $user_id);
        return $this->db->single();
    }
    
    // Get all lawyers with filters
    public function getAllLawyers($filters = [], $limit = 20, $offset = 0) {
        $sql = 'SELECT l.*, u.full_name, u.email, u.phone, u.address, u.profile_image,
                (SELECT AVG(rating) FROM reviews WHERE lawyer_id = l.id) as avg_rating,
                (SELECT COUNT(*) FROM reviews WHERE lawyer_id = l.id) as review_count,
                (SELECT COUNT(*) FROM cases WHERE lawyer_id = l.id) as total_cases,
                (SELECT COUNT(*) FROM appointments WHERE lawyer_id = l.id AND appointment_date > NOW()) as upcoming_appointments
                FROM lawyers l 
                JOIN users u ON l.user_id = u.id 
                WHERE l.is_verified = 1 AND u.is_active = 1';
        
        // Apply filters
        if (!empty($filters['specialization'])) {
            $sql .= ' AND l.specialization = :specialization';
        }
        
        if (!empty($filters['practice_type'])) {
            $sql .= ' AND l.practice_type = :practice_type';
        }
        
        if (!empty($filters['min_experience'])) {
            $sql .= ' AND l.experience_years >= :min_experience';
        }
        
        if (!empty($filters['max_rate'])) {
            $sql .= ' AND l.hourly_rate <= :max_rate';
        }
        
        if (!empty($filters['min_rating'])) {
            $sql .= ' HAVING avg_rating >= :min_rating';
        }
        
        if (!empty($filters['search'])) {
            $sql .= ' AND (u.full_name LIKE :search OR l.bio LIKE :search OR l.specialization LIKE :search)';
        }
        
        // Apply sorting
        $sort = $filters['sort'] ?? 'rating_desc';
        switch ($sort) {
            case 'rating_desc':
                $sql .= ' ORDER BY avg_rating DESC, l.experience_years DESC';
                break;
            case 'rating_asc':
                $sql .= ' ORDER BY avg_rating ASC';
                break;
            case 'experience_desc':
                $sql .= ' ORDER BY l.experience_years DESC';
                break;
            case 'experience_asc':
                $sql .= ' ORDER BY l.experience_years ASC';
                break;
            case 'name_asc':
                $sql .= ' ORDER BY u.full_name ASC';
                break;
            case 'name_desc':
                $sql .= ' ORDER BY u.full_name DESC';
                break;
            default:
                $sql .= ' ORDER BY l.rating DESC, l.experience_years DESC';
        }
        
        $sql .= ' LIMIT :limit OFFSET :offset';
        
        $this->db->query($sql);
        
        // Bind values
        if (!empty($filters['specialization'])) {
            $this->db->bind(':specialization', $filters['specialization']);
        }
        
        if (!empty($filters['practice_type'])) {
            $this->db->bind(':practice_type', $filters['practice_type']);
        }
        
        if (!empty($filters['min_experience'])) {
            $this->db->bind(':min_experience', $filters['min_experience']);
        }
        
        if (!empty($filters['max_rate'])) {
            $this->db->bind(':max_rate', $filters['max_rate']);
        }
        
        if (!empty($filters['min_rating'])) {
            $this->db->bind(':min_rating', $filters['min_rating']);
        }
        
        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $this->db->bind(':search', $search);
        }
        
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        
        return $this->db->resultSet();
    }
    
    // Get lawyer count
    public function getLawyerCount($filters = []) {
        $sql = 'SELECT COUNT(*) as count FROM lawyers l JOIN users u ON l.user_id = u.id WHERE l.is_verified = 1 AND u.is_active = 1';
        
        if (!empty($filters['specialization'])) {
            $sql .= ' AND l.specialization = :specialization';
        }
        
        if (!empty($filters['practice_type'])) {
            $sql .= ' AND l.practice_type = :practice_type';
        }
        
        $this->db->query($sql);
        
        if (!empty($filters['specialization'])) {
            $this->db->bind(':specialization', $filters['specialization']);
        }
        
        if (!empty($filters['practice_type'])) {
            $this->db->bind(':practice_type', $filters['practice_type']);
        }
        
        $result = $this->db->single();
        return $result['count'];
    }
    
    // Update lawyer profile
    public function updateProfile($lawyer_id, $data) {
        $sql = 'UPDATE lawyers SET 
                specialization = :specialization,
                experience_years = :experience_years,
                hourly_rate = :hourly_rate,
                bio = :bio,
                education = :education,
                languages = :languages,
                practice_type = :practice_type
                WHERE id = :id';
        
        $this->db->query($sql);
        $this->db->bind(':id', $lawyer_id);
        $this->db->bind(':specialization', $data['specialization']);
        $this->db->bind(':experience_years', $data['experience_years']);
        $this->db->bind(':hourly_rate', $data['hourly_rate']);
        $this->db->bind(':bio', $data['bio']);
        $this->db->bind(':education', $data['education']);
        $this->db->bind(':languages', $data['languages']);
        $this->db->bind(':practice_type', $data['practice_type']);
        
        return $this->db->execute();
    }
    
    // Get lawyer reviews
    public function getReviews($lawyer_id, $limit = 10, $offset = 0) {
        $this->db->query('SELECT r.*, u.full_name as client_name, u.profile_image,
                         c.case_number
                         FROM reviews r 
                         JOIN users u ON r.client_id = u.id 
                         LEFT JOIN cases c ON r.case_id = c.id
                         WHERE r.lawyer_id = :lawyer_id AND r.status = "approved"
                         ORDER BY r.created_at DESC
                         LIMIT :limit OFFSET :offset');
        
        $this->db->bind(':lawyer_id', $lawyer_id);
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        
        return $this->db->resultSet();
    }
    
    // Get lawyer cases
    public function getCases($lawyer_id, $limit = 10, $offset = 0) {
        $this->db->query('SELECT c.*, u.full_name as client_name 
                         FROM cases c 
                         JOIN users u ON c.client_id = u.id 
                         WHERE c.lawyer_id = :lawyer_id
                         ORDER BY c.created_at DESC
                         LIMIT :limit OFFSET :offset');
        
        $this->db->bind(':lawyer_id', $lawyer_id);
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        
        return $this->db->resultSet();
    }
    
    // Get lawyer appointments
    public function getAppointments($lawyer_id, $limit = 10, $offset = 0) {
        $this->db->query('SELECT a.*, u.full_name as client_name, u.email, u.phone
                         FROM appointments a 
                         JOIN users u ON a.client_id = u.id 
                         WHERE a.lawyer_id = :lawyer_id
                         AND a.appointment_date >= CURDATE()
                         ORDER BY a.appointment_date ASC
                         LIMIT :limit OFFSET :offset');
        
        $this->db->bind(':lawyer_id', $lawyer_id);
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        
        return $this->db->resultSet();
    }
    
    // Get available time slots
    public function getAvailableSlots($lawyer_id, $date) {
        $this->db->query('SELECT appointment_date FROM appointments 
                         WHERE lawyer_id = :lawyer_id 
                         AND DATE(appointment_date) = :date 
                         AND status != "cancelled"');
        $this->db->bind(':lawyer_id', $lawyer_id);
        $this->db->bind(':date', $date);
        
        $booked = $this->db->resultSet();
        $booked_times = array_map(function($apt) {
            return date('H:i', strtotime($apt['appointment_date']));
        }, $booked);
        
        // Generate available slots (9 AM - 5 PM, hourly)
        $slots = [];
        for ($hour = 9; $hour <= 17; $hour++) {
            $time = sprintf('%02d:00', $hour);
            if (!in_array($time, $booked_times)) {
                $slots[] = $time;
            }
        }
        
        return $slots;
    }
    
    // Verify lawyer
    public function verifyLawyer($lawyer_id) {
        $this->db->query('UPDATE lawyers SET is_verified = 1, verified_at = NOW() WHERE id = :id');
        $this->db->bind(':id', $lawyer_id);
        return $this->db->execute();
    }
    
    // Get lawyer statistics
    public function getStatistics($lawyer_id) {
        $stats = [];
        
        // Cases statistics
        $this->db->query('SELECT 
                         COUNT(*) as total_cases,
                         SUM(CASE WHEN status = "won" THEN 1 ELSE 0 END) as won_cases,
                         SUM(CASE WHEN status = "lost" THEN 1 ELSE 0 END) as lost_cases,
                         SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active_cases,
                         SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_cases
                         FROM cases WHERE lawyer_id = :lawyer_id');
        $this->db->bind(':lawyer_id', $lawyer_id);
        $stats['cases'] = $this->db->single();
        
        // Appointments statistics
        $this->db->query('SELECT 
                         COUNT(*) as total_appointments,
                         SUM(CASE WHEN status = "confirmed" THEN 1 ELSE 0 END) as confirmed,
                         SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed,
                         SUM(CASE WHEN status = "cancelled" THEN 1 ELSE 0 END) as cancelled,
                         SUM(CASE WHEN appointment_date > NOW() AND status != "cancelled" THEN 1 ELSE 0 END) as upcoming
                         FROM appointments WHERE lawyer_id = :lawyer_id');
        $this->db->bind(':lawyer_id', $lawyer_id);
        $stats['appointments'] = $this->db->single();
        
        // Revenue statistics
        $this->db->query('SELECT 
                         SUM(l.hourly_rate * a.duration_minutes / 60) as total_revenue,
                         AVG(l.hourly_rate) as avg_rate
                         FROM appointments a 
                         JOIN lawyers l ON a.lawyer_id = l.id 
                         WHERE a.lawyer_id = :lawyer_id 
                         AND a.status = "completed"');
        $this->db->bind(':lawyer_id', $lawyer_id);
        $stats['revenue'] = $this->db->single();
        
        // Review statistics
        $this->db->query('SELECT 
                         AVG(rating) as avg_rating,
                         COUNT(*) as total_reviews
                         FROM reviews WHERE lawyer_id = :lawyer_id');
        $this->db->bind(':lawyer_id', $lawyer_id);
        $stats['reviews'] = $this->db->single();
        
        return $stats;
    }
}
?>