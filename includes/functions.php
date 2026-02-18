<?php
/**
 * Helper Functions
 */

// Sanitize input
function sanitize($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($conn, $data);
}

// Get all lawyers with filters
function getLawyers($filters = []) {
    global $conn;
    
    $sql = "SELECT l.*, u.full_name, u.email, u.phone, u.address, 
            COUNT(DISTINCT r.id) as review_count,
            AVG(r.rating) as avg_rating
            FROM lawyers l 
            JOIN users u ON l.user_id = u.id 
            LEFT JOIN reviews r ON l.id = r.lawyer_id
            WHERE u.user_type = 'lawyer' AND l.is_verified = 1";
    
    $params = [];
    $types = "";
    
    // Apply filters
    if (!empty($filters['specialization'])) {
        $sql .= " AND l.specialization = ?";
        $params[] = $filters['specialization'];
        $types .= "s";
    }
    
    if (!empty($filters['practice_type'])) {
        $sql .= " AND l.practice_type = ?";
        $params[] = $filters['practice_type'];
        $types .= "s";
    }
    
    if (!empty($filters['experience'])) {
        switch ($filters['experience']) {
            case '0-5':
                $sql .= " AND l.experience_years BETWEEN 0 AND 5";
                break;
            case '5-10':
                $sql .= " AND l.experience_years BETWEEN 5 AND 10";
                break;
            case '10+':
                $sql .= " AND l.experience_years >= 10";
                break;
        }
    }
    
    if (!empty($filters['min_rating'])) {
        $sql .= " AND l.rating >= ?";
        $params[] = $filters['min_rating'];
        $types .= "d";
    }
    
    if (!empty($filters['search'])) {
        $sql .= " AND (u.full_name LIKE ? OR l.bio LIKE ? OR l.specialization LIKE ?)";
        $search_term = "%" . $filters['search'] . "%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "sss";
    }
    
    $sql .= " GROUP BY l.id";
    
    // Apply sorting
    $sort = $filters['sort'] ?? 'rating_desc';
    switch ($sort) {
        case 'rating_desc':
            $sql .= " ORDER BY l.rating DESC, l.experience_years DESC";
            break;
        case 'rating_asc':
            $sql .= " ORDER BY l.rating ASC";
            break;
        case 'experience_desc':
            $sql .= " ORDER BY l.experience_years DESC";
            break;
        case 'experience_asc':
            $sql .= " ORDER BY l.experience_years ASC";
            break;
        case 'name_asc':
            $sql .= " ORDER BY u.full_name ASC";
            break;
        case 'name_desc':
            $sql .= " ORDER BY u.full_name DESC";
            break;
    }
    
    // Apply limit
    if (!empty($filters['limit'])) {
        $sql .= " LIMIT ?";
        $params[] = $filters['limit'];
        $types .= "i";
    }
    
    $stmt = mysqli_prepare($conn, $sql);
    
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $lawyers = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['rating'] = $row['avg_rating'] ?? 0;
        $lawyers[] = $row;
    }
    
    return $lawyers;
}

// Get lawyer by ID
function getLawyerById($id) {
    global $conn;
    
    $sql = "SELECT l.*, u.full_name, u.email, u.phone, u.address, u.created_at
            FROM lawyers l 
            JOIN users u ON l.user_id = u.id 
            WHERE l.id = ? AND u.user_type = 'lawyer'";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        return $row;
    }
    
    return null;
}

// Get lawyer reviews
function getLawyerReviews($lawyer_id, $limit = null) {
    global $conn;
    
    $sql = "SELECT r.*, u.full_name as client_name, c.case_number 
            FROM reviews r 
            JOIN users u ON r.client_id = u.id 
            LEFT JOIN cases c ON r.case_id = c.id
            WHERE r.lawyer_id = ? 
            ORDER BY r.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ii', $lawyer_id, $limit);
    } else {
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $lawyer_id);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $reviews = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $reviews[] = $row;
    }
    
    return $reviews;
}

// Get lawyer cases
function getLawyerCases($lawyer_id, $limit = null) {
    global $conn;
    
    $sql = "SELECT c.*, u.full_name as client_name 
            FROM cases c 
            JOIN users u ON c.client_id = u.id 
            WHERE c.lawyer_id = ? 
            ORDER BY c.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ii', $lawyer_id, $limit);
    } else {
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $lawyer_id);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $cases = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $cases[] = $row;
    }
    
    return $cases;
}

