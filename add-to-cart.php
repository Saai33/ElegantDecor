<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $product_id = intval($_GET['id']);
    $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
    $user_id = $_SESSION['user_id'];
    
    // Check if product exists
    $productQuery = "SELECT * FROM products WHERE product_id = ?";
    $productStmt = $conn->prepare($productQuery);
    $productStmt->bind_param("i", $product_id);
    $productStmt->execute();
    $product = $productStmt->get_result()->fetch_assoc();
    
    if ($product) {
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
    }
}

// Redirect back to previous page or cart
if (isset($_SERVER['HTTP_REFERER'])) {
    header("Location: " . $_SERVER['HTTP_REFERER']);
} else {
    header("Location: cart.php");
}
exit();
?>