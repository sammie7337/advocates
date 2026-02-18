<?php
require_once 'includes/config.php';

$page_title = 'Contact Us';
require_once 'includes/header.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $subject = sanitize($_POST['subject']);
    $message = sanitize($_POST['message']);
    
    // Validate
    $errors = [];
    
    if (empty($name)) $errors[] = 'Name is required';
    if (empty($email)) $errors[] = 'Email is required';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
    if (empty($subject)) $errors[] = 'Subject is required';
    if (empty($message)) $errors[] = 'Message is required';
    
    if (empty($errors)) {
        // Send email to admin
        $to = SMTP_FROM;
        $headers = "From: $email\r\n";
        $headers .= "Reply-To: $email\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
        $email_body = "
        <html>
        <body>
            <h2>New Contact Form Submission</h2>
            <p><strong>Name:</strong> $name</p>
            <p><strong>Email:</strong> $email</p>
            <p><strong>Subject:</strong> $subject</p>
            <p><strong>Message:</strong></p>
            <p>" . nl2br($message) . "</p>
        </body>
        </html>
        ";
        
        if (mail($to, "Contact Form: $subject", $email_body, $headers)) {
            $success = "Thank you for contacting us! We'll get back to you soon.";
            
            // Send auto-reply to user
            $auto_reply = "
            <html>
            <body>
                <h2>Thank You for Contacting The Advocate's Hub</h2>
                <p>Dear $name,</p>
                <p>We have received your message and will respond within 24-48 hours.</p>
                <p><strong>Your message:</strong></p>
                <p>$message</p>
                <p>Best regards,<br>The Advocate's Hub Team</p>
            </body>
            </html>
            ";
            
            mail($email, "Thank you for contacting The Advocate's Hub", $auto_reply, $headers);
        } else {
            $error = "Failed to send message. Please try again later.";
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>

<div class="contact-page">
    <div class="contact-header">
        <div class="container">
            <h1>Get in Touch</h1>
            <p>Have questions about our platform? We're here to help!</p>
        </div>
    </div>
    
    <div class="container">
        <div class="contact-grid">
            <!-- Contact Info -->
            <div class="contact-info-section">
                <h2>Contact Information</h2>
                <div class="info-card">
                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <h3>Visit Us</h3>
                            <p>The Catholic University of Eastern Africa<br>
                            P.O. Box 62157<br>
                            00200 Nairobi - KENYA</p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <i class="fas fa-phone-alt"></i>
                        <div>
                            <h3>Call Us</h3>
                            <p>+254 20 891601-6<br>
                            <small>Mon-Fri, 8:00 AM - 6:00 PM</small></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <h3>Email Us</h3>
                            <p><a href="mailto:academics@cuea.edu">academics@cuea.edu</a><br>
                            <a href="mailto:support@advocateshub.co.ke">support@advocateshub.co.ke</a></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <i class="fas fa-fax"></i>
                        <div>
                            <h3>Fax</h3>
                            <p>254-20-891084</p>
                        </div>
                    </div>
                </div>
                
                <div class="social-section">
                    <h3>Follow Us</h3>
                    <div class="social-links">
                        <a href="#" class="social-link facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="social-link twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="social-link linkedin">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                        <a href="#" class="social-link instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Contact Form -->
            <div class="contact-form-section">
                <h2>Send Us a Message</h2>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form action="" method="POST" class="contact-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Your Name *</label>
                            <input type="text" id="name" name="name" class="form-control" 
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" 
                                   placeholder="John Doe" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                   placeholder="john@example.com" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject">Subject *</label>
                        <input type="text" id="subject" name="subject" class="form-control" 
                               value="<?php echo isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : ''; ?>" 
                               placeholder="How can we help you?" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" class="form-control" 
                                  rows="6" placeholder="Type your message here..." required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <div class="g-recaptcha" data-sitekey="<?php echo RECAPTCHA_SITE_KEY; ?>"></div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Map -->
        <div class="map-section">
            <h2>Our Location</h2>
            <div class="map-container">
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3988.751312864577!2d36.91912331532797!3d-1.313442936060775!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x182f1305b3f40d45%3A0x4b8f8b9f9b9f9b9f!2sThe%20Catholic%20University%20of%20Eastern%20Africa!5e0!3m2!1sen!2ske!4v1620000000000!5m2!1sen!2ske" 
                    width="100%" 
                    height="450" 
                    style="border:0;" 
                    allowfullscreen="" 
                    loading="lazy">
                </iframe>
            </div>
        </div>
    </div>
</div>

<!-- reCAPTCHA -->
<script src="https://www.google.com/recaptcha/api.js" async defer></script>

<?php require_once 'includes/footer.php'; ?>