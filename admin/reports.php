<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    $_SESSION['error'] = 'Access denied. Admin privileges required.';
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

$page_title = 'System Reports';
$current_page = 'reports';
require_once '../includes/admin-header.php';

// Get date range
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d', strtotime('-30 days'));

// Get report type
$report_type = isset($_GET['type']) ? $_GET['type'] : 'overview';

// Get data based on report type
switch ($report_type) {
    case 'users':
        // User registration trends
        $users_sql = "SELECT 
            DATE(created_at) as date,
            COUNT(*) as total,
            SUM(CASE WHEN user_type = 'client' THEN 1 ELSE 0 END) as clients,
            SUM(CASE WHEN user_type = 'lawyer' THEN 1 ELSE 0 END) as lawyers
            FROM users 
            WHERE DATE(created_at) BETWEEN ? AND ?
            AND user_type != 'admin'
            GROUP BY DATE(created_at)
            ORDER BY date DESC";
        $stmt = mysqli_prepare($conn, $users_sql);
        mysqli_stmt_bind_param($stmt, 'ss', $date_from, $date_to);
        mysqli_stmt_execute($stmt);
        $users_data = mysqli_stmt_get_result($stmt);
        break;
        
    case 'cases':
        // Case statistics
        $cases_sql = "SELECT 
            DATE(filed_date) as date,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'won' THEN 1 ELSE 0 END) as won,
            SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
            FROM cases 
            WHERE DATE(filed_date) BETWEEN ? AND ?
            GROUP BY DATE(filed_date)
            ORDER BY date DESC";
        $stmt = mysqli_prepare($conn, $cases_sql);
        mysqli_stmt_bind_param($stmt, 'ss', $date_from, $date_to);
        mysqli_stmt_execute($stmt);
        $cases_data = mysqli_stmt_get_result($stmt);
        break;
        
    case 'appointments':
        // Appointment statistics
        $appointments_sql = "SELECT 
            DATE(appointment_date) as date,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
            SUM(duration_minutes) as total_minutes,
            SUM(l.hourly_rate * a.duration_minutes / 60) as revenue
            FROM appointments a
            JOIN lawyers l ON a.lawyer_id = l.id
            WHERE DATE(appointment_date) BETWEEN ? AND ?
            GROUP BY DATE(appointment_date)
            ORDER BY date DESC";
        $stmt = mysqli_prepare($conn, $appointments_sql);
        mysqli_stmt_bind_param($stmt, 'ss', $date_from, $date_to);
        mysqli_stmt_execute($stmt);
        $appointments_data = mysqli_stmt_get_result($stmt);
        break;
        
    case 'revenue':
        // Revenue analysis
        $revenue_sql = "SELECT 
            DATE(a.appointment_date) as date,
            COUNT(DISTINCT a.id) as appointments,
            SUM(l.hourly_rate * a.duration_minutes / 60) as revenue,
            AVG(l.hourly_rate) as avg_rate,
            COUNT(DISTINCT a.lawyer_id) as active_lawyers
            FROM appointments a
            JOIN lawyers l ON a.lawyer_id = l.id
            WHERE a.status = 'completed'
            AND DATE(a.appointment_date) BETWEEN ? AND ?
            GROUP BY DATE(a.appointment_date)
            ORDER BY date DESC";
        $stmt = mysqli_prepare($conn, $revenue_sql);
        mysqli_stmt_bind_param($stmt, 'ss', $date_from, $date_to);
        mysqli_stmt_execute($stmt);
        $revenue_data = mysqli_stmt_get_result($stmt);
        break;
        
    case 'lawyers':
        // Lawyer performance
        $lawyers_performance_sql = "SELECT 
            u.full_name,
            l.specialization,
            l.rating,
            l.review_count,
            COUNT(DISTINCT c.id) as cases_handled,
            SUM(CASE WHEN c.status = 'won' THEN 1 ELSE 0 END) as cases_won,
            COUNT(DISTINCT a.id) as appointments,
            SUM(l.hourly_rate * a.duration_minutes / 60) as revenue
            FROM lawyers l
            JOIN users u ON l.user_id = u.id
            LEFT JOIN cases c ON l.id = c.lawyer_id
            LEFT JOIN appointments a ON l.id = a.lawyer_id AND a.status = 'completed'
            WHERE l.is_verified = 1
            GROUP BY l.id
            ORDER BY l.rating DESC
            LIMIT 20";
        $lawyers_performance = mysqli_query($conn, $lawyers_performance_sql);
        break;
}

