<?php
require_once 'includes/functions.php';
startSession();

$pageTitle = 'Services';

$conn = getDBConnection();

// Get all active products
$result = $conn->query("SELECT * FROM products WHERE status = 'active' ORDER BY created_at DESC");
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Get categories for filter
$result = $conn->query("SELECT DISTINCT category FROM products WHERE status = 'active' ORDER BY category");
$categories = [];
while ($row = $result->fetch_assoc()) {
    $categories[] = $row['category'];
}

closeDBConnection($conn);

require_once 'includes/header.php';
?>

<div class="container py-4">
    <!-- Page Header -->
    <div class="text-center mb-5">
        <h2 class="fw-bold">Our Services</h2>
        <p class="text-muted">Browse and order professional digital services</p>
    </div>
    
    <!-- Search and Filter -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" id="productSearch" class="form-control" placeholder="Search services...">
            </div>
        </div>
        <div class="col-md-6">
            <div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-primary active" data-filter="all">All</button>
                <?php foreach ($categories as $cat): ?>
                <button class="btn btn-outline-primary" data-filter="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Products Grid -->
    <div class="row g-4" id="productsGrid">
        <?php foreach ($products as $product): ?>
        <div class="col-lg-4 col-md-6 product-item" data-category="<?php echo htmlspecialchars($product['category']); ?>">
            <div class="product-card h-100">
                <div class="product-image-wrapper">
                    <?php if ($product['image'] && file_exists($product['image'])): ?>
                        <img src="<?php echo htmlspecialchars($product['image']); ?>" class="product-image" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <?php else: ?>
                        <div class="d-flex align-items-center justify-content-center bg-light" style="height: 220px;">
                            <i class="bi bi-briefcase text-primary" style="font-size: 4rem;"></i>
                        </div>
                    <?php endif; ?>
                    <div class="position-absolute top-0 end-0 p-2">
                        <span class="badge bg-primary"><?php echo htmlspecialchars($product['category']); ?></span>
                    </div>
                </div>
                <div class="p-4">
                    <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($product['name']); ?></h5>
                    <p class="text-muted small mb-3" style="min-height: 60px;"><?php echo htmlspecialchars($product['description']); ?></p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="product-price"><?php echo formatPrice($product['price']); ?></span>
                        <button class="btn btn-primary btn-sm" onclick="openOrderModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars(addslashes($product['name'])); ?>', <?php echo $product['price']; ?>)">
                            <i class="bi bi-cart-plus me-1"></i>Order Now
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <?php if (empty($products)): ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <h5>No services available</h5>
            <p>Check back later for new services.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Order Modal -->
<div class="modal fade" id="orderModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-cart-plus me-2"></i>Place Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="checkout.php" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="product_id" id="orderProductId">
                    
                    <!-- Product Summary -->
                    <div class="alert alert-primary d-flex align-items-center mb-4">
                        <i class="bi bi-info-circle me-3 fs-4"></i>
                        <div>
                            <h6 class="fw-bold mb-0" id="orderProductName"></h6>
                            <p class="mb-0" id="orderProductPrice"></p>
                        </div>
                    </div>
                    
                    <?php if (!isLoggedIn()): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            Please <a href="login.php" class="alert-link">login</a> or <a href="register.php" class="alert-link">register</a> to place an order.
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Your Name</label>
                                <input type="text" name="customer_name" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="customer_phone" class="form-control phone-input" required maxlength="11">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Delivery Address / Notes</label>
                                <textarea name="customer_address" class="form-control" rows="2" placeholder="Enter delivery details or project requirements..."></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Quantity</label>
                                <input type="number" name="quantity" class="form-control" value="1" min="1" max="10" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Additional Notes</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Any special requirements..."></textarea>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <?php if (isLoggedIn()): ?>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-arrow-right me-2"></i>Proceed to Payment
                    </button>
                    <?php else: ?>
                    <a href="login.php" class="btn btn-primary">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Login to Continue
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Product search
document.getElementById('productSearch').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    document.querySelectorAll('.product-item').forEach(item => {
        const text = item.textContent.toLowerCase();
        item.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// Category filter
document.querySelectorAll('[data-filter]').forEach(btn => {
    btn.addEventListener('click', function() {
        // Update active state
        document.querySelectorAll('[data-filter]').forEach(b => {
            b.classList.remove('btn-primary', 'active');
            b.classList.add('btn-outline-primary');
        });
        this.classList.remove('btn-outline-primary');
        this.classList.add('btn-primary', 'active');
        
        // Filter items
        const filter = this.dataset.filter;
        document.querySelectorAll('.product-item').forEach(item => {
            if (filter === 'all' || item.dataset.category === filter) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    });
});

function openOrderModal(productId, productName, productPrice) {
    document.getElementById('orderProductId').value = productId;
    document.getElementById('orderProductName').textContent = productName;
    document.getElementById('orderProductPrice').textContent = 'PHP ' + productPrice.toLocaleString('en-US', {minimumFractionDigits: 2});
    
    const modal = new bootstrap.Modal(document.getElementById('orderModal'));
    modal.show();
}
</script>

<?php require_once 'includes/footer.php'; ?>