// Get user appointments
function getUserAppointments($user_id, $user_type = 'client', $limit = null) {
    global $conn;
    
    if ($user_type == 'client') {
        $sql = "SELECT a.*, u.full_name as lawyer_name, l.specialization 
                FROM appointments a 
                JOIN users u ON a.lawyer_id = u.id 
                JOIN lawyers l ON a.lawyer_id = l.id 
                WHERE a.client_id = ? 
                ORDER BY a.appointment_date DESC";
    } else {
        $sql = "SELECT a.*, u.full_name as client_name 
                FROM appointments a 
                JOIN users u ON a.client_id = u.id 
                WHERE a.lawyer_id = ? 
                ORDER BY a.appointment_date DESC";
    }
    
    if ($limit) {
        $sql .= " LIMIT ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ii', $user_id, $limit);
    } else {
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $appointments = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $appointments[] = $row;
    }
    
    return $appointments;
}

// Get user cases
function getUserCases($user_id, $limit = null) {
    global $conn;
    
    $sql = "SELECT c.*, u.full_name as lawyer_name 
            FROM cases c 
            JOIN users u ON c.lawyer_id = u.id 
            WHERE c.client_id = ? 
            ORDER BY c.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ii', $user_id, $limit);
    } else {
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $cases = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $cases[] = $row;
    }
    
    return $cases;
}

