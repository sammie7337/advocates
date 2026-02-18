<?php
require_once 'Database.php';

class Cases {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // Generate case number
    private function generateCaseNumber() {
        $year = date('Y');
        $this->db->query('SELECT COUNT(*) as count FROM cases WHERE YEAR(created_at) = :year');
        $this->db->bind(':year', $year);
        $result = $this->db->single();
        $number = str_pad($result['count'] + 1, 4, '0', STR_PAD_LEFT);
        return 'CASE-' . $year . '-' . $number;
    }
    
    // Create new case
    public function create($data) {
        $case_number = $this->generateCaseNumber();
        
        $this->db->query('INSERT INTO cases (case_number, client_id, lawyer_id, title, description, 
                         case_type, filed_date, status, created_at) 
                         VALUES (:case_number, :client_id, :lawyer_id, :title, :description, 
                         :case_type, :filed_date, :status, NOW())');
        
        $this->db->bind(':case_number', $case_number);
        $this->db->bind(':client_id', $data['client_id']);
        $this->db->bind(':lawyer_id', $data['lawyer_id']);
        $this->db->bind(':title', $data['title']);
        $this->db->bind(':description', $data['description']);
        $this->db->bind(':case_type', $data['case_type']);
        $this->db->bind(':filed_date', $data['filed_date']);
        $this->db->bind(':status', $data['status'] ?? 'pending');
        
        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        
        return false;
    }
    
