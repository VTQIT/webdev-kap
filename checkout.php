<?php
require_once 'includes/auth_check.php';
require_once 'includes/functions.php';

$pageTitle = 'Checkout';

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = intval($_POST['product_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);
    $customerName = sanitize($_POST['customer_name'] ?? '');
    $customerPhone = sanitize($_POST['customer_phone'] ?? '');
    $customerAddress = sanitize($_POST['customer_address'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Get product details
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$product) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Product not found.'];
        redirect('products.php');
    }
    
    $totalAmount = $product['price'] * $quantity;
    $userId = $_SESSION['user_id'];
    $status = 'pending';
    
    // Handle payment proof upload
    $paymentProof = null;
    if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['tmp_name']) {
        $upload = uploadImage($_FILES['payment_proof'], 'uploads/payments/');
        if ($upload['success']) {
            $paymentProof = $upload['path'];
        }
    }
    
    // Insert order
    $stmt = $conn->prepare("INSERT INTO orders (user_id, product_id, quantity, total_amount, status, payment_proof, customer_name, customer_phone, customer_address, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiidssssss", $userId, $productId, $quantity, $totalAmount, $status, $paymentProof, $customerName, $customerPhone, $customerAddress, $notes);
    
    if ($stmt->execute()) {
        $orderId = $stmt->insert_id;
        logActivity($userId, 'Order placed', "Order #{$orderId} for {$product['name']}");
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Order placed successfully! Your order is pending payment verification.'];
        redirect('orders.php');
    } else {
        $error = 'Failed to place order. Please try again.';
    }
    $stmt->close();
} else {
    // GET request - show checkout page
    $productId = intval($_GET['product'] ?? 0);
    
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$product) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Product not found.'];
        redirect('products.php');
    }
}

closeDBConnection($conn);

require_once 'includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4 justify-content-center">
        <div class="col-lg-8">
            <h3 class="fw-bold mb-4"><i class="bi bi-credit-card me-2"></i>Checkout</h3>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="row g-4">
                <!-- Order Summary -->
                <div class="col-md-5">
                    <div class="card sticky-top" style="top: 100px;">
                        <div class="card-header">
                            <h6 class="fw-bold mb-0">Order Summary</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <?php if ($product['image'] && file_exists($product['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($product['image']); ?>" class="rounded me-3" style="width: 60px; height: 60px; object-fit: cover;" alt="">
                                <?php else: ?>
                                    <div class="bg-light rounded me-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                        <i class="bi bi-briefcase text-primary"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($product['name']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($product['category']); ?></small>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Price</span>
                                <span><?php echo formatPrice($product['price']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Quantity</span>
                                <span id="summaryQuantity">1</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold">Total</span>
                                <span class="fw-bold text-primary" id="summaryTotal"><?php echo formatPrice($product['price']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Checkout Form -->
                <div class="col-md-7">
                    <form method="POST" action="" enctype="multipart/form-data" id="checkoutForm">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        
                        <!-- Customer Details -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="fw-bold mb-0"><i class="bi bi-person me-2"></i>Customer Details</h6>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="customer_name" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" name="customer_phone" class="form-control phone-input" required maxlength="11" placeholder="09171234567">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Address / Project Details</label>
                                        <textarea name="customer_address" class="form-control" rows="2" placeholder="Enter your address or project requirements..."></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Quantity</label>
                                        <input type="number" name="quantity" class="form-control" value="1" min="1" max="10" required id="quantityInput">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Additional Notes</label>
                                        <textarea name="notes" class="form-control" rows="2" placeholder="Any special requirements..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- GCash Payment -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="fw-bold mb-0"><i class="bi bi-phone me-2"></i>GCash Payment</h6>
                            </div>
                            <div class="card-body">
                                <!-- GCash Info -->
                                <div class="gcash-payment-box mb-4">
                                    <div class="gcash-logo"><i class="bi bi-phone me-2"></i>GCash</div>
                                    <p class="mb-2">Scan the QR code or send payment to:</p>
                                    <div class="qr-code-container mb-3">
                                        <?php if (file_exists('assets/images/gcash-qr.jpg')): ?>
                                            <img src="assets/images/gcash-qr.jpg" alt="GCash QR Code" style="max-width: 180px;">
                                        <?php else: ?>
                                            <div class="text-center text-dark">
                                                <i class="bi bi-qr-code" style="font-size: 4rem;"></i>
                                                <p class="mb-0 small mt-2">GCash QR Code</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="gcash-number">
                                        <i class="bi bi-phone me-2"></i>0917-123-4567
                                    </div>
                                    <p class="mb-0 mt-2 small opacity-75">Account Name: ShopEase Services</p>
                                </div>
                                
                                <!-- Payment Proof Upload -->
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Upload Payment Screenshot <span class="text-danger">*</span></label>
                                    <div class="border border-dashed rounded p-4 text-center" style="border-style: dashed !important;">
                                        <input type="file" name="payment_proof" class="form-control image-input" accept="image/*" required 
                                               data-preview="paymentPreview" id="paymentProofInput" style="display: none;">
                                        <label for="paymentProofInput" style="cursor: pointer;">
                                            <i class="bi bi-cloud-upload fs-1 text-muted"></i>
                                            <p class="mb-1">Click to upload GCash payment screenshot</p>
                                            <small class="text-muted">JPG, PNG, GIF up to 5MB</small>
                                        </label>
                                        <img id="paymentPreview" class="img-fluid mt-3 rounded" style="max-height: 200px; display: none;">
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    After sending payment via GCash, please take a screenshot of the confirmation and upload it here. Admin will verify your payment within 24 hours.
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-check-lg me-2"></i>Place Order
                            </button>
                            <a href="products.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Back to Services
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Update order summary when quantity changes
document.getElementById('quantityInput').addEventListener('input', function() {
    const qty = parseInt(this.value) || 1;
    const price = <?php echo $product['price']; ?>;
    const total = qty * price;
    
    document.getElementById('summaryQuantity').textContent = qty;
    document.getElementById('summaryTotal').textContent = 'PHP ' + total.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
});

// Show file name when selected
document.getElementById('paymentProofInput').addEventListener('change', function() {
    if (this.files && this.files[0]) {
        const label = this.closest('label') || this.nextElementSibling;
        const img = document.getElementById('paymentPreview');
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            img.style.display = 'block';
        };
        reader.readAsDataURL(this.files[0]);
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
