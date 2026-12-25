
<?php
session_start();
require_once "../db.php";

// Make sure the customer is logged in.
// if (!isset($_SESSION['user_id'])) {
//     header("Location: ../customers/login.php");
//     exit;
// }
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
}

$user_id = $_SESSION['user_id'];

// Retrieve this customer's cart items and current book prices.
$sql = "SELECT b.ISBN, b.title, b.selling_price,b.stock_quantity, ci.quantity
        FROM Carts c
        JOIN Cart_Items ci ON c.cart_id = ci.cart_id
        JOIN Books b ON ci.ISBN = b.ISBN
        WHERE c.user_id = ?";

$stmt=$conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();//to get the rows

$items = [];//emptty arry to store the retrieved cart items
$total = 0;
$insufficient_stock = [];

while ($row = $result->fetch_assoc()) {//fetch_assoc() returns each row as an associative array, meaning we can access columns using their names
    $row['subtotal'] = $row['selling_price'] * $row['quantity'];
    $total += $row['subtotal'];

    if ($row['quantity'] > $row['stock_quantity']) {
    $insufficient_stock[] = $row;
}

    $items[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Checkout</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<h1>Checkout</h1>

<?php if (empty($items)): ?>

    <p>Your cart is empty.</p>
    <a href="../customers/cart.php">Return to cart</a>//link to return to the cart page

<?php else: ?>

    <table border="1" cellpadding="8">
        <tr>
            <th>Book</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
        </tr>

        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['title']) ?></td>
                <td><?= number_format($item['selling_price'], 2) ?></td>
                <td><?= (int)$item['quantity'] ?></td>
                <td><?= number_format($item['subtotal'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h3>Total: <?= number_format($total, 2) ?></h3>

    <?php if (!empty($insufficient_stock)): ?>

    <p style="color:red">
        The following books have insufficient stock:
    </p>

    <ul>
        <?php foreach ($insufficient_stock as $item): ?>
            <li>
                <?= htmlspecialchars($item['title']) ?>:
                Requested <?= (int)$item['quantity'] ?>,
                Available <?= (int)$item['stock_quantity'] ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <p>Please update your cart before proceeding.</p>
<a href="../customers/cart.php">Return to Cart</a>

<?php else: ?>

        <h2>Payment Details</h2>

        <form action="confirmation.php" method="POST">

            <label>Credit Card Number:</label><br>
            <input type="text" name="card_number" minlength="13" maxlength="19" required><br><br>

            <label>Expiry Date (MM/YY):</label><br>
            <input type="text" name="expiry_date" placeholder="MM/YY" required><br><br>

            <button type="submit">Confirm Order</button>

        </form>

    <?php endif; ?>

<?php endif; ?>

</body>
</html>
