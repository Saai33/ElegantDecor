<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Add to cart
if (isset($_GET['add']) && is_numeric($_GET['add'])) {
    $product_id = intval($_GET['add']);
    $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
    
    // Check if already in cart
    $checkStmt = $conn->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $checkStmt->bind_param("ii", $user_id, $product_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        // Update quantity
        $updateStmt = $conn->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
        $updateStmt->bind_param("iii", $quantity, $user_id, $product_id);
        $updateStmt->execute();
        $updateStmt->close();
    } else {
        // Insert new
        $insertStmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $insertStmt->bind_param("iii", $user_id, $product_id, $quantity);
        $insertStmt->execute();
        $insertStmt->close();
    }
    $checkStmt->close();
    header("Location: cart.php");
    exit();
}

// Remove from cart
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $product_id = intval($_GET['remove']);
    $deleteStmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
    $deleteStmt->bind_param("ii", $user_id, $product_id);
    $deleteStmt->execute();
    $deleteStmt->close();
    header("Location: cart.php");
    exit();
}

// Update quantity
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_quantity'])) {
    foreach ($_POST['quantity'] as $product_id => $quantity) {
        $product_id = intval($product_id);
        $quantity = intval($quantity);
        
        if ($quantity > 0) {
            $updateStmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
            $updateStmt->bind_param("iii", $quantity, $user_id, $product_id);
            $updateStmt->execute();
            $updateStmt->close();
        } else {
            // Remove if quantity is 0
            $deleteStmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            $deleteStmt->bind_param("ii", $user_id, $product_id);
            $deleteStmt->execute();
            $deleteStmt->close();
        }
    }
    header("Location: cart.php");
    exit();
}

// Fetch cart items
$cartQuery = "SELECT p.*, c.quantity FROM products p 
              INNER JOIN cart c ON p.product_id = c.product_id 
              WHERE c.user_id = ?";
$cartStmt = $conn->prepare($cartQuery);
$cartStmt->bind_param("i", $user_id);
$cartStmt->execute();
$cartItems = $cartStmt->get_result();

// Calculate totals
$subtotal = 0;
$shipping = 9.99;
$tax_rate = 0.08;

while($item = $cartItems->fetch_assoc()) {
    $itemTotal = ($item['discount_price'] ?? $item['price']) * $item['quantity'];
    $subtotal += $itemTotal;
}
$tax = $subtotal * $tax_rate;
$total = $subtotal + $shipping + $tax;

