<?php
$pageTitle = 'Home';
require_once 'includes/header.php';
require_once 'includes/functions.php';

// Get stats for hero section
$stats = getDashboardStats();
$products = array_slice(getAllProducts(), 0, 4);
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="hero-title fade-in">Digital Services<br>Made Simple</h1>
                <p class="hero-subtitle fade-in">Professional web design, development, and digital marketing services. Secure payments via GCash.</p>
                <div class="d-flex gap-3 flex-wrap fade-in">
                    <a href="products.php" class="btn btn-light btn-lg">
                        <i class="bi bi-grid me-2"></i>Browse Services
                    </a>
                    <?php if (!isLoggedIn()): ?>
                    <a href="register.php" class="btn btn-outline-light btn-lg">
                        <i class="bi bi-person-plus me-2"></i>Get Started
                    </a>
                    <?php endif; ?>
                </div>
                <div class="row mt-5 g-3 fade-in">
                    <div class="col-4">
                        <div class="text-center">
                            <h3 class="fw-bold mb-0"><?php echo $stats['total_products']; ?>+</h3>
                            <small class="opacity-75">Services</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="text-center">
                            <h3 class="fw-bold mb-0"><?php echo $stats['total_users']; ?>+</h3>
                            <small class="opacity-75">Happy Clients</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="text-center">
                            <h3 class="fw-bold mb-0"><?php echo $stats['total_orders']; ?>+</h3>
                            <small class="opacity-75">Orders</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-block">
                <div class="text-center">
                    <img src="assets/images/hero-illustration.svg" alt="Digital Services" class="img-fluid" style="max-height: 400px;" onerror="this.style.display='none'">
                    <div class="d-inline-flex align-items-center justify-content-center bg-white bg-opacity-10 rounded-4 p-5" style="width: 350px; height: 350px;">
                        <i class="bi bi-shop-window display-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Why Choose ShopEase?</h2>
            <p class="text-muted">We provide quality digital services with a seamless experience</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card h-100">
                    <div class="feature-icon bg-primary bg-opacity-10 text-primary mx-auto">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h5 class="fw-bold">Secure Payments</h5>
                    <p class="text-muted mb-0">Pay safely using GCash. Upload your payment proof and we'll verify it within 24 hours.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card h-100">
                    <div class="feature-icon bg-success bg-opacity-10 text-success mx-auto">
                        <i class="bi bi-lightning-charge"></i>
                    </div>
                    <h5 class="fw-bold">Fast Delivery</h5>
                    <p class="text-muted mb-0">Quick turnaround time for all projects. Track your order status in real-time.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card h-100">
                    <div class="feature-icon bg-info bg-opacity-10 text-info mx-auto">
                        <i class="bi bi-headset"></i>
                    </div>
                    <h5 class="fw-bold">24/7 Support</h5>
                    <p class="text-muted mb-0">Our team is always ready to help. Get assistance whenever you need it.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Services -->
<section class="py-5 bg-white">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h2 class="fw-bold mb-1">Featured Services</h2>
                <p class="text-muted mb-0">Browse our most popular digital services</p>
            </div>
            <a href="products.php" class="btn btn-primary">
                View All<i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>
        <div class="row g-4">
            <?php foreach ($products as $product): ?>
            <div class="col-lg-3 col-md-6">
                <div class="product-card">
                    <div class="product-image-wrapper">
                        <?php if ($product['image'] && file_exists($product['image'])): ?>
                            <img src="<?php echo htmlspecialchars($product['image']); ?>" class="product-image" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center bg-light" style="height: 220px;">
                                <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="p-3">
                        <span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span>
                        <h5 class="fw-bold mt-2 mb-1"><?php echo htmlspecialchars($product['name']); ?></h5>
                        <p class="text-muted small mb-3" style="height: 40px; overflow: hidden;"><?php echo htmlspecialchars(substr($product['description'], 0, 80)); ?>...</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="product-price"><?php echo formatPrice($product['price']); ?></span>
                            <a href="products.php" class="btn btn-primary btn-sm">Order Now</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="py-5">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="fw-bold">How It Works</h2>
            <p class="text-muted">Get started in 4 simple steps</p>
        </div>
        <div class="row g-4">
            <div class="col-md-3">
                <div class="text-center">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle mb-3" style="width: 60px; height: 60px; font-size: 1.5rem; font-weight: 700;">1</div>
                    <h5 class="fw-bold">Create Account</h5>
                    <p class="text-muted mb-0">Sign up and wait for admin approval to access your account.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle mb-3" style="width: 60px; height: 60px; font-size: 1.5rem; font-weight: 700;">2</div>
                    <h5 class="fw-bold">Choose Service</h5>
                    <p class="text-muted mb-0">Browse our catalog and select the service that fits your needs.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle mb-3" style="width: 60px; height: 60px; font-size: 1.5rem; font-weight: 700;">3</div>
                    <h5 class="fw-bold">Pay via GCash</h5>
                    <p class="text-muted mb-0">Upload your GCash payment screenshot as proof of payment.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle mb-3" style="width: 60px; height: 60px; font-size: 1.5rem; font-weight: 700;">4</div>
                    <h5 class="fw-bold">Get Delivered</h5>
                    <p class="text-muted mb-0">Receive your completed project with quality assurance.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5">
    <div class="container">
        <div class="card border-0" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white;">
            <div class="card-body p-5 text-center">
                <h2 class="fw-bold mb-3">Ready to Get Started?</h2>
                <p class="mb-4 opacity-75">Join thousands of satisfied customers who trust ShopEase for their digital needs.</p>
                <div class="d-flex gap-3 justify-content-center flex-wrap">
                    <?php if (isLoggedIn()): ?>
                        <a href="products.php" class="btn btn-light btn-lg">
                            <i class="bi bi-grid me-2"></i>Browse Services
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-light btn-lg">
                            <i class="bi bi-person-plus me-2"></i>Create Account
                        </a>
                        <a href="login.php" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
