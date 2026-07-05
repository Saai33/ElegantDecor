<?php
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT admin_id, username, password FROM admin WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $admin = $result->fetch_assoc();
        
        // For testing: Direct comparison for "admin123"
        if ($password === 'admin123') {
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['admin_username'] = $admin['username'];
            
            header("Location: admin-dashboard.php");
            exit();
        }
        // Also check with password_verify for hashed passwords
        elseif (password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['admin_username'] = $admin['username'];
            
            header("Location: admin-dashboard.php");
            exit();
        } else {
            $error = "Invalid username or password!";
        }
    } else {
        $error = "Invalid username or password!";
    }
    
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Elegant Decor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php echo $backgroundStyle; ?>
    <style>
        .admin-login-container {
            max-width: 450px;
            margin: 0 auto;
            background-color: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.1);
            border: 2px solid #D4AF37;
            position: relative;
            overflow: hidden;
        }
        
        .admin-badge {
            position: absolute;
            top: -10px;
            right: -10px;
            background-color: #D4AF37;
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: bold;
            transform: rotate(15deg);
            box-shadow: 0 4px 10px rgba(212, 175, 55, 0.3);
        }
        
        .admin-login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .admin-login-icon {
            font-size: 3.5em;
            color: #D4AF37;
            margin-bottom: 20px;
        }
        
        .admin-login-header h2 {
            color: #5D4037;
            font-weight: 300;
        }
        
        .form-label {
            color: #5D4037;
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .input-group-text {
            background-color: white;
            border-color: #D4AF37;
            color: #D4AF37;
        }
        
        .admin-login-footer {
            text-align: center;
            margin-top: 30px;
            color: #795548;
        }
        
        .admin-login-footer a {
            color: #5D4037;
            text-decoration: none;
            font-weight: 500;
        }
        
        .admin-login-footer a:hover {
            text-decoration: underline;
        }
        
        .security-notice {
            background-color: #FFF5F5;
            border-radius: 10px;
            padding: 15px;
            border: 1px solid #FFD1DC;
            margin-top: 20px;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="admin-login-container">
                    <div class="admin-badge">ADMIN</div>
                    
                    <div class="admin-login-header">
                        <div class="admin-login-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <h2>Admin Portal</h2>
                        <p class="text-muted">Secure access to management panel</p>
                    </div>
                    
                    <?php if($error): ?>
                        <div class="alert alert-danger alert-custom"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-4">
                            <label for="username" class="form-label">Username</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-user"></i>
                                </span>
                                <input type="text" class="form-control form-control-custom" id="username" name="username" value="admin" required>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input type="password" class="form-control form-control-custom" id="password" name="password" value="admin123" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-3 mb-3">Login as Admin</button>
                        
                        <div class="security-notice">
                            <i class="fas fa-info-circle me-2" style="color: #D4AF37;"></i>
                            <small class="text-muted">Default credentials: admin / admin123</small>
                        </div>
                    </form>
                    
                    <div class="admin-login-footer">
                        <p><a href="index.php"><i class="fas fa-arrow-left me-2"></i>Back to Store</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.querySelector('i').classList.toggle('fa-eye');
            this.querySelector('i').classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>