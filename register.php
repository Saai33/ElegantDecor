<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    
    // Validation
    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } else {
        // Check if email already exists
        $checkStmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            $error = "Email already registered!";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, phone, address) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $full_name, $email, $hashed_password, $phone, $address);
            
            if ($stmt->execute()) {
                $success = "Registration successful! Redirecting to login...";
                header("refresh:2;url=login.php");
            } else {
                $error = "Registration failed. Please try again.";
            }
            $stmt->close();
        }
        $checkStmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Elegant Decor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php echo $backgroundStyle; ?>
    <style>
        .register-container {
            max-width: 550px;
            margin: 0 auto;
            background-color: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.1);
            border: 2px solid #FFD1DC;
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .register-icon {
            font-size: 3.5em;
            color: #D4AF37;
            margin-bottom: 20px;
        }
        
        .register-header h2 {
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
            border-color: #FFD1DC;
            color: #D4AF37;
            min-width: 45px;
            justify-content: center;
        }
        
        .register-footer {
            text-align: center;
            margin-top: 30px;
            color: #795548;
        }
        
        .register-footer a {
            color: #D4AF37;
            text-decoration: none;
            font-weight: 500;
        }
        
        .register-footer a:hover {
            text-decoration: underline;
        }
        
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 3px;
            transition: all 0.3s ease;
            width: 0;
        }
        
        .password-requirements {
            font-size: 0.85em;
            color: #795548;
            margin-top: 5px;
        }
        
        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 3px;
        }
        
        .requirement i {
            margin-right: 5px;
            font-size: 0.8em;
        }
        
        .requirement.valid {
            color: #198754;
        }
        
        .requirement.invalid {
            color: #dc3545;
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

    <!-- Register Form -->
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="register-container">
                    <div class="register-header">
                        <div class="register-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <h2>Create Your Account</h2>
                        <p class="text-muted">Join our community of home decor enthusiasts</p>
                    </div>
                    
                    <?php if($error): ?>
                        <div class="alert alert-danger alert-custom"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if($success): ?>
                        <div class="alert alert-success alert-custom"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" id="registerForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-user"></i>
                                    </span>
                                    <input type="text" class="form-control form-control-custom" id="full_name" name="full_name" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-envelope"></i>
                                    </span>
                                    <input type="email" class="form-control form-control-custom" id="email" name="email" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password *</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <input type="password" class="form-control form-control-custom" id="password" name="password" required>
                                </div>
                                <div class="password-strength" id="passwordStrength"></div>
                                <div class="password-requirements" id="passwordRequirements">
                                    <div class="requirement invalid" id="reqLength">
                                        <i class="fas fa-circle"></i> At least 6 characters
                                    </div>
                                    <div class="requirement invalid" id="reqUppercase">
                                        <i class="fas fa-circle"></i> One uppercase letter
                                    </div>
                                    <div class="requirement invalid" id="reqNumber">
                                        <i class="fas fa-circle"></i> One number
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password *</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <input type="password" class="form-control form-control-custom" id="confirm_password" name="confirm_password" required>
                                </div>
                                <div class="password-requirements">
                                    <div class="requirement invalid" id="reqMatch">
                                        <i class="fas fa-circle"></i> Passwords must match
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-phone"></i>
                                    </span>
                                    <input type="tel" class="form-control form-control-custom" id="phone" name="phone">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-home"></i>
                                </span>
                                <textarea class="form-control form-control-custom" id="address" name="address" rows="3"></textarea>
                            </div>
                        </div>
                        
                        <div class="mb-4 form-check">
                            <input type="checkbox" class="form-check-input" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#" class="text-decoration-none" style="color: #D4AF37;">Terms & Conditions</a> and <a href="#" class="text-decoration-none" style="color: #D4AF37;">Privacy Policy</a>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-3" id="submitBtn" disabled>Create Account</button>
                    </form>
                    
                    <div class="register-footer">
                        <p>Already have an account? <a href="login.php">Sign in here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const submitBtn = document.getElementById('submitBtn');
        const termsCheckbox = document.getElementById('terms');
        
        function checkPasswordStrength() {
            const password = passwordInput.value;
            let strength = 0;
            
            // Check length
            const hasLength = password.length >= 6;
            document.getElementById('reqLength').className = hasLength ? 'requirement valid' : 'requirement invalid';
            if (hasLength) strength++;
            
            // Check uppercase
            const hasUppercase = /[A-Z]/.test(password);
            document.getElementById('reqUppercase').className = hasUppercase ? 'requirement valid' : 'requirement invalid';
            if (hasUppercase) strength++;
            
            // Check number
            const hasNumber = /[0-9]/.test(password);
            document.getElementById('reqNumber').className = hasNumber ? 'requirement valid' : 'requirement invalid';
            if (hasNumber) strength++;
            
            // Update strength bar
            const strengthBar = document.getElementById('passwordStrength');
            const colors = ['#dc3545', '#ffc107', '#20c997', '#198754'];
            strengthBar.style.width = (strength * 25) + '%';
            strengthBar.style.backgroundColor = colors[strength - 1] || '#dc3545';
            
            return strength >= 3; // At least 3 requirements met
        }
        
        function checkPasswordMatch() {
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            const match = password === confirmPassword && password !== '';
            
            document.getElementById('reqMatch').className = match ? 'requirement valid' : 'requirement invalid';
            confirmPasswordInput.style.borderColor = match ? '#198754' : '#dc3545';
            
            return match;
        }
        
        function updateSubmitButton() {
            const isPasswordValid = checkPasswordStrength();
            const isPasswordMatch = checkPasswordMatch();
            const isTermsAccepted = termsCheckbox.checked;
            
            submitBtn.disabled = !(isPasswordValid && isPasswordMatch && isTermsAccepted);
        }
        
        passwordInput.addEventListener('input', updateSubmitButton);
        confirmPasswordInput.addEventListener('input', updateSubmitButton);
        termsCheckbox.addEventListener('change', updateSubmitButton);
        
        // Initial check
        updateSubmitButton();
    </script>
</body>
</html>
<?php $conn->close(); ?>