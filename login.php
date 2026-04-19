<?php
require_once 'includes/functions.php';
startSession();

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $conn = getDBConnection();
        
        // Check in users table
        $stmt = $conn->prepare("SELECT id, name, email, password, status, role FROM users WHERE email = ? AND role = 'user'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                if ($user['status'] === 'approved') {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_status'] = $user['status'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    logActivity($user['id'], 'User logged in', 'Successful login');
                    
                    $_SESSION['toast'] = ['type' => 'success', 'message' => 'Welcome back, ' . $user['name'] . '!'];
                    redirect('dashboard.php');
                } elseif ($user['status'] === 'pending') {
                    $error = 'Your account is awaiting admin approval. Please wait for the admin to approve your account.';
                } elseif ($user['status'] === 'rejected') {
                    $error = 'Your account has been rejected. Please contact support for more information.';
                } elseif ($user['status'] === 'deactivated') {
                    $error = 'Your account has been deactivated. Please contact support.';
                }
            } else {
                $error = 'Invalid email or password.';
            }
        } else {
            $error = 'Invalid email or password.';
        }
        
        $stmt->close();
        closeDBConnection($conn);
    }
}

$pageTitle = 'Login';
require_once 'includes/header.php';
?>

<div class="auth-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="auth-card">
                    <div class="row g-0">
                        <!-- Sidebar -->
                        <div class="col-lg-5 auth-sidebar d-none d-lg-flex">
                            <div>
                                <h2 class="fw-bold mb-3">Welcome Back!</h2>
                                <p class="opacity-75 mb-4">Login to access your dashboard, track orders, and manage your account.</p>
                                <div class="mt-auto">
                                    <p class="mb-2">Don't have an account?</p>
                                    <a href="register.php" class="btn btn-outline-light">
                                        <i class="bi bi-person-plus me-2"></i>Sign Up
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Form -->
                        <div class="col-lg-7">
                            <div class="card-body p-4 p-lg-5">
                                <div class="text-center mb-4">
                                    <h3 class="fw-bold">Login</h3>
                                    <p class="text-muted">Enter your credentials to continue</p>
                                </div>
                                
                                <?php if ($error): ?>
                                    <div class="alert alert-danger">
                                        <i class="bi bi-x-circle alert-icon"></i>
                                        <?php echo $error; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST" action="" class="needs-validation" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Email Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                            <input type="email" name="email" class="form-control" placeholder="Enter your email" required 
                                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                            <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="remember" id="remember">
                                            <label class="form-check-label text-muted" for="remember">Remember me</label>
                                        </div>
                                        <a href="#" class="text-primary text-decoration-none small" onclick="showToast('Contact admin to reset your password', 'info')">Forgot password?</a>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100 py-2">
                                        <i class="bi bi-box-arrow-in-right me-2"></i>Login
                                    </button>
                                </form>
                                
                                <div class="text-center mt-4 d-lg-none">
                                    <p class="text-muted mb-0">Don't have an account? <a href="register.php" class="text-primary fw-semibold">Sign Up</a></p>
                                </div>
                                
                                <div class="mt-4 p-3 bg-light rounded">
                                    <small class="text-muted">
                                        <i class="bi bi-info-circle me-1"></i>
                                        <strong>Demo:</strong> Use email <code>john@example.com</code> with password <code>password</code>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
