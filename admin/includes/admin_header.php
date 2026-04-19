<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();

// Check admin authentication
if (!isAdminLoggedIn()) {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Please login as admin.'];
    redirect('login.php');
}

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$adminName = $_SESSION['admin_name'] ?? 'Admin';

// Get stats for sidebar
$stats = getDashboardStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' | ' : ''; ?>Admin Panel | ShopEase</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="sidebar-brand">
                <i class="bi bi-shop-window me-2"></i>ShopEase
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="index.php" class="<?php echo $currentPage === 'index' ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2"></i>Dashboard
                    </a>
                </li>
                <li>
                    <a href="users.php" class="<?php echo $currentPage === 'users' ? 'active' : ''; ?>">
                        <i class="bi bi-people"></i>Users
                        <?php if ($stats['pending_users'] > 0): ?>
                            <span class="badge bg-danger ms-auto"><?php echo $stats['pending_users']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="products.php" class="<?php echo $currentPage === 'products' ? 'active' : ''; ?>">
                        <i class="bi bi-grid"></i>Products & Services
                    </a>
                </li>
                <li>
                    <a href="orders.php" class="<?php echo $currentPage === 'orders' ? 'active' : ''; ?>">
                        <i class="bi bi-bag"></i>Orders
                        <?php if ($stats['pending_orders'] > 0): ?>
                            <span class="badge bg-warning text-dark ms-auto"><?php echo $stats['pending_orders']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <div class="sidebar-divider"></div>
                
                <li>
                    <a href="../index.php" target="_blank">
                        <i class="bi bi-box-arrow-up-right"></i>View Website
                    </a>
                </li>
                <li>
                    <a href="logout.php">
                        <i class="bi bi-box-arrow-right"></i>Logout
                    </a>
                </li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <div class="admin-main">
            <!-- Header -->
            <header class="admin-header">
                <div class="d-flex align-items-center">
                    <button class="btn btn-sm btn-outline-secondary d-lg-none me-3" id="sidebarToggle">
                        <i class="bi bi-list"></i>
                    </button>
                    <h5 class="fw-bold mb-0"><?php echo isset($pageTitle) ? $pageTitle : 'Dashboard'; ?></h5>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-sm btn-outline-secondary" id="darkModeToggle">
                        <i class="bi bi-moon"></i>
                    </button>
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center text-decoration-none text-dark dropdown-toggle" data-bs-toggle="dropdown">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 36px; height: 36px;">
                                <i class="bi bi-person small"></i>
                            </div>
                            <span class="fw-semibold"><?php echo htmlspecialchars($adminName); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </header>
            
            <!-- Content -->
            <div class="admin-content">
                
                <!-- Toast Container -->
                <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
                    <?php if (isset($_SESSION['toast'])): ?>
                        <div class="toast show align-items-center text-white bg-<?php echo $_SESSION['toast']['type']; ?> border-0" role="alert">
                            <div class="d-flex">
                                <div class="toast-body">
                                    <i class="bi bi-<?php echo $_SESSION['toast']['type'] === 'success' ? 'check-circle' : ($_SESSION['toast']['type'] === 'error' ? 'x-circle' : 'info-circle'); ?> me-2"></i>
                                    <?php echo $_SESSION['toast']['message']; ?>
                                </div>
                                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                            </div>
                        </div>
                        <?php unset($_SESSION['toast']); ?>
                    <?php endif; ?>
                </div>
