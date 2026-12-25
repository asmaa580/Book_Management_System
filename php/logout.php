<?php
session_start();
$host = "localhost";
$username = "root";
$password = "";
$database = "Bookstore";
$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Get the logged-in user's ID
$user_id = $_SESSION["user_id"];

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
