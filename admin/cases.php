<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Restrict access to admins only
if (!isAdmin()) {
    $_SESSION['error'] = 'Access denied. Admin privileges required.';
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

$page_title = 'Manage Cases';
$current_page = 'cases';
require_once '../includes/admin-header.php';

// Handle case actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete_case':
                $case_id = (int)$_POST['case_id'];
                
                $sql = "DELETE FROM cases WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'i', $case_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = "Case deleted successfully";
                } else {
                    $_SESSION['error'] = "Failed to delete case";
                }
                break;
                
            case 'update_status':
                $case_id = (int)$_POST['case_id'];
                $status = sanitize($_POST['status']);
                
                $sql = "UPDATE cases SET status = ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'si', $status, $case_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = "Case status updated successfully";
                } else {
                    $_SESSION['error'] = "Failed to update case status";
                }
                break;
                
            case 'add_case':
                $case_number = 'CASE-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                $client_id = (int)$_POST['client_id'];
                $lawyer_id = (int)$_POST['lawyer_id'];
                $title = sanitize($_POST['title']);
                $description = sanitize($_POST['description']);
                $case_type = sanitize($_POST['case_type']);
                $filed_date = sanitize($_POST['filed_date']);
                
                $sql = "INSERT INTO cases (case_number, client_id, lawyer_id, title, description, case_type, filed_date, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'siissss', $case_number, $client_id, $lawyer_id, $title, $description, $case_type, $filed_date);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = "Case added successfully";
                } else {
                    $_SESSION['error'] = "Failed to add case";
                }
                break;
        }
        
        header('Location: cases.php');
        exit();
    }
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filters
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$case_type_filter = isset($_GET['case_type']) ? sanitize($_GET['case_type']) : '';
$lawyer_filter = isset($_GET['lawyer_id']) ? (int)$_GET['lawyer_id'] : 0;
$client_filter = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 0;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query
$where_clauses = ["1=1"];
$params = [];
$types = "";

if (!empty($status_filter)) {
    $where_clauses[] = "c.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($case_type_filter)) {
    $where_clauses[] = "c.case_type = ?";
    $params[] = $case_type_filter;
    $types .= "s";
}

if ($lawyer_filter > 0) {
    $where_clauses[] = "c.lawyer_id = ?";
    $params[] = $lawyer_filter;
    $types .= "i";
}

if ($client_filter > 0) {
    $where_clauses[] = "c.client_id = ?";
    $params[] = $client_filter;
    $types .= "i";
}

if (!empty($search)) {
    $where_clauses[] = "(c.case_number LIKE ? OR c.title LIKE ? OR u1.full_name LIKE ? OR u2.full_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ssss";
}

$where_sql = implode(" AND ", $where_clauses);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM cases c 
              LEFT JOIN users u1 ON c.client_id = u1.id 
              LEFT JOIN users u2 ON c.lawyer_id = u2.id 
              WHERE $where_sql";
$stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$count_result = mysqli_stmt_get_result($stmt);
$total_cases = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_cases / $limit);

// Get cases
$sql = "SELECT c.*, 
        u1.full_name as client_name, u1.email as client_email,
        u2.full_name as lawyer_name, l.specialization
        FROM cases c 
        LEFT JOIN users u1 ON c.client_id = u1.id 
        LEFT JOIN users u2 ON c.lawyer_id = u2.id 
        LEFT JOIN lawyers l ON c.lawyer_id = l.id
        WHERE $where_sql
        ORDER BY c.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$cases = mysqli_stmt_get_result($stmt);

// Get lawyers for filter
$lawyers_sql = "SELECT l.id, u.full_name FROM lawyers l JOIN users u ON l.user_id = u.id WHERE l.is_verified = 1 ORDER BY u.full_name";
$lawyers_result = mysqli_query($conn, $lawyers_sql);

// Get clients for filter
$clients_sql = "SELECT id, full_name FROM users WHERE user_type = 'client' AND is_active = 1 ORDER BY full_name";
$clients_result = mysqli_query($conn, $clients_sql);
?>

