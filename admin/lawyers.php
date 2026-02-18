<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    $_SESSION['error'] = 'Access denied. Admin privileges required.';
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

$page_title = 'Manage Lawyers';
$current_page = 'lawyers';
require_once '../includes/admin-header.php';

// Handle lawyer actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'verify_lawyer':
                $lawyer_id = (int)$_POST['lawyer_id'];
                
                $sql = "UPDATE lawyers SET is_verified = 1, verified_at = NOW() WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'i', $lawyer_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    // Send notification to lawyer
                    $user_sql = "SELECT u.email, u.full_name FROM lawyers l JOIN users u ON l.user_id = u.id WHERE l.id = ?";
                    $stmt = mysqli_prepare($conn, $user_sql);
                    mysqli_stmt_bind_param($stmt, 'i', $lawyer_id);
                    mysqli_stmt_execute($stmt);
                    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                    
                    sendLawyerVerificationEmail($user['email'], $user['full_name']);
                    
                    $_SESSION['success'] = "Lawyer verified successfully";
                } else {
                    $_SESSION['error'] = "Failed to verify lawyer";
                }
                break;
                
            case 'reject_lawyer':
                $lawyer_id = (int)$_POST['lawyer_id'];
                $reason = sanitize($_POST['reason']);
                
                // Get user info
                $user_sql = "SELECT u.email, u.full_name FROM lawyers l JOIN users u ON l.user_id = u.id WHERE l.id = ?";
                $stmt = mysqli_prepare($conn, $user_sql);
                mysqli_stmt_bind_param($stmt, 'i', $lawyer_id);
                mysqli_stmt_execute($stmt);
                $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                
                // Send rejection email
                sendLawyerRejectionEmail($user['email'], $user['full_name'], $reason);
                
                // Soft delete or mark as rejected
                $sql = "UPDATE lawyers SET is_verified = 0 WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'i', $lawyer_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = "Lawyer rejected successfully";
                } else {
                    $_SESSION['error'] = "Failed to reject lawyer";
                }
                break;
                
            case 'delete_lawyer':
                $lawyer_id = (int)$_POST['lawyer_id'];
                
                // Check if lawyer has cases
                $check_sql = "SELECT COUNT(*) as count FROM cases WHERE lawyer_id = ?";
                $stmt = mysqli_prepare($conn, $check_sql);
                mysqli_stmt_bind_param($stmt, 'i', $lawyer_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $count = mysqli_fetch_assoc($result)['count'];
                
                if ($count > 0) {
                    // Get user_id first
                    $user_sql = "SELECT user_id FROM lawyers WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $user_sql);
                    mysqli_stmt_bind_param($stmt, 'i', $lawyer_id);
                    mysqli_stmt_execute($stmt);
                    $lawyer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                    
                    // Soft delete - deactivate user
                    $sql = "UPDATE users SET is_active = 0 WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'i', $lawyer['user_id']);
                    $message = "Lawyer deactivated successfully";
                } else {
                    // Hard delete
                    $sql = "DELETE FROM lawyers WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'i', $lawyer_id);
                    $message = "Lawyer deleted successfully";
                }
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = $message;
                } else {
                    $_SESSION['error'] = "Failed to delete lawyer";
                }
                break;
        }
        
        header('Location: lawyers.php');
        exit();
    }
}

