
<?php
session_start();
require_once __DIR__ . '/../db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../php/login.html");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: checkout.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$card_number = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
$expiry_date = trim($_POST['expiry_date'] ?? '');

// Validate card number: 13-19 digits and Luhn check.
function validCardNumber($number) {
    if (!preg_match('/^[0-9]{13,19}$/', $number)) {
        return false;
    }

    $sum = 0;
    $double = false;

    for ($i = strlen($number) - 1; $i >= 0; $i--) {
        $digit = (int)$number[$i];

        if ($double) {
            $digit *= 2;
            if ($digit > 9) {
                $digit -= 9;
            }
        }

        $sum += $digit;
        $double = !$double;
    }

    return $sum % 10 === 0;
}

// Validate expiry date in MM/YY format.
function validExpiryDate($expiry) {
    if (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $expiry)) {
        return false;
    }

    [$month, $year] = explode('/', $expiry);//splits the expiry date at /
    $year = 2000 + (int)$year;

    // A card is valid through the end of its expiry month.
    $lastDay = mktime(23, 59, 59, (int)$month + 1, 0, $year);

    return $lastDay >= time();
}
$error = null;
if (!validCardNumber($card_number)) {
    $error = "Invalid card number. Please check your credit card number.";
} elseif (!validExpiryDate($expiry_date)) {
    $error = "Invalid or expired expiry date. Please enter a valid expiry date (MM/YY).";
}

$order_id = null;
if (!$error) {
try {
    $conn->begin_transaction();

    // Lock the customer's cart items and book rows while processing.
    $sql = "SELECT c.cart_id, b.ISBN, b.title, b.selling_price,b.stock_quantity, ci.quantity
            FROM Carts c
            JOIN Cart_Items ci ON c.cart_id = ci.cart_id
            JOIN Books b ON ci.ISBN = b.ISBN
            WHERE c.user_id = ?
            FOR UPDATE";//it locks the selected database rows until the transaction finishes
//For example, two customers cannot simultaneously rely on the same stock quantity without the database coordinating their updates
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();

    $items = [];
    $total = 0;

    while ($row = $result->fetch_assoc()) {
        if ($row['quantity'] <= 0 ||
            $row['quantity'] > $row['stock_quantity']) {
            throw new Exception(
                "Insufficient stock for: " . $row['title']
            );
        }

        $total += $row['selling_price'] * $row['quantity'];
        $items[] = $row;
    }

    $stmt->close();

    if (empty($items)) {
        throw new Exception("Your cart is empty.");
    }

    // Create the order.
    $sql = "INSERT INTO Customer_Orders (user_id, total_amount)
            VALUES (?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("id", $user_id, $total);
    $stmt->execute();

    $order_id = $conn->insert_id;
    $stmt->close();

    // Insert each book into Order_Items and deduct its stock.
    foreach ($items as $item) {

        $sql = "INSERT INTO Order_Items
                (order_id, ISBN, quantity, unit_price)
                VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "isid",
            $order_id,
            $item['ISBN'],
            $item['quantity'],
            $item['selling_price']
        );
        $stmt->execute();
        $stmt->close();

        $sql = "UPDATE Books
                SET stock_quantity = stock_quantity - ?
                WHERE ISBN = ? AND stock_quantity >= ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "isi",
            $item['quantity'],
            $item['ISBN'],
            $item['quantity']
        );
        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            throw new Exception(
                "Could not update stock for: " . $item['title']
            );
        }

        $stmt->close();
    }

    // Record the successful payment.
    $payment_status = "Successful";
    $card_last_four = substr($card_number, -4);//extracts the last 4 digits of the credit card number

    $sql = "INSERT INTO Payments(order_id, payment_status, card_last_four) VALUES (?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $order_id, $payment_status, $card_last_four);
    $stmt->execute();
    $stmt->close();


    // Clear the customer's cart only after all order operations succeed.
    $sql = "DELETE ci
            FROM Cart_Items ci
            JOIN Carts c ON ci.cart_id = c.cart_id
            WHERE c.user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();

    // Save all changes together.
    $conn->commit();

} catch (Throwable $e) {

        $conn->rollback();

        $error = "Checkout failed: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Order Confirmation</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<?php if ($error): ?>

    <h1>Payment Error</h1>

    <p class="error">
        <?= htmlspecialchars($error) ?>
    </p>

    <a href="checkout.php">Go Back</a>

<?php else: ?>

    <h1>Order Successful!</h1>

    <p>Your order has been placed successfully.</p>
    <p>Order ID: <?= (int)$order_id ?></p>

    <a href="order_history.php">View My Orders</a>
    <a href="../php/search_book.php">Continue Shopping</a>

<?php endif; ?>

</body>
</html>