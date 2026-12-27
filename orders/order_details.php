
<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../php/login.html");
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$order_id){
    die("Invalid order ID.");
}

//retrieve the order and its payment information only if it belongs to this customer
$sql="SELECT Customer_Orders.order_id, Customer_Orders.order_date, Customer_Orders.total_amount, Payments.payment_status, Payments.card_last_four
        FROM Customer_Orders JOIN Payments ON Customer_Orders.order_id=Payments.order_id
        WHERE Customer_Orders.order_id=? AND Customer_Orders.user_id=?";

$stmt=$conn->prepare($sql);
$stmt->bind_param("ii",$order_id,$user_id);
$stmt->execute();

$order=$stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order){
    die("Order not found.");
}

//retrieve the books included in this order
$sql = "SELECT Order_Items.ISBN, Books.title, Order_Items.quantity, Order_Items.unit_price, (Order_Items.quantity * Order_Items.unit_price) AS subtotal
        FROM Order_Items JOIN Books ON Order_Items.ISBN = Books.ISBN
        WHERE Order_Items.order_id=?";

$stmt=$conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();

$items=$stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Order Details</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<h1>Order Details</h1>

<p><strong>Order ID:</strong> <?= (int)$order['order_id'] ?></p>

<p><strong>Order Date:</strong>
    <?= htmlspecialchars($order['order_date']) ?>
</p>
<h2>Payment Information</h2>

<p><strong>Payment Status:</strong>
    <?= htmlspecialchars($order['payment_status'] ?? 'Unavailable') ?>
</p>

<p><strong>Card:</strong>
    <?php if ($order['card_last_four']!==null): ?>
        **** <?= htmlspecialchars($order['card_last_four']) ?>
    <?php else: ?>
        Not available
    <?php endif; ?>
</p>
<h2>Books in this Order</h2>

<table border="1" cellpadding="8">
    <tr>
        <th>ISBN</th>
        <th>Book Title</th>
        <th>Quantity</th>
        <th>Unit Price</th>
        <th>Subtotal</th>
    </tr>

    <?php while ($item = $items->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($item['ISBN']) ?></td>
            <td><?= htmlspecialchars($item['title']) ?></td>
            <td><?= (int)$item['quantity'] ?></td>
            <td><?= number_format($item['unit_price'], 2) ?></td>
            <td><?= number_format($item['subtotal'], 2) ?></td>
        </tr>
    <?php endwhile; ?>

</table>

<h3>Total: <?= number_format($order['total_amount'], 2) ?></h3>

<a href="order_history.php">Back to Order History</a>

<?php $stmt->close(); ?>

</body>
</html>