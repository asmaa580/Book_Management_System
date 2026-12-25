<?php
require_once "../db.php";

session_start();
$user_id = $_SESSION["user_id"];
if (!isset($user_id)){
    header("Location: ../php/login.html");
    exit;
}

if ($user_id !== null) {

    // Get the user's cart ID
    $sql = "SELECT cart_id FROM Carts WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $cart = $result->fetch_assoc();
        $cart_id = $cart["cart_id"];

        // Remove all items from the cart
        $sql = "DELETE FROM Cart_Items WHERE cart_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $cart_id);
        $stmt->execute();
        $stmt->close();
    }
}

$conn->close();

// Destroy the session
$_SESSION = [];
session_destroy();
header("Location: ../html/login.html");  //go back to the login page
exit();
?>
