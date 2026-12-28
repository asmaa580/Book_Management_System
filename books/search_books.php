<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    exit("Access denied");
}

$error = "";
$search = "";
$category = "";
$author_id = "";
$publisher_id = "";
$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $search = $_POST['search'] ?? '';
    $category = $_POST['category'] ?? '';
    $author_id = $_POST['author_id'] ?? '';
    $publisher_id = $_POST['publisher_id'] ?? '';
    $sql = "SELECT Books.*,
        Publishers.name AS publisher_name,
        (SELECT GROUP_CONCAT(Authors.author_name SEPARATOR ', ')
         FROM Book_Authors
         JOIN Authors ON Book_Authors.author_id = Authors.author_id
         WHERE Book_Authors.ISBN = Books.ISBN
        ) AS author_names
        FROM Books
        LEFT JOIN Publishers ON Books.publisher_id = Publishers.publisher_id
        WHERE 1 = 1";
$types = "";
$params = [];
if ($search != "") {
    $sql .= " AND (Books.ISBN = ? OR Books.title LIKE ?)";
    $search_value = "%" . $search . "%";
    $types .= "ss";
    $params[] = $search;
    $params[] = $search_value;
}
if ($category != "") {
    $sql .= " AND Books.category = ?";
    $types .= "s";
    $params[] = $category;
}
if ($author_id != "") {
    $sql .= " AND EXISTS (
        SELECT 1 FROM Book_Authors
        WHERE Book_Authors.ISBN = Books.ISBN
        AND Book_Authors.author_id = ?
    )";
    $types .= "i";
    $params[] = $author_id;
}
if ($publisher_id != "") {
    $sql .= " AND Books.publisher_id = ?";
    $types .= "i";
    $params[] = $publisher_id;
}
if ($types != "") {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $error = "Please enter a search term or select a filter.";
}
}
$author_sql = "SELECT author_id, author_name FROM Authors";
$author_result = $conn->query($author_sql);

$publisher_sql = "SELECT publisher_id, name FROM Publishers";
$publisher_result = $conn->query($publisher_sql);
?>
<html>
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../style.css">
    <title>Search Books</title>
</head>
<body>

    <div class="form-container admin-form">
    <h1>Search Books</h1>

    <form action="search_books.php" method="POST">

        <label for="search">ISBN or Book Title:</label>
        <input type="text" id="search" name="search"
               value="<?php echo htmlspecialchars($search); ?>">
        <br><br>

        <label for="category">Category:</label>
        <select id="category" name="category">
            <option value="">All Categories</option>
            <option value="Science"
                <?php if ($category == "Science") echo "selected"; ?>>
                Science
            </option>
            <option value="Art"
                <?php if ($category == "Art") echo "selected"; ?>>
                Art
            </option>
            <option value="Religion"
                <?php if ($category == "Religion") echo "selected"; ?>>
                Religion
            </option>
            <option value="History"
                <?php if ($category == "History") echo "selected"; ?>>
                History
            </option>
            <option value="Geography"
                <?php if ($category == "Geography") echo "selected"; ?>>
                Geography
            </option>
        </select>
        <br><br>

        <label for="author_id">Author:</label>
        <select id="author_id" name="author_id">
            <option value="">All Authors</option>

            <?php while ($author = $author_result->fetch_assoc()) { ?>
                <option value="<?php echo $author['author_id']; ?>"
                    <?php if ($author_id == $author['author_id']) echo "selected"; ?>>
                    <?php echo htmlspecialchars($author['author_name']); ?>
                </option>
            <?php } ?>

        </select>
        <br><br>

       <label for="publisher_id">Publisher:</label>
        <select id="publisher_id" name="publisher_id">
            <option value="">All Publishers</option>

            <?php while ($publisher = $publisher_result->fetch_assoc()) { ?>
                <option value="<?php echo $publisher['publisher_id']; ?>"
                    <?php if ($publisher_id == $publisher['publisher_id']) echo "selected"; ?>>
                    <?php echo htmlspecialchars($publisher['name']); ?>
                </option>
            <?php } ?>

        </select>
        <br><br>    

        <button type="submit">Search</button>

    </form>
    </div>
<?php if ($error != "") { ?>
<p style="color: red;"><?php echo $error; ?></p>
<?php } ?>
    <?php if ($result !== null) { ?>

<div class="search-results">
    <h2>Search Results</h2>
    <?php if ($result->num_rows > 0) { ?>
        <?php while ($book = $result->fetch_assoc()) { ?>
            <div class="book-result">
                <h3><?php echo htmlspecialchars($book['title']); ?></h3>

                <p>ISBN: <?php echo htmlspecialchars($book['ISBN']); ?></p>
                <p>Publication Year: <?php echo $book['publication_year']; ?></p>
                <p>Selling Price: <?php echo $book['selling_price']; ?></p>
                <p>Category: <?php echo htmlspecialchars($book['category']); ?></p>
                <p>Authors: <?php echo htmlspecialchars($book['author_names'] ?? 'N/A'); ?></p>
                <p>Publisher: <?php echo htmlspecialchars($book['publisher_name'] ?? 'N/A'); ?></p>
                <p>Stock Quantity: <?php echo $book['stock_quantity']; ?></p>

                <?php if ($book['stock_quantity'] > 0) { ?>
                    <p style="color: green;">In Stock</p>
                <?php } else { ?>
                    <p style="color: red;">Out of Stock</p>
                <?php } ?>

                <form action="edit_book.php" method="GET">
                    <input type="hidden" name="isbn"
                        value="<?php echo htmlspecialchars($book['ISBN']); ?>">

                    <button type="submit">Edit Book</button>
                </form>
            </div>
        <?php } ?>
    <?php } else { ?>
        <p>No books found.</p>
    <?php } ?>
</div>
<?php } ?>
</body>
</html>