    // Get case by ID
    public function getById($id) {
        $this->db->query('SELECT c.*, 
                         u1.full_name as client_name, u1.email as client_email, u1.phone as client_phone,
                         u2.full_name as lawyer_name, u2.email as lawyer_email, l.specialization,
                         l.hourly_rate
                         FROM cases c 
                         JOIN users u1 ON c.client_id = u1.id 
                         JOIN users u2 ON c.lawyer_id = u2.id 
                         JOIN lawyers l ON c.lawyer_id = l.id
                         WHERE c.id = :id');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }
    
    // Get case by number
    public function getByNumber($case_number) {
        $this->db->query('SELECT c.*, u1.full_name as client_name, u2.full_name as lawyer_name 
                         FROM cases c 
                         JOIN users u1 ON c.client_id = u1.id 
                         JOIN users u2 ON c.lawyer_id = u2.id 
                         WHERE c.case_number = :case_number');
        $this->db->bind(':case_number', $case_number);
        return $this->db->single();
    }
    
    // Update case
    public function update($id, $data) {
        $sql = 'UPDATE cases SET 
                title = :title,
                description = :description,
                case_type = :case_type,
                status = :status,
                outcome = :outcome,
                closed_date = :closed_date
                WHERE id = :id';
        
        $this->db->query($sql);
        $this->db->bind(':id', $id);
        $this->db->bind(':title', $data['title']);
        $this->db->bind(':description', $data['description']);
        $this->db->bind(':case_type', $data['case_type']);
        $this->db->bind(':status', $data['status']);
        $this->db->bind(':outcome', $data['outcome'] ?? null);
        $this->db->bind(':closed_date', $data['closed_date'] ?? null);
        
        return $this->db->execute();
    }
    
    // Update case status
    public function updateStatus($id, $status, $outcome = null) {
        $sql = 'UPDATE cases SET status = :status';
        
        if ($outcome) {
            $sql .= ', outcome = :outcome';
        }
        
        if ($status == 'closed' || $status == 'won' || $status == 'lost') {
            $sql .= ', closed_date = CURDATE()';
        }
        
        $sql .= ' WHERE id = :id';
        
        $this->db->query($sql);
        $this->db->bind(':id', $id);
        $this->db->bind(':status', $status);
        
        if ($outcome) {
            $this->db->bind(':outcome', $outcome);
        }
        
        return $this->db->execute();
    }
    
    // Get cases by client
    public function getByClient($client_id, $limit = 10, $offset = 0) {
        $this->db->query('SELECT c.*, u.full_name as lawyer_name, l.specialization
                         FROM cases c 
                         JOIN users u ON c.lawyer_id = u.id 
                         JOIN lawyers l ON c.lawyer_id = l.id
                         WHERE c.client_id = :client_id
                         ORDER BY c.created_at DESC
                         LIMIT :limit OFFSET :offset');
        $this->db->bind(':client_id', $client_id);
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        
        return $this->db->resultSet();
    }
    
    // Get cases by lawyer
    public function getByLawyer($lawyer_id, $limit = 10, $offset = 0) {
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
    
    // Get case documents
    public function getDocuments($case_id) {
        $this->db->query('SELECT * FROM case_documents WHERE case_id = :case_id ORDER BY created_at DESC');
        $this->db->bind(':case_id', $case_id);
        return $this->db->resultSet();
    }
    
    // Add document to case
    public function addDocument($case_id, $filename, $filepath, $filesize, $filetype, $uploaded_by) {
        $this->db->query('INSERT INTO case_documents (case_id, filename, file_path, file_size, file_type, uploaded_by, created_at) 
                         VALUES (:case_id, :filename, :file_path, :file_size, :file_type, :uploaded_by, NOW())');
        $this->db->bind(':case_id', $case_id);
        $this->db->bind(':filename', $filename);
        $this->db->bind(':file_path', $filepath);
        $this->db->bind(':file_size', $filesize);
        $this->db->bind(':file_type', $filetype);
        $this->db->bind(':uploaded_by', $uploaded_by);
        
        return $this->db->execute();
    }
    
    // Delete document
    public function deleteDocument($document_id) {
        $this->db->query('DELETE FROM case_documents WHERE id = :id');
        $this->db->bind(':id', $document_id);
        return $this->db->execute();
    }
    
    // Get case statistics
    public function getStatistics($user_id = null, $user_type = null) {
        $stats = [];
        
        if ($user_id && $user_type) {
            if ($user_type == 'client') {
                $this->db->query('SELECT 
                                 COUNT(*) as total_cases,
                                 SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active_cases,
                                 SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_cases,
                                 SUM(CASE WHEN status = "won" THEN 1 ELSE 0 END) as won_cases,
                                 SUM(CASE WHEN status = "lost" THEN 1 ELSE 0 END) as lost_cases,
                                 SUM(CASE WHEN status = "closed" THEN 1 ELSE 0 END) as closed_cases
                                 FROM cases WHERE client_id = :user_id');
                $this->db->bind(':user_id', $user_id);
            } else {
                $this->db->query('SELECT 
                                 COUNT(*) as total_cases,
                                 SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active_cases,
                                 SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_cases,
                                 SUM(CASE WHEN status = "won" THEN 1 ELSE 0 END) as won_cases,
                                 SUM(CASE WHEN status = "lost" THEN 1 ELSE 0 END) as lost_cases,
                                 SUM(CASE WHEN status = "closed" THEN 1 ELSE 0 END) as closed_cases
                                 FROM cases WHERE lawyer_id = :user_id');
                $this->db->bind(':user_id', $user_id);
            }
            $stats['user'] = $this->db->single();
        }
        
        // Overall statistics
        $this->db->query('SELECT 
                         COUNT(*) as total_cases,
                         SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active,
                         SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending,
                         SUM(CASE WHEN status = "won" THEN 1 ELSE 0 END) as won,
                         SUM(CASE WHEN status = "lost" THEN 1 ELSE 0 END) as lost,
                         SUM(CASE WHEN status = "closed" THEN 1 ELSE 0 END) as closed
                         FROM cases');
        $stats['overall'] = $this->db->single();
        
        // Cases by type
        $this->db->query('SELECT case_type, COUNT(*) as count FROM cases GROUP BY case_type');
        $stats['by_type'] = $this->db->resultSet();
        
        // Monthly trend
        $this->db->query('SELECT 
                         DATE_FORMAT(created_at, "%Y-%m") as month,
                         COUNT(*) as count
                         FROM cases 
                         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                         GROUP BY DATE_FORMAT(created_at, "%Y-%m")
                         ORDER BY month DESC');
        $stats['monthly'] = $this->db->resultSet();
        
        return $stats;
    }
    
    // Search cases
    public function search($query, $limit = 20, $offset = 0) {
        $search_term = '%' . $query . '%';
        
        $this->db->query('SELECT c.*, 
                         u1.full_name as client_name,
                         u2.full_name as lawyer_name
                         FROM cases c
                         JOIN users u1 ON c.client_id = u1.id
                         JOIN users u2 ON c.lawyer_id = u2.id
                         WHERE c.case_number LIKE :search
                         OR c.title LIKE :search
                         OR c.description LIKE :search
                         OR u1.full_name LIKE :search
                         OR u2.full_name LIKE :search
                         ORDER BY c.created_at DESC
                         LIMIT :limit OFFSET :offset');
        
        $this->db->bind(':search', $search_term);
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        
        return $this->db->resultSet();
    }
    
    // Count cases
    public function getCount($filters = []) {
        $sql = 'SELECT COUNT(*) as count FROM cases WHERE 1=1';
        
        if (!empty($filters['client_id'])) {
            $sql .= ' AND client_id = :client_id';
        }
        
        if (!empty($filters['lawyer_id'])) {
            $sql .= ' AND lawyer_id = :lawyer_id';
        }
        
        if (!empty($filters['status'])) {
            $sql .= ' AND status = :status';
        }
        
        if (!empty($filters['case_type'])) {
            $sql .= ' AND case_type = :case_type';
        }
        
        $this->db->query($sql);
        
        if (!empty($filters['client_id'])) {
            $this->db->bind(':client_id', $filters['client_id']);
        }
        
        if (!empty($filters['lawyer_id'])) {
            $this->db->bind(':lawyer_id', $filters['lawyer_id']);
        }
        
        if (!empty($filters['status'])) {
            $this->db->bind(':status', $filters['status']);
        }
        
        if (!empty($filters['case_type'])) {
            $this->db->bind(':case_type', $filters['case_type']);
        }
        
        $result = $this->db->single();
        return $result['count'];
    }
}