// Get summary statistics
$summary_sql = "SELECT 
    (SELECT COUNT(*) FROM users WHERE user_type != 'admin' AND DATE(created_at) BETWEEN ? AND ?) as new_users,
    (SELECT COUNT(*) FROM cases WHERE DATE(filed_date) BETWEEN ? AND ?) as new_cases,
    (SELECT COUNT(*) FROM appointments WHERE DATE(created_at) BETWEEN ? AND ?) as new_appointments,
    (SELECT COUNT(*) FROM appointments WHERE status = 'completed' AND DATE(appointment_date) BETWEEN ? AND ?) as completed_appointments,
    (SELECT SUM(l.hourly_rate * a.duration_minutes / 60) FROM appointments a JOIN lawyers l ON a.lawyer_id = l.id WHERE a.status = 'completed' AND DATE(a.appointment_date) BETWEEN ? AND ?) as total_revenue";
$stmt = mysqli_prepare($conn, $summary_sql);
mysqli_stmt_bind_param($stmt, 'ssssssssssss', $date_from, $date_to, $date_from, $date_to, $date_from, $date_to, $date_from, $date_to, $date_from, $date_to, $date_from, $date_to);
mysqli_stmt_execute($stmt);
$summary = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
?>

<div class="admin-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-chart-bar"></i> System Reports</h1>
            <p>Generate and view detailed analytics</p>
        </div>
        <div class="header-actions">
            <button class="btn btn-primary" onclick="exportReport()">
                <i class="fas fa-file-export"></i> Export Report
            </button>
            <button class="btn btn-outline" onclick="printReport()">
                <i class="fas fa-print"></i> Print
            </button>
        </div>
    </div>

    <!-- Report Filters -->
    <div class="filters-section">
        <form action="" method="GET" class="filters-form" id="reportForm">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="type">Report Type</label>
                    <select name="type" id="type" class="form-control" onchange="this.form.submit()">
                        <option value="overview" <?php echo $report_type == 'overview' ? 'selected' : ''; ?>>Overview</option>
                        <option value="users" <?php echo $report_type == 'users' ? 'selected' : ''; ?>>User Registration</option>
                        <option value="cases" <?php echo $report_type == 'cases' ? 'selected' : ''; ?>>Case Statistics</option>
                        <option value="appointments" <?php echo $report_type == 'appointments' ? 'selected' : ''; ?>>Appointments</option>
                        <option value="revenue" <?php echo $report_type == 'revenue' ? 'selected' : ''; ?>>Revenue Analysis</option>
                        <option value="lawyers" <?php echo $report_type == 'lawyers' ? 'selected' : ''; ?>>Lawyer Performance</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="date_from">From Date</label>
                    <input type="date" id="date_from" name="date_from" class="form-control" 
                           value="<?php echo $date_from; ?>" onchange="this.form.submit()">
                </div>
                
                <div class="filter-group">
                    <label for="date_to">To Date</label>
                    <input type="date" id="date_to" name="date_to" class="form-control" 
                           value="<?php echo $date_to; ?>" onchange="this.form.submit()">
                </div>
                
                <div class="filter-actions">
                    <a href="reports.php?type=<?php echo $report_type; ?>&date_from=<?php echo date('Y-m-d', strtotime('-30 days')); ?>&date_to=<?php echo date('Y-m-d'); ?>" 
                       class="btn btn-outline">Last 30 Days</a>
                    <a href="reports.php?type=<?php echo $report_type; ?>&date_from=<?php echo date('Y-m-01'); ?>&date_to=<?php echo date('Y-m-d'); ?>" 
                       class="btn btn-outline">This Month</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Report Content -->
    <div class="report-container" id="reportContent">
        <?php if ($report_type == 'overview'): ?>
            <!-- Overview Dashboard -->
            <div class="report-section">
                <h2>Overview Report</h2>
                <p class="report-period">Period: <?php echo date('M j, Y', strtotime($date_from)); ?> - <?php echo date('M j, Y', strtotime($date_to)); ?></p>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">New Users</span>
                            <span class="stat-number"><?php echo $summary['new_users'] ?? 0; ?></span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">New Cases</span>
                            <span class="stat-number"><?php echo $summary['new_cases'] ?? 0; ?></span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">Appointments</span>
                            <span class="stat-number"><?php echo $summary['new_appointments'] ?? 0; ?></span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">Completed</span>
                            <span class="stat-number"><?php echo $summary['completed_appointments'] ?? 0; ?></span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">Revenue</span>
                            <span class="stat-number">$<?php echo number_format($summary['total_revenue'] ?? 0, 2); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Access Charts -->
                <div class="charts-row">
                    <div class="chart-card">
                        <div class="card-header">
                            <h3><i class="fas fa-users"></i> User Registration Trend</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="userChart" style="height: 300px;"></canvas>
                        </div>
                    </div>
                    
                    <div class="chart-card">
                        <div class="card-header">
                            <h3><i class="fas fa-briefcase"></i> Cases by Status</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="caseStatusChart" style="height: 300px;"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
        <?php elseif ($report_type == 'users'): ?>
            <!-- User Registration Report -->
            <div class="report-section">
                <h2>User Registration Report</h2>
                <p class="report-period">Period: <?php echo date('M j, Y', strtotime($date_from)); ?> - <?php echo date('M j, Y', strtotime($date_to)); ?></p>
                
                <div class="chart-container">
                    <canvas id="userRegistrationChart" style="height: 400px;"></canvas>
                </div>
                
                <div class="table-container mt-4">
                    <h3>Daily Registration Breakdown</h3>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Clients</th>
                                <th>Lawyers</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_clients = 0;
                            $total_lawyers = 0;
                            mysqli_data_seek($users_data, 0);
                            while ($row = mysqli_fetch_assoc($users_data)): 
                                $total_clients += $row['clients'];
                                $total_lawyers += $row['lawyers'];
                            ?>
                                <tr>
                                    <td><?php echo date('M j, Y', strtotime($row['date'])); ?></td>
                                    <td><?php echo $row['clients']; ?></td>
                                    <td><?php echo $row['lawyers']; ?></td>
                                    <td><strong><?php echo $row['total']; ?></strong></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>Total</th>
                                <th><?php echo $total_clients; ?></th>
                                <th><?php echo $total_lawyers; ?></th>
                                <th><?php echo $total_clients + $total_lawyers; ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
        <?php elseif ($report_type == 'cases'): ?>
            <!-- Case Statistics Report -->
            <div class="report-section">
                <h2>Case Statistics Report</h2>
                <p class="report-period">Period: <?php echo date('M j, Y', strtotime($date_from)); ?> - <?php echo date('M j, Y', strtotime($date_to)); ?></p>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">Total Cases</span>
                            <span class="stat-number"><?php 
                                mysqli_data_seek($cases_data, 0);
                                $total = 0;
                                while ($row = mysqli_fetch_assoc($cases_data)) $total += $row['total'];
                                echo $total;
                            ?></span>
                        </div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-icon"><i class="fas fa-trophy"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">Won</span>
                            <span class="stat-number"><?php 
                                mysqli_data_seek($cases_data, 0);
                                $won = 0;
                                while ($row = mysqli_fetch_assoc($cases_data)) $won += $row['won'];
                                echo $won;
                            ?></span>
                        </div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-icon"><i class="fas fa-times"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">Lost</span>
                            <span class="stat-number"><?php 
                                mysqli_data_seek($cases_data, 0);
                                $lost = 0;
                                while ($row = mysqli_fetch_assoc($cases_data)) $lost += $row['lost'];
                                echo $lost;
                            ?></span>
                        </div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-icon"><i class="fas fa-clock"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">Pending</span>
                            <span class="stat-number"><?php 
                                mysqli_data_seek($cases_data, 0);
                                $pending = 0;
                                while ($row = mysqli_fetch_assoc($cases_data)) $pending += $row['pending'];
                                echo $pending;
                            ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="chart-container mt-4">
                    <canvas id="casesChart" style="height: 400px;"></canvas>
                </div>
            </div>
            
        <?php elseif ($report_type == 'revenue'): ?>
            <!-- Revenue Analysis Report -->
            <div class="report-section">
                <h2>Revenue Analysis Report</h2>
                <p class="report-period">Period: <?php echo date('M j, Y', strtotime($date_from)); ?> - <?php echo date('M j, Y', strtotime($date_to)); ?></p>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">Total Revenue</span>
                            <span class="stat-number">$<?php 
                                $total_revenue = 0;
                                mysqli_data_seek($revenue_data, 0);
                                while ($row = mysqli_fetch_assoc($revenue_data)) $total_revenue += $row['revenue'];
                                echo number_format($total_revenue, 2);
                            ?></span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">Appointments</span>
                            <span class="stat-number"><?php 
                                mysqli_data_seek($revenue_data, 0);
                                $total_appointments = 0;
                                while ($row = mysqli_fetch_assoc($revenue_data)) $total_appointments += $row['appointments'];
                                echo $total_appointments;
                            ?></span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">Avg. Rate</span>
                            <span class="stat-number">$<?php 
                                mysqli_data_seek($revenue_data, 0);
                                $avg_rate = 0;
                                $count = 0;
                                while ($row = mysqli_fetch_assoc($revenue_data)) {
                                    $avg_rate += $row['avg_rate'];
                                    $count++;
                                }
                                echo number_format($avg_rate / max($count, 1), 2);
                            ?></span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-user-tie"></i></div>
                        <div class="stat-content">
                            <span class="stat-label">Active Lawyers</span>
                            <span class="stat-number"><?php 
                                mysqli_data_seek($revenue_data, 0);
                                $lawyers = [];
                                while ($row = mysqli_fetch_assoc($revenue_data)) $lawyers[] = $row['active_lawyers'];
                                echo max($lawyers);
                            ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="chart-container mt-4">
                    <canvas id="revenueChart" style="height: 400px;"></canvas>
                </div>
            </div>
            
        <?php elseif ($report_type == 'lawyers'): ?>
            <!-- Lawyer Performance Report -->
            <div class="report-section">
                <h2>Lawyer Performance Report</h2>
                <p class="report-period">Top 20 Lawyers by Rating</p>
                
                <div class="table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Lawyer</th>
                                <th>Specialization</th>
                                <th>Rating</th>
                                <th>Reviews</th>
                                <th>Cases</th>
                                <th>Win Rate</th>
                                <th>Appointments</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($lawyer = mysqli_fetch_assoc($lawyers_performance)): 
                                $win_rate = $lawyer['cases_handled'] > 0 ? ($lawyer['cases_won'] / $lawyer['cases_handled'] * 100) : 0;
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($lawyer['full_name']); ?></td>
                                    <td><span class="badge badge-info"><?php echo ucfirst($lawyer['specialization']); ?></span></td>
                                    <td>
                                        <div class="rating-display">
                                            <span class="rating-value"><?php echo number_format($lawyer['rating'], 1); ?></span>
                                            <div class="stars">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= floor($lawyer['rating']) ? 'active' : ''; ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $lawyer['review_count']; ?></td>
                                    <td><?php echo $lawyer['cases_handled']; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $win_rate >= 70 ? 'success' : ($win_rate >= 50 ? 'warning' : 'danger'); ?>">
                                            <?php echo number_format($win_rate, 1); ?>%
                                        </span>
                                    </td>
                                    <td><?php echo $lawyer['appointments']; ?></td>
                                    <td>$<?php echo number_format($lawyer['revenue'] ?? 0, 2); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
