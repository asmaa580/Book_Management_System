
<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../php/login.html");
    exit;
}

$user_id=$_SESSION['user_id'];

$sql="SELECT order_id,order_date,total_amount FROM Customer_Orders WHERE user_id=? ORDER BY order_date DESC";

$stmt=$conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result=$stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Orders</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<h1>My Order History</h1>

<?php if ($result->num_rows === 0): ?>

    <p>You have not placed any orders yet.</p>

<?php else: ?>

    <table border="1" cellpadding="8">
        <tr>
            <th>Order ID</th>
            <th>Order Date</th>
            <th>Total Amount</th>
            <th>Details</th>
        </tr>

        <?php while ($order=$result->fetch_assoc()): ?>
            <tr>
                <td><?= (int)$order['order_id'] ?></td>
                <td><?= htmlspecialchars($order['order_date']) ?></td>
                <td><?= number_format($order['total_amount'], 2) ?></td>
                <td>
                    <form action="order_details.php" method="POST">
                    <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
                    <button type="submit">View Details</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>

    </table>

<?php endif; ?>

<?php $stmt->close(); ?>
<a href="../php/homepage.php" class="button">Back to Homepage</a>

</body>
</html>