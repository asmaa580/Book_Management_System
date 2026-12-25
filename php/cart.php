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

if (isset($_POST["addToCart"])) {
    $isbn = $_POST["isbn"];

    //Get or create the user's cart
    $sql = "SELECT cart_id FROM Carts WHERE user_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        $sql = "INSERT INTO Carts (user_id) VALUES (?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $cart_id = $conn->insert_id;
    } else {
        $cart = $result->fetch_assoc();
        $cart_id = $cart["cart_id"];
    }

    //Check the book's stock
    $sql3 = "SELECT stock_quantity, title FROM Books WHERE ISBN=?";
    $stmt3 = $conn->prepare($sql3);
    $stmt3->bind_param("s", $isbn);
    $stmt3->execute();
    $result3 = $stmt3->get_result();

    if ($result3->num_rows > 0) {
        $book = $result3->fetch_assoc();

        //Check if the book already exists in the cart
        $sql1 = "SELECT quantity FROM Cart_Items WHERE cart_id=? AND ISBN=?";
        $stmt1 = $conn->prepare($sql1);
        $stmt1->bind_param("is",$cart_id,$isbn);
        $stmt1->execute();
        $result1 = $stmt1->get_result();

        if ($result1->num_rows > 0) {
            $cart_item = $result1->fetch_assoc();
            $quantity = $cart_item["quantity"];
        } else 
            $quantity = 0;

        //Check stock availability
        if ($quantity < $book["stock_quantity"]) {
            if ($quantity == 0) {
                // First time adding this book
                $sql = "INSERT INTO Cart_Items (cart_id, ISBN, quantity) VALUES (?, ?, 1)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("is", $cart_id, $isbn);
                $stmt->execute();

            } else {
                // Book already exists: increase quantity
                $sql = "UPDATE Cart_Items SET quantity = quantity + 1 WHERE cart_id=? AND ISBN=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("is", $cart_id, $isbn);
                $stmt->execute();
            }
        }
    }
    header("Location:cart.php");
    exit();
}




if (isset($_POST["removeFromCart"])){
    $isbn = $_POST["isbn"];
    
    //Get the user's cart
    $sql = "SELECT cart_id FROM Carts WHERE user_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

if ($result->num_rows == 1){ //check if the cart is found for the user 
    $cart = $result->fetch_assoc();
    $cart_id = $cart["cart_id"];

    //select the cart_item with the user(cart_id) and the certain book(ISBN)
    $sql = "SELECT quantity FROM Cart_Items WHERE cart_id=? AND ISBN=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $cart_id,$isbn);
    $stmt->execute();
    $result = $stmt->get_result();

 if ($result->num_rows == 1) {  //check if cart_item is found
    $cart_item=$result->fetch_assoc();

    //if the cart_item with the user(cart_id) and the certain book(ISBN) is =1 then we remove this book from the cart 
    if($cart_item["quantity"]==1){
        $sql = "DELETE FROM Cart_Items WHERE cart_id=? AND ISBN=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $cart_id,$isbn);
        $stmt->execute();
    }
    else{
        $sql = "UPDATE Cart_Items SET quantity = quantity - 1 WHERE cart_id=? AND ISBN=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $cart_id, $isbn);
        $stmt->execute();
    }

}
}
header("Location:cart.php");
exit();

}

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
                echo "<tr><td colspan='7'>No Items found.</td></tr>";
            while($cart=$result->fetch_assoc()){
            ?>

            <tr>
                <td><?php echo htmlspecialchars($cart["ISBN"]) ?></td>
                <td><?php echo htmlspecialchars($cart["title"]) ?></td>
                <td><?php echo htmlspecialchars($cart["selling_price"]) ?></td>
                <td><?php echo htmlspecialchars($cart["quantity"]) ?></td>
                <td><?php echo htmlspecialchars($cart["subtotal"]) ?></td>
                <td>
                    <form action="cart.php" method="POST">
                        <input type="hidden" name="isbn" value="<?php echo htmlspecialchars($cart["ISBN"]); ?>">
                        <button name="removeFromCart" type="submit">Remove</button>
                    </form>
                </td>
                <td>
                    <form action="cart.php" method="POST">
                        <input type="hidden" name="isbn" value="<?php echo htmlspecialchars($cart["ISBN"]); ?>">
                        <button name="addToCart" type="submit">Add</button>
                    </form>
                </td>
            </tr>
            <?php } ?>
        
        </table>

        <!-- Cart Total -->
        <div class="cart-total"> 
            <h2>Total price:</h2> 
            <?php if ($total_price["total"]?? 0) { ?> 
                <h3>0</h3> 
            <?php } else { ?> 
                <h3><?php echo htmlspecialchars($total_price["total"]); ?></h3> 
            <?php } ?>
            <a href="search_books.php" class="button">Continue Searching</a> 
            <br> 
            <a href="checkout.php" class="button">Checkout</a> 
        </div>

    </div>
</body>
</html>
