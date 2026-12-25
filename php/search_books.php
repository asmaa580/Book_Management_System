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

//?? "" means: if the GET parameter doesn't exist, use an empty string.
$ISBN = $_GET["isbn"] ?? "";
$title = $_GET["title"] ?? "";
$category = $_GET["category"] ?? "";
$author = $_GET["author"] ?? "";
$publisher = $_GET["publisher"] ?? "";

$sql = "SELECT
            Books.ISBN,
            Books.title,
            Books.publication_year,
            Books.selling_price,
            Books.stock_quantity,
            Books.category,
            Publishers.name AS publisher,
            GROUP_CONCAT(Authors.author_name SEPARATOR ', ') AS authors
        FROM Books
        JOIN Publishers
            ON Books.publisher_id = Publishers.publisher_id
        LEFT JOIN Book_Authors
            ON Books.ISBN = Book_Authors.ISBN
        LEFT JOIN Authors
            ON Book_Authors.author_id = Authors.author_id
        WHERE
            (? = '' OR Books.ISBN = ?)
            AND (? = '' OR Books.title LIKE ?)
            AND (? = '' OR Books.category = ?)

            AND (? = '' OR EXISTS (
                SELECT 1
                FROM Book_Authors ba
                JOIN Authors a
                    ON ba.author_id = a.author_id
                WHERE ba.ISBN = Books.ISBN
                AND a.author_name LIKE ?
            ))

            AND (? = '' OR Publishers.name LIKE ?)
        GROUP BY Books.ISBN";


    $title_search = "%" . $title . "%";
    $author_search = "%" . $author . "%";
    $publisher_search = "%" . $publisher . "%";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssssss",
        $ISBN, $ISBN,
        $title, $title_search,
        $category, $category,
        $author, $author_search,
        $publisher, $publisher_search
    );

    $stmt->execute();
    $result = $stmt->get_result();
?>



<!DOCTYPE html>
<html>
<head>
    <title>Book Search</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <header class="account-header">
        <h2>Bookstore - Search Books</h2>
    </header>

    <main class="books-container">

        <h2>Find Your Book</h2>
        <p>Search for books using any of the available criteria.</p>

        <form method="GET" action="search_books.php" class="search-form">

            <label>ISBN</label>
            <input type="text" name="isbn" placeholder="Enter ISBN">

            <label>Book Title</label>
            <input type="text" name="title" placeholder="Enter book title">

            <label>Category</label>
            <select name="category">
                <option value="">All Categories</option>
                <option value="Science">Science</option>
                <option value="Art">Art</option>
                <option value="Religion">Religion</option>
                <option value="History">History</option>
                <option value="Geography">Geography</option>
            </select>

            <label>Author</label>
            <input type="text" name="author" placeholder="Enter author name">

            <label>Publisher</label>
            <input type="text" name="publisher" placeholder="Enter publisher name">

            <button type="submit" name="search" value="1">Search</button>

        </form>

        <h2>Search Results</h2>
        <table>
            <thead>
                <tr>
                    <th>ISBN</th>
                    <th>Book Title</th>
                    <th>Author</th>
                    <th>Publisher</th>
                    <th>Year</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Availability</th>
                    <th>Add a book</th>
                </tr>
            </thead>

            <tbody>
                    <?php
                    if (!isset($_GET["search"])) 
                        echo "<tr><td colspan='8'>Search for a book to see results.</td></tr>";

                    else if ($result->num_rows == 0) 
                        echo "<tr><td colspan='8'>No books found.</td></tr>";

                    else {
                        while ($book = $result->fetch_assoc()) {
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($book["ISBN"]); ?></td>
                            <td><?php echo htmlspecialchars($book["title"]); ?></td>
                            <td><?php echo htmlspecialchars($book["authors"] ?? ""); ?></td>
                            <td><?php echo htmlspecialchars($book["publisher"]); ?></td>
                            <td><?php echo htmlspecialchars($book["publication_year"]); ?></td>
                            <td><?php echo htmlspecialchars($book["category"]); ?></td>
                            <td><?php echo htmlspecialchars($book["selling_price"]); ?></td>
                            <td>
                                <?php
                                    if ($book["stock_quantity"] > 0){
                                        echo "In Stock (" . $book["stock_quantity"] . ")";
                                      }
                                    else
                                        echo "Out of Stock";
                                ?>
                            </td>
                            <td>
                                <form method="POST" action="cart.php" class="add_item">
                                    <?php if ($book["stock_quantity"] > 0) { ?>
                                        <input type="hidden" name="isbn" value="<?php echo htmlspecialchars($book["ISBN"]); ?>">
                                        <button name="addToCart" type="submit">Add To Cart</button>
                                    <?php } ?>
                                </form>
                            </td>
                        </tr>
                    <?php
                        }
                    }
                    ?>

             </tbody>
        </table>

       <p class="message">
            Go Back to home page
            <a href="homepage.php">HomePage</a>
        </p>

        <p class="message">
            Log Out
            <a href="logout.php">LogOut </a>
        </p>

    </main>
</body>
</html>
