<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id == 0) {
    header("Location: index.php");
    exit();
}

// Fetch order details
$orderQuery = "SELECT o.*, u.full_name, u.email FROM orders o 
               JOIN users u ON o.user_id = u.user_id 
               WHERE o.order_id = ? AND o.user_id = ?";
$orderStmt = $conn->prepare($orderQuery);
$orderStmt->bind_param("ii", $order_id, $_SESSION['user_id']);
$orderStmt->execute();
$order = $orderStmt->get_result()->fetch_assoc();

if (!$order) {
    header("Location: index.php");
    exit();
}

// Fetch order items
$itemsQuery = "SELECT p.name, p.image_url, oi.quantity, oi.price 
               FROM order_items oi 
               JOIN products p ON oi.product_id = p.product_id 
               WHERE oi.order_id = ?";
$itemsStmt = $conn->prepare($itemsQuery);
$itemsStmt->bind_param("i", $order_id);
$itemsStmt->execute();
$orderItems = $itemsStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation | Elegant Decor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php echo $backgroundStyle; ?>
    <style>
        .confirmation-container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            border-radius: 20px;
            padding: 50px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.1);
            border: 2px solid #FFD1DC;
        }
        
        .success-icon {
            font-size: 4em;
            color: #D4AF37;
            margin-bottom: 20px;
        }
        
        .confirmation-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .order-number {
            background-color: #FFF5F5;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #FFD1DC;
            margin-bottom: 30px;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #FFD1DC;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #FFD1DC;
        }
        
        .summary-box {
            background-color: #FFF5F5;
            border-radius: 10px;
            padding: 25px;
            border: 1px solid #FFD1DC;
            margin-top: 30px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
        }
        
        .total-row {
            font-weight: bold;
            font-size: 1.2em;
            color: #5D4037;
            border-top: 2px solid #FFD1DC;
            margin-top: 10px;
            padding-top: 15px;
        }
        
        .timeline {
            position: relative;
            padding-left: 30px;
            margin: 30px 0;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: #D4AF37;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 25px;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -33px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: #D4AF37;
            border: 2px solid white;
            box-shadow: 0 0 0 3px #D4AF37;
        }
        
        .action-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 40px;
        }
        
        .info-box {
            background-color: #FFF5F5;
            border-radius: 10px;
            padding: 20px;
            border: 1px solid #FFD1DC;
            margin-bottom: 20px;
        }
        
        .tracking-number {
            background-color: #D4AF37;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 500;
            display: inline-block;
            margin-top: 10px;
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

    <!-- Confirmation -->
    <div class="container mt-5 mb-5">
        <div class="confirmation-container">
            <div class="confirmation-header">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h1 class="mb-3">Order Confirmed!</h1>
                <p class="text-muted">Thank you for your purchase. Your order has been received and is being processed.</p>
            </div>
            
            <div class="order-number">
                <div class="row">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <h6>Order Number</h6>
                        <h3 class="text-primary">#<?php echo str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?></h3>
                    </div>
                    <div class="col-md-6">
                        <h6>Order Date</h6>
                        <h5><?php echo date('F d, Y', strtotime($order['order_date'])); ?></h5>
                        <small class="text-muted"><?php echo date('h:i A', strtotime($order['order_date'])); ?></small>
                    </div>
                </div>
            </div>
            
            <div class="info-box">
                <h5 class="mb-3">Shipping Information</h5>
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-2"><strong><?php echo htmlspecialchars($order['full_name']); ?></strong></p>
                        <p class="mb-2 text-muted"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                        <p class="mb-0 text-muted"><?php echo htmlspecialchars($order['email']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6>Payment Method</h6>
                        <p class="mb-2"><?php echo ucfirst($order['payment_method']); ?></p>
                        <?php if($order['transaction_id']): ?>
                            <p class="mb-0">Transaction ID: <?php echo $order['transaction_id']; ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="info-box">
                <h5 class="mb-3">Order Details</h5>
                <?php while($item = $orderItems->fetch_assoc()): ?>
                    <div class="order-item">
                        <div class="d-flex align-items-center" style="flex: 2;">
                            <img src="<?php echo $item['image_url']; ?>" class="item-image me-3">
                            <div>
                                <h6 class="mb-1"><?php echo $item['name']; ?></h6>
                                <small class="text-muted">Quantity: <?php echo $item['quantity']; ?></small>
                            </div>
                        </div>
                        <div style="flex: 1; text-align: right;">
                            <h6>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></h6>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <div class="summary-box">
                <h5 class="mb-3">Order Summary</h5>
                <?php 
                $orderItems->data_seek(0);
                while($item = $orderItems->fetch_assoc()): 
                ?>
                    <div class="summary-row">
                        <span><?php echo $item['name']; ?> x<?php echo $item['quantity']; ?></span>
                        <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                    </div>
                <?php endwhile; ?>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span>$9.99</span>
                </div>
                <div class="summary-row total-row">
                    <span>Total Amount</span>
                    <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
            </div>
            
            <div class="timeline">
                <h5 class="mb-3">Order Status Timeline</h5>
                <div class="timeline-item">
                    <h6 class="mb-1">Order Confirmed</h6>
                    <p class="text-muted mb-0">Your order has been received and is being processed.</p>
                </div>
                <div class="timeline-item">
                    <h6 class="mb-1">Processing</h6>
                    <p class="text-muted mb-0">We're preparing your items for shipment.</p>
                </div>
                <div class="timeline-item">
                    <h6 class="mb-1">Shipped</h6>
                    <p class="text-muted mb-0">Your order is on its way to you! Estimated delivery: 3-5 business days.</p>
                </div>
                <div class="timeline-item">
                    <h6 class="mb-1">Delivered</h6>
                    <p class="text-muted mb-0">Your order has been delivered.</p>
                </div>
            </div>
            
            <div class="info-box">
                <h5 class="mb-3">What's Next?</h5>
                <div class="row">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <h6><i class="fas fa-envelope text-primary me-2"></i>Email Confirmation</h6>
                        <p class="text-muted small">You'll receive an email confirmation with your order details and tracking information.</p>
                    </div>
                    <div class="col-md-6">
                        <h6><i class="fas fa-truck text-primary me-2"></i>Shipping Updates</h6>
                        <p class="text-muted small">We'll notify you when your order ships and provide tracking details.</p>
                    </div>
                </div>
            </div>
            
            <div class="action-buttons">
                <a href="index.php" class="btn btn-outline-primary px-4">
                    <i class="fas fa-home me-2"></i> Back to Home
                </a>
                <a href="products.php" class="btn btn-primary px-4">
                    <i class="fas fa-shopping-bag me-2"></i> Continue Shopping
                </a>
            </div>
            
            <div class="text-center mt-5">
                <p class="text-muted mb-3">Need help with your order?</p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="#" class="text-decoration-none" style="color: #D4AF37;">
                        <i class="fas fa-question-circle me-1"></i> FAQ
                    </a>
                    <a href="#" class="text-decoration-none" style="color: #D4AF37;">
                        <i class="fas fa-headset me-1"></i> Contact Support
                    </a>
                    <a href="#" class="text-decoration-none" style="color: #D4AF37;">
                        <i class="fas fa-file-invoice me-1"></i> View Invoice
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Generate tracking number
        const trackingNumber = 'TRK' + Math.random().toString(36).substr(2, 9).toUpperCase();
        document.querySelector('.timeline-item:nth-child(3) p').innerHTML += 
            '<br><span class="tracking-number">Tracking #: ' + trackingNumber + '</span>';
    </script>
</body>
</html>
<?php $conn->close(); ?>