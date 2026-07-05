<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch user details
$userQuery = "SELECT * FROM users WHERE user_id = ?";
$userStmt = $conn->prepare($userQuery);
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();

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

// Process checkout
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $shipping_address = sanitize($_POST['shipping_address']);
    $payment_method = sanitize($_POST['payment_method']);
    $transaction_id = sanitize($_POST['transaction_id']);
    
    if ($cartItems->num_rows == 0) {
        $error = "Your cart is empty!";
    } elseif (empty($shipping_address)) {
        $error = "Please enter shipping address!";
    } elseif (empty($payment_method)) {
        $error = "Please select payment method!";
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Create order
            $orderStmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, payment_method, transaction_id) VALUES (?, ?, ?, ?, ?)");
            $orderStmt->bind_param("idsss", $user_id, $total, $shipping_address, $payment_method, $transaction_id);
            $orderStmt->execute();
            $order_id = $conn->insert_id;
            
            // Add order items
            $cartItems->data_seek(0); // Reset pointer
            while($item = $cartItems->fetch_assoc()) {
                $item_price = $item['discount_price'] ?? $item['price'];
                $orderItemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $orderItemStmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item_price);
                $orderItemStmt->execute();
                
                // Update stock
                $updateStockStmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ?");
                $updateStockStmt->bind_param("ii", $item['quantity'], $item['product_id']);
                $updateStockStmt->execute();
            }
            
            // Clear cart
            $clearCartStmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
            $clearCartStmt->bind_param("i", $user_id);
            $clearCartStmt->execute();
            
            $conn->commit();
            
            // Redirect to confirmation
            header("Location: order-confirmation.php?order_id=" . $order_id);
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Checkout failed: " . $e->getMessage();
        }
    }
}