<?php if ($report_type == 'overview'): ?>
    // User Registration Chart
    const userCtx = document.getElementById('userChart').getContext('2d');
    new Chart(userCtx, {
        type: 'line',
        data: {
            labels: [<?php 
                mysqli_data_seek($users_data, 0);
                $dates = [];
                while ($row = mysqli_fetch_assoc($users_data)) {
                    $dates[] = "'" . date('M j', strtotime($row['date'])) . "'";
                }
                echo implode(',', array_reverse($dates));
            ?>],
            datasets: [{
                label: 'Clients',
                data: [<?php 
                    mysqli_data_seek($users_data, 0);
                    $clients = [];
                    while ($row = mysqli_fetch_assoc($users_data)) $clients[] = $row['clients'];
                    echo implode(',', array_reverse($clients));
                ?>],
                borderColor: '#1a365d',
                backgroundColor: 'rgba(26, 54, 93, 0.1)',
                tension: 0.4
            }, {
                label: 'Lawyers',
                data: [<?php 
                    mysqli_data_seek($users_data, 0);
                    $lawyers = [];
                    while ($row = mysqli_fetch_assoc($users_data)) $lawyers[] = $row['lawyers'];
                    echo implode(',', array_reverse($lawyers));
                ?>],
                borderColor: '#2d6a4f',
                backgroundColor: 'rgba(45, 106, 79, 0.1)',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' }
            }
        }
    });

    // Case Status Chart
    const caseCtx = document.getElementById('caseStatusChart').getContext('2d');
    new Chart(caseCtx, {
        type: 'doughnut',
        data: {
            labels: ['Active', 'Pending', 'Won', 'Lost', 'Closed'],
            datasets: [{
                data: [
                    <?php 
                    $status_sql = "SELECT 
                        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'won' THEN 1 ELSE 0 END) as won,
                        SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost,
                        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed
                        FROM cases";
                    $status_result = mysqli_query($conn, $status_sql);
                    $status = mysqli_fetch_assoc($status_result);
                    echo $status['active'] . ',' . $status['pending'] . ',' . $status['won'] . ',' . $status['lost'] . ',' . $status['closed'];
                    ?>
                ],
                backgroundColor: ['#2d6a4f', '#ffc107', '#28a745', '#dc3545', '#6c757d']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
<?php elseif ($report_type == 'users'): ?>
    // User Registration Chart
    const userRegCtx = document.getElementById('userRegistrationChart').getContext('2d');
    new Chart(userRegCtx, {
        type: 'bar',
        data: {
            labels: [<?php 
                mysqli_data_seek($users_data, 0);
                $dates = [];
                while ($row = mysqli_fetch_assoc($users_data)) {
                    $dates[] = "'" . date('M j', strtotime($row['date'])) . "'";
                }
                echo implode(',', array_reverse($dates));
            ?>],
            datasets: [{
                label: 'Clients',
                data: [<?php 
                    mysqli_data_seek($users_data, 0);
                    $clients = [];
                    while ($row = mysqli_fetch_assoc($users_data)) $clients[] = $row['clients'];
                    echo implode(',', array_reverse($clients));
                ?>],
                backgroundColor: '#1a365d'
            }, {
                label: 'Lawyers',
                data: [<?php 
                    mysqli_data_seek($users_data, 0);
                    $lawyers = [];
                    while ($row = mysqli_fetch_assoc($users_data)) $lawyers[] = $row['lawyers'];
                    echo implode(',', array_reverse($lawyers));
                ?>],
                backgroundColor: '#2d6a4f'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
<?php elseif ($report_type == 'cases'): ?>
    // Cases Chart
    const casesCtx = document.getElementById('casesChart').getContext('2d');
    new Chart(casesCtx, {
        type: 'line',
        data: {
            labels: [<?php 
                mysqli_data_seek($cases_data, 0);
                $dates = [];
                while ($row = mysqli_fetch_assoc($cases_data)) {
                    $dates[] = "'" . date('M j', strtotime($row['date'])) . "'";
                }
                echo implode(',', array_reverse($dates));
            ?>],
            datasets: [{
                label: 'Total Cases',
                data: [<?php 
                    mysqli_data_seek($cases_data, 0);
                    $totals = [];
                    while ($row = mysqli_fetch_assoc($cases_data)) $totals[] = $row['total'];
                    echo implode(',', array_reverse($totals));
                ?>],
                borderColor: '#1a365d',
                backgroundColor: 'rgba(26, 54, 93, 0.1)',
                tension: 0.4
            }, {
                label: 'Won',
                data: [<?php 
                    mysqli_data_seek($cases_data, 0);
                    $won = [];
                    while ($row = mysqli_fetch_assoc($cases_data)) $won[] = $row['won'];
                    echo implode(',', array_reverse($won));
                ?>],
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.4
            }, {
                label: 'Lost',
                data: [<?php 
                    mysqli_data_seek($cases_data, 0);
                    $lost = [];
                    while ($row = mysqli_fetch_assoc($cases_data)) $lost[] = $row['lost'];
                    echo implode(',', array_reverse($lost));
                ?>],
                borderColor: '#dc3545',
                backgroundColor: 'rgba(220, 53, 69, 0.1)',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
<?php elseif ($report_type == 'revenue'): ?>
    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: [<?php 
                mysqli_data_seek($revenue_data, 0);
                $dates = [];
                while ($row = mysqli_fetch_assoc($revenue_data)) {
                    $dates[] = "'" . date('M j', strtotime($row['date'])) . "'";
                }
                echo implode(',', array_reverse($dates));
            ?>],
            datasets: [{
                label: 'Revenue',
                data: [<?php 
                    mysqli_data_seek($revenue_data, 0);
                    $revenues = [];
                    while ($row = mysqli_fetch_assoc($revenue_data)) $revenues[] = $row['revenue'];
                    echo implode(',', array_reverse($revenues));
                ?>],
                borderColor: '#d4af37',
                backgroundColor: 'rgba(212, 175, 55, 0.1)',
                tension: 0.4,
                yAxisID: 'y'
            }, {
                label: 'Appointments',
                data: [<?php 
                    mysqli_data_seek($revenue_data, 0);
                    $appointments = [];
                    while ($row = mysqli_fetch_assoc($revenue_data)) $appointments[] = $row['appointments'];
                    echo implode(',', array_reverse($appointments));
                ?>],
                borderColor: '#1a365d',
                backgroundColor: 'rgba(26, 54, 93, 0.1)',
                tension: 0.4,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    position: 'left',
                    title: { display: true, text: 'Revenue ($)' }
                },
                y1: {
                    beginAtZero: true,
                    position: 'right',
                    title: { display: true, text: 'Appointments' },
                    grid: { drawOnChartArea: false }
                }
            }
        }
    });
<?php endif; ?>

function exportReport() {
    const type = document.getElementById('type').value;
    const date_from = document.getElementById('date_from').value;
    const date_to = document.getElementById('date_to').value;
    window.location.href = `export-report.php?type=${type}&date_from=${date_from}&date_to=${date_to}`;
}

function printReport() {
    const printContent = document.getElementById('reportContent').innerHTML;
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
            <head>
                <title>The Advocate's Hub - Report</title>
                <link rel="stylesheet" href="../assets/css/style.css">
                <style>
                    body { padding: 40px; font-family: Arial, sans-serif; }
                    .no-print { display: none; }
                    @media print {
                        .no-print { display: none; }
                        body { padding: 20px; }
                    }
                </style>
            </head>
            <body>
                <div class="print-header">
                    <h1>The Advocate's Hub - System Report</h1>
                    <p>Generated: <?php echo date('F j, Y g:i A'); ?></p>
                </div>
                ${printContent}
            </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
}
</script>

<?php require_once '../includes/admin-footer.php'; ?>