<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Add to wishlist
if (isset($_GET['add']) && is_numeric($_GET['add'])) {
    $product_id = intval($_GET['add']);
    
    // Check if already in wishlist
    $checkStmt = $conn->prepare("SELECT * FROM wishlist WHERE user_id = ? AND product_id = ?");
    $checkStmt->bind_param("ii", $user_id, $product_id);
    $checkStmt->execute();
    
    if ($checkStmt->get_result()->num_rows == 0) {
        $insertStmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $insertStmt->bind_param("ii", $user_id, $product_id);
        $insertStmt->execute();
    }
    $checkStmt->close();
    header("Location: wishlist.php");
    exit();
}

// Remove from wishlist
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $product_id = intval($_GET['remove']);
    $deleteStmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $deleteStmt->bind_param("ii", $user_id, $product_id);
    $deleteStmt->execute();
    $deleteStmt->close();
    header("Location: wishlist.php");
    exit();
}

// Fetch wishlist items
$wishlistQuery = "SELECT p.* FROM products p 
                  INNER JOIN wishlist w ON p.product_id = w.product_id 
                  WHERE w.user_id = ?";
$wishlistStmt = $conn->prepare($wishlistQuery);
$wishlistStmt->bind_param("i", $user_id);
$wishlistStmt->execute();
$wishlistItems = $wishlistStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist | Elegant Decor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php echo $backgroundStyle; ?>
    <style>
        .wishlist-header {
            text-align: center;
            padding: 50px 0;
            background-color: white;
            border-radius: 15px;
            margin-bottom: 30px;
            border: 1px solid #FFD1DC;
        }
        
        .wishlist-icon {
            font-size: 3.5em;
            color: #D4AF37;
            margin-bottom: 20px;
        }
        
        .wishlist-count {
            background-color: #D4AF37;
            color: white;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8em;
            margin-left: 5px;
            vertical-align: middle;
        }
        
        .empty-wishlist {
            text-align: center;
            padding: 80px 20px;
            background-color: white;
            border-radius: 15px;
            border: 2px dashed #FFD1DC;
        }
        
        .empty-icon {
            font-size: 4em;
            color: #FFD1DC;
            margin-bottom: 20px;
        }
        
        .wishlist-item {
            background-color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            border: 1px solid #FFD1DC;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .wishlist-item:hover {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transform: translateY(-5px);
        }
        
        .remove-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #FFF5F5;
            border: 1px solid #FFD1DC;
            color: #FF6B6B;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .remove-btn:hover {
            background-color: #FF6B6B;
            border-color: #FF6B6B;
            color: white;
            transform: rotate(90deg);
        }
        
        .wishlist-image {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #FFD1DC;
        }
        
        .wishlist-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .action-btn {
            flex: 1;
            padding: 10px 15px;
            border-radius: 8px;
            font-size: 0.9em;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
        }
        
        .stock-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: 500;
            margin-left: 10px;
        }
        
        .in-stock {
            background-color: #d4edda;
            color: #155724;
        }
        
        .out-stock {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php" style="color: #D4AF37; font-size: 1.5em;">
                <i class="fas fa-home me-2"></i>Elegant Decor
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a class="nav-link-custom" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-custom" href="products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-custom active" href="wishlist.php">
                            <i class="fas fa-heart"></i> Wishlist
                            <span class="wishlist-count"><?php echo $wishlistItems->num_rows; ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-custom" href="cart.php">
                            <i class="fas fa-shopping-cart"></i> Cart
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link-custom dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo $_SESSION['user_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Wishlist Header -->
    <div class="container">
        <div class="wishlist-header">
            <div class="wishlist-icon">
                <i class="fas fa-heart"></i>
            </div>
            <h1 class="mb-3">My Wishlist</h1>
            <p class="text-muted">Save your favorite items for later</p>
        </div>
        
        <?php if($wishlistItems->num_rows > 0): ?>
            <div class="mb-4">
                <h5 class="section-title">Saved Items (<?php echo $wishlistItems->num_rows; ?>)</h5>
            </div>
            
            <?php while($item = $wishlistItems->fetch_assoc()): ?>
                <div class="wishlist-item">
                    <a href="wishlist.php?remove=<?php echo $item['product_id']; ?>" class="remove-btn" onclick="return confirm('Remove this item from wishlist?')">
                        <i class="fas fa-times"></i>
                    </a>
                    
                    <div class="row align-items-center">
                        <div class="col-md-2 mb-3 mb-md-0">
                            <img src="<?php echo $item['image_url']; ?>" class="wishlist-image" alt="<?php echo $item['name']; ?>">
                        </div>
                        <div class="col-md-5 mb-3 mb-md-0">
                            <h6 class="mb-2"><?php echo $item['name']; ?></h6>
                            <small class="text-muted d-block mb-2"><?php echo $item['category']; ?></small>
                            <p class="small text-muted mb-0"><?php echo substr($item['description'], 0, 100) . '...'; ?></p>
                        </div>
                        <div class="col-md-2 mb-3 mb-md-0">
                            <div class="text-center">
                                <span class="price d-block mb-1">$<?php echo $item['discount_price'] ?? $item['price']; ?></span>
                                <?php if($item['discount_price']): ?>
                                    <div class="old-price small">$<?php echo $item['price']; ?></div>
                                <?php endif; ?>
                                <span class="stock-status <?php echo $item['stock_quantity'] > 0 ? 'in-stock' : 'out-stock'; ?>">
                                    <?php echo $item['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="wishlist-actions">
                                <a href="product-detail.php?id=<?php echo $item['product_id']; ?>" class="btn btn-outline-primary action-btn">
                                    <i class="fas fa-eye me-1"></i> View
                                </a>
                                <?php if($item['stock_quantity'] > 0): ?>
                                    <a href="add-to-cart.php?id=<?php echo $item['product_id']; ?>" class="btn btn-primary action-btn">
                                        <i class="fas fa-cart-plus me-1"></i> Add to Cart
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-outline-secondary action-btn" disabled>
                                        <i class="fas fa-ban me-1"></i> Out of Stock
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
            
            <div class="text-center mt-5">
                <a href="products.php" class="btn btn-outline-primary me-3 px-4">
                    <i class="fas fa-arrow-left me-2"></i> Continue Shopping
                </a>
                <a href="cart.php" class="btn btn-primary px-4">
                    <i class="fas fa-shopping-cart me-2"></i> Go to Cart
                </a>
            </div>
        <?php else: ?>
            <div class="empty-wishlist">
                <div class="empty-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <h4 class="mb-3">Your wishlist is empty</h4>
                <p class="text-muted mb-4">Start adding items you love!</p>
                <a href="products.php" class="btn btn-primary px-5 py-2">
                    <i class="fas fa-shopping-bag me-2"></i> Browse Products
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer-custom mt-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h4 class="fw-bold mb-3" style="color: #D4AF37;">Elegant Decor</h4>
                    <p class="text-muted">Your personal collection of favorite decor items.</p>
                    <div class="d-flex gap-3 mt-3">
                        <a href="#" class="text-muted"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-pinterest fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-twitter fa-lg"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Quick Actions</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="products.php" class="text-decoration-none text-muted">Continue Shopping</a></li>
                        <li class="mb-2"><a href="cart.php" class="text-decoration-none text-muted">View Cart</a></li>
                        <li class="mb-2"><a href="index.php" class="text-decoration-none text-muted">Home Page</a></li>
                        <li class="mb-2"><a href="products.php" class="text-decoration-none text-muted">New Arrivals</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Need Help?</h5>
                    <p class="text-muted">
                        <i class="fas fa-comment me-2"></i>Live Chat: 9AM-6PM EST<br>
                        <i class="fas fa-phone me-2"></i>Call: +1 (555) 123-4567<br>
                        <i class="fas fa-envelope me-2"></i>Email: support@elegantdecor.com
                    </p>
                </div>
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Shopping Info</h5>
                    <p class="text-muted">
                        <i class="fas fa-truck me-2"></i>Free shipping on orders $50+<br>
                        <i class="fas fa-undo me-2"></i>30-day return policy<br>
                        <i class="fas fa-shield-alt me-2"></i>Secure checkout
                    </p>
                </div>
            </div>
            <hr class="my-4" style="border-color: #FFD1DC;">
            <div class="text-center text-muted">
                <p class="mb-0">&copy; 2024 Elegant Decor. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>