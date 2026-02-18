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