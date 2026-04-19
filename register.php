<?php
require_once 'includes/functions.php';
startSession();

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (!preg_match('/^(09|\+639)\d{9}$/', $phone) && !preg_match('/^09\d{9}$/', $phone)) {
        $error = 'Please enter a valid Philippine mobile number (e.g., 09171234567).';
    } else {
        $conn = getDBConnection();
        
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'This email is already registered. Please use a different email or login.';
        } else {
            // Hash password and insert user
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $status = 'pending';
            $role = 'user';
            
            $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, status, role) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $name, $email, $phone, $hashedPassword, $status, $role);
            
            if ($stmt->execute()) {
                $userId = $stmt->insert_id;
                logActivity($userId, 'User registered', 'New user registration pending approval');
                $success = 'Registration successful! Your account is pending admin approval. You will be notified once approved.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
        
        $stmt->close();
        closeDBConnection($conn);
    }
}

$pageTitle = 'Sign Up';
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
                                <h2 class="fw-bold mb-3">Join ShopEase!</h2>
                                <p class="opacity-75 mb-4">Create an account to access our digital services and track your orders.</p>
                                <ul class="list-unstyled mb-4">
                                    <li class="mb-2"><i class="bi bi-check-circle me-2"></i>Professional Services</li>
                                    <li class="mb-2"><i class="bi bi-check-circle me-2"></i>Secure GCash Payments</li>
                                    <li class="mb-2"><i class="bi bi-check-circle me-2"></i>Order Tracking</li>
                                    <li class="mb-2"><i class="bi bi-check-circle me-2"></i>24/7 Support</li>
                                </ul>
                                <div class="mt-auto">
                                    <p class="mb-2">Already have an account?</p>
                                    <a href="login.php" class="btn btn-outline-light">
                                        <i class="bi bi-box-arrow-in-right me-2"></i>Login
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Form -->
                        <div class="col-lg-7">
                            <div class="card-body p-4 p-lg-5">
                                <div class="text-center mb-4">
                                    <h3 class="fw-bold">Create Account</h3>
                                    <p class="text-muted">Fill in your details to get started</p>
                                </div>
                                
                                <?php if ($error): ?>
                                    <div class="alert alert-danger">
                                        <i class="bi bi-x-circle alert-icon"></i>
                                        <?php echo $error; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($success): ?>
                                    <div class="alert alert-success">
                                        <i class="bi bi-check-circle alert-icon"></i>
                                        <?php echo $success; ?>
                                    </div>
                                    <div class="text-center mt-3">
                                        <a href="login.php" class="btn btn-primary">
                                            <i class="bi bi-box-arrow-in-right me-2"></i>Go to Login
                                        </a>
                                    </div>
                                <?php else: ?>
                                
                                <form method="POST" action="" class="needs-validation" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Full Name</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                                            <input type="text" name="name" class="form-control" placeholder="Enter your full name" required
                                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Email Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                            <input type="email" name="email" class="form-control" placeholder="Enter your email" required
                                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Phone Number</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-phone"></i></span>
                                            <input type="tel" name="phone" class="form-control phone-input" placeholder="09171234567" required maxlength="11"
                                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                                        </div>
                                        <small class="text-muted">Format: 09171234567 (11 digits)</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                            <input type="password" name="password" class="form-control" placeholder="Create a password" required minlength="6">
                                        </div>
                                        <small class="text-muted">Minimum 6 characters</small>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label">Confirm Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                            <input type="password" name="confirm_password" class="form-control" placeholder="Confirm your password" required minlength="6">
                                        </div>
                                    </div>
                                    
                                    <div class="form-check mb-4">
                                        <input class="form-check-input" type="checkbox" name="terms" id="terms" required>
                                        <label class="form-check-label text-muted" for="terms">
                                            I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                                        </label>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100 py-2">
                                        <i class="bi bi-person-plus me-2"></i>Create Account
                                    </button>
                                </form>
                                
                                <div class="text-center mt-4 d-lg-none">
                                    <p class="text-muted mb-0">Already have an account? <a href="login.php" class="text-primary fw-semibold">Login</a></p>
                                </div>
                                
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