// Reset pointer
$cartItems->data_seek(0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | Elegant Decor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php echo $backgroundStyle; ?>
    <style>
        .cart-header {
            text-align: center;
            padding: 50px 0;
            background-color: white;
            border-radius: 15px;
            margin-bottom: 30px;
            border: 1px solid #FFD1DC;
        }
        
        .cart-icon {
            font-size: 3.5em;
            color: #D4AF37;
            margin-bottom: 20px;
        }
        
        .cart-count {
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
        
        .cart-item {
            background-color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            border: 1px solid #FFD1DC;
            transition: all 0.3s ease;
        }
        
        .cart-item:hover {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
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
        
        .cart-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #FFD1DC;
        }
        
        .quantity-input {
            width: 80px;
            text-align: center;
            border: 1px solid #FFD1DC;
            border-radius: 8px;
            padding: 10px;
        }
        
        .summary-box {
            background-color: white;
            border-radius: 15px;
            padding: 30px;
            border: 1px solid #FFD1DC;
            position: sticky;
            top: 20px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px dashed #FFD1DC;
        }
        
        .total-row {
            font-weight: bold;
            font-size: 1.2em;
            color: #5D4037;
            border-bottom: none;
            border-top: 2px solid #FFD1DC;
            margin-top: 10px;
            padding-top: 15px;
        }
        
        .empty-cart {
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
        
        .coupon-box {
            background-color: #FFF5F5;
            border-radius: 10px;
            padding: 20px;
            border: 1px dashed #D4AF37;
            margin-bottom: 25px;
        }
        
        .payment-icons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }
        
        .payment-icons i {
            font-size: 2em;
            color: #999;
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
                        <a class="nav-link-custom" href="wishlist.php">
                            <i class="fas fa-heart"></i> Wishlist
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-custom active" href="cart.php">
                            <i class="fas fa-shopping-cart"></i> Cart
                            <span class="cart-count"><?php echo $cartItems->num_rows; ?></span>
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

    <!-- Cart Header -->
    <div class="container">
        <div class="cart-header">
            <div class="cart-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <h1 class="mb-3">Shopping Cart</h1>
            <p class="text-muted">Review your items and proceed to checkout</p>
        </div>
        
        <form method="POST" action="" id="cartForm">
            <div class="row">
                <div class="col-lg-8">
                    <?php if($cartItems->num_rows > 0): ?>
                        <?php while($item = $cartItems->fetch_assoc()): 
                            $itemTotal = ($item['discount_price'] ?? $item['price']) * $item['quantity'];
                        ?>
                            <div class="cart-item position-relative">
                                <a href="cart.php?remove=<?php echo $item['product_id']; ?>" class="remove-btn" onclick="return confirm('Remove this item from cart?')">
                                    <i class="fas fa-times"></i>
                                </a>
                                
                                <div class="row align-items-center">
                                    <div class="col-md-2 mb-3 mb-md-0">
                                        <img src="<?php echo $item['image_url']; ?>" class="cart-image" alt="<?php echo $item['name']; ?>">
                                    </div>
                                    <div class="col-md-4 mb-3 mb-md-0">
                                        <h6 class="mb-2"><?php echo $item['name']; ?></h6>
                                        <small class="text-muted d-block mb-2"><?php echo $item['category']; ?></small>
                                        <span class="price">$<?php echo number_format($item['discount_price'] ?? $item['price'], 2); ?></span>
                                        <?php if($item['discount_price']): ?>
                                            <span class="old-price ms-2">$<?php echo $item['price']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-3 mb-3 mb-md-0">
                                        <div class="d-flex align-items-center justify-content-center">
                                            <button type="button" class="quantity-btn" onclick="decreaseQuantity(<?php echo $item['product_id']; ?>)">-</button>
                                            <input type="number" name="quantity[<?php echo $item['product_id']; ?>]" 
                                                   class="quantity-input mx-2" 
                                                   value="<?php echo $item['quantity']; ?>" 
                                                   min="1" 
                                                   max="<?php echo $item['stock_quantity']; ?>"
                                                   onchange="updateCart()">
                                            <button type="button" class="quantity-btn" onclick="increaseQuantity(<?php echo $item['product_id']; ?>)">+</button>
                                        </div>
                                        <div class="text-center mt-2">
                                            <small class="text-muted">Max: <?php echo $item['stock_quantity']; ?></small>
                                        </div>
                                    </div>
                                    <div class="col-md-3 text-md-end">
                                        <span class="price d-block">$<?php echo number_format($itemTotal, 2); ?></span>
                                        <small class="text-muted">$<?php echo number_format($item['discount_price'] ?? $item['price'], 2); ?> each</small>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="products.php" class="btn btn-outline-primary px-4">
                                <i class="fas fa-arrow-left me-2"></i> Continue Shopping
                            </a>
                            <button type="submit" name="update_quantity" class="btn btn-primary px-4">
                                <i class="fas fa-sync-alt me-2"></i> Update Cart
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="empty-cart">
                            <div class="empty-icon">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <h4 class="mb-3">Your cart is empty</h4>
                            <p class="text-muted mb-4">Add some beautiful decor items to your cart!</p>
                            <a href="products.php" class="btn btn-primary px-5 py-2">
                                <i class="fas fa-shopping-bag me-2"></i> Start Shopping
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Order Summary -->
                <div class="col-lg-4 mt-4 mt-lg-0">
                    <div class="summary-box">
                        <h5 class="mb-4">Order Summary</h5>
                        
                        <div class="coupon-box">
                            <div class="input-group">
                                <input type="text" class="form-control form-control-custom" placeholder="Coupon code">
                                <button class="btn btn-outline-primary" type="button">Apply</button>
                            </div>
                        </div>
                        
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span id="subtotal">$<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping</span>
                            <span id="shipping">$<?php echo number_format($shipping, 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Tax (8%)</span>
                            <span id="tax">$<?php echo number_format($tax, 2); ?></span>
                        </div>
                        <div class="summary-row total-row">
                            <span>Total</span>
                            <span id="total">$<?php echo number_format($total, 2); ?></span>
                        </div>
                        
                        <?php if($cartItems->num_rows > 0): ?>
                            <a href="checkout.php" class="btn btn-primary w-100 mt-4 py-3">
                                <i class="fas fa-lock me-2"></i> Proceed to Checkout
                            </a>
                        <?php endif; ?>
                        
                        <div class="payment-icons">
                            <i class="fab fa-cc-visa"></i>
                            <i class="fab fa-cc-mastercard"></i>
                            <i class="fab fa-cc-amex"></i>
                            <i class="fab fa-cc-paypal"></i>
                            <i class="fab fa-apple-pay"></i>
                        </div>
                        
                        <div class="mt-4 text-center">
                            <small class="text-muted">
                                <i class="fas fa-shield-alt me-2"></i> Secure checkout
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Footer -->
    <footer class="footer-custom mt-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h4 class="fw-bold mb-3" style="color: #D4AF37;">Elegant Decor</h4>
                    <p class="text-muted">Secure shopping with guaranteed quality.</p>
                    <div class="d-flex gap-3 mt-3">
                        <a href="#" class="text-muted"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-pinterest fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-twitter fa-lg"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Shopping Help</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Shipping Information</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Returns & Exchanges</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Contact Customer Service</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none text-muted">Size Guide</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Secure Shopping</h5>
                    <p class="text-muted">
                        <i class="fas fa-lock me-2"></i>SSL Encrypted<br>
                        <i class="fas fa-shield-alt me-2"></i>Safe & Secure<br>
                        <i class="fas fa-heart me-2"></i>Satisfaction Guaranteed<br>
                        <i class="fas fa-truck me-2"></i>Fast Delivery
                    </p>
                </div>
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">Contact Info</h5>
                    <p class="text-muted">
                        <i class="fas fa-map-marker-alt me-2"></i>123 Design Street<br>
                        <span style="padding-left: 24px;">New York, NY 10001</span><br>
                        <i class="fas fa-phone me-2"></i>+1 (555) 123-4567<br>
                        <i class="fas fa-envelope me-2"></i>support@elegantdecor.com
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
        function increaseQuantity(productId) {
            const input = document.querySelector(`input[name="quantity[${productId}]"]`);
            const max = parseInt(input.max);
            if (parseInt(input.value) < max) {
                input.value = parseInt(input.value) + 1;
                updateCart();
            }
        }
        
        function decreaseQuantity(productId) {
            const input = document.querySelector(`input[name="quantity[${productId}]"]`);
            if (parseInt(input.value) > 1) {
                input.value = parseInt(input.value) - 1;
                updateCart();
            }
        }
        
        function updateCart() {
            // In a real application, you would calculate this via AJAX
            // For now, we'll just update the displayed totals
            let subtotal = 0;
            document.querySelectorAll('.cart-item').forEach(item => {
                const priceElement = item.querySelector('.price:not(.old-price)');
                const price = parseFloat(priceElement.textContent.replace('$', ''));
                const quantity = parseInt(item.querySelector('.quantity-input').value);
                subtotal += price * quantity;
            });
            
            const shipping = 9.99;
            const tax = subtotal * 0.08;
            const total = subtotal + shipping + tax;
            
            document.getElementById('subtotal').textContent = '$' + subtotal.toFixed(2);
            document.getElementById('tax').textContent = '$' + tax.toFixed(2);
            document.getElementById('total').textContent = '$' + total.toFixed(2);
        }
        
        // Apply coupon code
        document.querySelector('.coupon-box button').addEventListener('click', function() {
            const couponCode = this.previousElementSibling.value;
            if (couponCode) {
                alert('Coupon code "' + couponCode + '" applied!');
            } else {
                alert('Please enter a coupon code');
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>