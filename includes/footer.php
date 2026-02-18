    <!-- Footer -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <div class="footer-logo">
                        <i class="fas fa-balance-scale"></i>
                        <h3>The <span>Advocate's Hub</span></h3>
                    </div>
                    <p>Connecting clients with specialized legal representation in Central Kenya. Our platform simplifies the process of finding qualified lawyers for Company, Criminal, and Family Law cases.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                
                <div class="footer-col">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="<?php echo BASE_URL; ?>index.php">Home</a></li>
                        <li><a href="<?php echo BASE_URL; ?>lawyers.php">Find Lawyers</a></li>
                        <li><a href="<?php echo BASE_URL; ?>about.php">About Us</a></li>
                        <li><a href="<?php echo BASE_URL; ?>contact.php">Contact</a></li>
                        <li><a href="<?php echo BASE_URL; ?>privacy-policy.php">Privacy Policy</a></li>
                        <li><a href="<?php echo BASE_URL; ?>terms-of-service.php">Terms of Service</a></li>
                    </ul>
                </div>
                
                <div class="footer-col">
                    <h4>Legal Specialties</h4>
                    <ul>
                        <li><a href="<?php echo BASE_URL; ?>lawyers.php?specialization=company">Company Law</a></li>
                        <li><a href="<?php echo BASE_URL; ?>lawyers.php?specialization=criminal">Criminal Law</a></li>
                        <li><a href="<?php echo BASE_URL; ?>lawyers.php?specialization=family">Family Law</a></li>
                        <li><a href="<?php echo BASE_URL; ?>lawyers.php?practice_type=private">Private Practice</a></li>
                        <li><a href="<?php echo BASE_URL; ?>lawyers.php?practice_type=public">Public Sector</a></li>
                        <li><a href="<?php echo BASE_URL; ?>lawyers.php?practice_type=government">Government Assigned</a></li>
                    </ul>
                </div>
                
                <div class="footer-col">
                    <h4>Contact Info</h4>
                    <ul class="contact-info">
                        <li>
                            <i class="fas fa-map-marker-alt"></i>
                            <span>Central Kenya Region</span>
                        </li>
                        <li>
                            <i class="fas fa-phone"></i>
                            <span>+254 700 123 456</span>
                        </li>
                        <li>
                            <i class="fas fa-envelope"></i>
                            <span>info@advocateshub.co.ke</span>
                        </li>
                        <li>
                            <i class="fas fa-clock"></i>
                            <span>Mon - Fri: 8:00 AM - 6:00 PM</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <div class="copyright">
                    <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</p>
                    <p>CMT 209: Web Development - Group 8 Project</p>
                </div>
                <div class="footer-bottom-links">
                    <a href="<?php echo BASE_URL; ?>privacy-policy.php">Privacy Policy</a>
                    <a href="<?php echo BASE_URL; ?>terms-of-service.php">Terms of Service</a>
                    <a href="<?php echo BASE_URL; ?>sitemap.xml">Sitemap</a>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- JavaScript -->
    <script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/validation.js"></script>
    
    <!-- Page specific JavaScript -->
    <?php if (isset($page_scripts)): ?>
        <?php foreach ($page_scripts as $script): ?>
            <script src="<?php echo BASE_URL . $script; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Initialize components -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile menu toggle
            const menuToggle = document.querySelector('.mobile-menu-toggle');
            const mobileNav = document.querySelector('.mobile-nav');
            const closeNav = document.querySelector('.close-mobile-nav');
            
            if (menuToggle && mobileNav) {
                menuToggle.addEventListener('click', function() {
                    mobileNav.classList.add('active');
                });
                
                closeNav.addEventListener('click', function() {
                    mobileNav.classList.remove('active');
                });
            }
            
            // Close flash messages
            document.querySelectorAll('.close-flash').forEach(button => {
                button.addEventListener('click', function() {
                    this.closest('.flash-message').remove();
                });
            });
            
            // Auto-hide flash messages after 5 seconds
            setTimeout(function() {
                document.querySelectorAll('.flash-message').forEach(message => {
                    message.style.animation = 'slideOut 0.3s ease forwards';
                    setTimeout(() => message.remove(), 300);
                });
            }, 5000);
        });
    </script>
</body>
</html>