// Pagination and filters
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$specialization_filter = isset($_GET['specialization']) ? sanitize($_GET['specialization']) : '';
$practice_type_filter = isset($_GET['practice_type']) ? sanitize($_GET['practice_type']) : '';
$verification_filter = isset($_GET['verification']) ? sanitize($_GET['verification']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query
$where_clauses = ["1=1"];
$params = [];
$types = "";

if (!empty($specialization_filter)) {
    $where_clauses[] = "l.specialization = ?";
    $params[] = $specialization_filter;
    $types .= "s";
}

if (!empty($practice_type_filter)) {
    $where_clauses[] = "l.practice_type = ?";
    $params[] = $practice_type_filter;
    $types .= "s";
}

if ($verification_filter !== '') {
    if ($verification_filter == 'verified') {
        $where_clauses[] = "l.is_verified = 1";
    } elseif ($verification_filter == 'pending') {
        $where_clauses[] = "l.is_verified = 0";
    }
}

if (!empty($search)) {
    $where_clauses[] = "(u.full_name LIKE ? OR u.email LIKE ? OR l.license_number LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

$where_sql = implode(" AND ", $where_clauses);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM lawyers l JOIN users u ON l.user_id = u.id WHERE $where_sql";
$stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$count_result = mysqli_stmt_get_result($stmt);
$total_lawyers = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_lawyers / $limit);

// Get lawyers
$sql = "SELECT l.*, u.full_name, u.email, u.phone, u.is_active,
        COUNT(DISTINCT c.id) as total_cases,
        COUNT(DISTINCT a.id) as total_appointments,
        COUNT(DISTINCT r.id) as total_reviews
        FROM lawyers l 
        JOIN users u ON l.user_id = u.id 
        LEFT JOIN cases c ON l.id = c.lawyer_id
        LEFT JOIN appointments a ON l.id = a.lawyer_id
        LEFT JOIN reviews r ON l.id = r.lawyer_id
        WHERE $where_sql
        GROUP BY l.id
        ORDER BY l.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$lawyers = mysqli_stmt_get_result($stmt);
?>

<div class="admin-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-user-tie"></i> Manage Lawyers</h1>
            <p>View and manage all lawyer profiles</p>
        </div>
        <div class="header-actions">
            <a href="add-lawyer.php" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Add Lawyer
            </a>
            <button class="btn btn-outline" onclick="exportLawyers()">
                <i class="fas fa-download"></i> Export
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid small">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-user-tie"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Total Lawyers</span>
                <span class="stat-number"><?php echo $total_lawyers; ?></span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Verified</span>
                <span class="stat-number"><?php echo $verified_lawyers ?? 0; ?></span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Pending</span>
                <span class="stat-number"><?php echo $pending_lawyers ?? 0; ?></span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-star"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Avg Rating</span>
                <span class="stat-number">4.7</span>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-section">
        <form action="" method="GET" class="filters-form">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="specialization">Specialization</label>
                    <select name="specialization" id="specialization" class="form-control">
                        <option value="">All Specializations</option>
                        <option value="company" <?php echo $specialization_filter == 'company' ? 'selected' : ''; ?>>Company Law</option>
                        <option value="criminal" <?php echo $specialization_filter == 'criminal' ? 'selected' : ''; ?>>Criminal Law</option>
                        <option value="family" <?php echo $specialization_filter == 'family' ? 'selected' : ''; ?>>Family Law</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="practice_type">Practice Type</label>
                    <select name="practice_type" id="practice_type" class="form-control">
                        <option value="">All Types</option>
                        <option value="private" <?php echo $practice_type_filter == 'private' ? 'selected' : ''; ?>>Private Practice</option>
                        <option value="public" <?php echo $practice_type_filter == 'public' ? 'selected' : ''; ?>>Public Sector</option>
                        <option value="government" <?php echo $practice_type_filter == 'government' ? 'selected' : ''; ?>>Government Assigned</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="verification">Verification</label>
                    <select name="verification" id="verification" class="form-control">
                        <option value="">All</option>
                        <option value="verified" <?php echo $verification_filter == 'verified' ? 'selected' : ''; ?>>Verified</option>
                        <option value="pending" <?php echo $verification_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    </select>
                </div>
                
                <div class="filter-group search-group">
                    <label for="search">Search</label>
                    <div class="search-input">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" id="search" class="form-control" 
                               placeholder="Search by name, email, license..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Apply</button>
                    <a href="lawyers.php" class="btn btn-outline">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Lawyers Table -->
    <div class="table-container">
        <div class="table-header">
            <div class="table-stats">
                Showing <strong><?php echo mysqli_num_rows($lawyers); ?></strong> of <strong><?php echo $total_lawyers; ?></strong> lawyers
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th width="60">ID</th>
                        <th>Lawyer</th>
                        <th>Specialization</th>
                        <th>License</th>
                        <th>Stats</th>
                        <th>Rating</th>
                        <th>Verification</th>
                        <th>Status</th>
                        <th width="200">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($lawyers) > 0): ?>
                        <?php while ($lawyer = mysqli_fetch_assoc($lawyers)): ?>
                            <tr>
                                <td>#<?php echo $lawyer['id']; ?></td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar">
                                            <img src="<?php echo getAvatarUrl($lawyer['user_id']); ?>" alt="Avatar">
                                        </div>
                                        <div class="user-details">
                                            <span class="user-name"><?php echo htmlspecialchars($lawyer['full_name']); ?></span>
                                            <small><?php echo htmlspecialchars($lawyer['email']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?php echo ucfirst($lawyer['specialization']); ?></span>
                                    <small class="d-block text-muted"><?php echo ucfirst($lawyer['practice_type']); ?></small>
                                </td>
                                <td>
                                    <span class="license-number"><?php echo $lawyer['license_number'] ?? 'N/A'; ?></span>
                                    <small class="d-block text-muted"><?php echo $lawyer['experience_years']; ?> years exp.</small>
                                </td>
                                <td>
                                    <div class="stats-badges">
                                        <span title="Cases"><i class="fas fa-briefcase"></i> <?php echo $lawyer['total_cases']; ?></span>
                                        <span title="Appointments"><i class="fas fa-calendar"></i> <?php echo $lawyer['total_appointments']; ?></span>
                                        <span title="Reviews"><i class="fas fa-star"></i> <?php echo $lawyer['total_reviews']; ?></span>
                                    </div>
                                </td>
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
                                <td>
                                    <?php if ($lawyer['is_verified']): ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check-circle"></i> Verified
                                        </span>
                                        <small><?php echo date('M j, Y', strtotime($lawyer['verified_at'])); ?></small>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $lawyer['is_active'] ? 'success' : 'danger'; ?>">
                                        <?php echo $lawyer['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if (!$lawyer['is_verified']): ?>
                                            <button onclick="verifyLawyer(<?php echo $lawyer['id']; ?>)" class="btn btn-sm btn-success" title="Verify">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button onclick="rejectLawyer(<?php echo $lawyer['id']; ?>)" class="btn btn-sm btn-warning" title="Reject">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        <?php endif; ?>
                                        <a href="lawyer-details.php?id=<?php echo $lawyer['id']; ?>" class="btn btn-sm btn-info" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit-lawyer.php?id=<?php echo $lawyer['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="deleteLawyer(<?php echo $lawyer['id']; ?>)" class="btn btn-sm btn-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="fas fa-user-tie fa-4x"></i>
                                    <h3>No Lawyers Found</h3>
                                    <p>Try adjusting your filters or add a new lawyer.</p>
                                    <a href="add-lawyer.php" class="btn btn-primary">
                                        <i class="fas fa-plus-circle"></i> Add Lawyer
                                    </a>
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

<!-- Reject Lawyer Modal -->
<div id="rejectModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-times-circle"></i> Reject Lawyer Application</h2>
            <button type="button" class="close-modal" onclick="closeModal('rejectModal')">&times;</button>
        </div>
        <form action="" method="POST" class="modal-form">
            <input type="hidden" name="action" value="reject_lawyer">
            <input type="hidden" name="lawyer_id" id="reject_lawyer_id">
            
            <div class="form-group">
                <label for="reject_reason">Reason for Rejection *</label>
                <textarea id="reject_reason" name="reason" class="form-control" rows="4" 
                          placeholder="Please provide a detailed reason for rejecting this lawyer's application..." required></textarea>
                <small class="form-text text-muted">This reason will be sent to the lawyer via email.</small>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('rejectModal')">Cancel</button>
                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-times"></i> Reject Application
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function verifyLawyer(id) {
    if (confirm('Are you sure you want to verify this lawyer? They will be able to accept appointments and cases immediately.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="verify_lawyer">
            <input type="hidden" name="lawyer_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function rejectLawyer(id) {
    document.getElementById('reject_lawyer_id').value = id;
    openModal('rejectModal');
}

function deleteLawyer(id) {
    if (confirm('Are you sure you want to delete this lawyer? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_lawyer">
            <input type="hidden" name="lawyer_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function exportLawyers() {
    window.location.href = `export-lawyers.php?${new URLSearchParams(window.location.search)}`;
}
</script>

<?php require_once '../includes/admin-footer.php'; ?>