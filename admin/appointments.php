<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    $_SESSION['error'] = 'Access denied. Admin privileges required.';
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

$page_title = 'Manage Appointments';
$current_page = 'appointments';
require_once '../includes/admin-header.php';

// Handle appointment actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_status':
                $appointment_id = (int)$_POST['appointment_id'];
                $status = sanitize($_POST['status']);
                
                $sql = "UPDATE appointments SET status = ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'si', $status, $appointment_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = "Appointment status updated successfully";
                } else {
                    $_SESSION['error'] = "Failed to update appointment status";
                }
                break;
                
            case 'delete_appointment':
                $appointment_id = (int)$_POST['appointment_id'];
                
                $sql = "DELETE FROM appointments WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'i', $appointment_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = "Appointment deleted successfully";
                } else {
                    $_SESSION['error'] = "Failed to delete appointment";
                }
                break;
        }
        
        header('Location: appointments.php');
        exit();
    }
}

// Pagination and filters
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$date_from = isset($_GET['date_from']) ? sanitize($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitize($_GET['date_to']) : '';

// Build query
$where_clauses = ["1=1"];
$params = [];
$types = "";

if (!empty($status_filter)) {
    $where_clauses[] = "a.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($date_from)) {
    $where_clauses[] = "DATE(a.appointment_date) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if (!empty($date_to)) {
    $where_clauses[] = "DATE(a.appointment_date) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$where_sql = implode(" AND ", $where_clauses);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM appointments a WHERE $where_sql";
$stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$count_result = mysqli_stmt_get_result($stmt);
$total_appointments = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_appointments / $limit);

// Get appointments
$sql = "SELECT a.*, 
        c.full_name as client_name, c.email as client_email, c.phone as client_phone,
        l.full_name as lawyer_name, l.email as lawyer_email, l.phone as lawyer_phone,
        l2.specialization
        FROM appointments a 
        JOIN users c ON a.client_id = c.id 
        JOIN users l ON a.lawyer_id = l.id 
        JOIN lawyers l2 ON a.lawyer_id = l2.id
        WHERE $where_sql
        ORDER BY a.appointment_date DESC
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$appointments = mysqli_stmt_get_result($stmt);
?>

<div class="admin-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-calendar-check"></i> Manage Appointments</h1>
            <p>View and manage all client appointments</p>
        </div>
        <div class="header-actions">
            <button class="btn btn-outline" onclick="exportAppointments()">
                <i class="fas fa-download"></i> Export
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid small">
        <?php
        $today = date('Y-m-d');
        $stats_sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
            SUM(CASE WHEN DATE(appointment_date) = '$today' THEN 1 ELSE 0 END) as today
            FROM appointments";
        $stats_result = mysqli_query($conn, $stats_sql);
        $stats = mysqli_fetch_assoc($stats_result);
        ?>
        
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-calendar"></i></div>
            <div class="stat-content">
                <span class="stat-label">Today</span>
                <span class="stat-number"><?php echo $stats['today']; ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
            <div class="stat-content">
                <span class="stat-label">Total</span>
                <span class="stat-number"><?php echo $stats['total']; ?></span>
            </div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon"><i class="fas fa-clock"></i></div>
            <div class="stat-content">
                <span class="stat-label">Pending</span>
                <span class="stat-number"><?php echo $stats['pending']; ?></span>
            </div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-content">
                <span class="stat-label">Confirmed</span>
                <span class="stat-number"><?php echo $stats['confirmed']; ?></span>
            </div>
        </div>
        <div class="stat-card info">
            <div class="stat-icon"><i class="fas fa-check-double"></i></div>
            <div class="stat-content">
                <span class="stat-label">Completed</span>
                <span class="stat-number"><?php echo $stats['completed']; ?></span>
            </div>
        </div>
        <div class="stat-card danger">
            <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
            <div class="stat-content">
                <span class="stat-label">Cancelled</span>
                <span class="stat-number"><?php echo $stats['cancelled']; ?></span>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-section">
        <form action="" method="GET" class="filters-form">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="status">Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="date_from">From Date</label>
                    <input type="date" id="date_from" name="date_from" class="form-control" 
                           value="<?php echo $date_from; ?>">
                </div>
                
                <div class="filter-group">
                    <label for="date_to">To Date</label>
                    <input type="date" id="date_to" name="date_to" class="form-control" 
                           value="<?php echo $date_to; ?>">
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Apply</button>
                    <a href="appointments.php" class="btn btn-outline">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Appointments Table -->
    <div class="table-container">
        <div class="table-header">
            <div class="table-stats">
                Showing <strong><?php echo mysqli_num_rows($appointments); ?></strong> of <strong><?php echo $total_appointments; ?></strong> appointments
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date & Time</th>
                        <th>Client</th>
                        <th>Lawyer</th>
                        <th>Duration</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($appointments) > 0): ?>
                        <?php while ($apt = mysqli_fetch_assoc($appointments)): ?>
                            <tr>
                                <td>#<?php echo $apt['id']; ?></td>
                                <td>
                                    <div class="datetime">
                                        <strong><?php echo date('M j, Y', strtotime($apt['appointment_date'])); ?></strong>
                                        <small><?php echo date('g:i A', strtotime($apt['appointment_date'])); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info-sm">
                                        <span class="name"><?php echo htmlspecialchars($apt['client_name']); ?></span>
                                        <small><?php echo htmlspecialchars($apt['client_email']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info-sm">
                                        <span class="name"><?php echo htmlspecialchars($apt['lawyer_name']); ?></span>
                                        <small><?php echo ucfirst($apt['specialization']); ?></small>
                                    </div>
                                </td>
                                <td><?php echo $apt['duration_minutes']; ?> min</td>
                                <td>
                                    <span class="purpose" title="<?php echo htmlspecialchars($apt['purpose']); ?>">
                                        <?php echo htmlspecialchars(substr($apt['purpose'], 0, 30)) . '...'; ?>
                                    </span>
                                </td>
                                <td>
                                    <select class="status-select form-control form-control-sm" 
                                            onchange="updateAppointmentStatus(<?php echo $apt['id']; ?>, this.value)">
                                        <option value="pending" <?php echo $apt['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo $apt['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="completed" <?php echo $apt['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="cancelled" <?php echo $apt['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="viewAppointmentDetails(<?php echo $apt['id']; ?>)" class="btn btn-sm btn-info" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button onclick="deleteAppointment(<?php echo $apt['id']; ?>)" class="btn btn-sm btn-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="fas fa-calendar-times fa-4x"></i>
                                    <h3>No Appointments Found</h3>
                                    <p>Try adjusting your filters.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="page-link active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="page-link">
                            <?php echo $i; ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="page-link">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Appointment Details Modal -->
<div id="appointmentDetailsModal" class="modal">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h2><i class="fas fa-calendar-check"></i> Appointment Details</h2>
            <button type="button" class="close-modal" onclick="closeModal('appointmentDetailsModal')">&times;</button>
        </div>
        <div class="modal-body" id="appointmentDetailsContent">
            <!-- Loaded via AJAX -->
        </div>
    </div>
</div>

<script>
function updateAppointmentStatus(id, status) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="appointment_id" value="${id}">
        <input type="hidden" name="status" value="${status}">
    `;
    document.body.appendChild(form);
    form.submit();
}

function deleteAppointment(id) {
    Swal.fire({
        title: 'Delete Appointment?',
        text: "This action cannot be undone!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_appointment">
                <input type="hidden" name="appointment_id" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function viewAppointmentDetails(id) {
    openModal('appointmentDetailsModal');
    
    fetch(`ajax/get-appointment-details.php?id=${id}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('appointmentDetailsContent').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('appointmentDetailsContent').innerHTML = `
                <div class="alert alert-error">
                    Failed to load appointment details. Please try again.
                </div>
            `;
        });
}

function exportAppointments() {
    window.location.href = `export-appointments.php?${new URLSearchParams(window.location.search)}`;
}
</script>

<?php require_once '../includes/admin-footer.php'; ?>