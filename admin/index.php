<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Restrict access to admins only
if (!isAdmin()) {
    $_SESSION['error'] = 'Access denied. Admin privileges required.';
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

$page_title = 'Admin Dashboard';
$current_page = 'dashboard';
require_once '../includes/admin-header.php';

// Get statistics for admin dashboard
global $conn;

// User statistics
$total_users = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE user_type != 'admin'");
$total_users = mysqli_fetch_assoc($total_users)['count'];

$new_users_today = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE() AND user_type != 'admin'");
$new_users_today = mysqli_fetch_assoc($new_users_today)['count'];

$active_users = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE last_login > DATE_SUB(NOW(), INTERVAL 30 DAY) AND user_type != 'admin'");
$active_users = mysqli_fetch_assoc($active_users)['count'];

// Lawyer statistics
$total_lawyers = mysqli_query($conn, "SELECT COUNT(*) as count FROM lawyers");
$total_lawyers = mysqli_fetch_assoc($total_lawyers)['count'];

$pending_lawyers = mysqli_query($conn, "SELECT COUNT(*) as count FROM lawyers WHERE is_verified = 0");
$pending_lawyers = mysqli_fetch_assoc($pending_lawyers)['count'];

$verified_lawyers = mysqli_query($conn, "SELECT COUNT(*) as count FROM lawyers WHERE is_verified = 1");
$verified_lawyers = mysqli_fetch_assoc($verified_lawyers)['count'];

// Case statistics
$total_cases = mysqli_query($conn, "SELECT COUNT(*) as count FROM cases");
$total_cases = mysqli_fetch_assoc($total_cases)['count'];

$active_cases = mysqli_query($conn, "SELECT COUNT(*) as count FROM cases WHERE status IN ('pending', 'active')");
$active_cases = mysqli_fetch_assoc($active_cases)['count'];

$closed_cases = mysqli_query($conn, "SELECT COUNT(*) as count FROM cases WHERE status IN ('closed', 'won', 'lost')");
$closed_cases = mysqli_fetch_assoc($closed_cases)['count'];

// Appointment statistics
$total_appointments = mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments");
$total_appointments = mysqli_fetch_assoc($total_appointments)['count'];

$pending_appointments = mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'");
$pending_appointments = mysqli_fetch_assoc($pending_appointments)['count'];

$today_appointments = mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments WHERE DATE(appointment_date) = CURDATE()");
$today_appointments = mysqli_fetch_assoc($today_appointments)['count'];

// Revenue statistics
$total_revenue = mysqli_query($conn, "SELECT SUM(l.hourly_rate * a.duration_minutes / 60) as total 
                                      FROM appointments a 
                                      JOIN lawyers l ON a.lawyer_id = l.id 
                                      WHERE a.status = 'completed'");
$total_revenue = mysqli_fetch_assoc($total_revenue)['total'] ?? 0;

$this_month_revenue = mysqli_query($conn, "SELECT SUM(l.hourly_rate * a.duration_minutes / 60) as total 
                                           FROM appointments a 
                                           JOIN lawyers l ON a.lawyer_id = l.id 
                                           WHERE a.status = 'completed' 
                                           AND MONTH(a.appointment_date) = MONTH(CURDATE()) 
                                           AND YEAR(a.appointment_date) = YEAR(CURDATE())");
$this_month_revenue = mysqli_fetch_assoc($this_month_revenue)['total'] ?? 0;

// Get recent activities
$recent_activities = mysqli_query($conn, "
    (SELECT 'user' as type, id, CONCAT('New user registered: ', full_name) as description, created_at 
     FROM users WHERE user_type != 'admin' ORDER BY created_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'lawyer' as type, id, CONCAT('New lawyer registered: ', u.full_name) as description, l.created_at 
     FROM lawyers l JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'case' as type, id, CONCAT('New case filed: ', title) as description, created_at 
     FROM cases ORDER BY created_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'appointment' as type, id, CONCAT('New appointment booked') as description, created_at 
     FROM appointments ORDER BY created_at DESC LIMIT 5)
    ORDER BY created_at DESC LIMIT 15
");

// Get monthly statistics for chart
$monthly_stats = mysqli_query($conn, "
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(CASE WHEN user_type = 'client' THEN 1 END) as new_clients,
        COUNT(CASE WHEN user_type = 'lawyer' THEN 1 END) as new_lawyers,
        (SELECT COUNT(*) FROM cases WHERE DATE_FORMAT(created_at, '%Y-%m') = month) as new_cases,
        (SELECT COUNT(*) FROM appointments WHERE DATE_FORMAT(created_at, '%Y-%m') = month) as new_appointments
    FROM users 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
");

// Get top performing lawyers
$top_lawyers = mysqli_query($conn, "
    SELECT l.id, u.full_name, l.specialization, l.rating, l.review_count, 
           COUNT(DISTINCT c.id) as total_cases,
           COUNT(DISTINCT a.id) as total_appointments
    FROM lawyers l
    JOIN users u ON l.user_id = u.id
    LEFT JOIN cases c ON l.id = c.lawyer_id
    LEFT JOIN appointments a ON l.id = a.lawyer_id
    WHERE l.is_verified = 1
    GROUP BY l.id
    ORDER BY l.rating DESC, l.review_count DESC
    LIMIT 5
");

// Get pending verifications
$pending_verifications = mysqli_query($conn, "
    SELECT l.id, u.full_name, u.email, l.specialization, l.license_number, l.created_at
    FROM lawyers l
    JOIN users u ON l.user_id = u.id
    WHERE l.is_verified = 0
    ORDER BY l.created_at DESC
    LIMIT 5
");
?>

<div class="admin-dashboard">
    <!-- Welcome Section -->
    <div class="welcome-section">
        <div class="welcome-content">
            <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
            <p>Here's what's happening with The Advocate's Hub today.</p>
        </div>
        <div class="date-time">
            <div class="date"><?php echo date('l, F j, Y'); ?></div>
            <div class="time" id="live-time"><?php echo date('g:i A'); ?></div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card primary">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Total Users</span>
                <span class="stat-number"><?php echo number_format($total_users); ?></span>
                <span class="stat-change positive">+<?php echo $new_users_today; ?> today</span>
            </div>
        </div>
        
        <div class="stat-card success">
            <div class="stat-icon">
                <i class="fas fa-user-tie"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Lawyers</span>
                <span class="stat-number"><?php echo number_format($total_lawyers); ?></span>
                <span class="stat-change warning"><?php echo $pending_lawyers; ?> pending</span>
            </div>
        </div>
        
        <div class="stat-card info">
            <div class="stat-icon">
                <i class="fas fa-briefcase"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Active Cases</span>
                <span class="stat-number"><?php echo number_format($active_cases); ?></span>
                <span class="stat-change">/ <?php echo number_format($total_cases); ?> total</span>
            </div>
        </div>
        
        <div class="stat-card warning">
            <div class="stat-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Appointments</span>
                <span class="stat-number"><?php echo number_format($today_appointments); ?></span>
                <span class="stat-change"><?php echo $pending_appointments; ?> pending</span>
            </div>
        </div>
        
        <div class="stat-card accent">
            <div class="stat-icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Revenue</span>
                <span class="stat-number">$<?php echo number_format($total_revenue, 2); ?></span>
                <span class="stat-change">$<?php echo number_format($this_month_revenue, 2); ?> this month</span>
            </div>
        </div>
        
        <div class="stat-card secondary">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Conversion</span>
                <span class="stat-number">78%</span>
                <span class="stat-change">+12% vs last month</span>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="charts-row">
        <div class="chart-card">
            <div class="card-header">
                <h3><i class="fas fa-chart-bar"></i> Platform Growth (Last 6 Months)</h3>
                <div class="chart-actions">
                    <button class="btn btn-sm btn-outline" onclick="refreshChart()">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <canvas id="growthChart" style="width:100%; height:300px;"></canvas>
            </div>
        </div>
        
        <div class="chart-card">
            <div class="card-header">
                <h3><i class="fas fa-chart-pie"></i> Case Distribution</h3>
                <div class="chart-actions">
                    <select id="caseTypeFilter" class="form-control form-control-sm" onchange="updateCaseChart()">
                        <option value="all">All Cases</option>
                        <option value="company">Company Law</option>
                        <option value="criminal">Criminal Law</option>
                        <option value="family">Family Law</option>
                    </select>
                </div>
            </div>
            <div class="card-body">
                <canvas id="caseChart" style="width:100%; height:300px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="dashboard-grid">
        <!-- Left Column -->
        <div class="grid-col col-8">
            <!-- Pending Verifications -->
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-clock"></i> Pending Lawyer Verifications</h3>
                    <a href="lawyers.php?status=pending" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($pending_verifications) > 0): ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Lawyer Name</th>
                                        <th>Specialization</th>
                                        <th>License #</th>
                                        <th>Registered</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($lawyer = mysqli_fetch_assoc($pending_verifications)): ?>
                                        <tr>
                                            <td>
                                                <div class="user-info">
                                                    <span class="user-name"><?php echo htmlspecialchars($lawyer['full_name']); ?></span>
                                                    <small><?php echo htmlspecialchars($lawyer['email']); ?></small>
                                                </div>
                                            </td>
                                            <td><span class="badge badge-info"><?php echo ucfirst($lawyer['specialization']); ?></span></td>
                                            <td><?php echo htmlspecialchars($lawyer['license_number']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($lawyer['created_at'])); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button onclick="verifyLawyer(<?php echo $lawyer['id']; ?>)" class="btn btn-sm btn-success">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button onclick="viewLawyerDetails(<?php echo $lawyer['id']; ?>)" class="btn btn-sm btn-info">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button onclick="rejectLawyer(<?php echo $lawyer['id']; ?>)" class="btn btn-sm btn-danger">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <p>No pending verifications</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Cases -->
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-briefcase"></i> Recent Cases</h3>
                    <a href="cases.php" class="btn btn-sm btn-primary">Manage Cases</a>
                </div>
                <div class="card-body">
                    <?php
                    $recent_cases = mysqli_query($conn, "
                        SELECT c.*, u.full_name as client_name, l.full_name as lawyer_name 
                        FROM cases c
                        JOIN users u ON c.client_id = u.id
                        JOIN users l ON c.lawyer_id = l.id
                        ORDER BY c.created_at DESC
                        LIMIT 10
                    ");
                    ?>
                    <?php if (mysqli_num_rows($recent_cases) > 0): ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Case #</th>
                                        <th>Title</th>
                                        <th>Client</th>
                                        <th>Lawyer</th>
                                        <th>Status</th>
                                        <th>Filed Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($case = mysqli_fetch_assoc($recent_cases)): ?>
                                        <tr>
                                            <td><span class="case-number"><?php echo $case['case_number']; ?></span></td>
                                            <td><?php echo htmlspecialchars(substr($case['title'], 0, 30)) . '...'; ?></td>
                                            <td><?php echo htmlspecialchars($case['client_name']); ?></td>
                                            <td><?php echo htmlspecialchars($case['lawyer_name']); ?></td>
                                            <td>
                                                <span class="badge badge-<?php 
                                                    echo $case['status'] == 'active' ? 'success' : 
                                                        ($case['status'] == 'pending' ? 'warning' : 
                                                        ($case['status'] == 'won' ? 'info' : 
                                                        ($case['status'] == 'lost' ? 'danger' : 'secondary'))); 
                                                ?>">
                                                    <?php echo ucfirst($case['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($case['filed_date'])); ?></td>
                                            <td>
                                                <a href="case-details.php?id=<?php echo $case['id']; ?>" class="btn btn-sm btn-outline">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-briefcase"></i>
                            <p>No cases yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="grid-col col-4">
            <!-- Top Lawyers -->
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-trophy"></i> Top Rated Lawyers</h3>
                    <a href="lawyers.php?sort=rating" class="btn btn-sm btn-outline">View All</a>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($top_lawyers) > 0): ?>
                        <div class="top-lawyers-list">
                            <?php while ($lawyer = mysqli_fetch_assoc($top_lawyers)): ?>
                                <div class="top-lawyer-item">
                                    <div class="lawyer-rank">
                                        <span class="rank-number"><?php echo $lawyer['rating']; ?></span>
                                        <div class="stars">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?php echo $i <= floor($lawyer['rating']) ? 'active' : ''; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <div class="lawyer-info">
                                        <h4><?php echo htmlspecialchars($lawyer['full_name']); ?></h4>
                                        <span class="specialty"><?php echo ucfirst($lawyer['specialization']); ?> Law</span>
                                        <div class="stats">
                                            <span><i class="fas fa-star"></i> <?php echo $lawyer['review_count']; ?> reviews</span>
                                            <span><i class="fas fa-briefcase"></i> <?php echo $lawyer['total_cases']; ?> cases</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Recent Activity</h3>
                </div>
                <div class="card-body">
                    <div class="activity-feed">
                        <?php while ($activity = mysqli_fetch_assoc($recent_activities)): ?>
                            <div class="activity-item">
                                <div class="activity-icon <?php echo $activity['type']; ?>">
                                    <i class="fas fa-<?php 
                                        echo $activity['type'] == 'user' ? 'user' : 
                                            ($activity['type'] == 'lawyer' ? 'user-tie' : 
                                            ($activity['type'] == 'case' ? 'briefcase' : 'calendar')); 
                                    ?>"></i>
                                </div>
                                <div class="activity-details">
                                    <p><?php echo htmlspecialchars($activity['description']); ?></p>
                                    <span class="activity-time"><?php echo timeAgo($activity['created_at']); ?></span>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div class="quick-actions-grid">
                        <a href="add-user.php" class="quick-action-btn">
                            <i class="fas fa-user-plus"></i>
                            <span>Add User</span>
                        </a>
                        <a href="add-lawyer.php" class="quick-action-btn">
                            <i class="fas fa-user-tie"></i>
                            <span>Add Lawyer</span>
                        </a>
                        <a href="add-case.php" class="quick-action-btn">
                            <i class="fas fa-briefcase"></i>
                            <span>Add Case</span>
                        </a>
                        <a href="settings.php" class="quick-action-btn">
                            <i class="fas fa-cog"></i>
                            <span>Settings</span>
                        </a>
                        <a href="reports.php" class="quick-action-btn">
                            <i class="fas fa-chart-bar"></i>
                            <span>Reports</span>
                        </a>
                        <a href="backup.php" class="quick-action-btn">
                            <i class="fas fa-database"></i>
                            <span>Backup</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- System Status -->
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-server"></i> System Status</h3>
                </div>
                <div class="card-body">
                    <div class="system-status">
                        <div class="status-item">
                            <span class="status-label">Database</span>
                            <span class="status-value online">
                                <i class="fas fa-circle"></i> Online
                            </span>
                        </div>
                        <div class="status-item">
                            <span class="status-label">Storage</span>
                            <span class="status-value">45% used</span>
                        </div>
                        <div class="status-item">
                            <span class="status-label">PHP Version</span>
                            <span class="status-value"><?php echo phpversion(); ?></span>
                        </div>
                        <div class="status-item">
                            <span class="status-label">Last Backup</span>
                            <span class="status-value"><?php echo date('M j, Y g:i A', strtotime('-2 days')); ?></span>
                        </div>
                        <div class="status-item">
                            <span class="status-label">Server Load</span>
                            <span class="status-value">23%</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Growth Chart
const ctx1 = document.getElementById('growthChart').getContext('2d');
const growthChart = new Chart(ctx1, {
    type: 'line',
    data: {
        labels: [
            <?php
            $months = [];
            $clients = [];
            $lawyers = [];
            $cases = [];
            $appointments = [];
            
            mysqli_data_seek($monthly_stats, 0);
            while ($row = mysqli_fetch_assoc($monthly_stats)) {
                $months[] = date('M Y', strtotime($row['month'] . '-01'));
                $clients[] = $row['new_clients'];
                $lawyers[] = $row['new_lawyers'];
                $cases[] = $row['new_cases'];
                $appointments[] = $row['new_appointments'];
            }
            echo "'" . implode("','", array_reverse($months)) . "'";
            ?>
        ],
        datasets: [
            {
                label: 'Clients',
                data: [<?php echo implode(',', array_reverse($clients)); ?>],
                borderColor: '#1a365d',
                backgroundColor: 'rgba(26, 54, 93, 0.1)',
                tension: 0.4
            },
            {
                label: 'Lawyers',
                data: [<?php echo implode(',', array_reverse($lawyers)); ?>],
                borderColor: '#2d6a4f',
                backgroundColor: 'rgba(45, 106, 79, 0.1)',
                tension: 0.4
            },
            {
                label: 'Cases',
                data: [<?php echo implode(',', array_reverse($cases)); ?>],
                borderColor: '#d4af37',
                backgroundColor: 'rgba(212, 175, 55, 0.1)',
                tension: 0.4
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'top',
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Case Distribution Chart
const ctx2 = document.getElementById('caseChart').getContext('2d');
const caseChart = new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: ['Active', 'Pending', 'Won', 'Lost', 'Closed'],
        datasets: [{
            data: [
                <?php 
                $case_stats = mysqli_query($conn, "
                    SELECT 
                        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'won' THEN 1 ELSE 0 END) as won,
                        SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost,
                        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed
                    FROM cases
                ");
                $stats = mysqli_fetch_assoc($case_stats);
                echo $stats['active'] . ',' . $stats['pending'] . ',' . $stats['won'] . ',' . $stats['lost'] . ',' . $stats['closed'];
                ?>
            ],
            backgroundColor: [
                '#2d6a4f',
                '#ffc107',
                '#28a745',
                '#dc3545',
                '#6c757d'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

function updateCaseChart() {
    const filter = document.getElementById('caseTypeFilter').value;
    // AJAX call to update chart data
    fetch(`ajax/get-case-stats.php?type=${filter}`)
        .then(response => response.json())
        .then(data => {
            caseChart.data.datasets[0].data = [data.active, data.pending, data.won, data.lost, data.closed];
            caseChart.update();
        });
}

function verifyLawyer(id) {
    if (confirm('Are you sure you want to verify this lawyer?')) {
        fetch(`ajax/verify-lawyer.php?id=${id}`, { method: 'POST' })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            });
    }
}

function rejectLawyer(id) {
    const reason = prompt('Please provide a reason for rejection:');
    if (reason) {
        fetch(`ajax/reject-lawyer.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, reason: reason })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message);
            }
        });
    }
}

function viewLawyerDetails(id) {
    window.location.href = `lawyer-details.php?id=${id}`;
}

// Live time update
function updateLiveTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('en-US', { 
        hour: '2-digit', 
        minute: '2-digit',
        hour12: true 
    });
    document.getElementById('live-time').textContent = timeString;
}
setInterval(updateLiveTime, 1000);
</script>

<?php require_once '../includes/admin-footer.php'; ?>