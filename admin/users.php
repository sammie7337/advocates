<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Restrict access to admins only
if (!isAdmin()) {
    $_SESSION['error'] = 'Access denied. Admin privileges required.';
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

$page_title = 'Manage Users';
$current_page = 'users';
require_once '../includes/admin-header.php';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete_user':
                $user_id = (int)$_POST['user_id'];
                
                // Check if user has any cases or appointments
                $check_sql = "SELECT COUNT(*) as count FROM cases WHERE client_id = ? OR lawyer_id = ?";
                $stmt = mysqli_prepare($conn, $check_sql);
                mysqli_stmt_bind_param($stmt, 'ii', $user_id, $user_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $count = mysqli_fetch_assoc($result)['count'];
                
                if ($count > 0) {
                    // Soft delete - deactivate account
                    $sql = "UPDATE users SET is_active = 0 WHERE id = ?";
                    $message = "User deactivated successfully";
                } else {
                    // Hard delete
                    $sql = "DELETE FROM users WHERE id = ?";
                    $message = "User deleted successfully";
                }
                
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'i', $user_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = $message;
                } else {
                    $_SESSION['error'] = "Failed to delete user";
                }
                break;
                
            case 'toggle_status':
                $user_id = (int)$_POST['user_id'];
                $status = (int)$_POST['status'];
                
                $sql = "UPDATE users SET is_active = ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ii', $status, $user_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = "User status updated successfully";
                } else {
                    $_SESSION['error'] = "Failed to update user status";
                }
                break;
                
            case 'add_user':
                $username = sanitize($_POST['username']);
                $email = sanitize($_POST['email']);
                $password = $_POST['password'];
                $full_name = sanitize($_POST['full_name']);
                $phone = sanitize($_POST['phone']);
                $user_type = sanitize($_POST['user_type']);
                
                // Check if username exists
                $check_sql = "SELECT id FROM users WHERE username = ?";
                $stmt = mysqli_prepare($conn, $check_sql);
                mysqli_stmt_bind_param($stmt, 's', $username);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                
                if (mysqli_num_rows($result) > 0) {
                    $_SESSION['error'] = "Username already taken";
                } else {
                    // Check if email exists
                    $check_sql = "SELECT id FROM users WHERE email = ?";
                    $stmt = mysqli_prepare($conn, $check_sql);
                    mysqli_stmt_bind_param($stmt, 's', $email);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    
                    if (mysqli_num_rows($result) > 0) {
                        $_SESSION['error'] = "Email already registered";
                    } else {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        
                        $sql = "INSERT INTO users (username, email, password, full_name, phone, user_type, is_active, created_at) 
                                VALUES (?, ?, ?, ?, ?, ?, 1, NOW())";
                        $stmt = mysqli_prepare($conn, $sql);
                        mysqli_stmt_bind_param($stmt, 'ssssss', $username, $email, $hashed_password, $full_name, $phone, $user_type);
                        
                        if (mysqli_stmt_execute($stmt)) {
                            $user_id = mysqli_insert_id($conn);
                            
                            // If lawyer, create lawyer profile
                            if ($user_type == 'lawyer') {
                                $lawyer_sql = "INSERT INTO lawyers (user_id, specialization, is_verified) VALUES (?, 'company', 0)";
                                $stmt = mysqli_prepare($conn, $lawyer_sql);
                                mysqli_stmt_bind_param($stmt, 'i', $user_id);
                                mysqli_stmt_execute($stmt);
                            }
                            
                            $_SESSION['success'] = "User added successfully";
                        } else {
                            $_SESSION['error'] = "Failed to add user";
                        }
                    }
                }
                break;
                
            case 'edit_user':
                $user_id = (int)$_POST['user_id'];
                $full_name = sanitize($_POST['full_name']);
                $email = sanitize($_POST['email']);
                $phone = sanitize($_POST['phone']);
                $user_type = sanitize($_POST['user_type']);
                
                $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, user_type = ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssssi', $full_name, $email, $phone, $user_type, $user_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = "User updated successfully";
                } else {
                    $_SESSION['error'] = "Failed to update user";
                }
                break;
        }
        
        header('Location: users.php');
        exit();
    }
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filters
$user_type_filter = isset($_GET['user_type']) ? sanitize($_GET['user_type']) : '';
$status_filter = isset($_GET['status']) ? (int)$_GET['status'] : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query
$where_clauses = ["user_type != 'admin'"];
$params = [];
$types = "";

if (!empty($user_type_filter)) {
    $where_clauses[] = "user_type = ?";
    $params[] = $user_type_filter;
    $types .= "s";
}

if ($status_filter !== '') {
    $where_clauses[] = "is_active = ?";
    $params[] = $status_filter;
    $types .= "i";
}

