<?php
require_once 'includes/auth_check.php';
require_once 'includes/functions.php';

$pageTitle = 'My Orders';

$userId = $_SESSION['user_id'];
$orders = getUserOrders($userId);

require_once 'includes/header.php';
?>

<div class="container py-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">My Orders</h3>
            <p class="text-muted mb-0">Track and manage your orders</p>
        </div>
        <a href="products.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-2"></i>New Order
        </a>
    </div>
    
    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="stat-card text-center">
                <div class="stat-value h4"><?php echo count($orders); ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card text-center">
                <div class="stat-value h4 text-warning"><?php echo count(array_filter($orders, fn($o) => $o['status'] === 'pending')); ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card text-center">
                <div class="stat-value h4 text-info"><?php echo count(array_filter($orders, fn($o) => $o['status'] === 'paid')); ?></div>
                <div class="stat-label">Paid</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card text-center">
                <div class="stat-value h4 text-success"><?php echo count(array_filter($orders, fn($o) => $o['status'] === 'completed')); ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>
    </div>
    
    <!-- Orders List -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="fw-bold mb-0">All Orders</h5>
            <div class="input-group" style="max-width: 300px;">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" id="orderSearch" class="form-control form-control-sm" placeholder="Search orders...">
            </div>
        </div>
        <div class="card-body p-0">
            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <i class="bi bi-bag-x"></i>
                    <h5>No orders yet</h5>
                    <p>You haven't placed any orders yet.</p>
                    <a href="products.php" class="btn btn-primary">Browse Services</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="ordersTable">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Service</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><span class="fw-semibold">#<?php echo $order['id']; ?></span></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($order['product_image'] && file_exists($order['product_image'])): ?>
                                            <img src="<?php echo htmlspecialchars($order['product_image']); ?>" class="rounded me-2" style="width: 40px; height: 40px; object-fit: cover;" alt="">
                                        <?php else: ?>
                                            <div class="bg-light rounded me-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="bi bi-briefcase text-muted small"></i>
                                            </div>
                                        <?php endif; ?>
                                        <span><?php echo htmlspecialchars($order['product_name']); ?></span>
                                    </div>
                                </td>
                                <td class="fw-semibold"><?php echo formatPrice($order['total_amount']); ?></td>
                                <td><?php echo getStatusBadge($order['status']); ?></td>
                                <td>
                                    <?php if ($order['payment_proof']): ?>
                                        <span class="badge bg-success"><i class="bi bi-check me-1"></i>Uploaded</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="openModal('orderModal<?php echo $order['id']; ?>')">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Order Detail Modals -->
<?php foreach ($orders as $order): ?>
<div class="modal fade" id="orderModal<?php echo $order['id']; ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Order #<?php echo $order['id']; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="text-muted small">Service</label>
                        <p class="fw-semibold mb-0"><?php echo htmlspecialchars($order['product_name']); ?></p>
                    </div>
                    <div class="col-6">
                        <label class="text-muted small">Quantity</label>
                        <p class="mb-0"><?php echo $order['quantity']; ?></p>
                    </div>
                    <div class="col-6">
                        <label class="text-muted small">Total Amount</label>
                        <p class="fw-bold text-primary mb-0"><?php echo formatPrice($order['total_amount']); ?></p>
                    </div>
                    <div class="col-6">
                        <label class="text-muted small">Status</label>
                        <div><?php echo getStatusBadge($order['status']); ?></div>
                    </div>
                    <div class="col-6">
                        <label class="text-muted small">Order Date</label>
                        <p class="mb-0"><?php echo date('F d, Y', strtotime($order['created_at'])); ?></p>
                    </div>
                    <div class="col-6">
                        <label class="text-muted small">Customer Name</label>
                        <p class="mb-0"><?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></p>
                    </div>
                    
                    <?php if ($order['customer_address']): ?>
                    <div class="col-12">
                        <label class="text-muted small">Address / Details</label>
                        <p class="mb-0"><?php echo htmlspecialchars($order['customer_address']); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($order['notes']): ?>
                    <div class="col-12">
                        <label class="text-muted small">Notes</label>
                        <p class="mb-0"><?php echo htmlspecialchars($order['notes']); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($order['payment_proof']): ?>
                    <div class="col-12">
                        <label class="text-muted small">Payment Proof</label>
                        <div class="mt-2">
                            <img src="<?php echo htmlspecialchars($order['payment_proof']); ?>" class="img-fluid rounded border" style="max-height: 300px;" alt="Payment Proof">
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Timeline -->
                <div class="mt-4">
                    <label class="text-muted small mb-2">Order Progress</label>
                    <div class="timeline">
                        <div class="timeline-item <?php echo in_array($order['status'], ['pending', 'paid', 'completed']) ? 'completed' : ''; ?>">
                            <h6 class="fw-semibold mb-0">Order Placed</h6>
                            <small class="text-muted">Your order has been received</small>
                        </div>
                        <div class="timeline-item <?php echo in_array($order['status'], ['paid', 'completed']) ? 'completed' : 'pending'; ?>">
                            <h6 class="fw-semibold mb-0">Payment Verified</h6>
                            <small class="text-muted">Admin verifies your payment</small>
                        </div>
                        <div class="timeline-item <?php echo $order['status'] === 'completed' ? 'completed' : 'pending'; ?>">
                            <h6 class="fw-semibold mb-0">Completed</h6>
                            <small class="text-muted">Your order is ready</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
// Search orders
document.getElementById('orderSearch').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    document.querySelectorAll('#ordersTable tbody tr').forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