<div class="admin-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-briefcase"></i> Manage Cases</h1>
            <p>View and manage all legal cases</p>
        </div>
        <div class="header-actions">
            <button class="btn btn-primary" onclick="openAddCaseModal()">
                <i class="fas fa-plus-circle"></i> Add New Case
            </button>
            <button class="btn btn-outline" onclick="exportCases()">
                <i class="fas fa-download"></i> Export
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid small">
        <?php
        $stats_sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN status = 'won' THEN 1 ELSE 0 END) as won,
            SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost,
            SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed
            FROM cases";
        $stats_result = mysqli_query($conn, $stats_sql);
        $stats = mysqli_fetch_assoc($stats_result);
        ?>
        
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
            <div class="stat-content">
                <span class="stat-label">Total Cases</span>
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
            <div class="stat-icon"><i class="fas fa-play"></i></div>
            <div class="stat-content">
                <span class="stat-label">Active</span>
                <span class="stat-number"><?php echo $stats['active']; ?></span>
            </div>
        </div>
        <div class="stat-card info">
            <div class="stat-icon"><i class="fas fa-trophy"></i></div>
            <div class="stat-content">
                <span class="stat-label">Won</span>
                <span class="stat-number"><?php echo $stats['won']; ?></span>
            </div>
        </div>
        <div class="stat-card danger">
            <div class="stat-icon"><i class="fas fa-times"></i></div>
            <div class="stat-content">
                <span class="stat-label">Lost</span>
                <span class="stat-number"><?php echo $stats['lost']; ?></span>
            </div>
        </div>
        <div class="stat-card secondary">
            <div class="stat-icon"><i class="fas fa-check"></i></div>
            <div class="stat-content">
                <span class="stat-label">Closed</span>
                <span class="stat-number"><?php echo $stats['closed']; ?></span>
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
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="won" <?php echo $status_filter == 'won' ? 'selected' : ''; ?>>Won</option>
                        <option value="lost" <?php echo $status_filter == 'lost' ? 'selected' : ''; ?>>Lost</option>
                        <option value="closed" <?php echo $status_filter == 'closed' ? 'selected' : ''; ?>>Closed</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="case_type">Case Type</label>
                    <select name="case_type" id="case_type" class="form-control">
                        <option value="">All Types</option>
                        <option value="company" <?php echo $case_type_filter == 'company' ? 'selected' : ''; ?>>Company Law</option>
                        <option value="criminal" <?php echo $case_type_filter == 'criminal' ? 'selected' : ''; ?>>Criminal Law</option>
                        <option value="family" <?php echo $case_type_filter == 'family' ? 'selected' : ''; ?>>Family Law</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="lawyer_id">Lawyer</label>
                    <select name="lawyer_id" id="lawyer_id" class="form-control">
                        <option value="">All Lawyers</option>
                        <?php while ($lawyer = mysqli_fetch_assoc($lawyers_result)): ?>
                            <option value="<?php echo $lawyer['id']; ?>" <?php echo $lawyer_filter == $lawyer['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($lawyer['full_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="client_id">Client</label>
                    <select name="client_id" id="client_id" class="form-control">
                        <option value="">All Clients</option>
                        <?php while ($client = mysqli_fetch_assoc($clients_result)): ?>
                            <option value="<?php echo $client['id']; ?>" <?php echo $client_filter == $client['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($client['full_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="filter-group search-group">
                    <label for="search">Search</label>
                    <div class="search-input">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" id="search" class="form-control" 
                               placeholder="Case #, title, client, lawyer..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Apply</button>
                    <a href="cases.php" class="btn btn-outline">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Cases Table -->
    <div class="table-container">
        <div class="table-header">
            <div class="table-stats">
                Showing <strong><?php echo mysqli_num_rows($cases); ?></strong> of <strong><?php echo $total_cases; ?></strong> cases
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Case #</th>
                        <th>Title</th>
                        <th>Client</th>
                        <th>Lawyer</th>
                        <th>Type</th>
                        <th>Filed Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($cases) > 0): ?>
                        <?php while ($case = mysqli_fetch_assoc($cases)): ?>
                            <tr>
                                <td>
                                    <span class="case-number"><?php echo $case['case_number']; ?></span>
                                </td>
                                <td>
                                    <div class="case-title">
                                        <strong><?php echo htmlspecialchars($case['title']); ?></strong>
                                        <small><?php echo htmlspecialchars(substr($case['description'], 0, 50)) . '...'; ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info-sm">
                                        <span class="name"><?php echo htmlspecialchars($case['client_name']); ?></span>
                                        <small><?php echo htmlspecialchars($case['client_email']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info-sm">
                                        <span class="name"><?php echo htmlspecialchars($case['lawyer_name']); ?></span>
                                        <small><?php echo ucfirst($case['specialization']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?php echo ucfirst($case['case_type']); ?></span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($case['filed_date'])); ?></td>
                                <td>
                                    <select class="status-select form-control form-control-sm" 
                                            onchange="updateCaseStatus(<?php echo $case['id']; ?>, this.value)">
                                        <option value="pending" <?php echo $case['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="active" <?php echo $case['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="won" <?php echo $case['status'] == 'won' ? 'selected' : ''; ?>>Won</option>
                                        <option value="lost" <?php echo $case['status'] == 'lost' ? 'selected' : ''; ?>>Lost</option>
                                        <option value="closed" <?php echo $case['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                                    </select>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="case-details.php?id=<?php echo $case['id']; ?>" class="btn btn-sm btn-info" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit-case.php?id=<?php echo $case['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="deleteCase(<?php echo $case['id']; ?>)" class="btn btn-sm btn-danger" title="Delete">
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
                                    <i class="fas fa-briefcase fa-4x"></i>
                                    <h3>No Cases Found</h3>
                                    <p>Try adjusting your filters or add a new case.</p>
                                    <button onclick="openAddCaseModal()" class="btn btn-primary">
                                        <i class="fas fa-plus-circle"></i> Add New Case
                                    </button>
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

<!-- Add Case Modal -->
<div id="addCaseModal" class="modal">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h2><i class="fas fa-plus-circle"></i> Add New Case</h2>
            <button type="button" class="close-modal" onclick="closeModal('addCaseModal')">&times;</button>
        </div>
        <form action="" method="POST" class="modal-form" id="addCaseForm">
            <input type="hidden" name="action" value="add_case">
            
            <div class="form-row">
                <div class="form-group col-6">
                    <label for="client_id">Client *</label>
                    <select id="client_id" name="client_id" class="form-control" required>
                        <option value="">Select Client</option>
                        <?php 
                        $all_clients = mysqli_query($conn, "SELECT id, full_name, email FROM users WHERE user_type = 'client' AND is_active = 1 ORDER BY full_name");
                        while ($client = mysqli_fetch_assoc($all_clients)): 
                        ?>
                            <option value="<?php echo $client['id']; ?>">
                                <?php echo htmlspecialchars($client['full_name'] . ' (' . $client['email'] . ')'); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group col-6">
                    <label for="lawyer_id">Lawyer *</label>
                    <select id="lawyer_id" name="lawyer_id" class="form-control" required>
                        <option value="">Select Lawyer</option>
                        <?php 
                        $all_lawyers = mysqli_query($conn, "SELECT l.id, u.full_name, l.specialization FROM lawyers l JOIN users u ON l.user_id = u.id WHERE l.is_verified = 1 ORDER BY u.full_name");
                        while ($lawyer = mysqli_fetch_assoc($all_lawyers)): 
                        ?>
                            <option value="<?php echo $lawyer['id']; ?>">
                                <?php echo htmlspecialchars($lawyer['full_name'] . ' (' . ucfirst($lawyer['specialization']) . ')'); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="title">Case Title *</label>
                <input type="text" id="title" name="title" class="form-control" placeholder="e.g., Smith vs. Corporation Merger Dispute" required>
            </div>
            
            <div class="form-row">
                <div class="form-group col-6">
                    <label for="case_type">Case Type *</label>
                    <select id="case_type" name="case_type" class="form-control" required>
                        <option value="">Select Type</option>
                        <option value="company">Company Law</option>
                        <option value="criminal">Criminal Law</option>
                        <option value="family">Family Law</option>
                    </select>
                </div>
                
                <div class="form-group col-6">
                    <label for="filed_date">Filed Date *</label>
                    <input type="date" id="filed_date" name="filed_date" class="form-control" 
                           value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">Case Description *</label>
                <textarea id="description" name="description" class="form-control" rows="5" 
                          placeholder="Provide detailed description of the case..." required></textarea>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addCaseModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Add Case
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddCaseModal() {
    document.getElementById('addCaseForm').reset();
    openModal('addCaseModal');
}

function updateCaseStatus(caseId, status) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="case_id" value="${caseId}">
        <input type="hidden" name="status" value="${status}">
    `;
    document.body.appendChild(form);
    form.submit();
}

function deleteCase(caseId) {
    Swal.fire({
        title: 'Delete Case?',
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
                <input type="hidden" name="action" value="delete_case">
                <input type="hidden" name="case_id" value="${caseId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function exportCases() {
    window.location.href = `export-cases.php?${new URLSearchParams(window.location.search)}`;
}
</script>

<?php require_once '../includes/admin-footer.php'; ?>