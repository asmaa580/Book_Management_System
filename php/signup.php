<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "Bookstore";
$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) 
    die("Connection failed: " . $conn->connect_error);
$conn->set_charset("utf8mb4");// Set character encoding


//Sign up query and handeling
$username=$_POST["username"];
$passwords=$_POST["password"];
$first_name=$_POST["first_name"];
$last_name=$_POST["last_name"];
$email=$_POST["email"];
$phone_number=$_POST["phone_number"];
$shipping_address=$_POST["shipping_address"];

$hashed_password = password_hash($passwords,PASSWORD_DEFAULT);

$sql="INSERT INTO Users (username,email,`password`,first_name,last_name,phone_number,shipping_address) VALUES (?,?,?,?,?,?,?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssssss",$username,$email,$hashed_password,$first_name,$last_name,$phone_number,$shipping_address);
try 
    {
        if ($stmt->execute())
        {
            session_start();
            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];
            header("location:homepage.php");
            exit();
        }
    } 
catch (mysqli_sql_exception $e) {

    if ($e->getCode() == 1062) {
        header("Location: ../html/signup.html?error=duplicate");
        exit();
    }
    else {
        header("Location: ../html/signup.html?error=database");
        exit();
    }
}
$stmt->close();
$conn->close();
?>