if (!empty($search)) {
    $where_clauses[] = "(username LIKE ? OR email LIKE ? OR full_name LIKE ? OR phone LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ssss";
}

$where_sql = !empty($where_clauses) ? "WHERE " . implode(" AND ", $where_clauses) : "";

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM users $where_sql";
$stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$count_result = mysqli_stmt_get_result($stmt);
$total_users = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_users / $limit);

// Get users
$sql = "SELECT * FROM users $where_sql ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$users = mysqli_stmt_get_result($stmt);
?>

<div class="admin-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-users"></i> Manage Users</h1>
            <p>View and manage all registered users</p>
        </div>
        <div class="header-actions">
            <button class="btn btn-primary" onclick="openAddUserModal()">
                <i class="fas fa-plus-circle"></i> Add New User
            </button>
            <button class="btn btn-outline" onclick="exportUsers()">
                <i class="fas fa-download"></i> Export
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-section">
        <form action="" method="GET" class="filters-form">
            <div class="filter-group">
                <div class="filter-row">
                    <div class="filter-item">
                        <label for="user_type">User Type</label>
                        <select name="user_type" id="user_type" class="form-control">
                            <option value="">All Types</option>
                            <option value="client" <?php echo $user_type_filter == 'client' ? 'selected' : ''; ?>>Clients</option>
                            <option value="lawyer" <?php echo $user_type_filter == 'lawyer' ? 'selected' : ''; ?>>Lawyers</option>
                        </select>
                    </div>
                    
                    <div class="filter-item">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="">All</option>
                            <option value="1" <?php echo $status_filter === 1 ? 'selected' : ''; ?>>Active</option>
                            <option value="0" <?php echo $status_filter === 0 ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="filter-item search-item">
                        <label for="search">Search</label>
                        <div class="search-input">
                            <i class="fas fa-search"></i>
                            <input type="text" name="search" id="search" class="form-control" 
                                   placeholder="Search by name, email, username..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <a href="users.php" class="btn btn-outline">Clear</a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Users Table -->
    <div class="table-container">
        <div class="table-header">
            <div class="table-stats">
                Showing <strong><?php echo mysqli_num_rows($users); ?></strong> of <strong><?php echo $total_users; ?></strong> users
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th width="50">ID</th>
                        <th>User</th>
                        <th>Contact</th>
                        <th>Type</th>
                        <th>Joined</th>
                        <th>Last Login</th>
                        <th>Status</th>
                        <th width="150">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($users) > 0): ?>
                        <?php while ($user = mysqli_fetch_assoc($users)): ?>
                            <tr>
                                <td>#<?php echo $user['id']; ?></td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar">
                                            <img src="<?php echo getAvatarUrl($user['id']); ?>" alt="Avatar">
                                        </div>
                                        <div class="user-details">
                                            <span class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></span>
                                            <span class="user-username">@<?php echo htmlspecialchars($user['username']); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="contact-info">
                                        <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></span>
                                        <?php if (!empty($user['phone'])): ?>
                                            <span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($user['phone']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $user['user_type']; ?>">
                                        <?php echo ucfirst($user['user_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <?php if ($user['last_login']): ?>
                                        <?php echo timeAgo($user['last_login']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">Never</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="status-toggle">
                                        <label class="switch">
                                            <input type="checkbox" 
                                                   onchange="toggleUserStatus(<?php echo $user['id']; ?>, this.checked)"
                                                   <?php echo $user['is_active'] ? 'checked' : ''; ?>>
                                            <span class="slider round"></span>
                                        </label>
                                        <span class="status-text <?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                            <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="viewUserDetails(<?php echo $user['id']; ?>)" class="btn btn-sm btn-info" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)" class="btn btn-sm btn-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="deleteUser(<?php echo $user['id']; ?>)" class="btn btn-sm btn-danger" title="Delete">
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
                                    <i class="fas fa-users fa-4x"></i>
                                    <h3>No Users Found</h3>
                                    <p>Try adjusting your filters or add a new user.</p>
                                    <button onclick="openAddUserModal()" class="btn btn-primary">
                                        <i class="fas fa-plus-circle"></i> Add New User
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

<!-- Add User Modal -->
<div id="addUserModal" class="modal">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h2><i class="fas fa-user-plus"></i> Add New User</h2>
            <button type="button" class="close-modal" onclick="closeModal('addUserModal')">&times;</button>
        </div>
        <form action="" method="POST" class="modal-form" id="addUserForm">
            <input type="hidden" name="action" value="add_user">
            
            <div class="form-row">
                <div class="form-group col-6">
                    <label for="add_username">Username *</label>
                    <div class="input-group">
                        <i class="fas fa-at"></i>
                        <input type="text" id="add_username" name="username" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group col-6">
                    <label for="add_email">Email Address *</label>
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="add_email" name="email" class="form-control" required>
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-6">
                    <label for="add_full_name">Full Name *</label>
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" id="add_full_name" name="full_name" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group col-6">
                    <label for="add_phone">Phone Number</label>
                    <div class="input-group">
                        <i class="fas fa-phone"></i>
                        <input type="tel" id="add_phone" name="phone" class="form-control">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-6">
                    <label for="add_password">Password *</label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="add_password" name="password" class="form-control" required>
                        <button type="button" class="toggle-password" data-target="add_password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-group col-6">
                    <label for="add_user_type">User Type *</label>
                    <div class="input-group">
                        <i class="fas fa-tag"></i>
                        <select id="add_user_type" name="user_type" class="form-control" required>
                            <option value="">Select Type</option>
                            <option value="client">Client</option>
                            <option value="lawyer">Lawyer</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="form-group lawyer-fields" style="display: none;">
                <label for="add_specialization">Specialization</label>
                <select id="add_specialization" name="specialization" class="form-control">
                    <option value="">Select Specialization</option>
                    <option value="company">Company Law</option>
                    <option value="criminal">Criminal Law</option>
                    <option value="family">Family Law</option>
                </select>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addUserModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Add User
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="modal">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h2><i class="fas fa-edit"></i> Edit User</h2>
            <button type="button" class="close-modal" onclick="closeModal('editUserModal')">&times;</button>
        </div>
        <form action="" method="POST" class="modal-form">
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="user_id" id="edit_user_id">
            
            <div class="form-row">
                <div class="form-group col-6">
                    <label for="edit_full_name">Full Name *</label>
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" id="edit_full_name" name="full_name" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group col-6">
                    <label for="edit_email">Email Address *</label>
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="edit_email" name="email" class="form-control" required>
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-6">
                    <label for="edit_phone">Phone Number</label>
                    <div class="input-group">
                        <i class="fas fa-phone"></i>
                        <input type="tel" id="edit_phone" name="phone" class="form-control">
                    </div>
                </div>
                
                <div class="form-group col-6">
                    <label for="edit_user_type">User Type *</label>
                    <div class="input-group">
                        <i class="fas fa-tag"></i>
                        <select id="edit_user_type" name="user_type" class="form-control" required>
                            <option value="client">Client</option>
                            <option value="lawyer">Lawyer</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editUserModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update User
                </button>
            </div>
        </form>
    </div>
</div>

<!-- User Details Modal -->
<div id="userDetailsModal" class="modal">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h2><i class="fas fa-user"></i> User Details</h2>
            <button type="button" class="close-modal" onclick="closeModal('userDetailsModal')">&times;</button>
        </div>
        <div class="modal-body" id="userDetailsContent">
            <!-- Loaded via AJAX -->
            <div class="text-center py-5">
                <i class="fas fa-spinner fa-spin fa-3x"></i>
                <p class="mt-3">Loading user details...</p>
            </div>
        </div>
    </div>
</div>

<script>
// Show/hide lawyer fields based on user type selection
document.getElementById('add_user_type').addEventListener('change', function() {
    const lawyerFields = document.querySelector('.lawyer-fields');
    if (this.value === 'lawyer') {
        lawyerFields.style.display = 'block';
        document.getElementById('add_specialization').setAttribute('required', 'required');
    } else {
        lawyerFields.style.display = 'none';
        document.getElementById('add_specialization').removeAttribute('required');
    }
});

// Open Add User Modal
function openAddUserModal() {
    document.getElementById('addUserForm').reset();
    document.querySelector('.lawyer-fields').style.display = 'none';
    openModal('addUserModal');
}

// Edit User
function editUser(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_full_name').value = user.full_name;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_phone').value = user.phone || '';
    document.getElementById('edit_user_type').value = user.user_type;
    openModal('editUserModal');
}

// Delete User
function deleteUser(userId) {
    if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_user">
            <input type="hidden" name="user_id" value="${userId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Toggle User Status
function toggleUserStatus(userId, isActive) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="toggle_status">
        <input type="hidden" name="user_id" value="${userId}">
        <input type="hidden" name="status" value="${isActive ? 1 : 0}">
    `;
    document.body.appendChild(form);
    form.submit();
}

// View User Details
function viewUserDetails(userId) {
    openModal('userDetailsModal');
    
    fetch(`ajax/get-user-details.php?id=${userId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('userDetailsContent').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('userDetailsContent').innerHTML = `
                <div class="alert alert-error">
                    Failed to load user details. Please try again.
                </div>
            `;
        });
}

// Export Users
function exportUsers() {
    window.location.href = `export-users.php?${new URLSearchParams(window.location.search)}`;
}
</script>

<?php require_once '../includes/admin-footer.php'; ?>