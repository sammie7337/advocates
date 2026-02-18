<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    $_SESSION['error'] = 'Access denied. Admin privileges required.';
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

$page_title = 'Manage Reviews';
$current_page = 'reviews';
require_once '../includes/admin-header.php';

// Handle review actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete_review':
                $review_id = (int)$_POST['review_id'];
                
                // Get lawyer ID before deleting to update rating
                $lawyer_sql = "SELECT lawyer_id FROM reviews WHERE id = ?";
                $stmt = mysqli_prepare($conn, $lawyer_sql);
                mysqli_stmt_bind_param($stmt, 'i', $review_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $review = mysqli_fetch_assoc($result);
                $lawyer_id = $review['lawyer_id'];
                
                // Delete review
                $sql = "DELETE FROM reviews WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'i', $review_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    // Update lawyer rating
                    updateLawyerRating($lawyer_id);
                    $_SESSION['success'] = "Review deleted successfully";
                } else {
                    $_SESSION['error'] = "Failed to delete review";
                }
                break;
                
            case 'approve_review':
                $review_id = (int)$_POST['review_id'];
                
                $sql = "UPDATE reviews SET status = 'approved' WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'i', $review_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = "Review approved successfully";
                } else {
                    $_SESSION['error'] = "Failed to approve review";
                }
                break;
        }
        
        header('Location: reviews.php');
        exit();
    }
}

// Pagination and filters
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$rating_filter = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$lawyer_filter = isset($_GET['lawyer_id']) ? (int)$_GET['lawyer_id'] : 0;

// Build query
$where_clauses = ["1=1"];
$params = [];
$types = "";

if ($rating_filter > 0) {
    $where_clauses[] = "r.rating = ?";
    $params[] = $rating_filter;
    $types .= "i";
}

if (!empty($status_filter)) {
    $where_clauses[] = "r.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($lawyer_filter > 0) {
    $where_clauses[] = "r.lawyer_id = ?";
    $params[] = $lawyer_filter;
    $types .= "i";
}

$where_sql = implode(" AND ", $where_clauses);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM reviews r WHERE $where_sql";
$stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$count_result = mysqli_stmt_get_result($stmt);
$total_reviews = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_reviews / $limit);

// Get reviews
$sql = "SELECT r.*, 
        c.full_name as client_name, c.email as client_email,
        l.full_name as lawyer_name, l2.specialization,
        cs.case_number
        FROM reviews r 
        JOIN users c ON r.client_id = c.id 
        JOIN users l ON r.lawyer_id = l.id 
        JOIN lawyers l2 ON r.lawyer_id = l2.id
        LEFT JOIN cases cs ON r.case_id = cs.id
        WHERE $where_sql
        ORDER BY r.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$reviews = mysqli_stmt_get_result($stmt);

// Get lawyers for filter
$lawyers_sql = "SELECT l.id, u.full_name FROM lawyers l JOIN users u ON l.user_id = u.id ORDER BY u.full_name";
$lawyers_result = mysqli_query($conn, $lawyers_sql);
?>

