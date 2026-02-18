<?php
require_once 'includes/config.php';

$page_title = 'About Us';
require_once 'includes/header.php';
?>

<div class="about-page">
    <!-- Hero Section -->
    <section class="about-hero">
        <div class="container">
            <h1>About The Advocate's Hub</h1>
            <p>Bridging the gap between clients and legal experts in Kenya</p>
        </div>
    </section>
    
    <!-- Mission Section -->
    <section class="mission-section">
        <div class="container">
            <div class="mission-grid">
                <div class="mission-content">
                    <h2>Our Mission</h2>
                    <p>To revolutionize legal access in Kenya by creating a seamless platform that connects individuals and businesses with qualified, specialized lawyers.</p>
                    <p>We believe that quality legal representation should be accessible to everyone, regardless of their location or financial status.</p>
                    
                    <div class="stats-grid">
                        <div class="stat-item">
                            <span class="stat-number">500+</span>
                            <span class="stat-label">Verified Lawyers</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">10,000+</span>
                            <span class="stat-label">Happy Clients</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">98%</span>
                            <span class="stat-label">Success Rate</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">24/7</span>
                            <span class="stat-label">Support</span>
                        </div>
                    </div>
                </div>
                <div class="mission-image">
                    <img src="assets/images/about-mission.svg" alt="Our Mission">
                </div>
            </div>
        </div>
    </section>
    
    <!-- Values Section -->
    <section class="values-section">
        <div class="container">
            <h2>Our Core Values</h2>
            <div class="values-grid">
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-balance-scale"></i>
                    </div>
                    <h3>Justice & Integrity</h3>
                    <p>We uphold the highest standards of legal ethics and professional conduct.</p>
                </div>
                
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h3>Trust & Transparency</h3>
                    <p>Building lasting relationships through honest communication and clear processes.</p>
                </div>
                
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Accessibility</h3>
                    <p>Making quality legal services available to all Kenyans, everywhere.</p>
                </div>
                
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <h3>Excellence</h3>
                    <p>Continuous improvement and innovation in legal service delivery.</p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Team Section -->
    <section class="team-section">
        <div class="container">
            <h2>Meet Our Team</h2>
            <p class="section-subtitle">CMT 209: Web Development - Group 8</p>
            
            <div class="team-grid">
                <div class="team-member">
                    <div class="member-avatar">
                        <img src="assets/images/team/oricho.jpg" alt="Oricho Sydney">
                    </div>
                    <h3>Oricho Sydney</h3>
                    <p class="member-role">Project Lead & Backend Developer</p>
                    <p class="member-bio">Leading the development of database architecture and API integration.</p>
                    <div class="member-contributions">
                        <span class="badge">Database Design</span>
                        <span class="badge">PHP Backend</span>
                        <span class="badge">API Development</span>
                    </div>
                    <div class="member-links">
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                        <a href="#"><i class="fab fa-github"></i></a>
                    </div>
                </div>
                
                <div class="team-member">
                    <div class="member-avatar">
                        <img src="assets/images/team/maingi.jpg" alt="Maingi Mwangi">
                    </div>
                    <h3>Maingi Mwangi</h3>
                    <p class="member-role">Frontend Developer</p>
                    <p class="member-bio">Creating responsive, intuitive user interfaces and interactive features.</p>
                    <div class="member-contributions">
                        <span class="badge">HTML/CSS</span>
                        <span class="badge">JavaScript</span>
                        <span class="badge">UI/UX Design</span>
                    </div>
                    <div class="member-links">
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                        <a href="#"><i class="fab fa-github"></i></a>
                    </div>
                </div>
                
                <div class="team-member">
                    <div class="member-avatar">
                        <img src="assets/images/team/akama.jpg" alt="Akama Nyanchama">
                    </div>
                    <h3>Akama Nyanchama</h3>
                    <p class="member-role">Full Stack Developer</p>
                    <p class="member-bio">Implementing authentication systems and user management features.</p>
                    <div class="member-contributions">
                        <span class="badge">User Auth</span>
                        <span class="badge">Session Management</span>
                        <span class="badge">Security</span>
                    </div>
                    <div class="member-links">
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                        <a href="#"><i class="fab fa-github"></i></a>
                    </div>
                </div>
                
                <div class="team-member">
                    <div class="member-avatar">
                        <img src="assets/images/team/wainaina.jpg" alt="Wainaina Kuria">
                    </div>
                    <h3>Wainaina Kuria</h3>
                    <p class="member-role">Database Administrator</p>
                    <p class="member-bio">Designing and optimizing database schemas and queries.</p>
                    <div class="member-contributions">
                        <span class="badge">MySQL</span>
                        <span class="badge">Query Optimization</span>
                        <span class="badge">Data Modeling</span>
                    </div>
                    <div class="member-links">
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                        <a href="#"><i class="fab fa-github"></i></a>
                    </div>
                </div>
                
                <div class="team-member">
                    <div class="member-avatar">
                        <img src="assets/images/team/emmanuel.jpg" alt="Emmanuel Njoroge">
                    </div>
                    <h3>Emmanuel Njoroge</h3>
                    <p class="member-role">DevOps & Testing</p>
                    <p class="member-bio">Ensuring code quality through testing and deployment automation.</p>
                    <div class="member-contributions">
                        <span class="badge">Testing</span>
                        <span class="badge">Deployment</span>
                        <span class="badge">Documentation</span>
                    </div>
                    <div class="member-links">
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                        <a href="#"><i class="fab fa-github"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Project Info Section -->
    <section class="project-section">
        <div class="container">
            <h2>About This Project</h2>
            <div class="project-grid">
                <div class="project-card">
                    <h3><i class="fas fa-graduation-cap"></i> Academic Context</h3>
                    <p><strong>Course:</strong> CMT 209: Web Development</p>
                    <p><strong>Institution:</strong> The Catholic University of Eastern Africa</p>
                    <p><strong>Department:</strong> Computer & Information Science</p>
                    <p><strong>Year:</strong> 2023</p>
                </div>
                
                <div class="project-card">
                    <h3><i class="fas fa-cogs"></i> Technology Stack</h3>
                    <ul>
                        <li><strong>Frontend:</strong> HTML5, CSS3, JavaScript, React</li>
                        <li><strong>Backend:</strong> PHP 8.1, MySQL/MariaDB</li>
                        <li><strong>Server:</strong> Apache/Nginx</li>
                        <li><strong>Version Control:</strong> Git/GitHub</li>
                        <li><strong>Deployment:</strong> Docker, AWS</li>
                    </ul>
                </div>
                
                <div class="project-card">
                    <h3><i class="fas fa-tasks"></i> Key Features</h3>
                    <ul>
                        <li>User Authentication & Authorization</li>
                        <li>Lawyer Directory with Advanced Filtering</li>
                        <li>Appointment Booking System</li>
                        <li>Case Management</li>
                        <li>Review & Rating System</li>
                        <li>Admin Dashboard</li>
                        <li>Responsive Design</li>
                        <li>Email Notifications</li>
                    </ul>
                </div>
                
                <div class="project-card">
                    <h3><i class="fas fa-rocket"></i> Future Enhancements</h3>
                    <ul>
                        <li>Mobile Application</li>
                        <li>Video Consultation</li>
                        <li>Payment Integration</li>
                        <li>AI Lawyer Matching</li>
                        <li>Document E-Signature</li>
                        <li>Multi-language Support</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Contact CTA -->
    <section class="cta-section">
        <div class="container">
            <h2>Have Questions About Our Project?</h2>
            <p>We'd love to hear from you! Reach out to our team for more information.</p>
            <div class="cta-buttons">
                <a href="contact.php" class="btn btn-primary btn-lg">Contact Us</a>
                <a href="https://github.com/yourusername/advocates-hub" target="_blank" class="btn btn-outline-light btn-lg">
                    <i class="fab fa-github"></i> View on GitHub
                </a>
            </div>
        </div>
    </section>
</div>

<?php require_once 'includes/footer.php'; ?>