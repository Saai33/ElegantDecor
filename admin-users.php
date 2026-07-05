<?php
require_once 'config.php';

if (!isAdminLoggedIn()) {
    header("Location: admin-login.php");
    exit();
}

// Fetch all users
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");

// User statistics
$statsQuery = "SELECT 
               COUNT(*) as total_users,
               (SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()) as today_users,
               (SELECT COUNT(*) FROM users WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)) as week_users
               FROM users";
$stats = $conn->query($statsQuery)->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | Elegant Decor Admin</title>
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
        
        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
            margin-bottom: 15px;
            background-color: rgba(212, 175, 55, 0.1);
            color: #D4AF37;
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
        
        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background-color: #D4AF37;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1em;
        }
        
        .btn-action {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
        }
        
        .admin-header {
            background-color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #FFD1DC;
        }
        
        .search-box {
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
                <a href="admin-dashboard.php" class="menu-item">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="admin-products.php" class="menu-item">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="admin-orders.php" class="menu-item">
                    <i class="fas fa-shopping-bag"></i> Orders
                </a>
                <a href="admin-users.php" class="menu-item active">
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
                                <a href="admin-orders.php" class="menu-item d-block mb-2">
                                    <i class="fas fa-shopping-bag"></i> Orders
                                </a>
                                <a href="admin-users.php" class="menu-item active d-block mb-2">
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
                    <h1 class="h3 mb-0">Manage Users</h1>
                    <div class="text-muted">
                        Total: <?php echo $users->num_rows; ?> registered users
                    </div>
                </div>
            </div>
            
            <!-- Search Box -->
            <div class="search-box">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Search Users</label>
                        <div class="input-group">
                            <input type="text" class="form-control form-control-custom" placeholder="Search by name or email...">
                            <button class="btn btn-primary" type="button">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Filter by Date</label>
                        <select class="form-select form-control-custom">
                            <option>All Time</option>
                            <option>Today</option>
                            <option>This Week</option>
                            <option>This Month</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3 d-flex align-items-end">
                        <button class="btn btn-outline-primary w-100">
                            <i class="fas fa-download me-2"></i> Export Users
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- User Stats -->
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stats-number"><?php echo $stats['total_users']; ?></div>
                        <div class="stats-label">Total Users</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div class="stats-number"><?php echo $stats['today_users']; ?></div>
                        <div class="stats-label">New Today</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="fas fa-calendar-week"></i>
                        </div>
                        <div class="stats-number"><?php echo $stats['week_users']; ?></div>
                        <div class="stats-label">This Week</div>
                    </div>
                </div>
            </div>
            
            <!-- Users Table -->
            <div class="table-container">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="mb-0">Registered Users</h5>
                    <div class="text-muted">
                        Showing <?php echo $users->num_rows; ?> users
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>User ID</th>
                                <th>User</th>
                                <th>Contact</th>
                                <th>Address</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($user = $users->fetch_assoc()): 
                                $initials = substr($user['full_name'], 0, 2);
                            ?>
                                <tr>
                                    <td>#<?php echo str_pad($user['user_id'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar me-3">
                                                <?php echo strtoupper($initials); ?>
                                            </div>
                                            <div>
                                                <strong><?php echo $user['full_name']; ?></strong>
                                                <br>
                                                <small class="text-muted">ID: <?php echo $user['user_id']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div><?php echo $user['email']; ?></div>
                                        <?php if($user['phone']): ?>
                                            <small class="text-muted"><?php echo $user['phone']; ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($user['address']): ?>
                                            <small><?php echo substr($user['address'], 0, 50); ?>...</small>
                                        <?php else: ?>
                                            <span class="text-muted">Not provided</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                        <br>
                                        <small class="text-muted"><?php echo date('H:i', strtotime($user['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <a href="#" class="btn-action btn btn-outline-primary" 
                                               onclick="viewUserDetails(<?php echo $user['user_id']; ?>)"
                                               title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="#" class="btn-action btn btn-outline-warning" 
                                               onclick="editUser(<?php echo $user['user_id']; ?>)"
                                               title="Edit User">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="#" class="btn-action btn btn-outline-danger" 
                                               onclick="deleteUser(<?php echo $user['user_id']; ?>, '<?php echo addslashes($user['full_name']); ?>')"
                                               title="Delete User">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if($users->num_rows == 0): ?>
                    <div class="text-center py-5">
                        <div class="mb-4">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h4>No users found</h4>
                            <p class="text-muted">No users have registered yet.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewUserDetails(userId) {
            // In a real application, this would show a modal with user details
            alert('Viewing user details for ID: ' + userId + '\n\nIn a real application, this would show a modal with complete user information.');
        }
        
        function editUser(userId) {
            // In a real application, this would open an edit form
            alert('Editing user with ID: ' + userId + '\n\nIn a real application, this would open an edit form.');
        }
        
        function deleteUser(userId, userName) {
            if (confirm('Are you sure you want to delete user "' + userName + '"?')) {
                // In a real application, this would make an AJAX call to delete the user
                alert('User ' + userName + ' would be deleted in a real application.\n\nIn this demo, no action is taken.');
            }
        }
        
        // Search functionality
        document.querySelector('.search-box button').addEventListener('click', function() {
            const searchTerm = this.previousElementSibling.value;
            if (searchTerm) {
                alert('Searching for: ' + searchTerm + '\n\nIn a real application, this would filter the users table.');
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>