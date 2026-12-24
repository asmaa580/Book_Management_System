<?php
session_start();
$username = $_SESSION["username"];
$role = $_SESSION["role"];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Bookstore - Home</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <!-- Navigation Bar -->
    <nav class="navbar">
        <h2>Online Bookstore</h2>
        <div>
            <a href="homepage.php">Home</a>
            <a href="search_books.php">Search Books</a>

            <?php if ($role == "customer") { ?>

                <a href="edit_profile.php">My Account</a>
                <a href="cart.php">My Cart</a>
                <a href="my_orders.php">My Orders</a>

            <?php } ?>

            <?php if ($role == "admin") { ?>

                <a href="add_book.php">Add Book</a>
                <a href="modify_book.php">Modify Books</a>
                <a href="confirm_orders.php">Confirm Orders</a>
                <a href="reports.php">Reports</a>

            <?php } ?>

            <a href="logout.php">Logout</a>
        </div>

    </nav>


    <!-- Main Content -->
    <div class="container">

        <h1>Welcome, <?php echo htmlspecialchars($username); ?>!</h1>

        <p>
            <?php if ($role == "admin") { ?>
                Welcome to the bookstore administration system.
            <?php } else { ?>
                Welcome to our bookstore. Explore our collection and find your next favorite book!
            <?php } ?>
        </p>

        <?php if ($role == "customer") { ?>

            <h2>What would you like to do?</h2>

            <a href="search_books.php" class="button">Search Books</a>
            <a href="edit_profile.php" class="button">Edit My Account</a>
            <a href="cart.php" class="button">View My Cart</a>
            <a href="my_orders.php" class="button">My Orders</a>

        <?php } ?>


        <?php if ($role == "admin") { ?>

            <h2>Administration</h2>

            <a href="search_books.php" class="button">Search Books</a>
            <a href="add_book.php" class="button">Add New Book</a>
            <a href="modify_book.php" class="button">Modify Books</a>
            <a href="confirm_orders.php" class="button">Confirm Publisher Orders</a>
            <a href="reports.php" class="button">System Reports</a>

        <?php } ?>

    </div>

</body>
</html>