<?php
require_once 'config.php';

if (!isAdminLoggedIn()) {
    header("Location: admin-login.php");
    exit();
}

$message = '';
$error = '';

// Handle add/edit product
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    $price = floatval($_POST['price']);
    $discount_price = !empty($_POST['discount_price']) ? floatval($_POST['discount_price']) : null;
    $image_url = sanitize($_POST['image_url']);
    $stock_quantity = intval($_POST['stock_quantity']);
    $featured = isset($_POST['featured']) ? 1 : 0;
    
    if (empty($name) || empty($description) || empty($category) || empty($image_url)) {
        $error = "Please fill in all required fields!";
    } else {
        if ($product_id > 0) {
            // Update existing product
            $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, category = ?, price = ?, 
                                   discount_price = ?, image_url = ?, stock_quantity = ?, featured = ? 
                                   WHERE product_id = ?");
            $stmt->bind_param("sssddssii", $name, $description, $category, $price, $discount_price, 
                             $image_url, $stock_quantity, $featured, $product_id);
            
            if ($stmt->execute()) {
                $message = "Product updated successfully!";
            } else {
                $error = "Failed to update product!";
            }
            $stmt->close();
        } else {
            // Add new product
            $stmt = $conn->prepare("INSERT INTO products (name, description, category, price, discount_price, 
                                   image_url, stock_quantity, featured) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssddssi", $name, $description, $category, $price, $discount_price, 
                             $image_url, $stock_quantity, $featured);
            
            if ($stmt->execute()) {
                $message = "Product added successfully!";
            } else {
                $error = "Failed to add product!";
            }
            $stmt->close();
        }
    }
}

// Handle delete product
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $product_id = intval($_GET['delete']);
    
    $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
    $stmt->bind_param("i", $product_id);
    
    if ($stmt->execute()) {
        $message = "Product deleted successfully!";
    } else {
        $error = "Failed to delete product!";
    }
    $stmt->close();
}

// Fetch all products
$products = $conn->query("SELECT * FROM products ORDER BY product_id DESC");

// Get product for editing
$edit_product = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $product_id = intval($_GET['edit']);
    $result = $conn->query("SELECT * FROM products WHERE product_id = $product_id");
    $edit_product = $result->fetch_assoc();
}

