<?php
$pageTitle = 'User Management';
require_once 'includes/admin_header.php';

$conn = getDBConnection();

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $userId = intval($_POST['user_id'] ?? 0);
    
    switch ($action) {
        case 'approve':
            $stmt = $conn->prepare("UPDATE users SET status = 'approved' WHERE id = ? AND role = 'user'");
            $stmt->bind_param("i", $userId);
            if ($stmt->execute()) {
                logActivity($userId, 'User approved', 'Admin approved user account');
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'User approved successfully!'];
            }
            $stmt->close();
            break;
            
        case 'reject':
            $stmt = $conn->prepare("UPDATE users SET status = 'rejected' WHERE id = ? AND role = 'user'");
            $stmt->bind_param("i", $userId);
            if ($stmt->execute()) {
                logActivity($userId, 'User rejected', 'Admin rejected user account');
                $_SESSION['toast'] = ['type' => 'warning', 'message' => 'User has been rejected.'];
            }
            $stmt->close();
            break;
            
        case 'deactivate':
            $stmt = $conn->prepare("UPDATE users SET status = 'deactivated' WHERE id = ? AND role = 'user'");
            $stmt->bind_param("i", $userId);
            if ($stmt->execute()) {
                logActivity($userId, 'User deactivated', 'Admin deactivated user account');
                $_SESSION['toast'] = ['type' => 'warning', 'message' => 'User has been deactivated.'];
            }
            $stmt->close();
            break;
            
        case 'activate':
            $stmt = $conn->prepare("UPDATE users SET status = 'approved' WHERE id = ? AND role = 'user'");
            $stmt->bind_param("i", $userId);
            if ($stmt->execute()) {
                logActivity($userId, 'User activated', 'Admin reactivated user account');
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'User has been activated.'];
            }
            $stmt->close();
            break;
            
        case 'delete':
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
            $stmt->bind_param("i", $userId);
            if ($stmt->execute()) {
                logActivity($userId, 'User deleted', 'Admin deleted user account');
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'User deleted successfully!'];
            }
            $stmt->close();
            break;
    }
    
    redirect('users.php');
}

// Get filter
$statusFilter = $_GET['status'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';

// Build query
$query = "SELECT * FROM users WHERE role = 'user'";
$params = [];
$types = '';

if ($statusFilter !== 'all') {
    $query .= " AND status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

if ($searchQuery) {
    $query .= " AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $searchParam = "%{$searchQuery}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'sss';
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
$stmt->close();

// Get status counts
$statusCounts = [];
$result = $conn->query("SELECT status, COUNT(*) as count FROM users WHERE role = 'user' GROUP BY status");
while ($row = $result->fetch_assoc()) {
    $statusCounts[$row['status']] = $row['count'];
}

closeDBConnection($conn);
?>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by name, email, phone..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    <option value="deactivated" <?php echo $statusFilter === 'deactivated' ? 'selected' : ''; ?>>Deactivated</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-funnel me-2"></i>Filter
                </button>
                <a href="users.php" class="btn btn-outline-secondary">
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
                <span class="badge bg-success">Approved: <?php echo $statusCounts['approved'] ?? 0; ?></span>
            </div>
            <div class="col-auto">
                <span class="badge bg-danger">Rejected: <?php echo $statusCounts['rejected'] ?? 0; ?></span>
            </div>
            <div class="col-auto">
                <span class="badge bg-secondary">Deactivated: <?php echo $statusCounts['deactivated'] ?? 0; ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Users Table -->
<div class="card">
    <div class="card-header">
        <h5 class="fw-bold mb-0">All Users</h5>
    </div>
    <div class="card-body p-0">
        <?php if (empty($users)): ?>
            <div class="empty-state">
                <i class="bi bi-people"></i>
                <h5>No users found</h5>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 36px; height: 36px;">
                                        <i class="bi bi-person small"></i>
                                    </div>
                                    <span class="fw-medium"><?php echo htmlspecialchars($user['name']); ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone']); ?></td>
                            <td><?php echo getStatusBadge($user['status']); ?></td>
                            <td class="text-muted"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <button class="dropdown-item" onclick="openModal('userModal<?php echo $user['id']; ?>')">
                                                <i class="bi bi-eye me-2"></i>View Details
                                            </button>
                                        </li>
                                        <?php if ($user['status'] === 'pending'): ?>
                                        <li>
                                            <form method="POST" action="" class="d-inline">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="dropdown-item text-success">
                                                    <i class="bi bi-check-lg me-2"></i>Approve
                                                </button>
                                            </form>
                                        </li>
                                        <li>
                                            <form method="POST" action="" class="d-inline">
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="dropdown-item text-danger">
                                                    <i class="bi bi-x-lg me-2"></i>Reject
                                                </button>
                                            </form>
                                        </li>
                                        <?php endif; ?>
                                        <?php if ($user['status'] === 'approved'): ?>
                                        <li>
                                            <form method="POST" action="" class="d-inline">
                                                <input type="hidden" name="action" value="deactivate">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="dropdown-item text-warning">
                                                    <i class="bi bi-pause-circle me-2"></i>Deactivate
                                                </button>
                                            </form>
                                        </li>
                                        <?php endif; ?>
                                        <?php if ($user['status'] === 'deactivated' || $user['status'] === 'rejected'): ?>
                                        <li>
                                            <form method="POST" action="" class="d-inline">
                                                <input type="hidden" name="action" value="activate">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="dropdown-item text-success">
                                                    <i class="bi bi-play-circle me-2"></i>Activate
                                                </button>
                                            </form>
                                        </li>
                                        <?php endif; ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="POST" action="" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="dropdown-item text-danger">
                                                    <i class="bi bi-trash me-2"></i>Delete
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- User Detail Modals -->
<?php foreach ($users as $user): ?>
<div class="modal fade" id="userModal<?php echo $user['id']; ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">User Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                        <i class="bi bi-person" style="font-size: 2.5rem;"></i>
                    </div>
                    <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($user['name']); ?></h5>
                    <p class="text-muted mb-2"><?php echo htmlspecialchars($user['email']); ?></p>
                    <?php echo getStatusBadge($user['status']); ?>
                </div>
                
                <div class="row g-3">
                    <div class="col-6">
                        <label class="text-muted small">Phone</label>
                        <p class="mb-0 fw-medium"><?php echo htmlspecialchars($user['phone']); ?></p>
                    </div>
                    <div class="col-6">
                        <label class="text-muted small">Role</label>
                        <p class="mb-0 fw-medium"><?php echo ucfirst($user['role']); ?></p>
                    </div>
                    <div class="col-6">
                        <label class="text-muted small">Registered</label>
                        <p class="mb-0"><?php echo date('F d, Y', strtotime($user['created_at'])); ?></p>
                    </div>
                    <div class="col-6">
                        <label class="text-muted small">Last Updated</label>
                        <p class="mb-0"><?php echo date('F d, Y', strtotime($user['updated_at'])); ?></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <?php if ($user['status'] === 'pending'): ?>
                <form method="POST" action="" class="d-inline">
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-lg me-2"></i>Approve
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php require_once 'includes/admin_footer.php'; ?>
