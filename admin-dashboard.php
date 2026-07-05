<?php
require_once 'config.php';

if (!isAdminLoggedIn()) {
    header("Location: admin-login.php");
    exit();
}

// Get statistics
$stats = [];

// Total orders
$result = $conn->query("SELECT COUNT(*) as total FROM orders");
$stats['total_orders'] = $result->fetch_assoc()['total'];

// Total revenue
$result = $conn->query("SELECT SUM(total_amount) as total FROM orders");
$stats['total_revenue'] = $result->fetch_assoc()['total'] ?? 0;

// Total products
$result = $conn->query("SELECT COUNT(*) as total FROM products");
$stats['total_products'] = $result->fetch_assoc()['total'];

// Total users
$result = $conn->query("SELECT COUNT(*) as total FROM users");
$stats['total_users'] = $result->fetch_assoc()['total'];

// Recent orders
$recentOrders = $conn->query("SELECT o.*, u.full_name FROM orders o 
                              JOIN users u ON o.user_id = u.user_id 
                              ORDER BY o.order_date DESC LIMIT 5");

// Recent users
$recentUsers = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");

// Low stock products
$lowStock = $conn->query("SELECT * FROM products WHERE stock_quantity <= 10 AND stock_quantity > 0 ORDER BY stock_quantity ASC LIMIT 5");

// Out of stock products
$outOfStock = $conn->query("SELECT * FROM products WHERE stock_quantity = 0 LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Elegant Decor</title>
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
        
        .stats-card {
            background-color: white;
            border-radius: 15px;
            padding: 25px;
            border: 1px solid #FFD1DC;
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        
        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
            margin-bottom: 15px;
        }
        
        .stats-icon.orders {
            background-color: rgba(212, 175, 55, 0.1);
            color: #D4AF37;
        }
        
        .stats-icon.revenue {
            background-color: rgba(32, 201, 151, 0.1);
            color: #20c997;
        }
        
        .stats-icon.products {
            background-color: rgba(13, 110, 253, 0.1);
            color: #0d6efd;
        }
        
        .stats-icon.users {
            background-color: rgba(255, 107, 107, 0.1);
            color: #FF6B6B;
        }
        
        .stats-number {
            font-size: 2em;
            font-weight: bold;
            color: #5D4037;
        }
        
        .stats-label {
            color: #795548;
            font-size: 0.9em;
        }
        
        .table-container {
            background-color: white;
            border-radius: 15px;
            padding: 25px;
            border: 1px solid #FFD1DC;
            margin-bottom: 20px;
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
            padding: 5px 15px;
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
        
        .status-delivered {
            background-color: #d4edda;
            color: #155724;
        }
        
        .stock-badge {
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: 500;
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
                <a href="admin-dashboard.php" class="menu-item active">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="admin-products.php" class="menu-item">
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
                                <a href="admin-dashboard.php" class="menu-item active d-block mb-2">
                                    <i class="fas fa-tachometer-alt"></i> Dashboard
                                </a>
                                <a href="admin-products.php" class="menu-item d-block mb-2">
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
            
            <!-- Welcome Header -->
            <div class="admin-header d-none d-md-block">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="h3 mb-2">Welcome, <?php echo $_SESSION['admin_username']; ?>!</h1>
                        <p class="text-muted mb-0">Here's what's happening with your store today.</p>
                    </div>
                    <div class="text-muted">
                        <?php echo date('F d, Y'); ?>
                    </div>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="stats-card">
                        <div class="stats-icon orders">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div class="stats-number"><?php echo $stats['total_orders']; ?></div>
                        <div class="stats-label">Total Orders</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stats-card">
                        <div class="stats-icon revenue">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stats-number">$<?php echo number_format($stats['total_revenue'], 2); ?></div>
                        <div class="stats-label">Total Revenue</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stats-card">
                        <div class="stats-icon products">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="stats-number"><?php echo $stats['total_products']; ?></div>
                        <div class="stats-label">Products</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="stats-card">
                        <div class="stats-icon users">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stats-number"><?php echo $stats['total_users']; ?></div>
                        <div class="stats-label">Customers</div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Orders & Stock Alerts -->
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="table-container">
                        <h5 class="mb-4">Recent Orders</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($order = $recentOrders->fetch_assoc()): ?>
                                        <tr>
                                            <td>#<?php echo str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?></td>
                                            <td><?php echo $order['full_name']; ?></td>
                                            <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                            <td>
                                                <span class="badge-status status-<?php echo strtolower($order['status']); ?>">
                                                    <?php echo $order['status']; ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end">
                            <a href="admin-orders.php" class="btn btn-outline-primary btn-sm">View All Orders</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="table-container">
                        <h5 class="mb-4">Stock Alerts</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Stock</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($product = $lowStock->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $product['name']; ?></td>
                                            <td><?php echo $product['stock_quantity']; ?></td>
                                            <td>
                                                <span class="stock-badge stock-low">Low Stock</span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                    <?php while($product = $outOfStock->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $product['name']; ?></td>
                                            <td>0</td>
                                            <td>
                                                <span class="stock-badge stock-out">Out of Stock</span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end">
                            <a href="admin-products.php" class="btn btn-outline-primary btn-sm">Manage Products</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Customers & Quick Actions -->
            <div class="row g-4 mt-4">
                <div class="col-lg-6">
                    <div class="table-container">
                        <h5 class="mb-4">Recent Customers</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Joined</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($user = $recentUsers->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $user['full_name']; ?></td>
                                            <td><?php echo $user['email']; ?></td>
                                            <td><?php echo date('M d', strtotime($user['created_at'])); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end">
                            <a href="admin-users.php" class="btn btn-outline-primary btn-sm">View All Users</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="table-container">
                        <h5 class="mb-4">Quick Actions</h5>
                        <div class="row g-3">
                            <div class="col-6">
                                <a href="admin-products.php?action=add" class="btn btn-primary w-100 py-3">
                                    <i class="fas fa-plus me-2"></i> Add Product
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="admin-orders.php" class="btn btn-outline-primary w-100 py-3">
                                    <i class="fas fa-eye me-2"></i> View Orders
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="admin-users.php" class="btn btn-outline-primary w-100 py-3">
                                    <i class="fas fa-users me-2"></i> Manage Users
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="index.php" class="btn btn-outline-success w-100 py-3">
                                    <i class="fas fa-store me-2"></i> Visit Store
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>