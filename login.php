<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        $result = login($email, $password, $remember);
        
        if ($result['success']) {
            $_SESSION['success'] = 'Welcome back, ' . $_SESSION['full_name'] . '!';
            
            // Redirect based on user type
            switch ($_SESSION['user_type']) {
                case 'admin':
                    header('Location: ' . BASE_URL . 'admin/index.php');
                    break;
                case 'lawyer':
                    header('Location: ' . BASE_URL . 'lawyer-dashboard.php');
                    break;
                default:
                    header('Location: ' . BASE_URL . 'dashboard.php');
            }
            exit();
        } else {
            $error = $result['message'];
        }
    }
}

$page_title = 'Login';
require_once 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <i class="fas fa-balance-scale"></i>
            <h2>Welcome Back</h2>
            <p>Login to your Advocate's Hub account</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label for="email">Email Address</label>
                <div class="input-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                           placeholder="Enter your email" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="Enter your password" required>
                    <button type="button" class="toggle-password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            
            <div class="form-row">
                <label class="checkbox-container">
                    <input type="checkbox" name="remember" <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>>
                    <span class="checkmark"></span>
                    Remember me
                </label>
                <a href="forgot-password.php" class="forgot-link">Forgot Password?</a>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
        
        <div class="auth-footer">
            <p>Don't have an account? <a href="register.php">Sign up</a></p>
        </div>
        
        <div class="demo-accounts">
            <h4>Demo Accounts</h4>
            <div class="demo-grid">
                <div class="demo-item">
                    <span class="badge">Client</span>
                    <code>client@example.com</code>
                    <span class="password">password</span>
                </div>
                <div class="demo-item">
                    <span class="badge">Lawyer</span>
                    <code>lawyer@example.com</code>
                    <span class="password">password</span>
                </div>
                <div class="demo-item">
                    <span class="badge">Admin</span>
                    <code>admin@example.com</code>
                    <span class="password">password</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelector('.toggle-password').addEventListener('click', function() {
    const password = document.getElementById('password');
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
</script>

<?php require_once 'includes/footer.php'; ?>