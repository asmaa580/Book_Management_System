<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
//editing
$section = $_POST["section"];
if($section=="phone"){
    $phone_number=$_POST["phone_number"];
    $sql="UPDATE Users SET phone_number=? WHERE user_id=?";
    $stmt=$conn->prepare($sql);
    $stmt->bind_param("si",$phone_number,$user_id);
    $stmt->execute();

    header("Location: edit_profile.php");
    exit();
}
elseif($section=="address"){
    $shipping_address=$_POST["shipping_address"];
    $sql="UPDATE Users SET shipping_address=? WHERE user_id=?";
    $stmt=$conn->prepare($sql);
    $stmt->bind_param("si",$shipping_address,$user_id);
    $stmt->execute();

    header("Location: edit_profile.php");
    exit();
}
elseif($section=="password"){
    $new_password=$_POST["new_password"];
    $hashed_password = password_hash($new_password,PASSWORD_DEFAULT);

    $sql="UPDATE Users SET `password`=? WHERE user_id=?";
    $stmt=$conn->prepare($sql);
    $stmt->bind_param("si",$hashed_password,$user_id);
    $stmt->execute();

    header("Location: edit_profile.php");
    exit();
}
else {
    $first_name = $_POST["first_name"];
    $last_name = $_POST["last_name"];
    $email = $_POST["email"];

    $sql = "UPDATE Users SET first_name=?, last_name=?, email=? WHERE user_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $first_name, $last_name, $email, $user_id);

    try{
        $stmt->execute();
        header("Location: edit_profile.php");
        exit();
    } 
    catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) 
            echo "This email already exists.";
         else 
            echo "Database error: " . htmlspecialchars($e->getMessage());
    }
}

}

$sql = "SELECT * FROM Users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();
?>


<!DOCTYPE html>
<html>
<head>
    <title>Edit Profile</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

    <header class="account-header">
        <h2>My Account</h2>
    </header>

    <main class="account-content">

        <h2>Personal Details</h2>

        <!-- General Details -->
        <section class="details-section">
            <div>
                <h4>General Details</h4>

                <p><strong>Name:</strong>
                    <?php echo htmlspecialchars($user["first_name"] . " " . $user["last_name"]); ?>
                </p>

                <p><strong>Email Address:</strong>
                    <?php echo htmlspecialchars($user["email"]); ?>
                </p>
            </div>

            <details class="edit-container">
                <summary class="edit-button">Edit</summary>

                <form method="POST" action="edit_profile.php" class="edit-form">

                    <input type="hidden" name="section" value="general">

                    <label>First Name</label>
                    <input type="text" name="first_name"
                        value="<?php echo htmlspecialchars($user["first_name"]); ?>" required>

                    <label>Last Name</label>
                    <input type="text" name="last_name"
                        value="<?php echo htmlspecialchars($user["last_name"]); ?>" required>

                    <label>Email Address</label>
                    <input type="email" name="email" pattern="[^@\s]+@[^@\s]+\.com" title="Email must be in the format name@domain.com"
                        value="<?php echo htmlspecialchars($user["email"]); ?>" required>

                    <button type="submit">Update</button>

                </form>
            </details>
        </section>


        <!-- Phone Number -->
        <section class="details-section">
            <div>
                <h4>Phone Number</h4>
                <p><?php echo htmlspecialchars($user["phone_number"]); ?></p>
            </div>

            <details class="edit-container">
                <summary class="edit-button">Edit</summary>

                <form method="POST" action="edit_profile.php" class="edit-form">

                    <input type="hidden" name="section" value="phone">

                    <label>Phone Number</label>
                    <input type="tel" name="phone_number" 
                        value="<?php echo htmlspecialchars($user["phone_number"]); ?>"  inputmode="numeric" minlength="10" maxlength="13" pattern="[0-9]{10,13}" title="Please enter 10 to 13 digits (numbers only)" required>

                    <button type="submit">Update</button>

                </form>
            </details>
        </section>


        <!-- Shipping Address -->
        <section class="details-section">
            <div>
                <h4>Shipping Address</h4>
                <p><?php echo htmlspecialchars($user["shipping_address"]); ?></p>
            </div>

            <details class="edit-container">
                <summary class="edit-button">Edit</summary>

                <form method="POST" action="edit_profile.php" class="edit-form">

                    <input type="hidden" name="section" value="address">

                    <label>Shipping Address</label>
                    <input type="text" name="shipping_address"
                        value="<?php echo htmlspecialchars($user["shipping_address"]); ?>" required>

                    <button type="submit">Update</button>

                </form>
            </details>
        </section>


        <!-- Password -->
        <section class="details-section">
            <div>
                <h4>Password</h4>
                <p>********</p>
            </div>

            <details class="edit-container">
                <summary class="edit-button">Edit</summary>

                <form method="POST" action="edit_profile.php" class="edit-form">

                    <input type="hidden" name="section" value="password">

                    <label>New Password</label>
                    <input type="password" name="new_password"
                        placeholder="Enter new password" required>

                    <button type="submit">Update</button>

                </form>
            </details>
        </section>


        <p class="message">
            Go Back to home page
            <a href="../html/homepage.html">Home Page</a>
        </p>

        <p class="message">
            Go Back to Log In page
            <a href="../html/login.html">Log In Page</a>
        </p>

    </main>
</body>
</html>