<?php
require_once __DIR__ . '/../db.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}


session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    exit('Access denied');
}

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

$validStart = DateTime::createFromFormat('Y-m-d', $startDate);
$validEnd = DateTime::createFromFormat('Y-m-d', $endDate);
$dateError = !$validStart || $validStart->format('Y-m-d') !== $startDate
          || !$validEnd || $validEnd->format('Y-m-d') !== $endDate
          || $startDate > $endDate;

$salesRows = [];
if (!$dateError) {
    $stmt = $conn->prepare(
        "SELECT DATE(order_date) AS sales_day,
                COUNT(*) AS number_of_orders,
                SUM(total_amount) AS total_sales
         FROM Customer_Orders
         WHERE order_date >= ? AND order_date < DATE_ADD(?, INTERVAL 1 DAY)
         GROUP BY DATE(order_date)
         ORDER BY sales_day"
    );
    $stmt->bind_param('ss', $startDate, $endDate);
    $stmt->execute();
    $salesRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$topCustomers = $conn->query(
    "SELECT u.user_id, u.first_name, u.last_name,
            COUNT(co.order_id) AS number_of_orders,
            SUM(co.total_amount) AS total_spent
     FROM Users u
     JOIN Customer_Orders co ON co.user_id = u.user_id
     WHERE co.order_date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
     GROUP BY u.user_id, u.first_name, u.last_name
     ORDER BY total_spent DESC
     LIMIT 5"
);

$topBooks = $conn->query(
    "SELECT category, ISBN, title, units_sold
     FROM (
         SELECT b.category, b.ISBN, b.title,
                SUM(oi.quantity) AS units_sold,
                ROW_NUMBER() OVER (
                    PARTITION BY b.category
                    ORDER BY SUM(oi.quantity) DESC, b.title
                ) AS category_rank
         FROM Books b
         JOIN Order_Items oi ON oi.ISBN = b.ISBN
         JOIN Customer_Orders co ON co.order_id = oi.order_id
         GROUP BY b.category, b.ISBN, b.title
     ) ranked_books
     WHERE category_rank <= 3
     ORDER BY category, category_rank"
);

$replenishmentCounts = $conn->query(
    "SELECT b.ISBN, b.title,
            COUNT(po.publisher_order_id) AS replenishment_order_count
     FROM Books b
     LEFT JOIN Publisher_Orders po ON po.ISBN = b.ISBN
     GROUP BY b.ISBN, b.title
     ORDER BY replenishment_order_count DESC, b.title"
);

$pendingOrders = $conn->query(
    "SELECT po.publisher_order_id, po.ISBN, b.title,
            p.name AS publisher_name, po.quantity, po.order_date
     FROM Publisher_Orders po
     JOIN Books b ON b.ISBN = po.ISBN
     JOIN Publishers p ON p.publisher_id = po.publisher_id
     WHERE po.status = 'Pending'
     ORDER BY po.order_date ASC"
);

$queries = [
    'Top customers' => $topCustomers,
    'Top books by category' => $topBooks,
    'Replenishment counts' => $replenishmentCounts,
    'Pending publisher orders' => $pendingOrders
];
foreach ($queries as $label => $queryResult) {
    if (!$queryResult) {
        die('Could not load report "' . e($label) . '": ' . e($conn->error));
    }
}
if (!$topCustomers || !$topBooks || !$replenishmentCounts || !$pendingOrders) {
    die('Could not load one or more reports: ' . e($conn->error));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookstore Reports</title>
    <style>
        body{font-family:Arial,sans-serif;margin:30px;background:#f5f6fa;color:#222}
        nav a{margin-right:16px}
        section{background:#fff;padding:18px;margin:22px 0;border-radius:6px}
        table{width:100%;border-collapse:collapse;margin-top:12px}
        th,td{padding:10px;border:1px solid #ddd;text-align:left}
        th{background:#26364a;color:#fff}
        .error{color:#b42318;font-weight:bold}
        input,button{padding:7px;margin:5px}
    </style>
</head>
<body>
    <nav>
        <a href="../php/homepage.php">Return to Home</a>
        <a href="../inventory/stock.php">Stock</a>
        <a href="../inventory/publisher_orders.php">Publisher Orders</a>
        <a href="reports.php">Reports</a>
    </nav>

    <h1>Bookstore Reports</h1>

    <section>
        <h2>1. Sales by date range</h2>
        <form method="get">
            <label>From:
                <input type="date" name="start_date" value="<?= e($startDate) ?>" required>
            </label>
            <label>To:
                <input type="date" name="end_date" value="<?= e($endDate) ?>" required>
            </label>
            <button type="submit">Generate report</button>
        </form>

        <?php if ($dateError): ?>
            <p class="error">Please enter valid dates. The start date must not be after the end date.</p>
        <?php elseif (count($salesRows) === 0): ?>
            <p>No sales found for this date range.</p>
        <?php else: ?>
            <table>
                <tr><th>Date</th><th>Number of orders</th><th>Total sales</th></tr>
                <?php $grandTotal = 0; $grandOrders = 0; ?>
                <?php foreach ($salesRows as $row): ?>
                    <?php $grandTotal += (float)$row['total_sales']; $grandOrders += (int)$row['number_of_orders']; ?>
                    <tr>
                        <td><?= e($row['sales_day']) ?></td>
                        <td><?= (int)$row['number_of_orders'] ?></td>
                        <td><?= number_format((float)$row['total_sales'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr><th>Total</th><th><?= $grandOrders ?></th><th><?= number_format($grandTotal, 2) ?></th></tr>
            </table>
        <?php endif; ?>
    </section>

    <section>
        <h2>2. Top 5 customers in the last 3 months</h2>
        <?php if ($topCustomers->num_rows === 0): ?>
            <p>No customer orders found in the last three months.</p>
        <?php else: ?>
            <table>
                <tr><th>Customer</th><th>Orders</th><th>Total spent</th></tr>
                <?php while ($row = $topCustomers->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                        <td><?= (int)$row['number_of_orders'] ?></td>
                        <td><?= number_format((float)$row['total_spent'], 2) ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>
    </section>

    <section>
        <h2>3. Top 3 books per category</h2>
        <?php if ($topBooks->num_rows === 0): ?>
            <p>No book sales found.</p>
        <?php else: ?>
            <table>
                <tr><th>Category</th><th>ISBN</th><th>Book</th><th>Units sold</th></tr>
                <?php while ($row = $topBooks->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($row['category']) ?></td>
                        <td><?= e($row['ISBN']) ?></td>
                        <td><?= e($row['title']) ?></td>
                        <td><?= (int)$row['units_sold'] ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>
    </section>

    <section>
        <h2>4. Replenishment order count per book</h2>
        <?php if ($replenishmentCounts->num_rows === 0): ?>
            <p>No books found.</p>
        <?php else: ?>
            <table>
                <tr><th>ISBN</th><th>Book</th><th>Number of replenishment orders</th></tr>
                <?php while ($row = $replenishmentCounts->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($row['ISBN']) ?></td>
                        <td><?= e($row['title']) ?></td>
                        <td><?= (int)$row['replenishment_order_count'] ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>
    </section>

    <section>
        <h2>5. All pending publisher orders</h2>
        <?php if ($pendingOrders->num_rows === 0): ?>
            <p>There are no pending publisher orders.</p>
        <?php else: ?>
            <table>
                <tr><th>Order ID</th><th>ISBN</th><th>Book</th><th>Publisher</th><th>Quantity</th><th>Order date</th></tr>
                <?php while ($row = $pendingOrders->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$row['publisher_order_id'] ?></td>
                        <td><?= e($row['ISBN']) ?></td>
                        <td><?= e($row['title']) ?></td>
                        <td><?= e($row['publisher_name']) ?></td>
                        <td><?= (int)$row['quantity'] ?></td>
                        <td><?= e($row['order_date']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>
    </section>
</body>
</html>
