<?php
$pageTitle = 'Order Management';
require_once 'includes/admin_header.php';

$conn = getDBConnection();

// Handle order status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $orderId = intval($_POST['order_id'] ?? 0);
    
    switch ($action) {
        case 'update_status':
            $status = sanitize($_POST['status'] ?? '');
            $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $orderId);
            if ($stmt->execute()) {
                logActivity(null, 'Order status updated', "Order #{$orderId} status changed to {$status}");
                $_SESSION['toast'] = ['type' => 'success', 'message' => "Order #{$orderId} status updated to " . ucfirst($status)];
            }
            $stmt->close();
            break;
            
        case 'delete':
            $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
            $stmt->bind_param("i", $orderId);
            if ($stmt->execute()) {
                logActivity(null, 'Order deleted', "Order #{$orderId} deleted");
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Order deleted successfully!'];
            }
            $stmt->close();
            break;
    }
    
    redirect('orders.php');
}

// Get filter parameters
$statusFilter = $_GET['status'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';

// Build query
$query = "SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone, p.name as product_name, p.image as product_image 
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          JOIN products p ON o.product_id = p.id 
          WHERE 1=1";
$params = [];
$types = '';

if ($statusFilter !== 'all') {
    $query .= " AND o.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

if ($searchQuery) {
    $query .= " AND (u.name LIKE ? OR u.email LIKE ? OR p.name LIKE ? OR o.id LIKE ?)";
    $searchParam = "%{$searchQuery}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'ssss';
}

$query .= " ORDER BY o.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}
$stmt->close();

// Get status counts
$statusCounts = [];
$result = $conn->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
while ($row = $result->fetch_assoc()) {
    $statusCounts[$row['status']] = $row['count'];
}

closeDBConnection($conn);
?>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Search</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by customer, service, order ID..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="paid" <?php echo $statusFilter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                    <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-funnel me-2"></i>Filter
                </button>
                <a href="orders.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
        
        <!-- Quick Stats -->
        <div class="row g-2 mt-3">
            <div class="col-auto">
                <span class="badge bg-primary">Total: <?php echo array_sum($statusCounts); ?></span>
            </div>
            <div class="col-auto">
                <span class="badge bg-warning text-dark">Pending: <?php echo $statusCounts['pending'] ?? 0; ?></span>
            </div>
            <div class="col-auto">
                <span class="badge bg-info">Paid: <?php echo $statusCounts['paid'] ?? 0; ?></span>
            </div>
            <div class="col-auto">
                <span class="badge bg-success">Completed: <?php echo $statusCounts['completed'] ?? 0; ?></span>
            </div>
            <div class="col-auto">
                <span class="badge bg-danger">Cancelled: <?php echo $statusCounts['cancelled'] ?? 0; ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Orders Table -->
<div class="card">
    <div class="card-header">
        <h5 class="fw-bold mb-0">All Orders</h5>
    </div>
    <div class="card-body p-0">
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <i class="bi bi-bag"></i>
                <h5>No orders found</h5>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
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
                                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px;">
                                        <i class="bi bi-person small"></i>
                                    </div>
                                    <div>
                                        <div class="fw-medium small"><?php echo htmlspecialchars($order['user_name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($order['user_phone']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php if ($order['product_image'] && file_exists('../' . $order['product_image'])): ?>
                                        <img src="../<?php echo htmlspecialchars($order['product_image']); ?>" class="rounded me-2" style="width: 32px; height: 32px; object-fit: cover;" alt="">
                                    <?php else: ?>
                                        <div class="bg-light rounded me-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                            <i class="bi bi-briefcase text-muted small"></i>
                                        </div>
                                    <?php endif; ?>
                                    <span class="small"><?php echo htmlspecialchars($order['product_name']); ?></span>
                                </div>
                            </td>
                            <td class="fw-semibold"><?php echo formatPrice($order['total_amount']); ?></td>
                            <td><?php echo getStatusBadge($order['status']); ?></td>
                            <td>
                                <?php if ($order['payment_proof']): ?>
                                    <span class="badge bg-success"><i class="bi bi-check me-1"></i>Uploaded</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">No Proof</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted small"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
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

<!-- Order Detail Modals -->
<?php foreach ($orders as $order): ?>
<div class="modal fade" id="orderModal<?php echo $order['id']; ?>" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Order #<?php echo $order['id']; ?> Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <!-- Customer Info -->
                    <div class="col-md-6">
                        <h6 class="fw-bold mb-3"><i class="bi bi-person me-2"></i>Customer Information</h6>
                        <div class="bg-light rounded p-3">
                            <div class="mb-2">
                                <label class="text-muted small">Name</label>
                                <p class="mb-0 fw-medium"><?php echo htmlspecialchars($order['user_name']); ?></p>
                            </div>
                            <div class="mb-2">
                                <label class="text-muted small">Email</label>
                                <p class="mb-0"><?php echo htmlspecialchars($order['user_email']); ?></p>
                            </div>
                            <div class="mb-2">
                                <label class="text-muted small">Phone</label>
                                <p class="mb-0"><?php echo htmlspecialchars($order['user_phone']); ?></p>
                            </div>
                            <div>
                                <label class="text-muted small">Order Name</label>
                                <p class="mb-0"><?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Info -->
                    <div class="col-md-6">
                        <h6 class="fw-bold mb-3"><i class="bi bi-bag me-2"></i>Order Information</h6>
                        <div class="bg-light rounded p-3">
                            <div class="mb-2">
                                <label class="text-muted small">Service</label>
                                <p class="mb-0 fw-medium"><?php echo htmlspecialchars($order['product_name']); ?></p>
                            </div>
                            <div class="mb-2">
                                <label class="text-muted small">Quantity</label>
                                <p class="mb-0"><?php echo $order['quantity']; ?></p>
                            </div>
                            <div class="mb-2">
                                <label class="text-muted small">Total Amount</label>
                                <p class="mb-0 fw-bold text-primary"><?php echo formatPrice($order['total_amount']); ?></p>
                            </div>
                            <div>
                                <label class="text-muted small">Order Date</label>
                                <p class="mb-0"><?php echo date('F d, Y h:i A', strtotime($order['created_at'])); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Address & Notes -->
                    <?php if ($order['customer_address'] || $order['notes']): ?>
                    <div class="col-12">
                        <h6 class="fw-bold mb-3"><i class="bi bi-geo-alt me-2"></i>Details</h6>
                        <div class="bg-light rounded p-3">
                            <?php if ($order['customer_address']): ?>
                            <div class="mb-2">
                                <label class="text-muted small">Address / Project Details</label>
                                <p class="mb-0"><?php echo htmlspecialchars($order['customer_address']); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if ($order['notes']): ?>
                            <div>
                                <label class="text-muted small">Additional Notes</label>
                                <p class="mb-0"><?php echo htmlspecialchars($order['notes']); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Payment Proof -->
                    <div class="col-12">
                        <h6 class="fw-bold mb-3"><i class="bi bi-receipt me-2"></i>Payment Information</h6>
                        <div class="bg-light rounded p-3">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="text-muted small">Payment Status</label>
                                    <div class="mt-1">
                                        <?php if ($order['payment_proof']): ?>
                                            <span class="badge bg-success"><i class="bi bi-check me-1"></i>Proof Uploaded</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">No Payment Proof</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small">Order Status</label>
                                    <div class="mt-1"><?php echo getStatusBadge($order['status']); ?></div>
                                </div>
                            </div>
                            
                            <?php if ($order['payment_proof']): ?>
                            <div class="mt-3">
                                <label class="text-muted small">GCash Payment Screenshot</label>
                                <div class="mt-2">
                                    <a href="../<?php echo htmlspecialchars($order['payment_proof']); ?>" target="_blank">
                                        <img src="../<?php echo htmlspecialchars($order['payment_proof']); ?>" class="img-fluid rounded border" style="max-height: 400px; cursor: zoom-in;" alt="Payment Proof">
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Update Status -->
                    <div class="col-12">
                        <h6 class="fw-bold mb-3"><i class="bi bi-arrow-repeat me-2"></i>Update Status</h6>
                        <form method="POST" action="" class="d-flex gap-2 align-items-end">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <div class="flex-grow-1">
                                <select name="status" class="form-select">
                                    <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="paid" <?php echo $order['status'] === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                    <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-2"></i>Update
                            </button>
                        </form>
                    </div>
                    
                    <!-- Timeline -->
                    <div class="col-12">
                        <h6 class="fw-bold mb-3"><i class="bi bi-clock-history me-2"></i>Order Timeline</h6>
                        <div class="timeline">
                            <div class="timeline-item <?php echo in_array($order['status'], ['pending', 'paid', 'completed']) ? 'completed' : ''; ?>">
                                <h6 class="fw-semibold mb-0">Order Placed</h6>
                                <small class="text-muted">Order received on <?php echo date('M d, Y', strtotime($order['created_at'])); ?></small>
                            </div>
                            <div class="timeline-item <?php echo in_array($order['status'], ['paid', 'completed']) ? 'completed' : 'pending'; ?>">
                                <h6 class="fw-semibold mb-0">Payment Verified</h6>
                                <small class="text-muted">Admin verifies GCash payment</small>
                            </div>
                            <div class="timeline-item <?php echo $order['status'] === 'completed' ? 'completed' : 'pending'; ?>">
                                <h6 class="fw-semibold mb-0">Completed</h6>
                                <small class="text-muted">Order fulfilled and delivered</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <form method="POST" action="" class="me-auto" onsubmit="return confirm('Delete this order?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="bi bi-trash me-2"></i>Delete Order
                    </button>
                </form>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php require_once 'includes/admin_footer.php'; ?>
