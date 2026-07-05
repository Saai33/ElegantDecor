<?php
require_once 'config.php';

if (!isAdminLoggedIn()) {
    header("Location: admin-login.php");
    exit();
}

// Handle status update
if (isset($_GET['update_status']) && is_numeric($_GET['update_status'])) {
    $order_id = intval($_GET['update_status']);
    $new_status = sanitize($_GET['status']);
    
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
    $stmt->bind_param("si", $new_status, $order_id);
    
    if ($stmt->execute()) {
        $message = "Order status updated successfully!";
    } else {
        $error = "Failed to update order status!";
    }
    $stmt->close();
}

// Fetch all orders
$orders = $conn->query("SELECT o.*, u.full_name, u.email 
                        FROM orders o 
                        JOIN users u ON o.user_id = u.user_id 
                        ORDER BY o.order_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders | Elegant Decor Admin</title>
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
        
        .badge-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-processing {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .status-shipped {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .status-delivered {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .order-details {
            background-color: #FFF5F5;
            border-radius: 10px;
            padding: 20px;
            margin-top: 10px;
            border: 1px solid #FFD1DC;
            display: none;
        }
        
        .status-selector {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .status-option {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.8em;
            cursor: pointer;
            border: 1px solid #FFD1DC;
            transition: all 0.3s ease;
            background-color: white;
            color: #5D4037;
        }
        
        .status-option:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .admin-header {
            background-color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #FFD1DC;
        }
        
        .filters {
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
            
            .status-selector {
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
                <a href="admin-products.php" class="menu-item">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="admin-orders.php" class="menu-item active">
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
                                <a href="admin-products.php" class="menu-item d-block mb-2">
                                    <i class="fas fa-box"></i> Products
                                </a>
                                <a href="admin-orders.php" class="menu-item active d-block mb-2">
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
                    <h1 class="h3 mb-0">Manage Orders</h1>
                    <div class="text-muted">
                        Total: <?php echo $orders->num_rows; ?> orders
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filters">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Status Filter</label>
                        <select class="form-select form-control-custom" onchange="filterOrders(this.value)">
                            <option value="">All Orders</option>
                            <option value="pending">Pending</option>
                            <option value="processing">Processing</option>
                            <option value="shipped">Shipped</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Date From</label>
                        <input type="date" class="form-control form-control-custom">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Date To</label>
                        <input type="date" class="form-control form-control-custom">
                    </div>
                    <div class="col-md-3 mb-3 d-flex align-items-end">
                        <button class="btn btn-primary w-100">Apply Filters</button>
                    </div>
                </div>
            </div>
            
            <?php if(isset($message)): ?>
                <div class="alert alert-success alert-custom"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger alert-custom"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Orders Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($order = $orders->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong>#<?php echo str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?></strong>
                                        <button class="btn btn-sm btn-outline-primary ms-2" 
                                                onclick="toggleDetails(<?php echo $order['order_id']; ?>)">
                                            <i class="fas fa-info-circle"></i>
                                        </button>
                                    </td>
                                    <td>
                                        <div><?php echo $order['full_name']; ?></div>
                                        <small class="text-muted"><?php echo $order['email']; ?></small>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                    <td><strong>$<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                    <td>
                                        <span class="badge bg-light text-dark">
                                            <?php echo ucfirst($order['payment_method']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-status status-<?php echo strtolower($order['status']); ?>">
                                            <?php echo $order['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="status-selector">
                                            <?php 
                                            $statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
                                            foreach($statuses as $status): 
                                                if($status != $order['status']):
                                            ?>
                                                <span class="status-option status-<?php echo strtolower($status); ?>" 
                                                      onclick="updateStatus(<?php echo $order['order_id']; ?>, '<?php echo $status; ?>')"
                                                      title="Change to <?php echo $status; ?>">
                                                    <i class="fas fa-arrow-right me-1"></i><?php echo $status; ?>
                                                </span>
                                            <?php 
                                                endif;
                                            endforeach; 
                                            ?>
                                        </div>
                                    </td>
                                </tr>
                                <tr id="details-<?php echo $order['order_id']; ?>" style="display: none;">
                                    <td colspan="7">
                                        <div class="order-details">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <h6>Shipping Address</h6>
                                                    <p class="text-muted"><?php echo nl2br($order['shipping_address']); ?></p>
                                                </div>
                                                <div class="col-md-6">
                                                    <h6>Order Items</h6>
                                                    <?php
                                                    $itemsQuery = "SELECT p.name, oi.quantity, oi.price 
                                                                   FROM order_items oi 
                                                                   JOIN products p ON oi.product_id = p.product_id 
                                                                   WHERE oi.order_id = ?";
                                                    $itemsStmt = $conn->prepare($itemsQuery);
                                                    $itemsStmt->bind_param("i", $order['order_id']);
                                                    $itemsStmt->execute();
                                                    $items = $itemsStmt->get_result();
                                                    ?>
                                                    <ul class="list-unstyled">
                                                        <?php while($item = $items->fetch_assoc()): ?>
                                                            <li><?php echo $item['name']; ?> x<?php echo $item['quantity']; ?> - $<?php echo number_format($item['price'], 2); ?></li>
                                                        <?php endwhile; ?>
                                                    </ul>
                                                </div>
                                            </div>
                                            <?php if($order['transaction_id']): ?>
                                                <div class="mt-3">
                                                    <small class="text-muted">Transaction ID: <?php echo $order['transaction_id']; ?></small>
                                                </div>
                                            <?php endif; ?>
                                            <div class="mt-3">
                                                <button class="btn btn-sm btn-primary" onclick="printInvoice(<?php echo $order['order_id']; ?>)">
                                                    <i class="fas fa-print me-1"></i> Print Invoice
                                                </button>
                                            </div>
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
    <script>
        function toggleDetails(orderId) {
            const detailsRow = document.getElementById('details-' + orderId);
            detailsRow.style.display = detailsRow.style.display === 'none' ? 'table-row' : 'none';
        }
        
        function updateStatus(orderId, newStatus) {
            if (confirm('Change order status to "' + newStatus + '"?')) {
                window.location.href = 'admin-orders.php?update_status=' + orderId + '&status=' + newStatus;
            }
        }
        
        function filterOrders(status) {
            // In a real application, this would filter the orders
            alert('Filtering orders by status: ' + status);
        }
        
        function printInvoice(orderId) {
            window.open('invoice.php?order_id=' + orderId, '_blank');
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>