<div class="admin-content">
    <div class="content-header">
        <div class="header-title">
            <h1><i class="fas fa-star"></i> Manage Reviews</h1>
            <p>View and moderate client reviews</p>
        </div>
        <div class="header-actions">
            <button class="btn btn-outline" onclick="exportReviews()">
                <i class="fas fa-download"></i> Export
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid small">
        <?php
        $stats_sql = "SELECT 
            COUNT(*) as total,
            AVG(rating) as avg_rating,
            SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
            SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
            SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
            SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
            SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
            FROM reviews";
        $stats_result = mysqli_query($conn, $stats_sql);
        $stats = mysqli_fetch_assoc($stats_result);
        ?>
        
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-star"></i></div>
            <div class="stat-content">
                <span class="stat-label">Total Reviews</span>
                <span class="stat-number"><?php echo $stats['total']; ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
            <div class="stat-content">
                <span class="stat-label">Average Rating</span>
                <span class="stat-number"><?php echo number_format($stats['avg_rating'], 1); ?></span>
            </div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-content">
                <span class="stat-label">5 Star</span>
                <span class="stat-number"><?php echo $stats['five_star']; ?></span>
            </div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon"><i class="fas fa-clock"></i></div>
            <div class="stat-content">
                <span class="stat-label">Pending</span>
                <span class="stat-number"><?php echo $stats['pending']; ?></span>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-section">
        <form action="" method="GET" class="filters-form">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="rating">Rating</label>
                    <select name="rating" id="rating" class="form-control">
                        <option value="">All Ratings</option>
                        <option value="5" <?php echo $rating_filter == 5 ? 'selected' : ''; ?>>5 Stars</option>
                        <option value="4" <?php echo $rating_filter == 4 ? 'selected' : ''; ?>>4 Stars</option>
                        <option value="3" <?php echo $rating_filter == 3 ? 'selected' : ''; ?>>3 Stars</option>
                        <option value="2" <?php echo $rating_filter == 2 ? 'selected' : ''; ?>>2 Stars</option>
                        <option value="1" <?php echo $rating_filter == 1 ? 'selected' : ''; ?>>1 Star</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="status">Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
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
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Apply</button>
                    <a href="reviews.php" class="btn btn-outline">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Reviews Table -->
    <div class="table-container">
        <div class="table-header">
            <div class="table-stats">
                Showing <strong><?php echo mysqli_num_rows($reviews); ?></strong> of <strong><?php echo $total_reviews; ?></strong> reviews
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client</th>
                        <th>Lawyer</th>
                        <th>Rating</th>
                        <th>Review</th>
                        <th>Case</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($reviews) > 0): ?>
                        <?php while ($review = mysqli_fetch_assoc($reviews)): ?>
                            <tr>
                                <td>#<?php echo $review['id']; ?></td>
                                <td>
                                    <div class="user-info-sm">
                                        <span class="name"><?php echo htmlspecialchars($review['client_name']); ?></span>
                                        <small><?php echo htmlspecialchars($review['client_email']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info-sm">
                                        <span class="name"><?php echo htmlspecialchars($review['lawyer_name']); ?></span>
                                        <small><?php echo ucfirst($review['specialization']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="rating-display">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'active' : ''; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="review-content">
                                        <p><?php echo htmlspecialchars(substr($review['comment'], 0, 100)) . '...'; ?></p>
                                        <button onclick="viewFullReview(<?php echo htmlspecialchars(json_encode($review['comment'])); ?>)" 
                                                class="btn btn-link btn-sm">Read More</button>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($review['case_number']): ?>
                                        <span class="badge badge-info"><?php echo $review['case_number']; ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($review['created_at'])); ?></td>
                                <td>
                                    <?php if ($review['status'] == 'approved'): ?>
                                        <span class="badge badge-success">Approved</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($review['status'] == 'pending'): ?>
                                            <button onclick="approveReview(<?php echo $review['id']; ?>)" class="btn btn-sm btn-success" title="Approve">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button onclick="deleteReview(<?php echo $review['id']; ?>)" class="btn btn-sm btn-danger" title="Delete">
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
                                    <i class="fas fa-star fa-4x"></i>
                                    <h3>No Reviews Found</h3>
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

<script>
function approveReview(id) {
    Swal.fire({
        title: 'Approve Review?',
        text: "This review will be visible to the public.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, approve it!'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="approve_review">
                <input type="hidden" name="review_id" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function deleteReview(id) {
    Swal.fire({
        title: 'Delete Review?',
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
                <input type="hidden" name="action" value="delete_review">
                <input type="hidden" name="review_id" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function viewFullReview(comment) {
    Swal.fire({
        title: 'Full Review',
        text: comment,
        icon: 'info',
        confirmButtonText: 'Close'
    });
}

function exportReviews() {
    window.location.href = `export-reviews.php?${new URLSearchParams(window.location.search)}`;
}
</script>

<?php require_once '../includes/admin-footer.php'; ?>