// Book appointment
function bookAppointment($data) {
    global $conn;
    
    $sql = "INSERT INTO appointments (client_id, lawyer_id, appointment_date, duration_minutes, purpose, case_id, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
    
    $stmt = mysqli_prepare($conn, $sql);
    <?php
if (!isset($page_title)) {
    $page_title = APP_NAME;
}

// Get current user for header
$current_user = isLoggedIn() ? getCurrentUser() : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title . ' - ' . APP_NAME; ?></title>
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/responsive.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.ico">
    
    <!-- CSRF Token -->
    <meta name="csrf-token" content="<?php echo generateCSRFToken(); ?>">
</head>
<body>
    <!-- Header -->
    <header class="site-header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="<?php echo BASE_URL; ?>index.php">
                        <i class="fas fa-balance-scale"></i>
                        <h1>The <span>Advocate's Hub</span></h1>
                    </a>
                </div>
                
                <nav class="main-nav">
                    <ul>
                        <li><a href="<?php echo BASE_URL; ?>index.php">Home</a></li>
                        <li><a href="<?php echo BASE_URL; ?>lawyers.php">Find Lawyers</a></li>
                        
                        <?php if (isLoggedIn()): ?>
                            <?php if (isClient()): ?>
                                <li><a href="<?php echo BASE_URL; ?>dashboard.php">Dashboard</a></li>
                                <li><a href="<?php echo BASE_URL; ?>my-appointments.php">Appointments</a></li>
                            <?php elseif (isLawyer()): ?>
                                <li><a href="<?php echo BASE_URL; ?>lawyer-dashboard.php">Dashboard</a></li>
                                <li><a href="<?php echo BASE_URL; ?>my-appointments.php">Appointments</a></li>
                            <?php elseif (isAdmin()): ?>
                                <li><a href="<?php echo BASE_URL; ?>admin/index.php">Admin</a></li>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <li><a href="<?php echo BASE_URL; ?>about.php">About</a></li>
                        <li><a href="<?php echo BASE_URL; ?>contact.php">Contact</a></li>
                    </ul>
                </nav>
                
                <div class="header-actions">
                    <?php if (isLoggedIn()): ?>
                        <div class="user-menu">
                            <div class="user-avatar">
                                <img src="<?php echo getAvatarUrl($_SESSION['user_id']); ?>" alt="Avatar">
                            </div>
                            <div class="user-info">
                                <span class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                                <span class="user-role"><?php echo ucfirst($_SESSION['user_type']); ?></span>
                            </div>
                            <div class="user-dropdown">
                                <div class="dropdown-menu">
                                    <?php if (isClient()): ?>
                                        <a href="<?php echo BASE_URL; ?>dashboard.php">
                                            <i class="fas fa-tachometer-alt"></i> Dashboard
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>profile.php">
                                            <i class="fas fa-user"></i> My Profile
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>my-appointments.php">
                                            <i class="fas fa-calendar"></i> Appointments
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>my-cases.php">
                                            <i class="fas fa-briefcase"></i> My Cases
                                        </a>
                                    <?php elseif (isLawyer()): ?>
                                        <a href="<?php echo BASE_URL; ?>lawyer-dashboard.php">
                                            <i class="fas fa-tachometer-alt"></i> Dashboard
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>lawyer-profile.php">
                                            <i class="fas fa-id-card"></i> My Profile
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>my-appointments.php">
                                            <i class="fas fa-calendar"></i> Appointments
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>lawyer-cases.php">
                                            <i class="fas fa-gavel"></i> My Cases
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?php echo BASE_URL; ?>messages.php">
                                        <i class="fas fa-envelope"></i> Messages
                                        <?php if ($unread_count ?? 0 > 0): ?>
                                            <span class="badge"><?php echo $unread_count; ?></span>
                                        <?php endif; ?>
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <a href="<?php echo BASE_URL; ?>settings.php">
                                        <i class="fas fa-cog"></i> Settings
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>logout.php">
                                        <i class="fas fa-sign-out-alt"></i> Logout
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="auth-buttons">
                            <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-outline">Login</a>
                            <a href="<?php echo BASE_URL; ?>register.php" class="btn btn-primary">Sign Up</a>
                        </div>
                    <?php endif; ?>
                </div>
                
                <button class="mobile-menu-toggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </header>
    
    <!-- Mobile Navigation -->
    <div class="mobile-nav">
        <div class="mobile-nav-header">
            <div class="logo">
                <i class="fas fa-balance-scale"></i>
                <h1>The <span>Advocate's Hub</span></h1>
            </div>
            <button class="close-mobile-nav">&times;</button>
        </div>
        <ul>
            <li><a href="<?php echo BASE_URL; ?>index.php">Home</a></li>
            <li><a href="<?php echo BASE_URL; ?>lawyers.php">Find Lawyers</a></li>
            
            <?php if (isLoggedIn()): ?>
                <?php if (isClient()): ?>
                    <li><a href="<?php echo BASE_URL; ?>dashboard.php">Dashboard</a></li>
                    <li><a href="<?php echo BASE_URL; ?>my-appointments.php">Appointments</a></li>
                    <li><a href="<?php echo BASE_URL; ?>my-cases.php">My Cases</a></li>
                <?php elseif (isLawyer()): ?>
                    <li><a href="<?php echo BASE_URL; ?>lawyer-dashboard.php">Dashboard</a></li>
                    <li><a href="<?php echo BASE_URL; ?>my-appointments.php">Appointments</a></li>
                    <li><a href="<?php echo BASE_URL; ?>lawyer-cases.php">My Cases</a></li>
                <?php elseif (isAdmin()): ?>
                    <li><a href="<?php echo BASE_URL; ?>admin/index.php">Admin Dashboard</a></li>
                <?php endif; ?>
                <li><a href="<?php echo BASE_URL; ?>messages.php">Messages</a></li>
                <li><a href="<?php echo BASE_URL; ?>settings.php">Settings</a></li>
                <li><a href="<?php echo BASE_URL; ?>logout.php">Logout</a></li>
            <?php else: ?>
                <li><a href="<?php echo BASE_URL; ?>login.php">Login</a></li>
                <li><a href="<?php echo BASE_URL; ?>register.php">Register</a></li>
            <?php endif; ?>
            
            <li><a href="<?php echo BASE_URL; ?>about.php">About</a></li>
            <li><a href="<?php echo BASE_URL; ?>contact.php">Contact</a></li>
        </ul>
    </div>
    
    <!-- Flash Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="flash-message success">
            <div class="container">
                <i class="fas fa-check-circle"></i>
                <span><?php echo $_SESSION['success']; ?></span>
                <button class="close-flash">&times;</button>
            </div>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="flash-message error">
            <div class="container">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo $_SESSION['error']; ?></span>
                <button class="close-flash">&times;</button>
            </div>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['info'])): ?>
        <div class="flash-message info">
            <div class="container">
                <i class="fas fa-info-circle"></i>
                <span><?php echo $_SESSION['info']; ?></span>
                <button class="close-flash">&times;</button>
            </div>
        </div>
        <?php unset($_SESSION['info']); ?>
    <?php endif; ?>