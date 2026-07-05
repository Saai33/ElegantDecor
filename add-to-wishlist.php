<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $product_id = intval($_GET['id']);
    $user_id = $_SESSION['user_id'];
    
    // Check if product exists
    $productQuery = "SELECT * FROM products WHERE product_id = ?";
    $productStmt = $conn->prepare($productQuery);
    $productStmt->bind_param("i", $product_id);
    $productStmt->execute();
    $product = $productStmt->get_result()->fetch_assoc();
    
    if ($product) {
        // Check if already in wishlist
        $checkStmt = $conn->prepare("SELECT * FROM wishlist WHERE user_id = ? AND product_id = ?");
        $checkStmt->bind_param("ii", $user_id, $product_id);
        $checkStmt->execute();
        
        if ($checkStmt->get_result()->num_rows == 0) {
            // Insert into wishlist
            $insertStmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
            $insertStmt->bind_param("ii", $user_id, $product_id);
            $insertStmt->execute();
            $insertStmt->close();
        }
        $checkStmt->close();
    }
}

// Redirect back to previous page or wishlist
if (isset($_SERVER['HTTP_REFERER'])) {
    header("Location: " . $_SERVER['HTTP_REFERER']);
} else {
    header("Location: wishlist.php");
}
exit();
?>