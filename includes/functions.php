<?php
/**
 * Helper Functions
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Start secure session
 */
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'user';
}

/**
 * Check if admin is logged in
 * @return bool
 */
function isAdminLoggedIn() {
    startSession();
    return isset($_SESSION['admin_id']) && $_SESSION['admin_role'] === 'admin';
}

/**
 * Redirect to URL
 * @param string $url
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Sanitize input
 * @param string $data
 * @return string
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Display alert message
 * @param string $message
 * @param string $type (success, error, warning, info)
 * @return string
 */
function showAlert($message, $type = 'info') {
    $icons = [
        'success' => 'check-circle',
        'error' => 'x-circle',
        'warning' => 'alert-triangle',
        'info' => 'info'
    ];
    $icon = $icons[$type] ?? 'info';
    
    return "<div class=\"alert alert-{$type} alert-dismissible fade show\" role=\"alert\">
        <i data-lucide=\"{$icon}\" class=\"alert-icon\"></i>
        <span>{$message}</span>
        <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button>
    </div>";
}

/**
 * Get user by ID
 * @param int $userId
 * @return array|null
 */
function getUserById($userId) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    closeDBConnection($conn);
    return $user;
}

/**
 * Get product by ID
 * @param int $productId
 * @return array|null
 */
function getProductById($productId) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();
    closeDBConnection($conn);
    return $product;
}

/**
 * Get all products
 * @return array
 */
function getAllProducts() {
    $conn = getDBConnection();
    $result = $conn->query("SELECT * FROM products WHERE status = 'active' ORDER BY created_at DESC");
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    closeDBConnection($conn);
    return $products;
}

/**
 * Get dashboard statistics
 * @return array
 */
function getDashboardStats() {
    $conn = getDBConnection();
    
    $stats = [];
    
    // Total users
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
    $stats['total_users'] = $result->fetch_assoc()['count'];
    
    // Pending users
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'pending' AND role = 'user'");
    $stats['pending_users'] = $result->fetch_assoc()['count'];
    
    // Total orders
    $result = $conn->query("SELECT COUNT(*) as count FROM orders");
    $stats['total_orders'] = $result->fetch_assoc()['count'];
    
    // Pending orders
    $result = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'");
    $stats['pending_orders'] = $result->fetch_assoc()['count'];
    
    // Total products
    $result = $conn->query("SELECT COUNT(*) as count FROM products");
    $stats['total_products'] = $result->fetch_assoc()['count'];
    
    // Total revenue
    $result = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status = 'completed'");
    $stats['total_revenue'] = $result->fetch_assoc()['total'];
    
    closeDBConnection($conn);
    return $stats;
}

/**
 * Get user's orders
 * @param int $userId
 * @return array
 */
function getUserOrders($userId) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT o.*, p.name as product_name, p.image as product_image 
                           FROM orders o 
                           JOIN products p ON o.product_id = p.id 
                           WHERE o.user_id = ? 
                           ORDER BY o.created_at DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    $stmt->close();
    closeDBConnection($conn);
    return $orders;
}

/**
 * Format price in PHP
 * @param float $price
 * @return string
 */
function formatPrice($price) {
    return 'PHP ' . number_format($price, 2);
}

/**
 * Get status badge HTML
 * @param string $status
 * @return string
 */
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge bg-warning text-dark">Pending</span>',
        'approved' => '<span class="badge bg-success">Approved</span>',
        'rejected' => '<span class="badge bg-danger">Rejected</span>',
        'deactivated' => '<span class="badge bg-secondary">Deactivated</span>',
        'paid' => '<span class="badge bg-info">Paid</span>',
        'completed' => '<span class="badge bg-primary">Completed</span>',
        'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
        'active' => '<span class="badge bg-success">Active</span>',
        'inactive' => '<span class="badge bg-secondary">Inactive</span>'
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">' . ucfirst($status) . '</span>';
}

/**
 * Log activity
 * @param int|null $userId
 * @param string $action
 * @param string|null $details
 */
function logActivity($userId, $action, $details = null) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $action, $details);
    $stmt->execute();
    $stmt->close();
    closeDBConnection($conn);
}

/**
 * Handle image upload
 * @param array $file $_FILES array
 * @param string $directory Upload directory
 * @return array ['success' => bool, 'path' => string, 'message' => string]
 */
function uploadImage($file, $directory = 'uploads/') {
    $result = ['success' => false, 'path' => '', 'message' => ''];
    
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        $result['message'] = 'No file uploaded';
        return $result;
    }
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowedTypes)) {
        $result['message'] = 'Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.';
        return $result;
    }
    
    if ($file['size'] > $maxSize) {
        $result['message'] = 'File size exceeds 5MB limit.';
        return $result;
    }
    
    $uploadDir = __DIR__ . '/../' . $directory;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $filename = uniqid() . '_' . basename($file['name']);
    $targetPath = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $result['success'] = true;
        $result['path'] = $directory . $filename;
        $result['message'] = 'File uploaded successfully';
    } else {
        $result['message'] = 'Failed to upload file';
    }
    
    return $result;
}

/**
 * CSRF Token functions
 */
function generateCSRFToken() {
    startSession();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    startSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>
