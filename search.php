<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = 'Search Results';
require_once 'includes/header.php';

$query = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$type = isset($_GET['type']) ? $_GET['type'] : 'all';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$results = [];
$total_results = 0;

if (!empty($query)) {
    // Search lawyers
    if ($type == 'all' || $type == 'lawyers') {
        $lawyers = searchLawyers($query, $limit, $offset);
        $lawyers_count = countLawyers($query);
        $results['lawyers'] = $lawyers;
        $results['lawyers_count'] = $lawyers_count;
        $total_results += $lawyers_count;
    }
    
    // Search cases
    if ($type == 'all' || $type == 'cases') {
        $cases = searchCases($query, $limit, $offset);
        $cases_count = countCases($query);
        $results['cases'] = $cases;
        $results['cases_count'] = $cases_count;
        $total_results += $cases_count;
    }
}
?>

<div class="search-page">
    <div class="search-header">
        <div class="container">
            <h1>Search Results</h1>
            <form action="search.php" method="GET" class="search-form">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" value="<?php echo htmlspecialchars($query); ?>" 
                           placeholder="Search for lawyers, cases, legal topics..." autofocus>
                    <button type="submit" class="btn btn-primary">Search</button>
                </div>
                
                <div class="search-filters">
                    <label class="radio-container">
                        <input type="radio" name="type" value="all" <?php echo $type == 'all' ? 'checked' : ''; ?>>
                        <span class="radio-label">All Results</span>
                    </label>
                    <label class="radio-container">
                        <input type="radio" name="type" value="lawyers" <?php echo $type == 'lawyers' ? 'checked' : ''; ?>>
                        <span class="radio-label">Lawyers</span>
                    </label>
                    <label class="radio-container">
                        <input type="radio" name="type" value="cases" <?php echo $type == 'cases' ? 'checked' : ''; ?>>
                        <span class="radio-label">Cases</span>
                    </label>
                </div>
            </form>
        </div>
    </div>
    
    <div class="container">
        <?php if (empty($query)): ?>
            <div class="empty-state">
                <i class="fas fa-search"></i>
                <h2>Enter a search term</h2>
                <p>Search for lawyers by name, specialization, or location</p>
            </div>
        <?php elseif ($total_results == 0): ?>
            <div class="empty-state">
                <i class="fas fa-exclamation-circle"></i>
                <h2>No results found</h2>
                <p>We couldn't find any matches for "<?php echo htmlspecialchars($query); ?>"</p>
                <p class="suggestion">Try different keywords or browse our lawyer directory</p>
                <a href="lawyers.php" class="btn btn-primary">Browse All Lawyers</a>
            </div>
        <?php else: ?>
            <div class="search-summary">
                Found <strong><?php echo number_format($total_results); ?></strong> results for 
                <strong>"<?php echo htmlspecialchars($query); ?>"</strong>
            </div>
            
            <div class="search-tabs">
                <?php if ($type == 'all' || $type == 'lawyers'): ?>
                    <div class="tab-pane" id="lawyers-tab">
                        <h2>
                            Lawyers 
                            <?php if (isset($results['lawyers_count'])): ?>
                                <span class="badge"><?php echo $results['lawyers_count']; ?></span>
                            <?php endif; ?>
                        </h2>
                        
                        <div class="lawyer-grid">
                            <?php foreach ($results['lawyers'] as $lawyer): ?>
                                <div class="lawyer-card">
                                    <div class="lawyer-avatar">
                                        <img src="<?php echo getAvatarUrl($lawyer['user_id']); ?>" alt="<?php echo htmlspecialchars($lawyer['full_name']); ?>">
                                    </div>
                                    <div class="lawyer-info">
                                        <h3>
                                            <a href="profile.php?id=<?php echo $lawyer['id']; ?>">
                                                <?php echo htmlspecialchars($lawyer['full_name']); ?>
                                            </a>
                                        </h3>
                                        <span class="specialization"><?php echo ucfirst($lawyer['specialization']); ?> Law</span>
                                        <div class="rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?php echo $i <= floor($lawyer['rating']) ? 'active' : ''; ?>"></i>
                                            <?php endfor; ?>
                                            <span>(<?php echo $lawyer['review_count']; ?> reviews)</span>
                                        </div>
                                        <p class="bio"><?php echo htmlspecialchars(substr($lawyer['bio'], 0, 120)) . '...'; ?></p>
                                        <div class="meta">
                                            <span><i class="fas fa-briefcase"></i> <?php echo $lawyer['experience_years']; ?> years</span>
                                            <span><i class="fas fa-tag"></i> $<?php echo number_format($lawyer['hourly_rate'], 2); ?>/hour</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($type == 'all' || $type == 'cases'): ?>
                    <div class="tab-pane" id="cases-tab">
                        <h2>
                            Cases 
                            <?php if (isset($results['cases_count'])): ?>
                                <span class="badge"><?php echo $results['cases_count']; ?></span>
                            <?php endif; ?>
                        </h2>
                        
                        <div class="case-list">
                            <?php foreach ($results['cases'] as $case): ?>
                                <div class="case-card">
                                    <div class="case-number">Case #<?php echo $case['case_number']; ?></div>
                                    <h3><?php echo htmlspecialchars($case['title']); ?></h3>
                                    <div class="case-meta">
                                        <span><i class="fas fa-user"></i> Client: <?php echo htmlspecialchars($case['client_name']); ?></span>
                                        <span><i class="fas fa-user-tie"></i> Lawyer: <?php echo htmlspecialchars($case['lawyer_name']); ?></span>
                                        <span><i class="fas fa-calendar"></i> Filed: <?php echo date('M j, Y', strtotime($case['filed_date'])); ?></span>
                                        <span class="badge badge-<?php echo $case['status']; ?>">
                                            <?php echo ucfirst($case['status']); ?>
                                        </span>
                                    </div>
                                    <p><?php echo htmlspecialchars(substr($case['description'], 0, 200)) . '...'; ?></p>
                                    <a href="case-details.php?id=<?php echo $case['id']; ?>" class="btn btn-outline btn-sm">View Details</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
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
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>