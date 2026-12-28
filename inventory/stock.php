<?php
require_once __DIR__ . '/../db.php';


session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    exit('Access denied');
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$sql = "SELECT b.ISBN, b.title, b.category, b.stock_quantity,
               b.min_stock_threshold, b.selling_price, p.name AS publisher_name
        FROM Books b
        JOIN Publishers p ON p.publisher_id = b.publisher_id
        ORDER BY
            CASE WHEN b.stock_quantity < b.min_stock_threshold THEN 0 ELSE 1 END,
            b.title";
$result = $conn->query($sql);
if (!$result) {
    die("Could not load books: " . e($conn->error));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Inventory</title>
    <style>
        body{font-family:Arial,sans-serif;margin:30px;background:#f5f6fa;color:#222}
        nav a{margin-right:16px} h1{margin-bottom:8px}
        table{width:100%;border-collapse:collapse;background:#fff;margin-top:20px}
        th,td{padding:11px;border:1px solid #ddd;text-align:left}
        th{background:#26364a;color:#fff}
        tr.low-stock{background:#fff0f0}
        .warning{color:#b42318;font-weight:bold}
        .ok{color:#18794e;font-weight:bold}
        .empty{padding:18px;background:#fff}
    </style>
</head>
<body>
    <nav>
        <a href="../php/homepage.php">Return to Home</a>
        <a href="stock.php">Stock</a>
        <a href="publisher_orders.php">Publisher Orders</a>
        <a href="../reports/reports.php">Reports</a>
    </nav>

    <h1>Book Inventory</h1>
    <p>Books below their minimum stock threshold are highlighted.</p>

    <?php if ($result->num_rows === 0): ?>
        <p class="empty">No books have been added yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ISBN</th><th>Title</th><th>Category</th>
                    <th>Publisher</th><th>Selling price</th>
                    <th>Available stock</th><th>Minimum threshold</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($book = $result->fetch_assoc()): ?>
                <?php $isLow = (int)$book['stock_quantity'] < (int)$book['min_stock_threshold']; ?>
                <tr class="<?= $isLow ? 'low-stock' : '' ?>">
                    <td><?= e($book['ISBN']) ?></td>
                    <td><?= e($book['title']) ?></td>
                    <td><?= e($book['category']) ?></td>
                    <td><?= e($book['publisher_name']) ?></td>
                    <td><?= number_format((float)$book['selling_price'], 2) ?></td>
                    <td><?= (int)$book['stock_quantity'] ?></td>
                    <td><?= (int)$book['min_stock_threshold'] ?></td>
                    <td class="<?= $isLow ? 'warning' : 'ok' ?>">
                        <?= $isLow ? 'Low stock' : 'In stock' ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