// Reset cart items pointer
$cartItems->data_seek(0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Elegant Decor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php echo $backgroundStyle; ?>
    <style>
        .checkout-header {
            text-align: center;
            padding: 50px 0;
            background-color: white;
            border-radius: 15px;
            margin-bottom: 30px;
            border: 1px solid #FFD1DC;
        }
        
        .checkout-icon {
            font-size: 3.5em;
            color: #D4AF37;
            margin-bottom: 20px;
        }
        
        .checkout-step {
            background-color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid #FFD1DC;
        }
        
        .step-header {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #FFF5F5;
            border: 2px solid #D4AF37;
            color: #D4AF37;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .step-title {
            color: #5D4037;
            font-weight: 600;
            margin: 0;
        }
        
        .address-box {
            background-color: #FFF5F5;
            border-radius: 10px;
            padding: 25px;
            border: 1px solid #FFD1DC;
            margin-bottom: 20px;
        }
        
        .order-summary {
            background-color: white;
            border-radius: 15px;
            padding: 25px;
            border: 1px solid #FFD1DC;
            margin-bottom: 20px;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #FFD1DC;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-name {
            flex: 2;
        }
        
        .item-qty {
            flex: 1;
            text-align: center;
        }
        
        .item-price {
            flex: 1;
            text-align: right;
        }
        
        .payment-option {
            padding: 20px;
            border: 2px solid #FFD1DC;
            border-radius: 10px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            background-color: white;
        }
        
        .payment-option:hover {
            border-color: #D4AF37;
            background-color: #FFF5F5;
        }
        
        .payment-option.selected {
            border-color: #D4AF37;
            background-color: #FFF5F5;
        }
        
        .payment-icon {
            font-size: 2em;
            color: #D4AF37;
            margin-right: 15px;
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
        
        .payment-details {
            background-color: #FFF5F5;
            border-radius: 10px;
            padding: 20px;
            border: 1px solid #FFD1DC;
            margin-top: 15px;
            display: none;
        }
        
        .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
            color: #198754;
            font-size: 0.9em;
        }
        
        .cod-instructions {
            background-color: #FFF5F5;
            border-radius: 10px;
            padding: 20px;
            border: 1px solid #FFD1DC;
            margin-top: 15px;
            display: none;
        }
        
        .payment-info {
            background-color: #FFF5F5;
            border-radius: 10px;
            padding: 15px;
            border-left: 4px solid #D4AF37;
            margin-top: 10px;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-custom">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php" style="color: #D4AF37; font-size: 1.5em;">
                <i class="fas fa-home me-2"></i>Elegant Decor
            </a>
        </div>
    </nav>

    <!-- Checkout Header -->
    <div class="container">
        <div class="checkout-header">
            <div class="checkout-icon">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <h1 class="mb-3">Checkout</h1>
            <p class="text-muted">Complete your purchase in just a few steps</p>
        </div>
        
        <?php if($error): ?>
            <div class="alert alert-danger alert-custom"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($cartItems->num_rows == 0): ?>
            <div class="alert alert-warning alert-custom text-center py-4">
                <h4>Your cart is empty!</h4>
                <p class="mb-0">Add some items to your cart before checking out.</p>
                <a href="products.php" class="btn btn-primary mt-3">Shop Now</a>
            </div>
        <?php else: ?>
            <form method="POST" action="" id="checkoutForm">
                <div class="row">
                    <div class="col-lg-8">
                        <!-- Step 1: Shipping Address -->
                        <div class="checkout-step">
                            <div class="step-header">
                                <div class="step-number">1</div>
                                <h4 class="step-title">Shipping Address</h4>
                            </div>
                            <div class="address-box">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control form-control-custom" value="<?php echo htmlspecialchars($user['full_name']); ?>" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control form-control-custom" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Shipping Address *</label>
                                    <textarea class="form-control form-control-custom" name="shipping_address" rows="3" required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                    <small class="text-muted">Enter the complete shipping address including street, city, state, and ZIP code</small>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control form-control-custom" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Delivery Instructions (Optional)</label>
                                        <input type="text" class="form-control form-control-custom" placeholder="e.g., Leave at front door">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Step 2: Payment Method -->
                        <div class="checkout-step">
                            <div class="step-header">
                                <div class="step-number">2</div>
                                <h4 class="step-title">Payment Method</h4>
                            </div>
                            
                            <div class="row">
                                <!-- Credit/Debit Card -->
                                <div class="col-md-4 mb-3">
                                    <div class="payment-option" onclick="selectPayment('credit_card')">
                                        <div class="d-flex align-items-center">
                                            <div class="payment-icon">
                                                <i class="fas fa-credit-card"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-1">Credit/Debit Card</h6>
                                                <small class="text-muted">Visa, MasterCard, Amex</small>
                                            </div>
                                        </div>
                                        <input type="radio" name="payment_method" value="credit_card" style="display: none;">
                                    </div>
                                </div>
                                
                                <!-- PayPal -->
                                <div class="col-md-4 mb-3">
                                    <div class="payment-option" onclick="selectPayment('paypal')">
                                        <div class="d-flex align-items-center">
                                            <div class="payment-icon">
                                                <i class="fab fa-paypal"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-1">PayPal</h6>
                                                <small class="text-muted">Secure online payment</small>
                                            </div>
                                        </div>
                                        <input type="radio" name="payment_method" value="paypal" style="display: none;">
                                    </div>
                                </div>
                                
                                <!-- Cash on Delivery -->
                                <div class="col-md-4 mb-3">
                                    <div class="payment-option" onclick="selectPayment('cod')">
                                        <div class="d-flex align-items-center">
                                            <div class="payment-icon">
                                                <i class="fas fa-money-bill-wave"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-1">Cash on Delivery</h6>
                                                <small class="text-muted">Pay when you receive</small>
                                            </div>
                                        </div>
                                        <input type="radio" name="payment_method" value="cod" style="display: none;">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Credit Card Details -->
                            <div id="creditCardDetails" class="payment-details">
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Card Number</label>
                                        <input type="text" class="form-control form-control-custom" placeholder="1234 5678 9012 3456" maxlength="19">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Expiry Date</label>
                                        <input type="text" class="form-control form-control-custom" placeholder="MM/YY" maxlength="5">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">CVV</label>
                                        <input type="text" class="form-control form-control-custom" placeholder="123" maxlength="4">
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Cardholder Name</label>
                                        <input type="text" class="form-control form-control-custom" placeholder="John Doe">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- PayPal Details -->
                            <div id="paypalDetails" class="payment-details">
                                <div class="payment-info">
                                    <i class="fab fa-paypal me-2 text-primary"></i>
                                    <strong>PayPal Payment</strong>
                                    <p class="mb-0 mt-2">You will be redirected to PayPal to complete your payment securely. After completing payment on PayPal, you'll be redirected back to our site.</p>
                                </div>
                            </div>
                            
                            <!-- Cash on Delivery Details -->
                            <div id="codDetails" class="cod-instructions">
                                <div class="payment-info">
                                    <i class="fas fa-money-bill-wave me-2 text-success"></i>
                                    <strong>Cash on Delivery</strong>
                                    <p class="mb-0 mt-2">Pay with cash when your order is delivered. Our delivery executive will collect the payment at your doorstep.</p>
                                    
                                    <div class="mt-3">
                                        <h6>How it works:</h6>
                                        <ul class="mb-0">
                                            <li>Place your order without any advance payment</li>
                                            <li>We'll process and ship your order</li>
                                            <li>Pay the delivery executive in cash when you receive your order</li>
                                            <li>Get a printed receipt for your payment</li>
                                        </ul>
                                    </div>
                                    
                                    <div class="alert alert-warning alert-custom mt-3">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Note:</strong> Please keep exact change ready for the delivery executive. A ₹50 convenience fee applies for orders below ₹1000.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-3">
                                <label class="form-label">Transaction ID (Optional)</label>
                                <input type="text" class="form-control form-control-custom" name="transaction_id" placeholder="Enter transaction ID if available">
                                <small class="text-muted">For bank transfers or other payment methods</small>
                            </div>
                            
                            <div class="security-badge">
                                <i class="fas fa-shield-alt"></i>
                                <span>Your payment information is secure and encrypted</span>
                            </div>
                        </div>
                        
                        <!-- Step 3: Review & Confirm -->
                        <div class="checkout-step">
                            <div class="step-header">
                                <div class="step-number">3</div>
                                <h4 class="step-title">Review & Confirm</h4>
                            </div>
                            
                            <div class="mb-4">
                                <h6>Order Summary</h6>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Quantity</th>
                                                <th>Price</th>
                                                <th>Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $cartItems->data_seek(0); ?>
                                            <?php while($item = $cartItems->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo $item['name']; ?></td>
                                                    <td><?php echo $item['quantity']; ?></td>
                                                    <td>$<?php echo number_format($item['discount_price'] ?? $item['price'], 2); ?></td>
                                                    <td>$<?php echo number_format(($item['discount_price'] ?? $item['price']) * $item['quantity'], 2); ?></td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="#" class="text-decoration-none" style="color: #D4AF37;">Terms & Conditions</a> and confirm that all information provided is accurate.
                                </label>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary w-100 py-3">
                                    <i class="fas fa-lock me-2"></i> Place Order & Pay $<?php echo number_format($total, 2); ?>
                                </button>
                                <button type="button" class="btn btn-outline-primary w-100 py-2" onclick="window.history.back()">
                                    <i class="fas fa-arrow-left me-2"></i> Back to Cart
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Summary Sidebar -->
                    <div class="col-lg-4">
                        <div class="order-summary">
                            <h5 class="mb-4">Order Summary</h5>
                            
                            <div class="mb-4">
                                <?php $cartItems->data_seek(0); ?>
                                <?php while($item = $cartItems->fetch_assoc()): ?>
                                    <div class="order-item">
                                        <div class="item-name">
                                            <?php echo $item['name']; ?>
                                        </div>
                                        <div class="item-qty">
                                            x<?php echo $item['quantity']; ?>
                                        </div>
                                        <div class="item-price">
                                            $<?php echo number_format(($item['discount_price'] ?? $item['price']) * $item['quantity'], 2); ?>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                            
                            <div class="summary-row">
                                <span>Subtotal</span>
                                <span>$<?php echo number_format($subtotal, 2); ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Shipping</span>
                                <span>$<?php echo number_format($shipping, 2); ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Tax (8%)</span>
                                <span>$<?php echo number_format($tax, 2); ?></span>
                            </div>
                            <div class="summary-row total-row">
                                <span>Total Amount</span>
                                <span>$<?php echo number_format($total, 2); ?></span>
                            </div>
                        </div>
                        
                        <div class="checkout-step">
                            <h6 class="mb-3">Delivery Estimate</h6>
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-truck text-muted me-3 fa-lg"></i>
                                <div>
                                    <div class="fw-bold">3-5 Business Days</div>
                                    <small class="text-muted">Standard Shipping</small>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="fas fa-undo text-muted me-3 fa-lg"></i>
                                <div>
                                    <div class="fw-bold">30-Day Returns</div>
                                    <small class="text-muted">Hassle-free returns</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="checkout-step mt-4">
                            <h6 class="mb-3">Payment Security</h6>
                            <div class="row text-center">
                                <div class="col-4">
                                    <i class="fas fa-shield-alt fa-2x text-success mb-2"></i>
                                    <div class="small">SSL Secure</div>
                                </div>
                                <div class="col-4">
                                    <i class="fas fa-lock fa-2x text-success mb-2"></i>
                                    <div class="small">Encrypted</div>
                                </div>
                                <div class="col-4">
                                    <i class="fas fa-user-shield fa-2x text-success mb-2"></i>
                                    <div class="small">Verified</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="checkout-step mt-4">
                            <h6 class="mb-3">Need Help?</h6>
                            <p class="text-muted small mb-2">
                                <i class="fas fa-phone me-2"></i> Call us: +1 (555) 123-4567
                            </p>
                            <p class="text-muted small mb-0">
                                <i class="fas fa-envelope me-2"></i> Email: support@elegantdecor.com
                            </p>
                            <p class="text-muted small mb-0">
                                <i class="fas fa-clock me-2"></i> Support Hours: 9AM-6PM EST
                            </p>
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedPaymentMethod = '';
        
        function selectPayment(method) {
            selectedPaymentMethod = method;
            
            // Remove selected class from all options
            document.querySelectorAll('.payment-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            event.currentTarget.classList.add('selected');
            
            // Update radio button
            const radio = event.currentTarget.querySelector('input[type="radio"]');
            radio.checked = true;
            
            // Show/hide payment details
            document.querySelectorAll('.payment-details').forEach(details => {
                details.style.display = 'none';
            });
            
            document.querySelectorAll('.cod-instructions').forEach(details => {
                details.style.display = 'none';
            });
            
            if (method === 'credit_card') {
                document.getElementById('creditCardDetails').style.display = 'block';
                updatePaymentButton('Place Order & Pay');
            } else if (method === 'paypal') {
                document.getElementById('paypalDetails').style.display = 'block';
                updatePaymentButton('Proceed to PayPal');
            } else if (method === 'cod') {
                document.getElementById('codDetails').style.display = 'block';
                updatePaymentButton('Place COD Order');
            }
        }
        
        function updatePaymentButton(text) {
            const total = "<?php echo number_format($total, 2); ?>";
            const submitBtn = document.querySelector('button[type="submit"]');
            
            if (selectedPaymentMethod === 'cod') {
                submitBtn.innerHTML = `<i class="fas fa-shopping-bag me-2"></i> ${text} - $${total}`;
            } else if (selectedPaymentMethod === 'paypal') {
                submitBtn.innerHTML = `<i class="fab fa-paypal me-2"></i> ${text}`;
            } else {
                submitBtn.innerHTML = `<i class="fas fa-lock me-2"></i> ${text} $${total}`;
            }
        }
        
        // Format card number
        document.addEventListener('DOMContentLoaded', function() {
            const cardNumberInput = document.querySelector('input[placeholder="1234 5678 9012 3456"]');
            if (cardNumberInput) {
                cardNumberInput.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
                    let matches = value.match(/\d{4,16}/g);
                    let match = matches && matches[0] || '';
                    let parts = [];
                    
                    for (let i = 0; i < match.length; i += 4) {
                        parts.push(match.substring(i, i + 4));
                    }
                    
                    if (parts.length) {
                        e.target.value = parts.join(' ');
                    } else {
                        e.target.value = value;
                    }
                });
            }
            
            // Format expiry date
            const expiryInput = document.querySelector('input[placeholder="MM/YY"]');
            if (expiryInput) {
                expiryInput.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
                    if (value.length >= 2) {
                        e.target.value = value.substring(0, 2) + '/' + value.substring(2, 4);
                    }
                });
            }
            
            // Initialize Cash on Delivery as selected by default
            const codOption = document.querySelector('.payment-option[onclick*="cod"]');
            if (codOption) {
                codOption.click();
            }
        });
        
        // Form validation
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            if (selectedPaymentMethod === 'credit_card') {
                const cardNumber = document.querySelector('input[placeholder="1234 5678 9012 3456"]').value;
                const expiry = document.querySelector('input[placeholder="MM/YY"]').value;
                const cvv = document.querySelector('input[placeholder="123"]').value;
                const name = document.querySelector('input[placeholder="John Doe"]').value;
                
                if (!cardNumber || cardNumber.replace(/\s/g, '').length < 16) {
                    e.preventDefault();
                    alert('Please enter a valid 16-digit card number');
                    return false;
                }
                
                if (!expiry || expiry.length < 5) {
                    e.preventDefault();
                    alert('Please enter a valid expiry date (MM/YY)');
                    return false;
                }
                
                if (!cvv || cvv.length < 3) {
                    e.preventDefault();
                    alert('Please enter a valid CVV');
                    return false;
                }
                
                if (!name) {
                    e.preventDefault();
                    alert('Please enter the cardholder name');
                    return false;
                }
            }
            
            // Check if terms are accepted
            const termsCheckbox = document.getElementById('terms');
            if (!termsCheckbox.checked) {
                e.preventDefault();
                alert('Please accept the Terms & Conditions to proceed');
                return false;
            }
            
            // Show confirmation message based on payment method
            if (selectedPaymentMethod === 'cod') {
                if (!confirm('Are you sure you want to place a Cash on Delivery order?\n\nYou will pay when the order is delivered at your doorstep.')) {
                    e.preventDefault();
                    return false;
                }
            } else if (selectedPaymentMethod === 'paypal') {
                if (!confirm('You will be redirected to PayPal to complete your payment.\n\nClick OK to proceed to PayPal.')) {
                    e.preventDefault();
                    return false;
                }
            } else {
                if (!confirm('Please confirm your order details before proceeding with payment.')) {
                    e.preventDefault();
                    return false;
                }
            }
        });
        
        // Auto-fill shipping address if empty
        document.addEventListener('DOMContentLoaded', function() {
            const shippingAddress = document.querySelector('textarea[name="shipping_address"]');
            if (shippingAddress && !shippingAddress.value.trim()) {
                shippingAddress.value = "<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>\n";
                shippingAddress.value += "<?php echo htmlspecialchars($user['address'] ?? '123 Main Street'); ?>\n";
                shippingAddress.value += "New York, NY 10001\n";
                shippingAddress.value += "United States";
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>