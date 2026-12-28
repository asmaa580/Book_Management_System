<?php
require_once __DIR__ . '/../db.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    exit('Access denied');
}

$sql = "SELECT po.publisher_order_id, po.ISBN, b.title,
               po.publisher_id, p.name AS publisher_name,
               po.quantity, po.status, po.order_date
        FROM Publisher_Orders po
        JOIN Books b ON b.ISBN = po.ISBN
        JOIN Publishers p ON p.publisher_id = po.publisher_id
        ORDER BY
            CASE WHEN po.status = 'Pending' THEN 0 ELSE 1 END,
            po.order_date DESC";
$result = $conn->query($sql);
if (!$result) {
    die("Could not load publisher orders: " . e($conn->error));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publisher Orders</title>
    <style>
        body{font-family:Arial,sans-serif;margin:30px;background:#f5f6fa;color:#222}
        nav a{margin-right:16px}
        table{width:100%;border-collapse:collapse;background:#fff;margin-top:20px}
        th,td{padding:11px;border:1px solid #ddd;text-align:left}
        th{background:#26364a;color:#fff}
        .pending{color:#9a6700;font-weight:bold}
        .confirmed{color:#18794e;font-weight:bold}
        .cancelled{color:#b42318;font-weight:bold}
    </style>
</head>
<body>
    <nav>
        <a href="../php/homepage.php">Return to Home</a>
        <a href="stock.php">Stock</a>
        <a href="publisher_orders.php">Publisher Orders</a>
        <a href="../reports/reports.php">Reports</a>
    </nav>

    <h1>Publisher Orders</h1>
    <p>Review automatic replenishment orders. Confirming an order updates the book stock through the database trigger.</p>

    <?php if ($result->num_rows === 0): ?>
        <p>No publisher orders found.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th><th>Book</th><th>ISBN</th><th>Publisher</th>
                    <th>Quantity</th><th>Order date</th><th>Status</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($order = $result->fetch_assoc()): ?>
                <?php $statusClass = strtolower($order['status']); ?>
                <tr>
                    <td><?= (int)$order['publisher_order_id'] ?></td>
                    <td><?= e($order['title']) ?></td>
                    <td><?= e($order['ISBN']) ?></td>
                    <td><?= e($order['publisher_name']) ?></td>
                    <td><?= (int)$order['quantity'] ?></td>
                    <td><?= e($order['order_date']) ?></td>
                    <td class="<?= e($statusClass) ?>"><?= e($order['status']) ?></td>
                    <td>
                        <?php if ($order['status'] === 'Pending'): ?>
                            <form method="post" action="confirm_order.php"
                                  onsubmit="return confirm('Confirm this publisher order? Stock will be increased.');">
                                <input type="hidden" name="order_id" value="<?= (int)$order['publisher_order_id'] ?>">
                                <button type="submit">Confirm order</button>
                            </form>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
