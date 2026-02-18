<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isset($_GET['id'])) {
    header('Location: lawyers.php');
    exit();
}

$lawyer_id = (int)$_GET['id'];
$lawyer = getLawyerById($lawyer_id);

if (!$lawyer) {
    $_SESSION['error'] = 'Lawyer not found';
    header('Location: lawyers.php');
    exit();
}

// Get lawyer data
$reviews = getLawyerReviews($lawyer_id);
$cases = getLawyerCases($lawyer_id);
$availability = getLawyerAvailability($lawyer_id);
$average_rating = $lawyer['rating'];

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_review']) && isLoggedIn() && isClient()) {
    $reviewData = [
        'lawyer_id' => $lawyer_id,
        'rating' => (int)$_POST['rating'],
        'comment' => $_POST['comment'],
        'case_id' => !empty($_POST['case_id']) ? (int)$_POST['case_id'] : null
    ];
    
    $result = submitReview($reviewData);
    
    if ($result['success']) {
        $_SESSION['success'] = $result['message'];
        header('Location: profile.php?id=' . $lawyer_id . '#reviews');
        exit();
    } else {
        $_SESSION['error'] = $result['message'];
    }
}

// Handle appointment booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment']) && isLoggedIn() && isClient()) {
    $appointmentData = [
        'lawyer_id' => $lawyer_id,
        'appointment_date' => $_POST['appointment_date'],
        'purpose' => $_POST['purpose'],
        'duration' => (int)$_POST['duration']
    ];
    
    $result = bookAppointment($appointmentData);
    
    if ($result['success']) {
        $_SESSION['success'] = $result['message'];
        header('Location: my-appointments.php');
        exit();
    } else {
        $_SESSION['error'] = $result['message'];
    }
}

$page_title = $lawyer['full_name'] . ' - Lawyer Profile';
require_once 'includes/header.php';
?>

