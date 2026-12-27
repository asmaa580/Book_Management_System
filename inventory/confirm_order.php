<?php
require_once __DIR__ . '/../db.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    exit('Access denied');
}

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    $message = 'This page only accepts order confirmations submitted from the publisher orders page.';
} else {
    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

    if (!$orderId || $orderId < 1) {
        $message = 'Invalid publisher order ID.';
    } else {
        /*
         * The UPDATE fires add_stock_after_order_confirmation.
         * Do not update Books here as well, or stock would be added twice.
         */
        $stmt = $conn->prepare(
            "UPDATE Publisher_Orders
             SET status = 'Confirmed'
             WHERE publisher_order_id = ? AND status = 'Pending'"
        );

        if (!$stmt) {
            $message = 'Could not prepare confirmation: ' . $conn->error;
        } else {
            $stmt->bind_param('i', $orderId);

            if (!$stmt->execute()) {
                $message = 'Could not confirm order: ' . $stmt->error;
            } elseif ($stmt->affected_rows === 1) {
                $success = true;
                $message = 'Publisher order #' . $orderId . ' was confirmed. The database trigger has updated the book stock.';
            } else {
                $message = 'The order was not found or is no longer pending. No stock was changed.';
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Publisher Order</title>
    <style>
        body{font-family:Arial,sans-serif;margin:40px;background:#f5f6fa;color:#222}
        .message{padding:16px;background:#fff;border-left:5px solid <?= $success ? '#18794e' : '#b42318' ?>}
    </style>
</head>
<body>
    <h1>Publisher Order Confirmation</h1>
    <p class="message"><?= e($message) ?></p>
    <p><a href="publisher_orders.php">Back to publisher orders</a></p>
</body>
</html>