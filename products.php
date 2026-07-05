<?php
require_once 'config.php';

// Get category filter
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'newest';

// Build query
$query = "SELECT * FROM products WHERE 1=1";
$params = [];
$types = "";

if ($category) {
    $query .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}

if ($search) {
    $query .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

// Add sorting
switch($sort) {
    case 'price_asc':
        $query .= " ORDER BY (discount_price IS NOT NULL, discount_price IS NULL), COALESCE(discount_price, price) ASC";
        break;
    case 'price_desc':
        $query .= " ORDER BY (discount_price IS NOT NULL, discount_price IS NULL), COALESCE(discount_price, price) DESC";
        break;
    case 'featured':
        $query .= " ORDER BY featured DESC, product_id DESC";
        break;
    default:
        $query .= " ORDER BY product_id DESC";
}

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();

// Get categories for filter
$categoriesResult = $conn->query("SELECT DISTINCT category FROM products ORDER BY category");

// Get total count
$totalQuery = "SELECT COUNT(*) as total FROM products";
if ($category) {
    $totalQuery .= " WHERE category = '$category'";
}
$totalResult = $conn->query($totalQuery);
$totalProducts = $totalResult->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products | Elegant Decor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php echo $backgroundStyle; ?>
    <style>
        .filter-section {
            background-color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid #FFD1DC;
        }
        
        .category-badge {
            display: inline-block;
            padding: 8px 20px;
            margin: 5px;
            background-color: #FFF5F5;
            border: 1px solid #FFD1DC;
            border-radius: 25px;
            color: #5D4037;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 0.9em;
        }
        
        .category-badge:hover, .category-badge.active {
            background-color: #D4AF37;
            border-color: #D4AF37;
            color: white;
            transform: translateY(-2px);
        }
        
        .product-actions {
            position: absolute;
            top: 15px;
            right: 15px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .custom-card:hover .product-actions {
            opacity: 1;
        }
        
        .action-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: white;
            border: 1px solid #FFD1DC;
            color: #5D4037;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .action-btn:hover {
            background-color: #D4AF37;
            border-color: #D4AF37;
            color: white;
            transform: scale(1.1);
        }
        
        .sort-dropdown {
            background-color: white;
            border: 1px solid #FFD1DC;
            border-radius: 8px;
            padding: 10px 15px;
            color: #5D4037;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .sort-dropdown:hover {
            border-color: #D4AF37;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box input {
            padding-right: 50px;
            border-radius: 25px;
        }
        
        .search-box .search-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #D4AF37;
            padding: 5px 10px;
        }
        
        .pagination-custom .page-link {
            color: #5D4037;
            border-color: #FFD1DC;
        }
        
        .pagination-custom .page-link:hover {
            background-color: #FFF5F5;
            border-color: #D4AF37;
        }
        
        .pagination-custom .page-item.active .page-link {
            background-color: #D4AF37;
            border-color: #D4AF37;
            color: white;
        }
        
        .no-results {
            text-align: center;
            padding: 60px 20px;
            background-color: white;
            border-radius: 15px;
            border: 2px dashed #FFD1DC;
        }
        
        .no-results-icon {
            font-size: 4em;
            color: #FFD1DC;
            margin-bottom: 20px;
        }
        
        .stock-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: 500;
        }
        
        .in-stock {
            background-color: #d4edda;
            color: #155724;
        }
        
        .low-stock {
            background-color: #fff3cd;
            color: #856404;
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
                        <a class="nav-link-custom active" href="products.php">Products</a>
                    </li>
                    <?php if(isLoggedIn()): ?>
                        <li class="nav-item">
                            <a class="nav-link-custom" href="wishlist.php">
                                <i class="fas fa-heart"></i> Wishlist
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
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link-custom" href="login.php">Login</a>
                        </li>
                        <li class="nav-item ms-2">
                            <a class="btn btn-primary" href="register.php">Sign Up</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Filter Section -->
    <div class="container">
        <div class="filter-section">
            <div class="row align-items-center mb-4">
                <div class="col-md-6 mb-3 mb-md-0">
                    <form method="GET" action="" class="search-box">
                        <div class="input-group">
                            <input type="text" class="form-control form-control-custom" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="search-btn">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-md-end">
                        <select class="form-select sort-dropdown w-auto" onchange="window.location.href='?sort='+this.value+'<?php echo $category ? '&category='.urlencode($category) : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>'">
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Sort by: Newest</option>
                            <option value="featured" <?php echo $sort == 'featured' ? 'selected' : ''; ?>>Sort by: Featured</option>
                            <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div>
                <h6 class="mb-3">Filter by Category:</h6>
                <div class="d-flex flex-wrap">
                    <a href="products.php" class="category-badge <?php echo !$category ? 'active' : ''; ?>">All Products</a>
                    <?php while($cat = $categoriesResult->fetch_assoc()): ?>
                        <a href="products.php?category=<?php echo urlencode($cat['category']); ?>" 
                           class="category-badge <?php echo $category == $cat['category'] ? 'active' : ''; ?>">
                            <?php echo $cat['category']; ?>
                        </a>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Products Section -->
    <div class="container main-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="section-title mb-0">
                <?php 
                if ($category) {
                    echo htmlspecialchars($category);
                } elseif ($search) {
                    echo 'Search: "' . htmlspecialchars($search) . '"';
                } else {
                    echo 'All Products';
                }
                ?>
            </h3>
            <span class="text-muted"><?php echo $totalProducts; ?> items</span>
        </div>
        
        <?php if($products->num_rows > 0): ?>
            <div class="product-grid">
                <?php while($product = $products->fetch_assoc()): ?>
                    <div class="custom-card position-relative">
                        <?php if($product['discount_price']): ?>
                            <span class="badge-sale">SALE</span>
                        <?php endif; ?>
                        
                        <?php if($product['stock_quantity'] > 10): ?>
                            <span class="stock-badge in-stock">In Stock</span>
                        <?php elseif($product['stock_quantity'] > 0): ?>
                            <span class="stock-badge low-stock">Low Stock</span>
                        <?php else: ?>
                            <span class="stock-badge out-stock">Out of Stock</span>
                        <?php endif; ?>
                        
                        <div class="position-relative">
                            <img src="<?php echo $product['image_url']; ?>" class="product-img" alt="<?php echo $product['name']; ?>">
                            <div class="product-actions">
                                <a href="add-to-wishlist.php?id=<?php echo $product['product_id']; ?>" class="action-btn" title="Add to Wishlist">
                                    <i class="fas fa-heart"></i>
                                </a>
                                <a href="add-to-cart.php?id=<?php echo $product['product_id']; ?>" class="action-btn" title="Add to Cart">
                                    <i class="fas fa-shopping-cart"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div class="card-body p-3">
                            <h6 class="card-title mb-2"><?php echo $product['name']; ?></h6>
                            <small class="text-muted d-block mb-2"><?php echo $product['category']; ?></small>
                            <p class="card-text text-muted small mb-3"><?php echo substr($product['description'], 0, 80) . '...'; ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="price">$<?php echo $product['discount_price'] ?? $product['price']; ?></span>
                                    <?php if($product['discount_price']): ?>
                                        <span class="old-price ms-2">$<?php echo $product['price']; ?></span>
                                    <?php endif; ?>
                                </div>
                                <a href="product-detail.php?id=<?php echo $product['product_id']; ?>" class="btn btn-outline-primary btn-sm">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <!-- Pagination (Simple Version) -->
            <div class="mt-5">
                <nav aria-label="Page navigation">
                    <ul class="pagination pagination-custom justify-content-center">
                        <li class="page-item disabled">
                            <a class="page-link" href="#" tabindex="-1">Previous</a>
                        </li>
                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                        <li class="page-item"><a class="page-link" href="#">3</a></li>
                        <li class="page-item">
                            <a class="page-link" href="#">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php else: ?>
            <div class="no-results">
                <div class="no-results-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h4 class="mb-3">No products found</h4>
                <p class="text-muted mb-4">Try adjusting your search or filter criteria</p>
                <a href="products.php" class="btn btn-primary px-4">View All Products</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer-custom mt-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h4 class="fw-bold mb-3" style="color: #D4AF37;">Elegant Decor</h4>
                    <p class="text-muted">Discover beautiful home decor that tells your story.</p>
                    <div class="d-flex gap-3 mt-3">
                        <a href="#" class="text-muted"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-pinterest fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-twitter fa-lg"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Shop</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="products.php" class="text-decoration-none text-muted">All Products</a></li>
                        <li class="mb-2"><a href="products.php?category=Vases" class="text-decoration-none text-muted">Vases</a></li>
                        <li class="mb-2"><a href="products.php?category=Cushions" class="text-decoration-none text-muted">Cushions</a></li>
                        <li class="mb-2"><a href="products.php?category=Wall+Decor" class="text-decoration-none text-muted">Wall Decor</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Help</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">FAQ</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Shipping Info</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Return Policy</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Contact Us</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Newsletter</h5>
                    <p class="text-muted">Subscribe for updates and offers</p>
                    <div class="input-group mb-3">
                        <input type="email" class="form-control form-control-custom" placeholder="Your email">
                        <button class="btn btn-primary" type="button">Subscribe</button>
                    </div>
                </div>
            </div>
            <hr class="my-4" style="border-color: #FFD1DC;">
            <div class="text-center text-muted">
                <p class="mb-0">&copy; 2024 Elegant Decor. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add to wishlist confirmation
        document.querySelectorAll('.action-btn[title="Add to Wishlist"]').forEach(btn => {
            btn.addEventListener('click', function(e) {
                <?php if(!isLoggedIn()): ?>
                    e.preventDefault();
                    if(confirm('You need to login to add items to wishlist. Go to login page?')) {
                        window.location.href = 'login.php';
                    }
                <?php endif; ?>
            });
        });
        
        // Add to cart confirmation
        document.querySelectorAll('.action-btn[title="Add to Cart"]').forEach(btn => {
            btn.addEventListener('click', function(e) {
                <?php if(!isLoggedIn()): ?>
                    e.preventDefault();
                    if(confirm('You need to login to add items to cart. Go to login page?')) {
                        window.location.href = 'login.php';
                    }
                <?php endif; ?>
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>