<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'dashboard.php');
    exit();
}

$type = $_GET['type'] ?? 'client';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $userData = [
        'username' => $_POST['username'] ?? '',
        'email' => $_POST['email'] ?? '',
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'full_name' => $_POST['full_name'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'address' => $_POST['address'] ?? '',
        'user_type' => $_POST['user_type'] ?? 'client'
    ];
    
    // Validate input
    $errors = [];
    
    if (empty($userData['username'])) {
        $errors[] = 'Username is required';
    } elseif (strlen($userData['username']) < 3) {
        $errors[] = 'Username must be at least 3 characters';
    }
    
    if (empty($userData['email'])) {
        $errors[] = 'Email is required';
    } elseif (!filter_var($userData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    if (empty($userData['password'])) {
        $errors[] = 'Password is required';
    } elseif (strlen($userData['password']) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }
    
    if ($userData['password'] !== $userData['confirm_password']) {
        $errors[] = 'Passwords do not match';
    }
    
    if (empty($userData['full_name'])) {
        $errors[] = 'Full name is required';
    }
    
    if ($userData['user_type'] == 'lawyer') {
        if (empty($_POST['specialization'])) {
            $errors[] = 'Specialization is required';
        }
        if (empty($_POST['license_number'])) {
            $errors[] = 'License number is required';
        }
        $userData['specialization'] = $_POST['specialization'];
        $userData['license_number'] = $_POST['license_number'];
    }
    
    if (empty($errors)) {
        $result = register($userData);
        
        if ($result['success']) {
            $_SESSION['success'] = 'Registration successful! Welcome to Advocate\'s Hub.';
            header('Location: ' . BASE_URL . 'dashboard.php');
            exit();
        } else {
            $error = $result['message'];
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$page_title = 'Register as ' . ucfirst($type);
require_once 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card register-card">
        <div class="auth-header">
            <i class="fas fa-balance-scale"></i>
            <h2>Create Account</h2>
            <p>Join The Advocate's Hub today</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="account-type-tabs">
            <a href="?type=client" class="tab <?php echo $type == 'client' ? 'active' : ''; ?>">
                <i class="fas fa-user"></i>
                Client
            </a>
            <a href="?type=lawyer" class="tab <?php echo $type == 'lawyer' ? 'active' : ''; ?>">
                <i class="fas fa-user-tie"></i>
                Lawyer
            </a>
        </div>
        
        <form method="POST" action="?type=<?php echo $type; ?>" class="auth-form">
            <input type="hidden" name="user_type" value="<?php echo $type; ?>">
            
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" id="full_name" name="full_name" class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" 
                           placeholder="Enter your full name" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-group">
                        <i class="fas fa-at"></i>
                        <input type="text" id="username" name="username" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                               placeholder="Choose a username" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                               placeholder="Enter your email" required>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <div class="input-group">
                    <i class="fas fa-phone"></i>
                    <input type="tel" id="phone" name="phone" class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" 
                           placeholder="e.g., +254 712 345 678">
                </div>
            </div>
            
            <?php if ($type == 'lawyer'): ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="specialization">Specialization</label>
                        <div class="input-group">
                            <i class="fas fa-gavel"></i>
                            <select id="specialization" name="specialization" class="form-control" required>
                                <option value="">Select specialization</option>
                                <option value="company" <?php echo ($_POST['specialization'] ?? '') == 'company' ? 'selected' : ''; ?>>Company Law</option>
                                <option value="criminal" <?php echo ($_POST['specialization'] ?? '') == 'criminal' ? 'selected' : ''; ?>>Criminal Law</option>
                                <option value="family" <?php echo ($_POST['specialization'] ?? '') == 'family' ? 'selected' : ''; ?>>Family Law</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="license_number">License Number</label>
                        <div class="input-group">
                            <i class="fas fa-id-card"></i>
                            <input type="text" id="license_number" name="license_number" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['license_number'] ?? ''); ?>" 
                                   placeholder="e.g., LSC/2023/001" required>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label for="address">Address</label>
                <div class="input-group">
                    <i class="fas fa-map-marker-alt"></i>
                    <textarea id="address" name="address" class="form-control" 
                              rows="2" placeholder="Enter your address"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" class="form-control" 
                               placeholder="Min. 6 characters" required>
                        <button type="button" class="toggle-password" data-target="password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                               placeholder="Confirm your password" required>
                        <button type="button" class="toggle-password" data-target="confirm_password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label class="checkbox-container">
                    <input type="checkbox" name="terms" required>
                    <span class="checkmark"></span>
                    I agree to the <a href="terms-of-service.php" target="_blank">Terms of Service</a> and 
                    <a href="privacy-policy.php" target="_blank">Privacy Policy</a>
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">
                Create <?php echo ucfirst($type); ?> Account
            </button>
        </form>
        
        <div class="auth-footer">
            <p>Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.toggle-password').forEach(button => {
    button.addEventListener('click', function() {
        const target = this.getAttribute('data-target');
        const password = document.getElementById(target);
        const icon = this.querySelector('i');
        
        if (password.type === 'password') {
            password.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            password.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>