<?php
if (!isset($page_title)) {
    $page_title = 'Admin Panel';
}

// Check if user is admin
if (!isAdmin()) {
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

$current_user = getCurrentUser();

// Get unread notifications count
global $conn;
$notif_sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
$stmt = mysqli_prepare($conn, $notif_sql);
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$notif_result = mysqli_stmt_get_result($stmt);
$unread_notifications = mysqli_fetch_assoc($notif_result)['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title . ' - ' . APP_NAME; ?> (Admin)</title>
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.ico">
    
    <!-- CSRF Token -->
    <meta name="csrf-token" content="<?php echo generateCSRFToken(); ?>">
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="fas fa-balance-scale"></i>
                    <h2>The <span>Advocate's Hub</span></h2>
                </div>
            </div>
            
            <div class="sidebar-user">
                <div class="user-avatar">
                    <img src="<?php echo getAvatarUrl($current_user['id']); ?>" alt="Admin">
                </div>
                <div class="user-info">
                    <span class="user-name"><?php echo htmlspecialchars($current_user['full_name']); ?></span>
                    <span class="user-role">Administrator</span>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li class="<?php echo $current_page == 'dashboard' ? 'active' : ''; ?>">
                        <a href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="<?php echo $current_page == 'users' ? 'active' : ''; ?>">
                        <a href="users.php">
                            <i class="fas fa-users"></i>
                            <span>Manage Users</span>
                        </a>
                    </li>
                    <li class="<?php echo $current_page == 'lawyers' ? 'active' : ''; ?>">
                        <a href="lawyers.php">
                            <i class="fas fa-user-tie"></i>
                            <span>Manage Lawyers</span>
                            <?php
                            $pending_lawyers = mysqli_query($conn, "SELECT COUNT(*) as count FROM lawyers WHERE is_verified = 0");
                            $pending_count = mysqli_fetch_assoc($pending_lawyers)['count'];
                            if ($pending_count > 0):
                            ?>
                                <span class="badge"><?php echo $pending_count; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="<?php echo $current_page == 'cases' ? 'active' : ''; ?>">
                        <a href="cases.php">
                            <i class="fas fa-briefcase"></i>
                            <span>Manage Cases</span>
                        </a>
                    </li>
                    <li class="<?php echo $current_page == 'appointments' ? 'active' : ''; ?>">
                        <a href="appointments.php">
                            <i class="fas fa-calendar-check"></i>
                            <span>Appointments</span>
                        </a>
                    </li>
                    <li class="<?php echo $current_page == 'reviews' ? 'active' : ''; ?>">
                        <a href="reviews.php">
                            <i class="fas fa-star"></i>
                            <span>Reviews</span>
                            <?php
                            $pending_reviews = mysqli_query($conn, "SELECT COUNT(*) as count FROM reviews WHERE status = 'pending'");
                            $pending_review_count = mysqli_fetch_assoc($pending_reviews)['count'];
                            if ($pending_review_count > 0):
                            ?>
                                <span class="badge"><?php echo $pending_review_count; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="<?php echo $current_page == 'reports' ? 'active' : ''; ?>">
                        <a href="reports.php">
                            <i class="fas fa-chart-bar"></i>
                            <span>Reports</span>
                        </a>
                    </li>
                    <li>
                        <a href="../index.php" target="_blank">
                            <i class="fas fa-globe"></i>
                            <span>View Site</span>
                        </a>
                    </li>
                    <li class="logout">
                        <a href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <div class="system-info">
                    <p>Version 1.0.0</p>
                    <p>&copy; <?php echo date('Y'); ?> Group 8</p>
                </div>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="admin-main">
            <header class="admin-topbar">
                <div class="topbar-left">
                    <button class="sidebar-toggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="page-title">
                        <h1><?php echo $page_title; ?></h1>
                    </div>
                </div>
                
                <div class="topbar-right">
                    <!-- Notifications -->
                    <div class="dropdown notifications-dropdown">
                        <button class="btn btn-icon" id="notificationsBtn">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread_notifications > 0): ?>
                                <span class="badge"><?php echo $unread_notifications; ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right" id="notificationsMenu">
                            <div class="dropdown-header">
                                <h3>Notifications</h3>
                                <?php if ($unread_notifications > 0): ?>
                                    <button onclick="markAllRead()" class="btn btn-link btn-sm">Mark all read</button>
                                <?php endif; ?>
                            </div>
                            <div class="dropdown-body" id="notificationsList">
                                <!-- Loaded via AJAX -->
                            </div>
                            <div class="dropdown-footer">
                                <a href="notifications.php">View All</a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="dropdown quick-actions-dropdown">
                        <button class="btn btn-icon">
                            <i class="fas fa-plus-circle"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a href="add-user.php" class="dropdown-item">
                                <i class="fas fa-user-plus"></i> Add New User
                            </a>
                            <a href="add-lawyer.php" class="dropdown-item">
                                <i class="fas fa-user-tie"></i> Add New Lawyer
                            </a>
                            <a href="add-case.php" class="dropdown-item">
                                <i class="fas fa-briefcase"></i> Add New Case
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="settings.php" class="dropdown-item">
                                <i class="fas fa-cog"></i> System Settings
                            </a>
                        </div>
                    </div>
                    
                    <!-- Admin Profile -->
                    <div class="dropdown profile-dropdown">
                        <button class="btn profile-btn">
                            <div class="user-avatar small">
                                <img src="<?php echo getAvatarUrl($current_user['id']); ?>" alt="Avatar">
                            </div>
                            <span class="user-name"><?php echo htmlspecialchars($current_user['full_name']); ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a href="profile.php" class="dropdown-item">
                                <i class="fas fa-user"></i> My Profile
                            </a>
                            <a href="settings.php" class="dropdown-item">
                                <i class="fas fa-cog"></i> Settings
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="../logout.php" class="dropdown-item text-danger">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </div>
                    </div>
                </div>
            </header>
            
            <div class="admin-content-wrapper">
                <div class="container-fluid">
                    <!-- Flash Messages -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible">
                            <i class="fas fa-check-circle"></i>
                            <?php echo $_SESSION['success']; ?>
                            <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
                        </div>
                        <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-error alert-dismissible">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $_SESSION['error']; ?>
                            <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
                        </div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['warning'])): ?>
                        <div class="alert alert-warning alert-dismissible">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?php echo $_SESSION['warning']; ?>
                            <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
                        </div>
                        <?php unset($_SESSION['warning']); ?>
                    <?php endif; ?>