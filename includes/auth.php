<?php
/**
 * Authentication Functions
 */

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin';
}

// Check if user is lawyer
function isLawyer() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'lawyer';
}

// Check if user is client
function isClient() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'client';
}

// Login user
function login($email, $password, $remember = false) {
    global $conn;
    
    $email = mysqli_real_escape_string($conn, $email);
    
    $sql = "SELECT * FROM users WHERE email = '$email' OR username = '$email'";
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        
        if (password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_type'] = $user['user_type'];
            
            // Remember me
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
                
                $token_sql = "INSERT INTO remember_tokens (user_id, token, expires) VALUES (?, ?, ?)";
                $stmt = mysqli_prepare($conn, $token_sql);
                mysqli_stmt_bind_param($stmt, 'iss', $user['id'], $token, $expires);
                mysqli_stmt_execute($stmt);
                
                setcookie('remember_token', $token, strtotime('+30 days'), '/');
            }
            
            // Update last login
            $update_sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, 'i', $user['id']);
            mysqli_stmt_execute($stmt);
            
            // Log activity
            logActivity($user['id'], 'login', 'User logged in');
            
            // Get lawyer data if applicable
            if ($user['user_type'] == 'lawyer') {
                $lawyer_sql = "SELECT id FROM lawyers WHERE user_id = ?";
                $stmt = mysqli_prepare($conn, $lawyer_sql);
                mysqli_stmt_bind_param($stmt, 'i', $user['id']);
                mysqli_stmt_execute($stmt);
                $lawyer_result = mysqli_stmt_get_result($stmt);
                
                if ($lawyer_row = mysqli_fetch_assoc($lawyer_result)) {
                    $_SESSION['lawyer_id'] = $lawyer_row['id'];
                }
            }
            
            return ['success' => true, 'user_type' => $user['user_type']];
        }
    }
    
    return ['success' => false, 'message' => 'Invalid email/username or password'];
}

// Register new user
function register($data) {
    global $conn;
    
    // Check if username exists
    $check_sql = "SELECT id FROM users WHERE username = ?";
    $stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($stmt, 's', $data['username']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        return ['success' => false, 'message' => 'Username already taken'];
    }
    
    // Check if email exists
    $check_sql = "SELECT id FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($stmt, 's', $data['email']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        return ['success' => false, 'message' => 'Email already registered'];
    }
    
    // Hash password
    $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
    
    // Insert user
    $sql = "INSERT INTO users (username, email, password, full_name, phone, address, user_type, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'sssssss', 
        $data['username'],
        $data['email'],
        $hashed_password,
        $data['full_name'],
        $data['phone'],
        $data['address'],
        $data['user_type']
    );
    
    if (mysqli_stmt_execute($stmt)) {
        $user_id = mysqli_insert_id($conn);
        
        // If lawyer, insert into lawyers table
        if ($data['user_type'] == 'lawyer') {
            $lawyer_sql = "INSERT INTO lawyers (user_id, specialization, license_number, created_at) 
                          VALUES (?, ?, ?, NOW())";
            $stmt = mysqli_prepare($conn, $lawyer_sql);
            mysqli_stmt_bind_param($stmt, 'iss', 
                $user_id,
                $data['specialization'],
                $data['license_number']
            );
            mysqli_stmt_execute($stmt);
        }
        
        // Send welcome email
        sendWelcomeEmail($data['email'], $data['full_name']);
        
        // Log activity
        logActivity($user_id, 'register', 'User registered as ' . $data['user_type']);
        
        // Auto login
        login($data['email'], $data['password']);
        
        return ['success' => true, 'message' => 'Registration successful'];
    }
    
    return ['success' => false, 'message' => 'Registration failed: ' . mysqli_error($conn)];
}

// Logout user
function logout() {
    // Clear remember me token
    if (isset($_COOKIE['remember_token'])) {
        global $conn;
        $token = $_COOKIE['remember_token'];
        
        $sql = "DELETE FROM remember_tokens WHERE token = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $token);
        mysqli_stmt_execute($stmt);
        
        setcookie('remember_token', '', time() - 3600, '/');
    }
    
    // Log activity
    if (isset($_SESSION['user_id'])) {
        logActivity($_SESSION['user_id'], 'logout', 'User logged out');
    }
    
    // Clear session
    session_unset();
    session_destroy();
    
    header('Location: ' . BASE_URL . 'index.php');
    exit();
}

// Check remember me token
function checkRememberToken() {
    if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
        global $conn;
        
        $token = $_COOKIE['remember_token'];
        $sql = "SELECT user_id FROM remember_tokens WHERE token = ? AND expires > NOW()";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $token);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($row = mysqli_fetch_assoc($result)) {
            $sql = "SELECT * FROM users WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'i', $row['user_id']);
            mysqli_stmt_execute($stmt);
            $user_result = mysqli_stmt_get_result($stmt);
            
            if ($user = mysqli_fetch_assoc($user_result)) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['user_type'] = $user['user_type'];
                
                return true;
            }
        }
    }
    return false;
}

// Call this at the start of each page
checkRememberToken();

// Get current user data
function getCurrentUser() {
    if (isLoggedIn()) {
        global $conn;
        $user_id = $_SESSION['user_id'];
        
        $sql = "SELECT * FROM users WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($row = mysqli_fetch_assoc($result)) {
            if ($row['user_type'] == 'lawyer') {
                $lawyer_sql = "SELECT * FROM lawyers WHERE user_id = ?";
                $stmt = mysqli_prepare($conn, $lawyer_sql);
                mysqli_stmt_bind_param($stmt, 'i', $user_id);
                mysqli_stmt_execute($stmt);
                $lawyer_result = mysqli_stmt_get_result($stmt);
                $row['lawyer_data'] = mysqli_fetch_assoc($lawyer_result);
            }
            return $row;
        }
    }
    return null;
}

// Require authentication
function requireAuth() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

// Require role
function requireRole($role) {
    requireAuth();
    
    if ($_SESSION['user_type'] != $role) {
        header('HTTP/1.0 403 Forbidden');
        die('Access denied. You do not have permission to view this page.');
    }
}

// Generate CSRF token
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>