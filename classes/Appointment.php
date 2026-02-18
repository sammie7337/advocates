<?php
require_once 'Database.php';

class Appointment {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // Create new appointment
    public function create($data) {
        $this->db->query('INSERT INTO appointments (client_id, lawyer_id, case_id, appointment_date, 
                         duration_minutes, purpose, status, created_at) 
                         VALUES (:client_id, :lawyer_id, :case_id, :appointment_date, 
                         :duration_minutes, :purpose, :status, NOW())');
        
        $this->db->bind(':client_id', $data['client_id']);
        $this->db->bind(':lawyer_id', $data['lawyer_id']);
        $this->db->bind(':case_id', $data['case_id'] ?? null);
        $this->db->bind(':appointment_date', $data['appointment_date']);
        $this->db->bind(':duration_minutes', $data['duration_minutes']);
        $this->db->bind(':purpose', $data['purpose']);
        $this->db->bind(':status', 'pending');
        
        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        
        return false;
    }
    
    // Get appointment by ID
    public function getById($id) {
        $this->db->query('SELECT a.*, 
                         c.full_name as client_name, c.email as client_email, c.phone as client_phone,
                         l.full_name as lawyer_name, l.email as lawyer_email, l.phone as lawyer_phone,
                         l2.specialization, l2.hourly_rate,
                         cs.case_number, cs.title as case_title
                         FROM appointments a 
                         JOIN users c ON a.client_id = c.id 
                         JOIN users l ON a.lawyer_id = l.id 
                         JOIN lawyers l2 ON a.lawyer_id = l2.id
                         LEFT JOIN cases cs ON a.case_id = cs.id
                         WHERE a.id = :id');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }
    
    // Update appointment status
    public function updateStatus($id, $status) {
        $this->db->query('UPDATE appointments SET status = :status WHERE id = :id');
        $this->db->bind(':id', $id);
        $this->db->bind(':status', $status);
        return $this->db->execute();
    }
    
    // Update appointment
    public function update($id, $data) {
        $sql = 'UPDATE appointments SET 
                appointment_date = :appointment_date,
                duration_minutes = :duration_minutes,
                purpose = :purpose,
                notes = :notes
                WHERE id = :id';
        
        $this->db->query($sql);
        $this->db->bind(':id', $id);
        $this->db->bind(':appointment_date', $data['appointment_date']);
        $this->db->bind(':duration_minutes', $data['duration_minutes']);
        $this->db->bind(':purpose', $data['purpose']);
        $this->db->bind(':notes', $data['notes'] ?? null);
        
        return $this->db->execute();
    }
    
    // Cancel appointment
    public function cancel($id) {
        return $this->updateStatus($id, 'cancelled');
    }
    
    // Complete appointment
    public function complete($id) {
        return $this->updateStatus($id, 'completed');
    }
    
    // Confirm appointment
    public function confirm($id) {
        return $this->updateStatus($id, 'confirmed');
    }
    
    // Get appointments by client
    public function getByClient($client_id, $limit = 10, $offset = 0) {
        $this->db->query('SELECT a.*, 
                         l.full_name as lawyer_name, l2.specialization,
                         cs.case_number
                         FROM appointments a 
                         JOIN users l ON a.lawyer_id = l.id 
                         JOIN lawyers l2 ON a.lawyer_id = l2.id
                         LEFT JOIN cases cs ON a.case_id = cs.id
                         WHERE a.client_id = :client_id
                         ORDER BY a.appointment_date DESC
                         LIMIT :limit OFFSET :offset');
        $this->db->bind(':client_id', $client_id);
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        
        return $this->db->resultSet();
    }
    
    // Get appointments by lawyer
    public function getByLawyer($lawyer_id, $limit = 10, $offset = 0) {
        $this->db->query('SELECT a.*, 
                         c.full_name as client_name, c.email as client_email, c.phone as client_phone,
                         cs.case_number
                         FROM appointments a 
                         JOIN users c ON a.client_id = c.id 
                         LEFT JOIN cases cs ON a.case_id = cs.id
                         WHERE a.lawyer_id = :lawyer_id
                         ORDER BY a.appointment_date DESC
                         LIMIT :limit OFFSET :offset');
        $this->db->bind(':lawyer_id', $lawyer_id);
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        
        return $this->db->resultSet();
    }
    
    // Get upcoming appointments
    public function getUpcoming($user_id, $user_type = 'client', $limit = 5) {
        if ($user_type == 'client') {
            $this->db->query('SELECT a.*, l.full_name as lawyer_name, l2.specialization
                             FROM appointments a 
                             JOIN users l ON a.lawyer_id = l.id 
                             JOIN lawyers l2 ON a.lawyer_id = l2.id
                             WHERE a.client_id = :user_id 
                             AND a.appointment_date >= NOW()
                             AND a.status != "cancelled"
                             ORDER BY a.appointment_date ASC
                             LIMIT :limit');
        } else {
            $this->db->query('SELECT a.*, c.full_name as client_name
                             FROM appointments a 
                             JOIN users c ON a.client_id = c.id 
                             WHERE a.lawyer_id = :user_id 
                             AND a.appointment_date >= NOW()
                             AND a.status != "cancelled"
                             ORDER BY a.appointment_date ASC
                             LIMIT :limit');
        }
        
        $this->db->bind(':user_id', $user_id);
        $this->db->bind(':limit', $limit);
        
        return $this->db->resultSet();
    }
    
    // Check availability
    public function isAvailable($lawyer_id, $date_time, $duration = 60) {
        $end_time = date('Y-m-d H:i:s', strtotime($date_time . ' + ' . $duration . ' minutes'));
        
        $this->db->query('SELECT COUNT(*) as count FROM appointments 
                         WHERE lawyer_id = :lawyer_id 
                         AND status != "cancelled"
                         AND (
                             (appointment_date BETWEEN :start AND :end)
                             OR 
                             (DATE_ADD(appointment_date, INTERVAL duration_minutes MINUTE) BETWEEN :start AND :end)
                         )');
        
        $this->db->bind(':lawyer_id', $lawyer_id);
        $this->db->bind(':start', $date_time);
        $this->db->bind(':end', $end_time);
        
        $result = $this->db->single();
        return $result['count'] == 0;
    }
    
    // Get appointment statistics
    public function getStatistics($lawyer_id = null) {
        $stats = [];
        
        $sql = 'SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = "confirmed" THEN 1 ELSE 0 END) as confirmed,
                SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = "cancelled" THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN appointment_date >= CURDATE() AND appointment_date < DATE_ADD(CURDATE(), INTERVAL 1 DAY) THEN 1 ELSE 0 END) as today,
                SUM(CASE WHEN appointment_date >= CURDATE() AND appointment_date < DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND status != "cancelled" THEN 1 ELSE 0 END) as this_week
                FROM appointments';
        
        if ($lawyer_id) {
            $sql .= ' WHERE lawyer_id = :lawyer_id';
            $this->db->query($sql);
            $this->db->bind(':lawyer_id', $lawyer_id);
        } else {
            $this->db->query($sql);
        }
        
        $stats['overall'] = $this->db->single();
        
        // Revenue statistics
        $revenue_sql = 'SELECT 
                       SUM(l.hourly_rate * a.duration_minutes / 60) as total_revenue,
                       AVG(l.hourly_rate) as avg_rate
                       FROM appointments a 
                       JOIN lawyers l ON a.lawyer_id = l.id 
                       WHERE a.status = "completed"';
        
        if ($lawyer_id) {
            $revenue_sql .= ' AND a.lawyer_id = :lawyer_id';
            $this->db->query($revenue_sql);
            $this->db->bind(':lawyer_id', $lawyer_id);
        } else {
            $this->db->query($revenue_sql);
        }
        
        $stats['revenue'] = $this->db->single();
        
        return $stats;
    }
}
?>