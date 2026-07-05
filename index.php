<?php
require_once 'config.php';

// Fetch featured products
$featuredQuery = "SELECT * FROM products WHERE featured = TRUE LIMIT 8";
$featuredResult = $conn->query($featuredQuery);

// Fetch categories
$categoriesQuery = "SELECT DISTINCT category FROM products LIMIT 6";
$categoriesResult = $conn->query($categoriesQuery);

// Get total products count
$totalProducts = $conn->query("SELECT COUNT(*) as total FROM products")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elegant Decor | Premium Home Decor Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php echo $backgroundStyle; ?>
    <style>
        /* Additional Styles for Home Page */
        .category-card {
            text-align: center;
            padding: 25px 15px;
            border-radius: 12px;
            background: white;
            border: 2px solid #FFD1DC;
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .category-card:hover {
            border-color: #D4AF37;
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(212, 175, 55, 0.1);
        }
        
        .category-icon {
            font-size: 2.5em;
            color: #D4AF37;
            margin-bottom: 15px;
        }
        
        .hero-title {
            font-size: 3.5em;
            font-weight: 300;
            color: #5D4037;
            margin-bottom: 20px;
            line-height: 1.2;
        }
        
        .hero-subtitle {
            font-size: 1.2em;
            color: #795548;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .testimonial-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            border-left: 5px solid #D4AF37;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            height: 100%;
        }
        
        .testimonial-text {
            font-style: italic;
            color: #666;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        .testimonial-author {
            color: #D4AF37;
            font-weight: 600;
            margin-top: 15px;
            font-size: 0.9em;
        }
        
        .newsletter-section {
            background: linear-gradient(135deg, #FFF5F5 0%, #FFE8E8 100%);
            border-radius: 20px;
            padding: 50px;
            border: 2px dashed #D4AF37;
            margin-top: 40px;
        }
        
        .stat-card {
            text-align: center;
            padding: 25px;
            background: white;
            border-radius: 15px;
            border: 2px solid #FFD1DC;
        }
        
        .stat-number {
            font-size: 2.5em;
            color: #D4AF37;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #795548;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .feature-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #D4AF37;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 500;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.2em;
            }
            
            .hero-subtitle {
                font-size: 1em;
            }
            
            .newsletter-section {
                padding: 30px 20px;
            }
            
            .category-card {
                padding: 20px 10px;
            }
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
                        <a class="nav-link-custom active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-custom" href="products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-custom" href="#categories">Categories</a>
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

    <!-- Hero Section -->
    <div class="container">
        <div class="hero-section">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content">
                    <h1 class="hero-title">Transform Your Space With Elegance</h1>
                    <p class="hero-subtitle">Discover premium home decor items that blend style with comfort. Make your house feel like home with our curated collection of over <?php echo $totalProducts; ?> beautiful pieces.</p>
                    <a href="products.php" class="btn btn-primary btn-lg px-5 py-3">
                        Shop Now <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
                <div class="col-lg-6">
                    <img src="https://images.unsplash.com/photo-1616046229478-9901c5536a45" alt="Modern Home Decor" class="img-fluid rounded-3 shadow-lg">
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Section -->
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $totalProducts; ?>+</div>
                    <div class="stat-label">Products</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-number">24/7</div>
                    <div class="stat-label">Support</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-number">Free</div>
                    <div class="stat-label">Shipping</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-number">100%</div>
                    <div class="stat-label">Quality</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Featured Products -->
    <div class="container main-container">
        <h2 class="section-title">Featured Products</h2>
        <div class="product-grid">
            <?php while($product = $featuredResult->fetch_assoc()): ?>
                <div class="custom-card position-relative">
                    <?php if($product['discount_price']): ?>
                        <span class="badge-sale">SALE</span>
                    <?php endif; ?>
                    <?php if($product['featured']): ?>
                        <span class="feature-badge">FEATURED</span>
                    <?php endif; ?>
                    <img src="<?php echo $product['image_url']; ?>" class="product-img" alt="<?php echo $product['name']; ?>">
                    <div class="card-body p-3">
                        <h6 class="card-title mb-2"><?php echo $product['name']; ?></h6>
                        <p class="card-text text-muted small mb-3"><?php echo substr($product['description'], 0, 60) . '...'; ?></p>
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
        <div class="text-center mt-4">
            <a href="products.php" class="btn btn-primary px-5 py-2">View All Products</a>
        </div>
    </div>

    <!-- Categories -->
    <div class="container main-container" id="categories">
        <h2 class="section-title">Shop By Category</h2>
        <div class="row g-4">
            <?php 
            $icons = ['fas fa-vase', 'fas fa-couch', 'fas fa-palette', 'fas fa-utensils', 'fas fa-lightbulb', 'fas fa-leaf'];
            $i = 0;
            while($category = $categoriesResult->fetch_assoc()): 
            ?>
                <div class="col-md-4 col-lg-2">
                    <a href="products.php?category=<?php echo urlencode($category['category']); ?>" class="text-decoration-none">
                        <div class="category-card">
                            <div class="category-icon">
                                <i class="<?php echo $icons[$i % count($icons)]; ?>"></i>
                            </div>
                            <h6 class="fw-bold mb-0"><?php echo $category['category']; ?></h6>
                        </div>
                    </a>
                </div>
            <?php 
            $i++;
            endwhile; 
            ?>
        </div>
    </div>

    <!-- Testimonials -->
    <div class="container main-container">
        <h2 class="section-title">What Our Customers Say</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="testimonial-card">
                    <p class="testimonial-text">"The quality of their decor items is exceptional! My living room has never looked better. The delivery was fast and the packaging was perfect."</p>
                    <div class="testimonial-author">- Sarah Johnson</div>
                    <div class="text-warning">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <p class="testimonial-text">"Great customer service and fast delivery. The products exceeded my expectations! I'll definitely be ordering again."</p>
                    <div class="testimonial-author">- Michael Chen</div>
                    <div class="text-warning">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <p class="testimonial-text">"Beautiful collection and reasonable prices. Will definitely shop here again! The quality is outstanding for the price."</p>
                    <div class="testimonial-author">- Emily Rodriguez</div>
                    <div class="text-warning">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Newsletter -->
    <div class="container">
        <div class="newsletter-section">
            <div class="row align-items-center">
                <div class="col-md-6 mb-4 mb-md-0">
                    <h3 class="mb-3" style="color: #5D4037;">Subscribe to Our Newsletter</h3>
                    <p class="text-muted mb-0">Get updates on new arrivals, special offers, and decor tips. Be the first to know about our sales!</p>
                </div>
                <div class="col-md-6">
                    <form id="newsletterForm">
                        <div class="input-group">
                            <input type="email" class="form-control form-control-custom" placeholder="Your email address" required>
                            <button class="btn btn-primary" type="submit">Subscribe</button>
                        </div>
                        <small class="text-muted mt-2 d-block">We respect your privacy. Unsubscribe at any time.</small>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer-custom mt-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h4 class="fw-bold mb-3" style="color: #D4AF37;">Elegant Decor</h4>
                    <p class="text-muted">Transforming houses into homes with beautiful, quality decor since 2024. We believe every home tells a story.</p>
                    <div class="d-flex gap-3 mt-3">
                        <a href="#" class="text-muted"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-pinterest fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-twitter fa-lg"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php" class="text-decoration-none text-muted">Home</a></li>
                        <li class="mb-2"><a href="products.php" class="text-decoration-none text-muted">Products</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">About Us</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Customer Service</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Shipping Information</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Returns & Exchanges</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Privacy Policy</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Terms of Service</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Contact Us</h5>
                    <p class="text-muted">
                        <i class="fas fa-envelope me-2"></i>support@elegantdecor.com<br>
                        <i class="fas fa-phone me-2"></i>+1 (555) 123-4567<br>
                        <i class="fas fa-map-marker-alt me-2"></i>123 Design Street, New York, NY 10001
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
    <script>
        // Newsletter form submission
        document.getElementById('newsletterForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input').value;
            alert(`Thank you for subscribing with ${email}! You'll hear from us soon.`);
            this.reset();
        });
        
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>