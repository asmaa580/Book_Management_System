<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    exit("Access denied");
}
$error = "";
$publisher_id = "";
$name = "";
$address = "";
$telephone_number = "";
$show_form = false;

if (isset($_GET['add'])) {
    $show_form = true;
}
if (isset($_GET['edit_id'])) {
    $publisher_id = $_GET['edit_id'];

    $stmt = $conn->prepare(
        "SELECT * FROM Publishers WHERE publisher_id = ?"
    );
    $stmt->bind_param("i", $publisher_id);
    $stmt->execute();
    $edit_result = $stmt->get_result();

    if ($edit_result->num_rows == 1) {
        $publisher = $edit_result->fetch_assoc();

        $name = $publisher['name'];
        $address = $publisher['address'];
        $telephone_number = $publisher['telephone_number'];
        $show_form = true;
    } else {
        $error = "Publisher not found.";
        $publisher_id = "";
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_publisher'])) {

    $show_form = true;

    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $telephone_number = trim($_POST['telephone_number'] ?? '');

    if ($name == "") {
        $error = "Publisher name is required.";
    } elseif ($address == "") {
        $error = "Address is required.";
    } elseif ($telephone_number == "") {
        $error = "Telephone number is required.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO Publishers (name, address, telephone_number)
             VALUES (?, ?, ?)"
        );

        $stmt->bind_param("sss", $name, $address, $telephone_number);
        $stmt->execute();

        header("Location: manage_publishers.php");
        exit();
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_publisher'])) {

    $show_form = true;

    $publisher_id = $_POST['publisher_id'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $telephone_number = trim($_POST['telephone_number'] ?? '');

    if ($name == "") {
        $error = "Publisher name is required.";
    } elseif ($address == "") {
        $error = "Address is required.";
    } elseif ($telephone_number == "") {
        $error = "Telephone number is required.";
    } else {
        $stmt = $conn->prepare(
            "UPDATE Publishers
             SET name = ?, address = ?, telephone_number = ?
             WHERE publisher_id = ?"
        );

        $stmt->bind_param("sssi", $name, $address, $telephone_number, $publisher_id);
        $stmt->execute();

        header("Location: manage_publishers.php");
        exit();
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_publisher'])) {

    $publisher_id = $_POST['publisher_id'] ?? '';

    // Check if the publisher has any books
    $stmt = $conn->prepare("SELECT ISBN FROM Books WHERE publisher_id = ?");
    $stmt->bind_param("i", $publisher_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $error = "Cannot delete this publisher because it has associated books.";
    } else {
        $stmt = $conn->prepare("DELETE FROM Publishers WHERE publisher_id = ?");
        $stmt->bind_param("i", $publisher_id);
        $stmt->execute();

        header("Location: manage_publishers.php");
        exit();
    }
}
$sql = "SELECT * FROM Publishers";
$result = $conn->query($sql);
?>
<html>
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../style.css">
    <title>Manage Publishers</title>
</head>
<body>

    <h1>Manage Publishers</h1>

    <a href="manage_publishers.php?add=1">Add Publisher</a>

<?php if ($show_form) { ?>

<div class="form-container admin-form">

    <h2>
        <?php echo $publisher_id != "" ? "Edit Publisher" : "Add Publisher"; ?>
    </h2>

    <form action="manage_publishers.php" method="POST">
        <input type="hidden" name="publisher_id"
               value="<?php echo htmlspecialchars($publisher_id); ?>">

        <label for="name">Publisher Name:</label>
        <input type="text" id="name" name="name"
               value="<?php echo htmlspecialchars($name); ?>" required>

        <label for="address">Address:</label>
        <input type="text" id="address" name="address"
               value="<?php echo htmlspecialchars($address); ?>" required>

        <label for="telephone_number">Telephone Number:</label>
        <input type="tel" id="telephone_number" name="telephone_number"
               value="<?php echo htmlspecialchars($telephone_number); ?>" required>

        <?php if ($error != "") { ?>
            <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
        <?php } ?>

        <?php if ($publisher_id != "") { ?>
            <button type="submit" name="update_publisher">
                Update Publisher
            </button>
        <?php } else { ?>
            <button type="submit" name="add_publisher">
                Add Publisher
            </button>
        <?php } ?>

        <a class="cancel-button" href="manage_publishers.php">Cancel</a>
    </form>

</div>

<?php } ?>
        <?php if ($error != "") { ?>
            <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
        <?php } ?>
        <table border="1">
        <tr>
            <th>Publisher ID</th>
            <th>Name</th>
            <th>Address</th>
            <th>Telephone Number</th>
            <th>Edit</th>
            <th>Delete</th>
        </tr>

        <?php while ($publisher = $result->fetch_assoc()) { ?>
    <tr>
        <td><?php echo $publisher['publisher_id']; ?></td>
        <td><?php echo htmlspecialchars($publisher['name']); ?></td>
        <td><?php echo htmlspecialchars($publisher['address']); ?></td>
        <td><?php echo htmlspecialchars($publisher['telephone_number']); ?></td>
        <td>
            <form action="manage_publishers.php" method="GET">
                <input type="hidden" name="edit_id"
                    value="<?php echo $publisher['publisher_id']; ?>">

                <button type="submit">Edit</button>
            </form>
        </td>
        <td>
            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this publisher?');">
                <input type="hidden" name="publisher_id"
                    value="<?php echo $publisher['publisher_id']; ?>">

                <button type="submit" name="delete_publisher">Delete</button>
            </form>
        </td>
    </tr>
<?php } ?>

    </table>

</body>
</html>