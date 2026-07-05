<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'decor_items_db');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to sanitize input
function sanitize($data) {
    global $conn;
    return htmlspecialchars(strip_tags(trim($data)));
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Add CSS for background image
$backgroundStyle = "
<style>
    /* Global Background */
    body {
        background-color: #FFF5F5 !important;
        color: #5D4037 !important;
        min-height: 100vh;
        position: relative;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    body::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-image: url('https://images.unsplash.com/photo-1616046229478-9901c5536a45?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        background-attachment: fixed;
        opacity: 0.15;
        z-index: -1;
    }
    
    /* Container Styles */
    .main-container {
        background-color: rgba(255, 255, 255, 0.92);
        border-radius: 15px;
        padding: 30px;
        margin-top: 30px;
        margin-bottom: 30px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(255, 182, 193, 0.3);
    }
    
    /* Card Styles */
    .custom-card {
        background-color: white;
        border: 1px solid #FFD1DC;
        border-radius: 12px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        overflow: hidden;
    }
    
    .custom-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(255, 182, 193, 0.2);
    }
    
    /* Button Styles */
    .btn-primary {
        background-color: #D4AF37 !important;
        border-color: #C19A6B !important;
        color: white !important;
        transition: all 0.3s ease !important;
    }
    
    .btn-primary:hover {
        background-color: #B8860B !important;
        border-color: #B8860B !important;
        transform: scale(1.05);
    }
    
    .btn-outline-primary {
        border-color: #D4AF37 !important;
        color: #D4AF37 !important;
    }
    
    .btn-outline-primary:hover {
        background-color: #D4AF37 !important;
        border-color: #D4AF37 !important;
        color: white !important;
    }
    
    /* Navigation */
    .navbar-custom {
        background-color: white !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        border-bottom: 2px solid #FFD1DC;
    }
    
    .nav-link-custom {
        color: #5D4037 !important;
        font-weight: 500;
        transition: color 0.3s ease;
        padding: 8px 15px !important;
    }
    
    .nav-link-custom:hover {
        color: #D4AF37 !important;
    }
    
    /* Footer */
    .footer-custom {
        background-color: white !important;
        border-top: 2px solid #FFD1DC;
        color: #5D4037;
        padding: 40px 0 20px 0;
    }
    
    /* Mobile specific styles */
    @media (max-width: 768px) {
        .footer-custom {
            display: none !important;
        }
        
        .product-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .main-container {
            padding: 20px;
            margin-top: 15px;
            margin-bottom: 15px;
        }
        
        .navbar-custom {
            padding: 10px 0;
        }
    }
    
    /* Desktop specific styles */
    @media (min-width: 769px) {
        .product-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
        }
        
        .footer-custom {
            display: block !important;
        }
    }
    
    /* Product card styles */
    .product-img {
        height: 200px;
        object-fit: cover;
        width: 100%;
        border-radius: 8px 8px 0 0;
    }
    
    .price {
        color: #D4AF37;
        font-weight: bold;
        font-size: 1.2em;
    }
    
    .old-price {
        text-decoration: line-through;
        color: #999;
        font-size: 0.9em;
    }
    
    .badge-sale {
        background-color: #FF6B6B;
        color: white;
        position: absolute;
        top: 10px;
        left: 10px;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 0.8em;
    }
    
    /* Form Styles */
    .form-control-custom {
        border-color: #FFD1DC;
        border-radius: 8px;
        padding: 10px 15px;
    }
    
    .form-control-custom:focus {
        border-color: #D4AF37;
        box-shadow: 0 0 0 0.25rem rgba(212, 175, 55, 0.25);
    }
    
    /* Alert Styles */
    .alert-custom {
        border-radius: 10px;
        border: none;
        padding: 15px 20px;
    }
    
    /* Hero Section */
    .hero-section {
        background: linear-gradient(135deg, rgba(255, 245, 245, 0.9) 0%, rgba(255, 240, 240, 0.9) 100%);
        border-radius: 20px;
        padding: 60px 40px;
        margin-bottom: 50px;
        position: relative;
        overflow: hidden;
    }
    
    .hero-section::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 100%;
        height: 200%;
        background: radial-gradient(circle, rgba(212, 175, 55, 0.1) 0%, transparent 70%);
        z-index: 0;
    }
    
    .hero-content {
        position: relative;
        z-index: 1;
    }
    
    /* Section Titles */
    .section-title {
        position: relative;
        padding-bottom: 15px;
        margin-bottom: 30px;
        color: #5D4037;
        font-weight: 300;
    }
    
    .section-title::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 80px;
        height: 3px;
        background: linear-gradient(90deg, #D4AF37, #FFD1DC);
        border-radius: 2px;
    }
    
    /* Admin Styles */
    .admin-sidebar {
        background-color: white;
        border-right: 1px solid #FFD1DC;
        min-height: 100vh;
    }
    
    .admin-content {
        background-color: #FFF5F5;
        min-height: 100vh;
    }
    
    /* Quantity Selector */
    .quantity-selector {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .quantity-btn {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        border: 1px solid #FFD1DC;
        background-color: white;
        color: #5D4037;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
    }
    
    .quantity-btn:hover {
        border-color: #D4AF37;
        background-color: #FFF5F5;
    }
</style>
";
?>