// Get categories for dropdown
$categories = $conn->query("SELECT DISTINCT category FROM products ORDER BY category");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products | Elegant Decor Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php echo $backgroundStyle; ?>
    <style>
        .admin-container {
            min-height: 100vh;
            background-color: #FFF5F5;
        }
        
        .admin-sidebar {
            background-color: white;
            border-right: 1px solid #FFD1DC;
            min-height: 100vh;
            position: fixed;
            width: 250px;
            z-index: 1000;
        }
        
        .admin-content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }
        
        .sidebar-header {
            padding: 30px 20px;
            background: linear-gradient(135deg, #FFF5F5 0%, #FFE8E8 100%);
            border-bottom: 1px solid #FFD1DC;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .menu-item {
            padding: 12px 20px;
            color: #5D4037;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .menu-item:hover, .menu-item.active {
            background-color: #FFF5F5;
            border-left-color: #D4AF37;
            color: #D4AF37;
        }
        
        .menu-item i {
            width: 20px;
            margin-right: 10px;
        }
        
        .table-container {
            background-color: white;
            border-radius: 15px;
            padding: 25px;
            border: 1px solid #FFD1DC;
        }
        
        .table th {
            border-bottom: 2px solid #FFD1DC;
            color: #5D4037;
            font-weight: 600;
        }
        
        .table td {
            border-color: #FFD1DC;
            vertical-align: middle;
        }
        
        .product-image-small {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #FFD1DC;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .action-btn {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .btn-edit {
            background-color: #0d6efd;
        }
        
        .btn-delete {
            background-color: #dc3545;
        }
        
        .btn-edit:hover {
            background-color: #0b5ed7;
            transform: translateY(-2px);
        }
        
        .btn-delete:hover {
            background-color: #bb2d3b;
            transform: translateY(-2px);
        }
        
        .form-container {
            background-color: white;
            border-radius: 15px;
            padding: 30px;
            border: 1px solid #FFD1DC;
        }
        
        .form-label {
            color: #5D4037;
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .featured-badge {
            background-color: #D4AF37;
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
        }
        
        .stock-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
        }
        
        .stock-high {
            background-color: #d4edda;
            color: #155724;
        }
        
        .stock-low {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .stock-out {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .admin-header {
            background-color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #FFD1DC;
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                position: static;
                width: 100%;
                min-height: auto;
            }
            
            .admin-content {
                margin-left: 0;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="admin-sidebar d-none d-md-block">
            <div class="sidebar-header">
                <h4 class="mb-0" style="color: #D4AF37;">
                    <i class="fas fa-crown me-2"></i>Admin Panel
                </h4>
                <small class="text-muted">Elegant Decor Management</small>
            </div>
            
            <div class="sidebar-menu">
                <a href="admin-dashboard.php" class="menu-item">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="admin-products.php" class="menu-item active">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="admin-orders.php" class="menu-item">
                    <i class="fas fa-shopping-bag"></i> Orders
                </a>
                <a href="admin-users.php" class="menu-item">
                    <i class="fas fa-users"></i> Users
                </a>
                <div class="mt-5 px-3">
                    <a href="index.php" class="btn btn-outline-primary w-100 mb-2">
                        <i class="fas fa-store"></i> View Store
                    </a>
                    <a href="admin-logout.php" class="btn btn-danger w-100">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <!-- Mobile Header -->
            <div class="d-md-none mb-4">
                <div class="admin-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 style="color: #D4AF37;">
                            <i class="fas fa-crown me-2"></i>Admin Panel
                        </h4>
                        <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#mobileMenu">
                            <i class="fas fa-bars"></i>
                        </button>
                    </div>
                    <div class="collapse mt-3" id="mobileMenu">
                        <div class="card">
                            <div class="card-body">
                                <a href="admin-dashboard.php" class="menu-item d-block mb-2">
                                    <i class="fas fa-tachometer-alt"></i> Dashboard
                                </a>
                                <a href="admin-products.php" class="menu-item active d-block mb-2">
                                    <i class="fas fa-box"></i> Products
                                </a>
                                <a href="admin-orders.php" class="menu-item d-block mb-2">
                                    <i class="fas fa-shopping-bag"></i> Orders
                                </a>
                                <a href="admin-users.php" class="menu-item d-block mb-2">
                                    <i class="fas fa-users"></i> Users
                                </a>
                                <hr>
                                <a href="index.php" class="btn btn-outline-primary w-100 mb-2">
                                    <i class="fas fa-store"></i> View Store
                                </a>
                                <a href="admin-logout.php" class="btn btn-danger w-100">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Header -->
            <div class="admin-header d-none d-md-block">
                <div class="d-flex justify-content-between align-items-center">
                    <h1 class="h3 mb-0">Manage Products</h1>
                    <a href="admin-products.php?action=add" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i> Add New Product
                    </a>
                </div>
            </div>
            
            <?php if($message): ?>
                <div class="alert alert-success alert-custom"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger alert-custom"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if(isset($_GET['action']) && ($_GET['action'] == 'add' || isset($_GET['edit']))): ?>
                <!-- Add/Edit Product Form -->
                <div class="form-container mb-4">
                    <h4 class="mb-4"><?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?></h4>
                    <form method="POST" action="">
                        <?php if($edit_product): ?>
                            <input type="hidden" name="product_id" value="<?php echo $edit_product['product_id']; ?>">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Product Name *</label>
                                    <input type="text" class="form-control form-control-custom" name="name" 
                                           value="<?php echo $edit_product ? $edit_product['name'] : ''; ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Description *</label>
                                    <textarea class="form-control form-control-custom" name="description" rows="4" required><?php echo $edit_product ? $edit_product['description'] : ''; ?></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Category *</label>
                                        <input type="text" class="form-control form-control-custom" name="category" list="categories"
                                               value="<?php echo $edit_product ? $edit_product['category'] : ''; ?>" required>
                                        <datalist id="categories">
                                            <?php while($cat = $categories->fetch_assoc()): ?>
                                                <option value="<?php echo $cat['category']; ?>">
                                            <?php endwhile; ?>
                                        </datalist>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Stock Quantity *</label>
                                        <input type="number" class="form-control form-control-custom" name="stock_quantity" 
                                               value="<?php echo $edit_product ? $edit_product['stock_quantity'] : '0'; ?>" required min="0">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Price ($) *</label>
                                        <input type="number" class="form-control form-control-custom" name="price" step="0.01" 
                                               value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>" required min="0">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Discount Price ($)</label>
                                        <input type="number" class="form-control form-control-custom" name="discount_price" step="0.01" 
                                               value="<?php echo $edit_product ? $edit_product['discount_price'] : ''; ?>" min="0">
                                        <small class="text-muted">Leave empty if no discount</small>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Image URL *</label>
                                    <input type="url" class="form-control form-control-custom" name="image_url" 
                                           value="<?php echo $edit_product ? $edit_product['image_url'] : ''; ?>" required>
                                    <small class="text-muted">Enter direct image URL from Unsplash or other image hosting service</small>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-4">
                                    <label class="form-label">Featured Product</label>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="featured" 
                                               <?php echo ($edit_product && $edit_product['featured']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label">Show on homepage</label>
                                    </div>
                                </div>
                                
                                <?php if($edit_product): ?>
                                    <div class="mb-4">
                                        <label class="form-label">Product Image Preview</label>
                                        <div class="text-center">
                                            <img src="<?php echo $edit_product['image_url']; ?>" alt="Preview" 
                                                 class="img-fluid rounded border" style="max-height: 200px;">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Product ID</label>
                                        <input type="text" class="form-control form-control-custom" value="<?php echo $edit_product['product_id']; ?>" readonly>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Created Date</label>
                                        <input type="text" class="form-control form-control-custom" value="<?php echo date('M d, Y', strtotime($edit_product['created_at'])); ?>" readonly>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-3 mt-4">
                            <button type="submit" class="btn btn-primary px-4 py-2">
                                <i class="fas fa-save me-2"></i> Save Product
                            </button>
                            <a href="admin-products.php" class="btn btn-outline-secondary px-4 py-2">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
            
            <!-- Products Table -->
            <div class="table-container">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="mb-0">All Products (<?php echo $products->num_rows; ?>)</h5>
                    <a href="admin-products.php?action=add" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus me-1"></i> Add Product
                    </a>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($product = $products->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo str_pad($product['product_id'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <img src="<?php echo $product['image_url']; ?>" class="product-image-small" 
                                             alt="<?php echo $product['name']; ?>">
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?php echo $product['name']; ?></div>
                                        <?php if($product['featured']): ?>
                                            <span class="featured-badge">Featured</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $product['category']; ?></td>
                                    <td>
                                        <div class="fw-bold">$<?php echo $product['discount_price'] ?? $product['price']; ?></div>
                                        <?php if($product['discount_price']): ?>
                                            <small class="text-muted"><s>$<?php echo $product['price']; ?></s></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($product['stock_quantity'] > 10): ?>
                                            <span class="stock-badge stock-high"><?php echo $product['stock_quantity']; ?></span>
                                        <?php elseif($product['stock_quantity'] > 0): ?>
                                            <span class="stock-badge stock-low"><?php echo $product['stock_quantity']; ?></span>
                                        <?php else: ?>
                                            <span class="stock-badge stock-out">Out of Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($product['featured']): ?>
                                            <span class="badge bg-info">Featured</span>
                                        <?php endif; ?>
                                        <?php if($product['discount_price']): ?>
                                            <span class="badge bg-danger">Sale</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="admin-products.php?edit=<?php echo $product['product_id']; ?>" 
                                               class="action-btn btn-edit" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="admin-products.php?delete=<?php echo $product['product_id']; ?>" 
                                               class="action-btn btn-delete" title="Delete"
                                               onclick="return confirm('Are you sure you want to delete this product?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>