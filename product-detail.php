<?php
require_once 'config.php';

if (!isset($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$product_id = intval($_GET['id']);
$query = "SELECT * FROM products WHERE product_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    header("Location: products.php");
    exit();
}

// Get related products
$relatedQuery = "SELECT * FROM products WHERE category = ? AND product_id != ? LIMIT 4";
$relatedStmt = $conn->prepare($relatedQuery);
$relatedStmt->bind_param("si", $product['category'], $product_id);
$relatedStmt->execute();
$relatedProducts = $relatedStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['name']; ?> | Elegant Decor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php echo $backgroundStyle; ?>
    <style>
        .product-gallery {
            border-radius: 15px;
            overflow: hidden;
            border: 1px solid #FFD1DC;
            background-color: white;
        }
        
        .product-gallery img {
            width: 100%;
            height: 400px;
            object-fit: cover;
        }
        
        .thumbnail-container {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            overflow-x: auto;
            padding-bottom: 10px;
        }
        
        .thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid transparent;
            cursor: pointer;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }
        
        .thumbnail:hover, .thumbnail.active {
            border-color: #D4AF37;
        }
        
        .product-info {
            background-color: white;
            border-radius: 15px;
            padding: 30px;
            border: 1px solid #FFD1DC;
            height: 100%;
        }
        
        .product-title {
            color: #5D4037;
            font-weight: 300;
            margin-bottom: 15px;
            font-size: 1.8em;
        }
        
        .product-price {
            font-size: 1.8em;
            color: #D4AF37;
            font-weight: bold;
        }
        
        .old-price {
            text-decoration: line-through;
            color: #999;
            font-size: 1.2em;
            margin-left: 10px;
        }
        
        .sale-badge {
            background-color: #FF6B6B;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            display: inline-block;
            margin-left: 15px;
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 20px 0;
        }
        
        .quantity-input {
            width: 70px;
            text-align: center;
            border: 1px solid #FFD1DC;
            border-radius: 8px;
            padding: 10px;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .action-btn {
            flex: 1;
            padding: 12px;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .action-btn i {
            margin-right: 8px;
        }
        
        .product-tabs {
            background-color: white;
            border-radius: 15px;
            padding: 30px;
            margin-top: 40px;
            border: 1px solid #FFD1DC;
        }
        
        .nav-tabs .nav-link {
            color: #5D4037;
            border: none;
            padding: 12px 25px;
            font-weight: 500;
        }
        
        .nav-tabs .nav-link.active {
            color: #D4AF37;
            border-bottom: 3px solid #D4AF37;
            background: none;
        }
        
        .stock-badge {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 0.9em;
            font-weight: 500;
            margin-left: 15px;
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
        
        .features-list {
            list-style: none;
            padding-left: 0;
        }
        
        .features-list li {
            padding: 8px 0;
            border-bottom: 1px solid #FFD1DC;
        }
        
        .features-list li:last-child {
            border-bottom: none;
        }
        
        .features-list i {
            color: #D4AF37;
            margin-right: 10px;
            width: 20px;
        }
        
        .review-card {
            background-color: #FFF5F5;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #FFD1DC;
        }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .review-author {
            font-weight: 600;
            color: #5D4037;
        }
        
        .review-date {
            color: #999;
            font-size: 0.9em;
        }
        
        .rating {
            color: #FFD700;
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

    <!-- Product Details -->
    <div class="container mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb" style="background-color: transparent; padding: 0;">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none" style="color: #5D4037;">Home</a></li>
                <li class="breadcrumb-item"><a href="products.php" class="text-decoration-none" style="color: #5D4037;">Products</a></li>
                <li class="breadcrumb-item active" style="color: #D4AF37;"><?php echo $product['name']; ?></li>
            </ol>
        </nav>
        
        <div class="row g-4">
            <!-- Product Images -->
            <div class="col-lg-6">
                <div class="product-gallery">
                    <img src="<?php echo $product['image_url']; ?>" id="mainImage" alt="<?php echo $product['name']; ?>" class="img-fluid">
                </div>
                <div class="thumbnail-container">
                    <img src="<?php echo $product['image_url']; ?>" class="thumbnail active" onclick="changeImage(this.src)">
                    <!-- Additional thumbnails -->
                    <img src="https://images.unsplash.com/photo-1556909114-f6e7ad7d3136" class="thumbnail" onclick="changeImage(this.src)">
                    <img src="https://images.unsplash.com/photo-1556909114-f6e7ad7d3136" class="thumbnail" onclick="changeImage(this.src)">
                    <img src="https://images.unsplash.com/photo-1556909114-f6e7ad7d3136" class="thumbnail" onclick="changeImage(this.src)">
                </div>
            </div>
            
            <!-- Product Info -->
            <div class="col-lg-6">
                <div class="product-info">
                    <h1 class="product-title"><?php echo $product['name']; ?></h1>
                    
                    <div class="d-flex align-items-center mb-3">
                        <span class="product-price">$<?php echo $product['discount_price'] ?? $product['price']; ?></span>
                        <?php if($product['discount_price']): ?>
                            <span class="old-price">$<?php echo $product['price']; ?></span>
                            <span class="sale-badge">Save $<?php echo number_format($product['price'] - $product['discount_price'], 2); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <span class="text-muted">Category: </span>
                        <a href="products.php?category=<?php echo urlencode($product['category']); ?>" class="text-decoration-none" style="color: #D4AF37;">
                            <?php echo $product['category']; ?>
                        </a>
                    </div>
                    
                    <div class="mb-4">
                        <span class="text-muted">Availability: </span>
                        <?php if($product['stock_quantity'] > 10): ?>
                            <span class="stock-badge in-stock">In Stock (<?php echo $product['stock_quantity']; ?> available)</span>
                        <?php elseif($product['stock_quantity'] > 0): ?>
                            <span class="stock-badge low-stock">Only <?php echo $product['stock_quantity']; ?> left</span>
                        <?php else: ?>
                            <span class="stock-badge out-stock">Out of Stock</span>
                        <?php endif; ?>
                    </div>
                    
                    <p class="mb-4"><?php echo $product['description']; ?></p>
                    
                    <ul class="features-list">
                        <li><i class="fas fa-check"></i> Premium quality materials</li>
                        <li><i class="fas fa-check"></i> Handcrafted with attention to detail</li>
                        <li><i class="fas fa-check"></i> Easy to clean and maintain</li>
                        <li><i class="fas fa-check"></i> Eco-friendly packaging</li>
                    </ul>
                    
                    <?php if($product['stock_quantity'] > 0): ?>
                        <div class="quantity-selector">
                            <span class="text-muted me-3">Quantity:</span>
                            <button class="quantity-btn" onclick="decreaseQuantity()">-</button>
                            <input type="number" id="quantity" class="quantity-input" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>">
                            <button class="quantity-btn" onclick="increaseQuantity()">+</button>
                            <span class="text-muted ms-2">Max: <?php echo $product['stock_quantity']; ?></span>
                        </div>
                        
                        <div class="action-buttons">
                            <a href="add-to-cart.php?id=<?php echo $product['product_id']; ?>&quantity=1" class="btn btn-primary action-btn" onclick="return addToCart(event)">
                                <i class="fas fa-shopping-cart"></i> Add to Cart
                            </a>
                            <a href="add-to-wishlist.php?id=<?php echo $product['product_id']; ?>" class="btn btn-outline-primary action-btn">
                                <i class="fas fa-heart"></i> Add to Wishlist
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning alert-custom">
                            <i class="fas fa-exclamation-triangle me-2"></i> This product is currently out of stock.
                        </div>
                        <a href="add-to-wishlist.php?id=<?php echo $product['product_id']; ?>" class="btn btn-outline-primary action-btn">
                            <i class="fas fa-bell"></i> Notify When Available
                        </a>
                    <?php endif; ?>
                    
                    <div class="mt-4 pt-4 border-top">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="text-muted mb-2"><i class="fas fa-shipping-fast fa-2x"></i></div>
                                <small>Free Shipping</small>
                            </div>
                            <div class="col-4">
                                <div class="text-muted mb-2"><i class="fas fa-undo fa-2x"></i></div>
                                <small>30-Day Returns</small>
                            </div>
                            <div class="col-4">
                                <div class="text-muted mb-2"><i class="fas fa-shield-alt fa-2x"></i></div>
                                <small>Secure Payment</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Product Tabs -->
        <div class="product-tabs">
            <ul class="nav nav-tabs" id="productTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="description-tab" data-bs-toggle="tab" data-bs-target="#description">
                        Description
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="specs-tab" data-bs-toggle="tab" data-bs-target="#specs">
                        Specifications
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews">
                        Reviews (4.8)
                    </button>
                </li>
            </ul>
            <div class="tab-content mt-4" id="productTabContent">
                <div class="tab-pane fade show active" id="description">
                    <p><?php echo $product['description']; ?></p>
                    <p>This beautiful piece is designed to enhance your living space with its elegant design and premium quality. Perfect for modern homes looking for a touch of sophistication.</p>
                </div>
                <div class="tab-pane fade" id="specs">
                    <table class="table">
                        <tr>
                            <th width="200">Material</th>
                            <td>Premium Ceramic with Rose Gold Accents</td>
                        </tr>
                        <tr>
                            <th>Dimensions</th>
                            <td>12" x 8" x 6" (30cm x 20cm x 15cm)</td>
                        </tr>
                        <tr>
                            <th>Weight</th>
                            <td>2.5 lbs (1.1 kg)</td>
                        </tr>
                        <tr>
                            <th>Care Instructions</th>
                            <td>Wipe clean with damp cloth. Avoid harsh chemicals.</td>
                        </tr>
                        <tr>
                            <th>Warranty</th>
                            <td>1 Year Manufacturer Warranty</td>
                        </tr>
                    </table>
                </div>
                <div class="tab-pane fade" id="reviews">
                    <div class="row mb-5">
                        <div class="col-md-4 text-center mb-4 mb-md-0">
                            <h2 class="text-primary mb-2">4.8</h2>
                            <div class="rating mb-3">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star-half-alt"></i>
                            </div>
                            <p class="text-muted">Based on 124 reviews</p>
                        </div>
                        <div class="col-md-8">
                            <h5>Write a Review</h5>
                            <form id="reviewForm">
                                <div class="mb-3">
                                    <label class="form-label">Your Rating</label>
                                    <div class="rating" id="ratingStars">
                                        <i class="far fa-star" data-rating="1"></i>
                                        <i class="far fa-star" data-rating="2"></i>
                                        <i class="far fa-star" data-rating="3"></i>
                                        <i class="far fa-star" data-rating="4"></i>
                                        <i class="far fa-star" data-rating="5"></i>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <textarea class="form-control form-control-custom" rows="3" placeholder="Share your experience with this product..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Submit Review</button>
                            </form>
                        </div>
                    </div>
                    
                    <h5 class="mb-4">Customer Reviews</h5>
                    <div class="review-card">
                        <div class="review-header">
                            <div class="review-author">Sarah Johnson</div>
                            <div class="review-date">2 days ago</div>
                        </div>
                        <div class="rating mb-2">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <p>"The quality exceeded my expectations. Perfect for my living room!"</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if($relatedProducts->num_rows > 0): ?>
            <div class="mt-5 main-container">
                <h3 class="section-title mb-4">Related Products</h3>
                <div class="product-grid">
                    <?php while($related = $relatedProducts->fetch_assoc()): ?>
                        <div class="custom-card">
                            <a href="product-detail.php?id=<?php echo $related['product_id']; ?>" class="text-decoration-none">
                                <img src="<?php echo $related['image_url']; ?>" class="product-img" alt="<?php echo $related['name']; ?>">
                                <div class="card-body p-3">
                                    <h6 class="card-title text-dark mb-2"><?php echo $related['name']; ?></h6>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="price">$<?php echo $related['discount_price'] ?? $related['price']; ?></span>
                                        <span class="btn btn-outline-primary btn-sm">View</span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer-custom mt-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h4 class="fw-bold mb-3" style="color: #D4AF37;">Elegant Decor</h4>
                    <p class="text-muted">Bringing beauty to your home, one piece at a time.</p>
                    <div class="d-flex gap-3 mt-3">
                        <a href="#" class="text-muted"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-pinterest fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-twitter fa-lg"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Customer Service</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Contact Us</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Shipping Policy</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Return & Exchange</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">FAQ</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Company</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">About Us</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Careers</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Press</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Blog</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Stay Connected</h5>
                    <p class="text-muted">Subscribe to our newsletter for the latest updates</p>
                    <div class="input-group mb-3">
                        <input type="email" class="form-control form-control-custom" placeholder="Email address">
                        <button class="btn btn-primary" type="button">
                            <i class="fas fa-paper-plane"></i>
                        </button>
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
        function changeImage(src) {
            document.getElementById('mainImage').src = src;
            document.querySelectorAll('.thumbnail').forEach(img => {
                img.classList.remove('active');
            });
            event.target.classList.add('active');
        }
        
        function increaseQuantity() {
            const input = document.getElementById('quantity');
            const max = parseInt(input.max);
            if (parseInt(input.value) < max) {
                input.value = parseInt(input.value) + 1;
            }
        }
        
        function decreaseQuantity() {
            const input = document.getElementById('quantity');
            if (parseInt(input.value) > 1) {
                input.value = parseInt(input.value) - 1;
            }
        }
        
        function addToCart(event) {
            const quantity = document.getElementById('quantity').value;
            <?php if(isLoggedIn()): ?>
                event.preventDefault();
                // Update the URL with quantity
                event.target.href = 'add-to-cart.php?id=<?php echo $product['product_id']; ?>&quantity=' + quantity;
                // Show confirmation
                if(confirm('Add ' + quantity + ' item(s) to cart?')) {
                    window.location.href = event.target.href;
                }
            <?php else: ?>
                event.preventDefault();
                if(confirm('You need to login to add items to cart. Go to login page?')) {
                    window.location.href = 'login.php';
                }
            <?php endif; ?>
        }
        
        // Rating stars
        document.querySelectorAll('#ratingStars i').forEach(star => {
            star.addEventListener('click', function() {
                const rating = this.getAttribute('data-rating');
                const stars = document.querySelectorAll('#ratingStars i');
                stars.forEach((s, index) => {
                    if (index < rating) {
                        s.classList.remove('far');
                        s.classList.add('fas');
                    } else {
                        s.classList.remove('fas');
                        s.classList.add('far');
                    }
                });
            });
            
            star.addEventListener('mouseover', function() {
                const rating = this.getAttribute('data-rating');
                const stars = document.querySelectorAll('#ratingStars i');
                stars.forEach((s, index) => {
                    if (index < rating) {
                        s.classList.remove('far');
                        s.classList.add('fas');
                    }
                });
            });
            
            star.addEventListener('mouseout', function() {
                const stars = document.querySelectorAll('#ratingStars i');
                stars.forEach(s => {
                    if (!s.classList.contains('selected')) {
                        s.classList.remove('fas');
                        s.classList.add('far');
                    }
                });
            });
        });
        
        // Review form
        document.getElementById('reviewForm').addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Thank you for your review! It will be published after moderation.');
            this.reset();
            // Reset stars
            document.querySelectorAll('#ratingStars i').forEach(star => {
                star.classList.remove('fas');
                star.classList.add('far');
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>