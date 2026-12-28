<?php
session_start();
require_once "../db.php";
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    exit("Access denied");
}

$error = "";
$success = "";
$isbn = "";
$title = "";
$publication_year = "";
$selling_price = "";
$stock_quantity = "";
$min_stock_threshold = "";
$category = "";
$publisher_id = "";
$authors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') { //tells us how the page was requested (using POST method).
// Validation of the book
$isbn = $_POST['isbn'] ?? '';
$title = $_POST['title'] ?? '';
$publication_year = $_POST['publication_year'] ?? '';
$selling_price = $_POST['selling_price'] ?? '';
$stock_quantity = $_POST['stock_quantity'] ?? '';
$min_stock_threshold = $_POST['min_stock_threshold'] ?? '';
$category = $_POST['category'] ?? '';
$publisher_id = $_POST['publisher_id'] ?? '';
$authors = $_POST['authors'] ?? []; //If no authors were selected, use an empty array []
if ($error == "" && trim($isbn) == "") {
    $error = "ISBN is required.";
}
if ($error == "" && strlen($isbn) > 20) {
    $error = "ISBN cannot exceed 20 characters.";
}
if ($error == "" && trim($title) == "") {
    $error = "Title is required.";
}
if ($error == "" && (!is_array($authors) || empty($authors))) {
    $error = "Please select at least one author.";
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
// ckecking if a book with this isbn already exists
if ($error == "") {
    $sql = "SELECT ISBN FROM Books WHERE ISBN = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $isbn);
    $stmt->execute();
    $isbn_result = $stmt->get_result();

    if ($isbn_result->num_rows > 0) {
        $error = "A book with this ISBN already exists.";
    }

    $stmt->close();
}

// Actual insertion of the book in the database(Added try-catch so that the whole transaction is cancelled if an author fails)
if ($error == "") {
    $conn->begin_transaction();
    try{
    $sql = "INSERT INTO Books
            (ISBN, title, publication_year, selling_price,
             stock_quantity, min_stock_threshold, category, publisher_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("ssidiisi",
        $isbn,
        $title,
        $publication_year,
        $selling_price,
        $stock_quantity,
        $min_stock_threshold,
        $category,
        $publisher_id
    );
    $stmt->execute();
    $stmt->close();

// loops on selected authors and insert each in Book_authors with the ISBN
foreach ($authors as $author_id) {
    $sql = "INSERT INTO Book_Authors (ISBN, author_id)
            VALUES (?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $isbn, $author_id);
    $stmt->execute();
    $stmt->close();
}
$conn->commit();
$success = "Book added successfully!";
$isbn = "";
$title = "";
$publication_year = "";
$selling_price = "";
$stock_quantity = "";
$min_stock_threshold = "";
$category = "";
$publisher_id = "";
$authors = [];
}catch (Exception $e) {

        $conn->rollback();
        $error = "Error adding book: " . $e->getMessage();
    }
}
}
$sql = "SELECT publisher_id, name FROM Publishers";
$result = $conn->query($sql);
$author_sql = "SELECT author_id, author_name FROM Authors";
$author_result = $conn->query($author_sql);
?>
<html>
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../style.css">
    <title>Add Book</title>
</head>
<body>

    <div class="form-container admin-form">

    <h1>Add a New Book</h1>
    <?php if ($error != "") { ?>
    <p style="color: red;"><?php echo $error; ?></p>
    <?php } ?>

    <?php if ($success != "") { ?>
        <p style="color: green;"><?php echo $success; ?></p>
    <?php } ?>
    <form action="add_book.php" method="POST">

        <label for="isbn">ISBN:</label>
        <input type="text" id="isbn" name="isbn"
         value="<?php echo htmlspecialchars($isbn); ?>"
         maxlength="20" required>
        <br><br>

        <label for="title">Book Title:</label>
        <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>" required>
        <br><br>

        <label for="publication_year">Publication Year:</label>
        <input type="number" id="publication_year"
               name="publication_year" value="<?php echo htmlspecialchars($publication_year); ?>"
               required>
        <br><br>

        <label for="selling_price">Selling Price:</label>
        <input type="number" id="selling_price"
               name="selling_price" 
               min="0.01" step="0.01" value="<?php echo htmlspecialchars($selling_price); ?>"
               required>
        <br><br>

        <label for="stock_quantity">Stock Quantity:</label>
        <input type="number" id="stock_quantity"
               name="stock_quantity" min="0" value="<?php echo htmlspecialchars($stock_quantity); ?>"
               required>
        <br><br>

        <label for="min_stock_threshold">Minimum Stock Threshold:</label>
        <input type="number" id="min_stock_threshold"
               name="min_stock_threshold" min="0" 
               value="<?php echo htmlspecialchars($min_stock_threshold); ?>"
               required>
        <br><br>

        <label for="category">Category:</label>
        <select id="category" name="category" required>
            <option value="">Select a category</option>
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

        <label for="publisher_id">Publisher:</label>
        <select id="publisher_id" name="publisher_id" required>
            <option value="">Select a publisher</option>

            <?php while ($row = $result->fetch_assoc()) { ?>
                <option value="<?php echo $row['publisher_id']; ?>"
                    <?php if ($publisher_id == $row['publisher_id']) echo "selected"; ?>>
                    <?php echo htmlspecialchars($row['name']); ?>
                </option>
            <?php } ?>

        </select>
        <br><br>

        <label>Authors:</label><br>
        <?php while ($author = $author_result->fetch_assoc()) { ?>
            <input type="checkbox"
            name="authors[]"
            value="<?php echo $author['author_id']; ?>"
            <?php if (in_array($author['author_id'], $authors)) echo "checked"; ?>>
            <?php echo htmlspecialchars($author['author_name']); ?>
            <br>
        <?php }?>
            <br>

        <button type="submit" name="add_book">Add Book</button>

    </form>
</div>
</body>
</html>