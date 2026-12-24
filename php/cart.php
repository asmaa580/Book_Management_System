<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "Bookstore";
$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) 
    die("Connection failed: " . $conn->connect_error);
$conn->set_charset("utf8mb4");// Set character encoding


session_start();
$user_id=$_SESSION["user_id"];

$sql1 = "SELECT 
            Books.ISBN,
            Books.title,
            Books.selling_price,
            Cart_Items.quantity,
            (Books.selling_price * Cart_Items.quantity) AS subtotal
        FROM Carts
        JOIN Cart_Items
            ON Carts.cart_id = Cart_Items.cart_id
        JOIN Books
            ON Cart_Items.ISBN = Books.ISBN
        WHERE Carts.user_id = ?";
$stmt=$conn->prepare($sql1);
$stmt->bind_param("i",$user_id);
$stmt->execute();
$result=$stmt->get_result();


$sql2 = "SELECT 
            SUM(Books.selling_price * Cart_Items.quantity) AS total
        FROM Carts
        JOIN Cart_Items
            ON Carts.cart_id = Cart_Items.cart_id
        JOIN Books
            ON Cart_Items.ISBN = Books.ISBN
        WHERE Carts.user_id = ?";
$stmt2=$conn->prepare($sql2);
$stmt2->bind_param("i",$user_id);
$stmt2->execute();

$result2=$stmt2->get_result();
$total_price=$result2->fetch_assoc();
?>


<!DOCTYPE html>
<html>
<head>
    <title>My Shopping Cart</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <!-- Navigation Bar -->
    <nav class="navbar">
        <h2>Online Bookstore</h2>

        <div>
            <a href="homepage.php">Home</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>


    <!-- Shopping Cart -->
    <div class="cart-container">
        <h2>My Shopping Cart</h2>
        <table>
            <tr>
                <th>ISBN</th>
                <th>Book Title</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Subtotal</th>
                <th>Remove book from the cart</th>
                <th>Add book to the cart</th>
            </tr>
            <?php
            if($result->num_rows==0)
                echo "<tr><td colspan='8'>No Items found.</td></tr>";
            while($cart=$result->fetch_assoc()){
            ?>

            <tr>
                <td><?php echo htmlspecialchars($cart["ISBN"]) ?></td>
                <td><?php echo htmlspecialchars($cart["title"]) ?></td>
                <td><?php echo htmlspecialchars($cart["selling_price"]) ?></td>
                <td><?php echo htmlspecialchars($cart["quantity"]) ?></td>
                <td><?php echo htmlspecialchars($cart["subtotal"]) ?></td>
                <td>
                    <button type="button">Remove</button>
                </td>
                <td>
                    <button type="button">Add</button>
                </td>
            </tr>
            <?php } ?>
        
        </table>


        <!-- Cart Total -->
        <div class="cart-total"> 
            <h2>Total price:</h2> 
            <?php if ($total_price["total"] == 0) { ?> 
                <h3>0</h3> 
            <?php } else { ?> 
                <h3><?php echo htmlspecialchars($total_price["total"]); ?></h3> 
            <?php } ?> 
            <a href="search_books.php" class="button">Continue Shopping</a> 
        </div>

    </div>
</body>
</html>
