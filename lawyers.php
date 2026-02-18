<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = 'Find Lawyers';
require_once 'includes/header.php';

// Get filter parameters
$specialization = $_GET['specialization'] ?? '';
$practice_type = $_GET['practice_type'] ?? '';
$experience = $_GET['experience'] ?? '';
$rating = $_GET['rating'] ?? '';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'rating_desc';

// Build filters array
$filters = [
    'specialization' => $specialization,
    'practice_type' => $practice_type,
    'experience' => $experience,
    'rating' => $rating,
    'search' => $search,
    'sort' => $sort
];

// Get lawyers
$lawyers = getLawyers($filters);
$total_results = count($lawyers);

// Get specializations for filter
$specializations = getSpecializations();
?>

<div class="lawyers-header">
    <div class="container">
        <div class="header-content">
            <h1>Find Your Legal Expert</h1>
            <p>Browse our network of <?php echo $total_results; ?> qualified lawyers</p>
        </div>
        
        <form action="" method="GET" class="search-form">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Search by name, specialization, or location..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary">Search</button>
            </div>
        </form>
    </div>
</div>

<div class="container">
    <div class="lawyers-layout">
        <!-- Sidebar Filters -->
        <aside class="filters-sidebar">
            <div class="filters-header">
                <h3><i class="fas fa-filter"></i> Filters</h3>
                <a href="lawyers.php" class="clear-filters">Clear all</a>
            </div>
            
            <form action="" method="GET" id="filter-form">
                <!-- Specialization Filter -->
                <div class="filter-group">
                    <h4>Specialization</h4>
                    <div class="filter-options">
                        <?php foreach ($specializations as $spec): ?>
                            <label class="filter-option">
                                <input type="radio" name="specialization" value="<?php echo $spec['value']; ?>" 
                                       <?php echo $specialization == $spec['value'] ? 'checked' : ''; ?>
                                       onchange="document.getElementById('filter-form').submit()">
                                <span class="filter-label">
                                    <?php echo $spec['name']; ?>
                                    <span class="count">(<?php echo $spec['count']; ?>)</span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Practice Type Filter -->
                <div class="filter-group">
                    <h4>Practice Type</h4>
                    <div class="filter-options">
                        <label class="filter-option">
                            <input type="radio" name="practice_type" value="" 
                                   <?php echo empty($practice_type) ? 'checked' : ''; ?>
                                   onchange="document.getElementById('filter-form').submit()">
                            <span class="filter-label">All</span>
                        </label>
                        <label class="filter-option">
                            <input type="radio" name="practice_type" value="private" 
                                   <?php echo $practice_type == 'private' ? 'checked' : ''; ?>
                                   onchange="document.getElementById('filter-form').submit()">
                            <span class="filter-label">Private Practice</span>
                        </label>
                        <label class="filter-option">
                            <input type="radio" name="practice_type" value="public" 
                                   <?php echo $practice_type == 'public' ? 'checked' : ''; ?>
                                   onchange="document.getElementById('filter-form').submit()">
                            <span class="filter-label">Public Sector</span>
                        </label>
                        <label class="filter-option">
                            <input type="radio" name="practice_type" value="government" 
                                   <?php echo $practice_type == 'government' ? 'checked' : ''; ?>
                                   onchange="document.getElementById('filter-form').submit()">
                            <span class="filter-label">Government Assigned</span>
                        </label>
                    </div>
                </div>
                
                <!-- Experience Filter -->
                <div class="filter-group">
                    <h4>Experience</h4>
                    <div class="filter-options">
                        <label class="filter-option">
                            <input type="radio" name="experience" value="" 
                                   <?php echo empty($experience) ? 'checked' : ''; ?>
                                   onchange="document.getElementById('filter-form').submit()">
                            <span class="filter-label">Any</span>
                        </label>
                        <label class="filter-option">
                            <input type="radio" name="experience" value="0-5" 
                                   <?php echo $experience == '0-5' ? 'checked' : ''; ?>
                                   onchange="document.getElementById('filter-form').submit()">
                            <span class="filter-label">0-5 years</span>
                        </label>
                        <label class="filter-option">
                            <input type="radio" name="experience" value="5-10" 
                                   <?php echo $experience == '5-10' ? 'checked' : ''; ?>
                                   onchange="document.getElementById('filter-form').submit()">
                            <span class="filter-label">5-10 years</span>
                        </label>
                        <label class="filter-option">
                            <input type="radio" name="experience" value="10+" 
                                   <?php echo $experience == '10+' ? 'checked' : ''; ?>
                                   onchange="document.getElementById('filter-form').submit()">
                            <span class="filter-label">10+ years</span>
                        </label>
                    </div>
                </div>
                
                <!-- Rating Filter -->
                <div class="filter-group">
                    <h4>Minimum Rating</h4>
                    <div class="rating-filter">
                        <?php for ($i = 5; $i >= 4; $i--): ?>
                            <label class="rating-option">
                                <input type="radio" name="rating" value="<?php echo $i; ?>" 
                                       <?php echo $rating == $i ? 'checked' : ''; ?>
                                       onchange="document.getElementById('filter-form').submit()">
                                <span class="stars">
                                    <?php for ($j = 1; $j <= 5; $j++): ?>
                                        <i class="fas fa-star <?php echo $j <= $i ? 'active' : ''; ?>"></i>
                                    <?php endfor; ?>
                                    & up
                                </span>
                            </label>
                        <?php endforeach; ?>
                        <label class="rating-option">
                            <input type="radio" name="rating" value="" 
                                   <?php echo empty($rating) ? 'checked' : ''; ?>
                                   onchange="document.getElementById('filter-form').submit()">
                            <span class="stars">Any rating</span>
                        </label>
                    </div>
                </div>
            </form>
        </aside>
        
        <!-- Lawyers Grid -->
        <div class="lawyers-content">
            <div class="results-header">
                <div class="results-count">
                    Showing <strong><?php echo count($lawyers); ?></strong> lawyers
                </div>
                <div class="sort-options">
                    <label for="sort">Sort by:</label>
                    <select id="sort" name="sort" form="filter-form" onchange="document.getElementById('filter-form').submit()">
                        <option value="rating_desc" <?php echo $sort == 'rating_desc' ? 'selected' : ''; ?>>Highest Rated</option>
                        <option value="rating_asc" <?php echo $sort == 'rating_asc' ? 'selected' : ''; ?>>Lowest Rated</option>
                        <option value="experience_desc" <?php echo $sort == 'experience_desc' ? 'selected' : ''; ?>>Most Experienced</option>
                        <option value="experience_asc" <?php echo $sort == 'experience_asc' ? 'selected' : ''; ?>>Least Experienced</option>
                        <option value="name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>Name (A-Z)</option>
                        <option value="name_desc" <?php echo $sort == 'name_desc' ? 'selected' : ''; ?>>Name (Z-A)</option>
                    </select>
                </div>
            </div>
            
            <?php if (!empty($lawyers)): ?>
                <div class="lawyers-grid">
                    <?php foreach ($lawyers as $lawyer): ?>
                        <div class="lawyer-card">
                            <div class="lawyer-card-header">
                                <div class="lawyer-avatar">
                                    <i class="fas fa-user-tie"></i>
                                </div>
                                <div class="lawyer-info">
                                    <h3><?php echo htmlspecialchars($lawyer['full_name']); ?></h3>
                                    <p class="specialization"><?php echo ucfirst($lawyer['specialization']); ?> Law</p>
                                    <span class="practice-badge <?php echo $lawyer['practice_type']; ?>">
                                        <?php echo ucfirst($lawyer['practice_type']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="lawyer-card-body">
                                <div class="rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= floor($lawyer['rating']) ? 'active' : ''; ?>"></i>
                                    <?php endfor; ?>
                                    <span class="rating-value"><?php echo number_format($lawyer['rating'], 1); ?></span>
                                    <span class="review-count">(<?php echo $lawyer['review_count']; ?> reviews)</span>
                                </div>
                                
                                <div class="experience">
                                    <i class="fas fa-briefcase"></i>
                                    <?php echo $lawyer['experience_years']; ?> years experience
                                </div>
                                
                                <div class="hourly-rate">
                                    <i class="fas fa-tag"></i>
                                    $<?php echo number_format($lawyer['hourly_rate'], 2); ?>/hour
                                </div>
                                
                                <p class="bio">
                                    <?php echo htmlspecialchars(substr($lawyer['bio'], 0, 120)); ?>...
                                </p>
                            </div>
                            
                            <div class="lawyer-card-footer">
                                <a href="profile.php?id=<?php echo $lawyer['id']; ?>" class="btn btn-outline">
                                    View Profile
                                </a>
                                <?php if (isLoggedIn() && isClient()): ?>
                                    <a href="book-appointment.php?lawyer_id=<?php echo $lawyer['id']; ?>" class="btn btn-primary">
                                        Book Now
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                               class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h3>No Lawyers Found</h3>
                    <p>Try adjusting your filters or search criteria</p>
                    <a href="lawyers.php" class="btn btn-primary">Clear Filters</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>