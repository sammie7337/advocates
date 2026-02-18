<?php
require_once 'Database.php';

class User {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // Register user
    public function register($data) {
        // Check if email exists
        $this->db->query('SELECT id FROM users WHERE email = :email');
        $this->db->bind(':email', $data['email']);
        $this->db->execute();
        
        if ($this->db->rowCount() > 0) {
            return ['success' => false, 'message' => 'Email already registered'];
        }
        
        // Check if username exists
        $this->db->query('SELECT id FROM users WHERE username = :username');
        $this->db->bind(':username', $data['username']);
        $this->db->execute();
        
        if ($this->db->rowCount() > 0) {
            return ['success' => false, 'message' => 'Username already taken'];
        }
        
        // Hash password
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Insert user
        $this->db->query('INSERT INTO users (username, email, password, full_name, phone, address, user_type, created_at) 
                         VALUES (:username, :email, :password, :full_name, :phone, :address, :user_type, NOW())');
        
        $this->db->bind(':username', $data['username']);
        $this->db->bind(':email', $data['email']);
        $this->db->bind(':password', $hashed_password);
        $this->db->bind(':full_name', $data['full_name']);
        $this->db->bind(':phone', $data['phone']);
        $this->db->bind(':address', $data['address']);
        $this->db->bind(':user_type', $data['user_type']);
        
        if ($this->db->execute()) {
            $user_id = $this->db->lastInsertId();
            
            // If lawyer, insert into lawyers table
            if ($data['user_type'] == 'lawyer') {
                $this->db->query('INSERT INTO lawyers (user_id, specialization, license_number, practice_type) 
                                 VALUES (:user_id, :specialization, :license_number, :practice_type)');
                
                $this->db->bind(':user_id', $user_id);
                $this->db->bind(':specialization', $data['specialization']);
                $this->db->bind(':license_number', $data['license_number']);
                $this->db->bind(':practice_type', $data['practice_type'] ?? 'private');
                $this->db->execute();
            }
            
            return ['success' => true, 'message' => 'Registration successful', 'user_id' => $user_id];
        }
        
        return ['success' => false, 'message' => 'Registration failed'];
    }
    
    // Login user
    public function login($email, $password) {
        $this->db->query('SELECT * FROM users WHERE email = :email OR username = :email');
        $this->db->bind(':email', $email);
        
        $row = $this->db->single();
        
        if ($row) {
            if (password_verify($password, $row['password'])) {
                return $row;
            }
        }
        
        return false;
    }
    
    // Get user by ID
    public function getUserById($id) {
        $this->db->query('SELECT * FROM users WHERE id = :id');
        $this->db->bind(':id', $id);
        
        return $this->db->single();
    }
    
    // Get user by email
    public function getUserByEmail($email) {
        $this->db->query('SELECT * FROM users WHERE email = :email');
        $this->db->bind(':email', $email);
        
        return $this->db->single();
    }
    
    // Update user profile
    public function updateProfile($id, $data) {
        $this->db->query('UPDATE users SET full_name = :full_name, phone = :phone, address = :address WHERE id = :id');
        
        $this->db->bind(':id', $id);
        $this->db->bind(':full_name', $data['full_name']);
        $this->db->bind(':phone', $data['phone']);
        $this->db->bind(':address', $data['address']);
        
        return $this->db->execute();
    }
    
    // Change password
    public function changePassword($id, $current_password, $new_password) {
        // Verify current password
        $this->db->query('SELECT password FROM users WHERE id = :id');
        $this->db->bind(':id', $id);
        $row = $this->db->single();
        
        if (password_verify($current_password, $row['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $this->db->query('UPDATE users SET password = :password WHERE id = :id');
            $this->db->bind(':id', $id);
            $this->db->bind(':password', $hashed_password);
            
            return $this->db->execute();
        }
        
        return false;
    }
    
    // Get all users with pagination
    public function getAllUsers($limit = 20, $offset = 0, $filters = []) {
        $sql = 'SELECT * FROM users WHERE user_type != "admin"';
        
        if (!empty($filters['user_type'])) {
            $sql .= ' AND user_type = :user_type';
        }
        
        if (isset($filters['is_active'])) {
            $sql .= ' AND is_active = :is_active';
        }
        
        if (!empty($filters['search'])) {
            $sql .= ' AND (username LIKE :search OR email LIKE :search OR full_name LIKE :search)';
        }
        
        $sql .= ' ORDER BY created_at DESC LIMIT :limit OFFSET :offset';
        
        $this->db->query($sql);
        
        if (!empty($filters['user_type'])) {
            $this->db->bind(':user_type', $filters['user_type']);
        }
        
        if (isset($filters['is_active'])) {
            $this->db->bind(':is_active', $filters['is_active']);
        }
        
        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $this->db->bind(':search', $search);
        }
        
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        
        return $this->db->resultSet();
    }
    
    // Get user count
    public function getUserCount($filters = []) {
        $sql = 'SELECT COUNT(*) as count FROM users WHERE user_type != "admin"';
        
        if (!empty($filters['user_type'])) {
            $sql .= ' AND user_type = :user_type';
        }
        
        if (isset($filters['is_active'])) {
            $sql .= ' AND is_active = :is_active';
        }
        
        if (!empty($filters['search'])) {
            $sql .= ' AND (username LIKE :search OR email LIKE :search OR full_name LIKE :search)';
        }
        
        $this->db->query($sql);
        
        if (!empty($filters['user_type'])) {
            $this->db->bind(':user_type', $filters['user_type']);
        }
        
        if (isset($filters['is_active'])) {
            $this->db->bind(':is_active', $filters['is_active']);
        }
        
        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $this->db->bind(':search', $search);
        }
        
        $result = $this->db->single();
        return $result['count'];
    }
    
    // Delete user
    public function deleteUser($id) {
        $this->db->query('DELETE FROM users WHERE id = :id');
        $this->db->bind(':id', $id);
        
        return $this->db->execute();
    }
    
    // Deactivate user
    public function deactivateUser($id) {
        $this->db->query('UPDATE users SET is_active = 0 WHERE id = :id');
        $this->db->bind(':id', $id);
        
        return $this->db->execute();
    }
    
    // Activate user
    public function activateUser($id) {
        $this->db->query('UPDATE users SET is_active = 1 WHERE id = :id');
        $this->db->bind(':id', $id);
        
        return $this->db->execute();
    }
}
?>