<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

if (!isClient()) {
    header('Location: ' . BASE_URL . 'lawyer-dashboard.php');
    exit();
}

$user = getCurrentUser();
$stats = getUserStats($_SESSION['user_id'], 'client');
$appointments = getUserAppointments($_SESSION['user_id'], 'client', 5);
$cases = getUserCases($_SESSION['user_id'], 5);

$page_title = 'Client Dashboard';
require_once 'includes/header.php';
?>

<div class="dashboard">
    <div class="dashboard-header">
        <div class="container">
            <div class="welcome-message">
                <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
                <p>Here's what's happening with your legal matters today.</p>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-gavel"></i>
                </div>
                <div class="stat-content">
                    <span class="stat-label">Active Cases</span>
                    <span class="stat-number"><?php echo $stats['active_cases'] ?? 0; ?></span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-content">
                    <span class="stat-label">Upcoming Appointments</span>
                    <span class="stat-number"><?php echo $stats['upcoming_appointments'] ?? 0; ?></span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="stat-content">
                    <span class="stat-label">Lawyers Consulted</span>
                    <span class="stat-number"><?php echo $stats['lawyers_consulted'] ?? 0; ?></span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-content">
                    <span class="stat-label">Reviews Given</span>
                    <span class="stat-number"><?php echo $stats['reviews_given'] ?? 0; ?></span>
                </div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div class="dashboard-main">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-calendar-alt"></i> Upcoming Appointments</h3>
                        <a href="my-appointments.php" class="btn btn-outline btn-sm">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($appointments)): ?>
                            <div class="appointment-list">
                                <?php foreach ($appointments as $apt): ?>
                                    <div class="appointment-item">
                                        <div class="appointment-date">
                                            <span class="day"><?php echo date('d', strtotime($apt['appointment_date'])); ?></span>
                                            <span class="month"><?php echo date('M', strtotime($apt['appointment_date'])); ?></span>
                                        </div>
                                        <div class="appointment-info">
                                            <h4><?php echo htmlspecialchars($apt['lawyer_name']); ?></h4>
                                            <p><i class="fas fa-clock"></i> <?php echo date('g:i A', strtotime($apt['appointment_date'])); ?></p>
                                            <p><i class="fas fa-tag"></i> <?php echo htmlspecialchars($apt['purpose']); ?></p>
                                        </div>
                                        <div class="appointment-status">
                                            <span class="badge badge-<?php echo $apt['status']; ?>">
                                                <?php echo ucfirst($apt['status']); ?>
                                            </span>
                                        </div>
                                        <div class="appointment-actions">
                                            <a href="appointment.php?id=<?php echo $apt['id']; ?>" class="btn btn-link">Details</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-calendar-times"></i>
                                <p>No upcoming appointments</p>
                                <a href="lawyers.php" class="btn btn-primary btn-sm">Find a Lawyer</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-briefcase"></i> Recent Cases</h3>
                        <a href="my-cases.php" class="btn btn-outline btn-sm">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($cases)): ?>
                            <div class="case-list">
                                <?php foreach ($cases as $case): ?>
                                    <div class="case-item">
                                        <div class="case-icon">
                                            <i class="fas fa-file-alt"></i>
                                        </div>
                                        <div class="case-info">
                                            <h4><?php echo htmlspecialchars($case['title']); ?></h4>
                                            <p><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($case['lawyer_name']); ?></p>
                                            <p><small>Case #: <?php echo $case['case_number']; ?></small></p>
                                        </div>
                                        <div class="case-status">
                                            <span class="badge badge-<?php echo $case['status']; ?>">
                                                <?php echo ucfirst($case['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-folder-open"></i>
                                <p>No cases yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-sidebar">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user"></i> Quick Actions</h3>
                    </div>
                    <div class="card-body">
                        <div class="quick-actions">
                            <a href="lawyers.php" class="action-btn">
                                <i class="fas fa-search"></i>
                                Find a Lawyer
                            </a>
                            <a href="book-appointment.php" class="action-btn">
                                <i class="fas fa-calendar-plus"></i>
                                Book Appointment
                            </a>
                            <a href="profile.php" class="action-btn">
                                <i class="fas fa-cog"></i>
                                Profile Settings
                            </a>
                            <a href="messages.php" class="action-btn">
                                <i class="fas fa-envelope"></i>
                                Messages
                                <?php if ($unread_messages > 0): ?>
                                    <span class="badge"><?php echo $unread_messages; ?></span>
                                <?php endif; ?>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-clock"></i> Recent Activity</h3>
                    </div>
                    <div class="card-body">
                        <div class="activity-feed">
                            <?php
                            $activities = getUserActivity($_SESSION['user_id'], 5);
                            foreach ($activities as $activity):
                            ?>
                                <div class="activity-item">
                                    <div class="activity-icon <?php echo $activity['type']; ?>">
                                        <i class="fas fa-<?php echo $activity['icon']; ?>"></i>
                                    </div>
                                    <div class="activity-details">
                                        <p><?php echo htmlspecialchars($activity['description']); ?></p>
                                        <span class="activity-time"><?php echo timeAgo($activity['created_at']); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>