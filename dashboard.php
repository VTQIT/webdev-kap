<?php
require_once 'includes/auth_check.php';
require_once 'includes/functions.php';

$pageTitle = 'Dashboard';
require_once 'includes/header.php';

$user = getUserById($_SESSION['user_id']);
$orders = getUserOrders($_SESSION['user_id']);
$recentOrders = array_slice($orders, 0, 5);

// Calculate stats
$totalOrders = count($orders);
$pendingOrders = count(array_filter($orders, fn($o) => $o['status'] === 'pending'));
$completedOrders = count(array_filter($orders, fn($o) => $o['status'] === 'completed'));
$totalSpent = array_sum(array_map(fn($o) => $o['total_amount'], array_filter($orders, fn($o) => $o['status'] === 'completed')));
?>

<div class="container py-4">
    <!-- Welcome Banner -->
    <div class="welcome-banner">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h2 class="fw-bold mb-1">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
                <p class="mb-0 opacity-75">Here's what's happening with your orders.</p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <a href="products.php" class="btn btn-light">
                    <i class="bi bi-plus-lg me-2"></i>New Order
                </a>
            </div>
        </div>
    </div>
    
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-bag"></i>
                </div>
                <div class="stat-value"><?php echo $totalOrders; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div class="stat-value"><?php echo $pendingOrders; ?></div>
                <div class="stat-label">Pending Orders</div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div class="stat-value"><?php echo $completedOrders; ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div class="stat-value"><?php echo number_format($totalSpent); ?></div>
                <div class="stat-label">Total Spent (PHP)</div>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Recent Orders -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>Recent Orders</h5>
                    <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentOrders)): ?>
                        <div class="empty-state">
                            <i class="bi bi-bag-x"></i>
                            <h5>No orders yet</h5>
                            <p>Browse our services and place your first order!</p>
                            <a href="products.php" class="btn btn-primary">Browse Services</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Service</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if ($order['product_image'] && file_exists($order['product_image'])): ?>
                                                    <img src="<?php echo htmlspecialchars($order['product_image']); ?>" class="rounded me-2" style="width: 40px; height: 40px; object-fit: cover;" alt="">
                                                <?php else: ?>
                                                    <div class="bg-light rounded me-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                        <i class="bi bi-image text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <span class="fw-medium"><?php echo htmlspecialchars($order['product_name']); ?></span>
                                            </div>
                                        </td>
                                        <td class="fw-semibold"><?php echo formatPrice($order['total_amount']); ?></td>
                                        <td><?php echo getStatusBadge($order['status']); ?></td>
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
        
        <!-- Profile Summary -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-body text-center">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 rounded-circle mb-3" style="width: 80px; height: 80px;">
                        <i class="bi bi-person text-primary" style="font-size: 2rem;"></i>
                    </div>
                    <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($user['name']); ?></h5>
                    <p class="text-muted mb-2"><?php echo htmlspecialchars($user['email']); ?></p>
                    <span class="badge bg-success mb-3"><?php echo ucfirst($user['status']); ?></span>
                    <div class="d-grid">
                        <a href="profile.php" class="btn btn-outline-primary">
                            <i class="bi bi-pencil me-2"></i>Edit Profile
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h6 class="fw-bold mb-0"><i class="bi bi-lightning me-2"></i>Quick Actions</h6>
                </div>
                <div class="list-group list-group-flush">
                    <a href="products.php" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                        <div class="bg-primary bg-opacity-10 text-primary rounded p-2 me-3">
                            <i class="bi bi-grid"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-semibold">Browse Services</h6>
                            <small class="text-muted">View all available services</small>
                        </div>
                        <i class="bi bi-chevron-right ms-auto text-muted"></i>
                    </a>
                    <a href="orders.php" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                        <div class="bg-success bg-opacity-10 text-success rounded p-2 me-3">
                            <i class="bi bi-bag"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-semibold">My Orders</h6>
                            <small class="text-muted">Track your orders</small>
                        </div>
                        <i class="bi bi-chevron-right ms-auto text-muted"></i>
                    </a>
                    <a href="profile.php" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                        <div class="bg-info bg-opacity-10 text-info rounded p-2 me-3">
                            <i class="bi bi-person"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-semibold">Profile Settings</h6>
                            <small class="text-muted">Update your information</small>
                        </div>
                        <i class="bi bi-chevron-right ms-auto text-muted"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Order Detail Modals -->
<?php foreach ($recentOrders as $order): ?>
<div class="modal fade" id="orderModal<?php echo $order['id']; ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Order Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="text-muted small">Service</label>
                    <p class="fw-semibold mb-0"><?php echo htmlspecialchars($order['product_name']); ?></p>
                </div>
                <div class="mb-3">
                    <label class="text-muted small">Amount</label>
                    <p class="fw-semibold mb-0"><?php echo formatPrice($order['total_amount']); ?></p>
                </div>
                <div class="mb-3">
                    <label class="text-muted small">Status</label>
                    <p class="mb-0"><?php echo getStatusBadge($order['status']); ?></p>
                </div>
                <div class="mb-3">
                    <label class="text-muted small">Order Date</label>
                    <p class="mb-0"><?php echo date('F d, Y h:i A', strtotime($order['created_at'])); ?></p>
                </div>
                <?php if ($order['notes']): ?>
                <div class="mb-3">
                    <label class="text-muted small">Notes</label>
                    <p class="mb-0"><?php echo htmlspecialchars($order['notes']); ?></p>
                </div>
                <?php endif; ?>
                
                <!-- Timeline -->
                <div class="mt-4">
                    <label class="text-muted small mb-2">Order Progress</label>
                    <div class="timeline">
                        <div class="timeline-item <?php echo in_array($order['status'], ['pending', 'paid', 'completed']) ? 'completed' : ''; ?>">
                            <h6 class="fw-semibold mb-1">Order Placed</h6>
                            <small class="text-muted">Your order has been received</small>
                        </div>
                        <div class="timeline-item <?php echo in_array($order['status'], ['paid', 'completed']) ? 'completed' : 'pending'; ?>">
                            <h6 class="fw-semibold mb-1">Payment Confirmed</h6>
                            <small class="text-muted">Admin verifies your payment</small>
                        </div>
                        <div class="timeline-item <?php echo $order['status'] === 'completed' ? 'completed' : 'pending'; ?>">
                            <h6 class="fw-semibold mb-1">Completed</h6>
                            <small class="text-muted">Your order is ready</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php require_once 'includes/footer.php'; ?>
