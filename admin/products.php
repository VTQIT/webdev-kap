<?php
$pageTitle = 'Products & Services';
require_once 'includes/admin_header.php';

$conn = getDBConnection();

// Handle product CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    switch ($action) {
        case 'add':
            $name = sanitize($_POST['name'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            $category = sanitize($_POST['category'] ?? 'General');
            $status = sanitize($_POST['status'] ?? 'active');
            
            $image = null;
            if (isset($_FILES['image']) && $_FILES['image']['tmp_name']) {
                $upload = uploadImage($_FILES['image'], 'uploads/products/');
                if ($upload['success']) {
                    $image = $upload['path'];
                }
            }
            
            $stmt = $conn->prepare("INSERT INTO products (name, description, price, image, category, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdsss", $name, $description, $price, $image, $category, $status);
            
            if ($stmt->execute()) {
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Product added successfully!'];
            } else {
                $_SESSION['toast'] = ['type' => 'error', 'message' => 'Failed to add product.'];
            }
            $stmt->close();
            redirect('products.php');
            break;
            
        case 'edit':
            $productId = intval($_POST['product_id'] ?? 0);
            $name = sanitize($_POST['name'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            $category = sanitize($_POST['category'] ?? 'General');
            $status = sanitize($_POST['status'] ?? 'active');
            
            // Get current image
            $stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
            $stmt->bind_param("i", $productId);
            $stmt->execute();
            $currentProduct = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            $image = $currentProduct['image'];
            if (isset($_FILES['image']) && $_FILES['image']['tmp_name']) {
                $upload = uploadImage($_FILES['image'], 'uploads/products/');
                if ($upload['success']) {
                    // Delete old image
                    if ($image && file_exists(__DIR__ . '/../' . $image)) {
                        unlink(__DIR__ . '/../' . $image);
                    }
                    $image = $upload['path'];
                }
            }
            
            $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, image = ?, category = ?, status = ? WHERE id = ?");
            $stmt->bind_param("ssdsssi", $name, $description, $price, $image, $category, $status, $productId);
            
            if ($stmt->execute()) {
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Product updated successfully!'];
            } else {
                $_SESSION['toast'] = ['type' => 'error', 'message' => 'Failed to update product.'];
            }
            $stmt->close();
            redirect('products.php');
            break;
            
        case 'delete':
            $productId = intval($_POST['product_id'] ?? 0);
            
            // Get image to delete
            $stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
            $stmt->bind_param("i", $productId);
            $stmt->execute();
            $product = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            if ($product && $product['image'] && file_exists(__DIR__ . '/../' . $product['image'])) {
                unlink(__DIR__ . '/../' . $product['image']);
            }
            
            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->bind_param("i", $productId);
            
            if ($stmt->execute()) {
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Product deleted successfully!'];
            } else {
                $_SESSION['toast'] = ['type' => 'error', 'message' => 'Failed to delete product.'];
            }
            $stmt->close();
            redirect('products.php');
            break;
    }
}

// Get all products
$searchQuery = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? 'all';

$query = "SELECT * FROM products WHERE 1=1";
$params = [];
$types = '';

if ($searchQuery) {
    $query .= " AND (name LIKE ? OR description LIKE ?)";
    $searchParam = "%{$searchQuery}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'ss';
}

if ($categoryFilter !== 'all') {
    $query .= " AND category = ?";
    $params[] = $categoryFilter;
    $types .= 's';
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
$stmt->close();

// Get categories
$result = $conn->query("SELECT DISTINCT category FROM products ORDER BY category");
$categories = [];
while ($row = $result->fetch_assoc()) {
    $categories[] = $row['category'];
}

closeDBConnection($conn);
?>

<!-- Action Bar -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" form="filterForm" name="search" class="form-control" placeholder="Search products..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select form="filterForm" name="category" class="form-select">
                    <option value="all">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $categoryFilter === $cat ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" form="filterForm" class="btn btn-primary">
                    <i class="bi bi-funnel me-2"></i>Filter
                </button>
                <a href="products.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
            <div class="col-md-2 text-md-end">
                <button class="btn btn-success" onclick="openModal('addProductModal')">
                    <i class="bi bi-plus-lg me-2"></i>Add Product
                </button>
            </div>
        </div>
        <form id="filterForm" method="GET" action=""></form>
    </div>
</div>

<!-- Products Grid -->
<div class="row g-4">
    <?php foreach ($products as $product): ?>
    <div class="col-lg-4 col-md-6">
        <div class="card h-100">
            <div class="product-image-wrapper">
                <?php if ($product['image'] && file_exists('../' . $product['image'])): ?>
                    <img src="../<?php echo htmlspecialchars($product['image']); ?>" class="product-image" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 180px;">
                <?php else: ?>
                    <div class="d-flex align-items-center justify-content-center bg-light" style="height: 180px;">
                        <i class="bi bi-briefcase text-primary" style="font-size: 3rem;"></i>
                    </div>
                <?php endif; ?>
                <div class="position-absolute top-0 end-0 p-2">
                    <?php echo getStatusBadge($product['status']); ?>
                </div>
            </div>
            <div class="card-body">
                <span class="badge bg-light text-dark mb-2"><?php echo htmlspecialchars($product['category']); ?></span>
                <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($product['name']); ?></h5>
                <p class="text-muted small mb-3" style="height: 40px; overflow: hidden;"><?php echo htmlspecialchars($product['description']); ?></p>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="product-price"><?php echo formatPrice($product['price']); ?></span>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-primary" onclick='openEditModal(<?php echo json_encode($product); ?>)'>
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" action="" class="d-inline" onsubmit="return confirm('Delete this product?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if (empty($products)): ?>
<div class="card">
    <div class="empty-state">
        <i class="bi bi-grid"></i>
        <h5>No products found</h5>
        <button class="btn btn-primary mt-2" onclick="openModal('addProductModal')">
            <i class="bi bi-plus-lg me-2"></i>Add Your First Product
        </button>
    </div>
</div>
<?php endif; ?>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-lg me-2"></i>Add New Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Product Name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Price (PHP)</label>
                            <input type="number" name="price" class="form-control price-input" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <input type="text" name="category" class="form-control" list="categoryList" placeholder="Select or type new">
                            <datalist id="categoryList">
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" required></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Product Image</label>
                            <input type="file" name="image" class="form-control image-input" accept="image/*" data-preview="addImagePreview">
                            <img id="addImagePreview" class="img-fluid mt-2 rounded" style="max-height: 150px; display: none;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-lg me-2"></i>Add Product
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil me-2"></i>Edit Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="product_id" id="editProductId">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Product Name</label>
                            <input type="text" name="name" id="editProductName" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Price (PHP)</label>
                            <input type="number" name="price" id="editProductPrice" class="form-control price-input" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <input type="text" name="category" id="editProductCategory" class="form-control" list="categoryList" placeholder="Select or type new">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" id="editProductStatus" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="editProductDescription" class="form-control" rows="3" required></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Product Image</label>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <img id="editCurrentImage" class="img-fluid rounded border" style="max-height: 100px;" src="" alt="Current Image">
                                    <small class="text-muted d-block">Current</small>
                                </div>
                                <div class="col-md-8">
                                    <input type="file" name="image" class="form-control image-input" accept="image/*" data-preview="editImagePreview">
                                    <small class="text-muted">Upload new to replace</small>
                                    <img id="editImagePreview" class="img-fluid mt-2 rounded" style="max-height: 100px; display: none;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i>Update Product
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditModal(product) {
    document.getElementById('editProductId').value = product.id;
    document.getElementById('editProductName').value = product.name;
    document.getElementById('editProductPrice').value = product.price;
    document.getElementById('editProductCategory').value = product.category;
    document.getElementById('editProductStatus').value = product.status;
    document.getElementById('editProductDescription').value = product.description;
    
    const currentImage = document.getElementById('editCurrentImage');
    if (product.image) {
        currentImage.src = '../' + product.image;
        currentImage.style.display = 'block';
    } else {
        currentImage.style.display = 'none';
    }
    
    // Reset new image preview
    document.getElementById('editImagePreview').style.display = 'none';
    
    const modal = new bootstrap.Modal(document.getElementById('editProductModal'));
    modal.show();
}
</script>

<?php require_once 'includes/admin_footer.php'; ?>
