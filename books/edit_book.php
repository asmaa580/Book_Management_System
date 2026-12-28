<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    exit("Access denied");
}
if (!isset($_GET['isbn']) || trim($_GET['isbn']) == "") {
    exit("Book ISBN is required.");
}
$isbn = $_GET['isbn'];
if (strlen($isbn) > 20) {
    exit("Invalid ISBN.");
}
$error = "";
$success = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = $_POST['title'] ?? '';
    $publication_year = $_POST['publication_year'] ?? '';
    $selling_price = $_POST['selling_price'] ?? '';
    $stock_quantity = $_POST['stock_quantity'] ?? '';
    $min_stock_threshold = $_POST['min_stock_threshold'] ?? '';
    $category = $_POST['category'] ?? '';
    $publisher_id = $_POST['publisher_id'] ?? '';
    $authors = $_POST['authors'] ?? [];

// Validation of the book

if ($error == "" && trim($title) == "") {
    $error = "Title is required.";
}
if ($error == "" && strlen($title) > 100) {
    $error = "Title cannot exceed 100 characters.";
}
if ($error == "" && (!ctype_digit($publication_year) || $publication_year <= 0)) {
    $error = "Publication year must be a positive integer.";
}
if ($error == "" && (!is_numeric($selling_price) || $selling_price <= 0)) {
    $error = "Selling price must be greater than zero.";
}
if ($error == "" && (!ctype_digit($stock_quantity) || $stock_quantity < 0)) {
    $error = "Stock quantity must be a non-negative integer.";
}
if ($error == "" && (!ctype_digit($min_stock_threshold) || $min_stock_threshold < 0)) {
    $error = "Minimum stock threshold must be a non-negative integer.";
}
$categories = ["Science", "Art", "Religion", "History", "Geography"];

if ($error == "" && !in_array($category, $categories)) {
    $error = "Please select a valid category.";
}
if ($error == "" && (!ctype_digit($publisher_id) || $publisher_id <= 0)) {
    $error = "Please select a valid publisher.";
}
if ($error == "" && (!is_array($authors) || empty($authors))) {
    $error = "Please select at least one author.";
}
// Update book information
if ($error == "") {
    $conn->begin_transaction();
    try {
        $sql = "UPDATE Books
                SET title = ?, publication_year = ?, selling_price = ?,
                    stock_quantity = ?, min_stock_threshold = ?,
                    category = ?, publisher_id = ?
                WHERE ISBN = ?";
        $stmt = $conn->prepare($sql);

        $stmt->bind_param("sidiisis",
            $title, $publication_year, $selling_price,
            $stock_quantity, $min_stock_threshold,
            $category, $publisher_id, $isbn
        );
        $stmt->execute();
        $stmt->close();

        // Update book-author relationships
        $sql = "DELETE FROM Book_Authors WHERE ISBN = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $isbn);
        $stmt->execute();
        $stmt->close();

        // Insert the newly selected authors
        foreach ($authors as $author_id) {

            $sql = "INSERT INTO Book_Authors (ISBN, author_id)
                    VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $isbn, $author_id);
            $stmt->execute();
            $stmt->close();
        }
        $conn->commit();
        $success = "Book updated successfully!";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error updating book: " . $e->getMessage();

    }
}
}
// Getting the book from the database
$sql = "SELECT * FROM Books WHERE ISBN = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $isbn);
$stmt->execute();

$result = $stmt->get_result();
if ($result->num_rows == 0) {
    exit("Book not found.");
}
// fetch_assoc() stores the book's information in an associative array called $book
$book = $result->fetch_assoc();
$stmt->close();
// Fetch the authors already assigned to this book.
$sql = "SELECT author_id FROM Book_Authors WHERE ISBN = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $isbn);
$stmt->execute();

$author_result = $stmt->get_result();

$selected_authors = [];
while ($row = $author_result->fetch_assoc()) {
    $selected_authors[] = $row['author_id'];
}
$stmt->close();
// Fetching authors and publishers (Names)
$sql = "SELECT publisher_id, name FROM Publishers";
$publisher_result = $conn->query($sql);

$author_sql = "SELECT author_id, author_name FROM Authors";
$author_result = $conn->query($author_sql);
// Keep the values entered by the admin if validation fails
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error != "") {

    $book['title'] = $title;
    $book['publication_year'] = $publication_year;
    $book['selling_price'] = $selling_price;
    $book['stock_quantity'] = $stock_quantity;
    $book['min_stock_threshold'] = $min_stock_threshold;
    $book['category'] = $category;
    $book['publisher_id'] = $publisher_id;

    if (is_array($authors)) {
        $selected_authors = $authors;
    }
}
?>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Book</title>
    <link rel="stylesheet" href="../style.css?v=2">
</head>
<body>

<div class="edit-book-form">
        <h2>Edit Book</h2>
<form method="POST">
    <a class="back-button" href="search_books.php">Back to Search</a>    <?php if ($error != "") { ?>
    <p style="color:red;"><?php echo $error; ?></p>
    <?php } ?>

    <?php if ($success != "") { ?>
        <p style="color:green;"><?php echo $success; ?></p>
    <?php } ?>
    <label>ISBN:</label>
    <input type="text" value="<?php echo $book['ISBN']; ?>" disabled>
    <br><br>

    <label>Title:</label>
    <input type="text" name="title"
        value="<?php echo htmlspecialchars($book['title']); ?>"required>
    <br><br>

    <label>Publication Year:</label>
    <input type="number" name="publication_year"
        value="<?php echo $book['publication_year']; ?>"
        required>

    <br><br>

    <label>Selling Price:</label>
    <input type="number" name="selling_price"
        value="<?php echo $book['selling_price']; ?>"
        min="0.01" step="0.01" required>
    <br><br>

    <label>Stock Quantity:</label>
    <input type="number" name="stock_quantity"
        value="<?php echo $book['stock_quantity']; ?>"
        min="0" required>
    <br><br>

    <label>Minimum Stock Threshold:</label>
    <input type="number" name="min_stock_threshold"
        value="<?php echo $book['min_stock_threshold']; ?>"
        min="0" required>

    <br><br>
    <label>Category:</label>
    <select name="category" required>
        <option value="Science" <?php if ($book['category'] == "Science") echo "selected"; ?>>Science</option>
        <option value="Art" <?php if ($book['category'] == "Art") echo "selected"; ?>>Art</option>
        <option value="Religion" <?php if ($book['category'] == "Religion") echo "selected"; ?>>Religion</option>
        <option value="History" <?php if ($book['category'] == "History") echo "selected"; ?>>History</option>
        <option value="Geography" <?php if ($book['category'] == "Geography") echo "selected"; ?>>Geography</option>
    </select>
    <br><br>
    <label>Publisher:</label>
    <select name="publisher_id" required>

        <?php while ($publisher = $publisher_result->fetch_assoc()) { ?>
            <option value="<?php echo $publisher['publisher_id']; ?>"
                <?php if ($book['publisher_id'] == $publisher['publisher_id']) echo "selected"; ?>>

                <?php echo $publisher['name']; ?>

            </option>
        <?php } ?>

    </select>
    <br><br>
    <label>Authors:</label>
    <br>

    <?php while ($author = $author_result->fetch_assoc()) { ?>
        <input type="checkbox" name="authors[]"
            value="<?php echo $author['author_id']; ?>"
            <?php if (in_array($author['author_id'], $selected_authors)) echo "checked"; ?>>

        <?php echo $author['author_name']; ?>
        <br>
    <?php } ?>
    <br>

    <button type="submit" name="update_book">Update Book</button>
</form>
</div>
</body>
</html>