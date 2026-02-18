<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = 'Home - Legal Services Platform';
require_once 'includes/header.php';

// Get featured lawyers
$featured_lawyers = getLawyers(['limit' => 3]);
?>

<div class="hero">
    <div class="container">
        <h2>Find the Right Legal Representation for Your Case</h2>
        <p>Connecting clients with specialized lawyers in Company Law, Criminal Law, and Family Law across Central Kenya.</p>
        
        <form action="search.php" method="GET" class="search-container">
            <input type="text" name="q" placeholder="Search for a lawyer by name, specialty, or location...">
            <button type="submit"><i class="fas fa-search"></i> Search</button>
        </form>
    </div>
</div>

<div class="features-section">
    <div class="container">
        <div class="section-title">
            <h2>How The Advocate's Hub Works</h2>
            <p>Our platform simplifies the process of finding qualified legal representation tailored to your specific needs.</p>
        </div>
        
        <div class="card-grid">
            <div class="card feature-card">
                <div class="feature-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h3>Find Specialized Lawyers</h3>
                <p>Browse through our database of lawyers filtered by their area of expertise, experience level, and location.</p>
            </div>
            
            <div class="card feature-card">
                <div class="feature-icon">
                    <i class="fas fa-user-tie"></i>
                </div>
                <h3>View Lawyer Profiles</h3>
                <p>Examine detailed profiles including qualifications, case history, client reviews, and success rates.</p>
            </div>
            
            <div class="card feature-card">
                <div class="feature-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <h3>Schedule Consultations</h3>
                <p>Book appointments directly with lawyers through our integrated scheduling system.</p>
            </div>
        </div>
    </div>
</div>

<div class="lawyers-section">
    <div class="container">
        <div class="section-title">
            <h2>Featured Legal Experts</h2>
            <p>Browse through our network of qualified lawyers specializing in different legal fields.</p>
        </div>
        
        <div class="card-grid">
            <?php if (!empty($featured_lawyers)): ?>
                <?php foreach ($featured_lawyers as $lawyer): ?>
                    <div class="card lawyer-card">
                        <div class="lawyer-img">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="lawyer-info">
                            <h4><?php echo htmlspecialchars($lawyer['full_name']); ?></h4>
                            <span class="lawyer-specialty"><?php echo ucfirst($lawyer['specialization']); ?> Law Specialist</span>
                            <span class="lawyer-type"><?php echo ucfirst($lawyer['practice_type']); ?> Practice</span>
                            <div class="lawyer-rating">
                                <?php
                                $rating = $lawyer['rating'];
                                for ($i = 1; $i <= 5; $i++):
                                    if ($i <= floor($rating)):
                                        echo '<i class="fas fa-star"></i>';
                                    elseif ($i - 0.5 <= $rating):
                                        echo '<i class="fas fa-star-half-alt"></i>';
                                    else:
                                        echo '<i class="far fa-star"></i>';
                                    endif;
                                endfor;
                                ?>
                                <span>(<?php echo number_format($rating, 1); ?>)</span>
                            </div>
                            <p><strong>Experience:</strong> <?php echo $lawyer['experience_years']; ?> years</p>
                            <p><?php echo htmlspecialchars(substr($lawyer['bio'] ?? 'Experienced legal professional', 0, 80)); ?>...</p>
                            <a href="profile.php?id=<?php echo $lawyer['id']; ?>" class="btn btn-primary">View Profile</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-user-tie"></i>
                    <h3>No Lawyers Found</h3>
                    <p>Please check back later.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="text-center">
            <a href="lawyers.php" class="btn btn-primary btn-lg">View All Lawyers</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>