<div class="profile-header">
    <div class="container">
        <div class="profile-header-content">
            <div class="profile-avatar">
                <img src="<?php echo getAvatarUrl($lawyer['user_id']); ?>" alt="<?php echo htmlspecialchars($lawyer['full_name']); ?>">
            </div>
            <div class="profile-info">
                <h1><?php echo htmlspecialchars($lawyer['full_name']); ?></h1>
                <div class="profile-badges">
                    <span class="badge specialization"><?php echo ucfirst($lawyer['specialization']); ?> Law</span>
                    <span class="badge practice-type <?php echo $lawyer['practice_type']; ?>">
                        <?php echo ucfirst($lawyer['practice_type']); ?> Practice
                    </span>
                    <?php if ($lawyer['is_verified']): ?>
                        <span class="badge verified">
                            <i class="fas fa-check-circle"></i> Verified
                        </span>
                    <?php endif; ?>
                </div>
                <div class="profile-stats">
                    <div class="stat">
                        <span class="value"><?php echo $lawyer['experience_years']; ?>+</span>
                        <span class="label">Years Experience</span>
                    </div>
                    <div class="stat">
                        <span class="value"><?php echo $lawyer['total_cases']; ?></span>
                        <span class="label">Cases Handled</span>
                    </div>
                    <div class="stat">
                        <span class="value"><?php echo $lawyer['successful_cases']; ?></span>
                        <span class="label">Successful Cases</span>
                    </div>
                    <div class="stat">
                        <div class="rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= floor($average_rating) ? 'active' : ''; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <span class="value"><?php echo number_format($average_rating, 1); ?></span>
                        <span class="label">(<?php echo count($reviews); ?> reviews)</span>
                    </div>
                </div>
            </div>
            <div class="profile-actions">
                <?php if (isLoggedIn() && isClient()): ?>
                    <button class="btn btn-primary btn-lg" onclick="openBookingModal()">
                        <i class="fas fa-calendar-plus"></i> Book Consultation
                    </button>
                <?php elseif (!isLoggedIn()): ?>
                    <a href="login.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Login to Book
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="profile-layout">
        <!-- Main Content -->
        <div class="profile-main">
            <!-- About Section -->
            <section class="profile-section">
                <h2><i class="fas fa-user"></i> About</h2>
                <div class="about-content">
                    <?php echo nl2br(htmlspecialchars($lawyer['bio'])); ?>
                </div>
            </section>
            
            <!-- Education & Qualifications -->
            <?php if (!empty($lawyer['education'])): ?>
                <section class="profile-section">
                    <h2><i class="fas fa-graduation-cap"></i> Education & Qualifications</h2>
                    <div class="qualifications">
                        <?php echo nl2br(htmlspecialchars($lawyer['education'])); ?>
                    </div>
                </section>
            <?php endif; ?>
            
            <!-- Specializations -->
            <section class="profile-section">
                <h2><i class="fas fa-gavel"></i> Areas of Expertise</h2>
                <div class="specializations-list">
                    <?php
                    $expertise_areas = getLawyerExpertise($lawyer_id);
                    foreach ($expertise_areas as $area):
                    ?>
                        <div class="expertise-item">
                            <i class="fas fa-check-circle"></i>
                            <?php echo htmlspecialchars($area['name']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            
            <!-- Case History -->
            <?php if (!empty($cases)): ?>
                <section class="profile-section">
                    <h2><i class="fas fa-briefcase"></i> Case History</h2>
                    <div class="case-history">
                        <?php foreach (array_slice($cases, 0, 5) as $case): ?>
                            <div class="case-item">
                                <div class="case-header">
                                    <span class="case-number">#<?php echo $case['case_number']; ?></span>
                                    <span class="badge badge-<?php echo $case['status']; ?>">
                                        <?php echo ucfirst($case['status']); ?>
                                    </span>
                                </div>
                                <h4><?php echo htmlspecialchars($case['title']); ?></h4>
                                <p><?php echo htmlspecialchars(substr($case['description'], 0, 150)); ?>...</p>
                                <div class="case-meta">
                                    <span><i class="fas fa-calendar"></i> <?php echo date('M Y', strtotime($case['filed_date'])); ?></span>
                                    <?php if ($case['outcome']): ?>
                                        <span><i class="fas fa-trophy"></i> <?php echo $case['outcome']; ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
            
            <!-- Reviews Section -->
            <section class="profile-section" id="reviews">
                <h2><i class="fas fa-star"></i> Client Reviews</h2>
                
                <div class="reviews-summary">
                    <div class="average-rating">
                        <div class="big-rating"><?php echo number_format($average_rating, 1); ?></div>
                        <div class="stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= floor($average_rating) ? 'active' : ''; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <div class="total-reviews">Based on <?php echo count($reviews); ?> reviews</div>
                    </div>
                    <div class="rating-breakdown">
                        <?php
                        $rating_counts = getRatingBreakdown($lawyer_id);
                        for ($i = 5; $i >= 1; $i--):
                        ?>
                            <div class="rating-row">
                                <span class="stars"><?php echo $i; ?> star</span>
                                <div class="rating-bar">
                                    <div class="rating-fill" style="width: <?php echo $rating_counts[$i] ?? 0; ?>%"></div>
                                </div>
                                <span class="count"><?php echo $rating_counts[$i] ?? 0; ?></span>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
                
                <?php if (!empty($reviews)): ?>
                    <div class="reviews-list">
                        <?php foreach ($reviews as $review): ?>
                            <div class="review-item">
                                <div class="review-header">
                                    <div class="reviewer">
                                        <div class="avatar">
                                            <?php echo strtoupper(substr($review['client_name'], 0, 1)); ?>
                                        </div>
                                        <div class="info">
                                            <h4><?php echo htmlspecialchars($review['client_name']); ?></h4>
                                            <span class="date"><?php echo date('F j, Y', strtotime($review['created_at'])); ?></span>
                                        </div>
                                    </div>
                                    <div class="rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'active' : ''; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <div class="review-content">
                                    <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                                </div>
                                <?php if ($review['case_number']): ?>
                                    <div class="review-meta">
                                        <span class="case-ref">
                                            <i class="fas fa-briefcase"></i> Case #<?php echo $review['case_number']; ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-comment"></i>
                        <p>No reviews yet</p>
                    </div>
                <?php endif; ?>
                
                <?php if (isLoggedIn() && isClient()): ?>
                    <div class="write-review">
                        <button class="btn btn-outline" onclick="openReviewModal()">
                            <i class="fas fa-pencil-alt"></i> Write a Review
                        </button>
                    </div>
                <?php endif; ?>
            </section>
        </div>
        
        <!-- Sidebar -->
        <aside class="profile-sidebar">
            <!-- Contact Info -->
            <div class="sidebar-card">
                <h3><i class="fas fa-address-card"></i> Contact Information</h3>
                <div class="contact-info">
                    <div class="info-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <span class="label">Email</span>
                            <a href="mailto:<?php echo htmlspecialchars($lawyer['email']); ?>">
                                <?php echo htmlspecialchars($lawyer['email']); ?>
                            </a>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <span class="label">Phone</span>
                            <a href="tel:<?php echo htmlspecialchars($lawyer['phone']); ?>">
                                <?php echo htmlspecialchars($lawyer['phone']); ?>
                            </a>
                        </div>
                    </div>
                    <?php if (!empty($lawyer['address'])): ?>
                        <div class="info-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <span class="label">Address</span>
                                <p><?php echo nl2br(htmlspecialchars($lawyer['address'])); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Languages -->
            <?php if (!empty($lawyer['languages'])): ?>
                <div class="sidebar-card">
                    <h3><i class="fas fa-language"></i> Languages</h3>
                    <div class="languages">
                        <?php
                        $languages = explode(',', $lawyer['languages']);
                        foreach ($languages as $lang):
                        ?>
                            <span class="language-badge"><?php echo trim($lang); ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Hourly Rate -->
            <div class="sidebar-card rate-card">
                <h3><i class="fas fa-tag"></i> Consultation Fee</h3>
                <div class="hourly-rate">
                    <span class="currency">$</span>
                    <span class="amount"><?php echo number_format($lawyer['hourly_rate'], 2); ?></span>
                    <span class="period">/hour</span>
                </div>
                <p class="rate-note">First consultation may be discounted</p>
            </div>
            
            <!-- License Information -->
            <div class="sidebar-card">
                <h3><i class="fas fa-id-card"></i> License Information</h3>
                <div class="license-info">
                    <div class="info-item">
                        <span class="label">License Number</span>
                        <span class="value"><?php echo $lawyer['license_number']; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Member Since</span>
                        <span class="value"><?php echo date('Y', strtotime($lawyer['created_at'])); ?></span>
                    </div>
                    <?php if ($lawyer['is_verified']): ?>
                        <div class="verification-badge">
                            <i class="fas fa-check-circle"></i>
                            Verified by Law Society of Kenya
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Share Profile -->
            <div class="sidebar-card">
                <h3><i class="fas fa-share-alt"></i> Share Profile</h3>
                <div class="share-buttons">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(CURRENT_URL); ?>" 
                       target="_blank" class="share-btn facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(CURRENT_URL); ?>&text=Check out <?php echo urlencode($lawyer['full_name']); ?> on Advocate's Hub" 
                       target="_blank" class="share-btn twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo urlencode(CURRENT_URL); ?>" 
                       target="_blank" class="share-btn linkedin">
                        <i class="fab fa-linkedin-in"></i>
                    </a>
                    <a href="whatsapp://send?text=Check out <?php echo urlencode($lawyer['full_name']); ?> on Advocate's Hub: <?php echo urlencode(CURRENT_URL); ?>" 
                       target="_blank" class="share-btn whatsapp">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                </div>
            </div>
        </aside>
    </div>
</div>

<!-- Booking Modal -->
<div id="booking-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Book Consultation with <?php echo htmlspecialchars($lawyer['full_name']); ?></h2>
            <button class="close-modal" onclick="closeModal('booking-modal')">&times;</button>
        </div>
        
        <form method="POST" action="" class="booking-form">
            <div class="form-group">
                <label for="appointment_date">Select Date & Time</label>
                <input type="datetime-local" id="appointment_date" name="appointment_date" 
                       class="form-control" required min="<?php echo date('Y-m-d\TH:i'); ?>">
                <small>Available: Monday-Friday, 8:00 AM - 6:00 PM</small>
            </div>
            
            <div class="form-group">
                <label for="duration">Duration</label>
                <select id="duration" name="duration" class="form-control" required>
                    <option value="30">30 minutes ($<?php echo number_format($lawyer['hourly_rate'] / 2, 2); ?>)</option>
                    <option value="60" selected>1 hour ($<?php echo number_format($lawyer['hourly_rate'], 2); ?>)</option>
                    <option value="90">1.5 hours ($<?php echo number_format($lawyer['hourly_rate'] * 1.5, 2); ?>)</option>
                    <option value="120">2 hours ($<?php echo number_format($lawyer['hourly_rate'] * 2, 2); ?>)</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="purpose">Purpose of Consultation</label>
                <textarea id="purpose" name="purpose" class="form-control" rows="4" 
                          placeholder="Briefly describe what you need help with..." required></textarea>
            </div>
            
            <div class="form-group">
                <label for="case_reference">Related Case (Optional)</label>
                <select id="case_reference" name="case_id" class="form-control">
                    <option value="">No related case</option>
                    <?php
                    $user_cases = getUserCases($_SESSION['user_id'] ?? 0);
                    foreach ($user_cases as $case):
                    ?>
                        <option value="<?php echo $case['id']; ?>">
                            #<?php echo $case['case_number']; ?> - <?php echo htmlspecialchars($case['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="booking-summary">
                <h3>Booking Summary</h3>
                <div class="summary-row">
                    <span>Consultation Fee:</span>
                    <span class="fee-amount">$<?php echo number_format($lawyer['hourly_rate'], 2); ?>/hour</span>
                </div>
                <div class="summary-row total">
                    <span>Total:</span>
                    <span class="total-amount">$<?php echo number_format($lawyer['hourly_rate'], 2); ?></span>
                </div>
            </div>
            
            <button type="submit" name="book_appointment" class="btn btn-primary btn-block">
                <i class="fas fa-calendar-check"></i> Confirm Booking
            </button>
        </form>
    </div>
</div>

<!-- Review Modal -->
<div id="review-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Write a Review for <?php echo htmlspecialchars($lawyer['full_name']); ?></h2>
            <button class="close-modal" onclick="closeModal('review-modal')">&times;</button>
        </div>
        
        <form method="POST" action="#reviews" class="review-form">
            <div class="form-group">
                <label>Your Rating</label>
                <div class="rating-input">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>" 
                               <?php echo $i == 5 ? 'checked' : ''; ?>>
                        <label for="star<?php echo $i; ?>" title="<?php echo $i; ?> stars">
                            <i class="fas fa-star"></i>
                        </label>
                    <?php endfor; ?>
                </div>
            </div>
            
            <div class="form-group">
                <label for="review_comment">Your Review</label>
                <textarea id="review_comment" name="comment" class="form-control" rows="5" 
                          placeholder="Share your experience working with this lawyer..." required></textarea>
            </div>
            
            <div class="form-group">
                <label for="review_case">Related Case (Optional)</label>
                <select id="review_case" name="case_id" class="form-control">
                    <option value="">Select a case you had with this lawyer</option>
                    <?php
                    $lawyer_cases = getUserCasesWithLawyer($_SESSION['user_id'] ?? 0, $lawyer_id);
                    foreach ($lawyer_cases as $case):
                    ?>
                        <option value="<?php echo $case['id']; ?>">
                            #<?php echo $case['case_number']; ?> - <?php echo htmlspecialchars($case['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" name="submit_review" class="btn btn-primary btn-block">
                <i class="fas fa-paper-plane"></i> Submit Review
            </button>
        </form>
    </div>
</div>

<script>
// Calculate total based on duration
document.getElementById('duration').addEventListener('change', function() {
    const hours = parseInt(this.value) / 60;
    const rate = <?php echo $lawyer['hourly_rate']; ?>;
    const total = rate * hours;
    
    document.querySelector('.total-amount').textContent = '$' + total.toFixed(2);
});

// Open booking modal
function openBookingModal() {
    <?php if (!isLoggedIn()): ?>
        alert('Please login to book an appointment');
        window.location.href = 'login.php';
        return;
    <?php endif; ?>
    openModal('booking-modal');
}

// Open review modal
function openReviewModal() {
    <?php if (!isLoggedIn()): ?>
        alert('Please login to write a review');
        window.location.href = 'login.php';
        return;
    <?php endif; ?>
    openModal('review-modal');
}

// Modal functions
function openModal(id) {
    document.getElementById(id).style.display = 'flex';
}

function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>