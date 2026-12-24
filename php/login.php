<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "Bookstore";
$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) 
    die("Connection failed: " . $conn->connect_error);
$conn->set_charset("utf8mb4");// Set character encoding



$username=$_POST["username"];
$password=$_POST["password"];

// select the query with the username
$sql="SELECT * FROM Users WHERE username = ?";
$stmt=$conn->prepare($sql);
$stmt->bind_param("s",$username);
$stmt->execute();


//verify password
$result=$stmt->get_result();
if($result->num_rows==1)
    {
    $user=$result->fetch_assoc();
    if(password_verify($password,$user["password"]))
    {    
        session_start();
        $_SESSION["user_id"] = $user["user_id"];
        // header("location:edit_profile.php");
        // header("location:search_books.php");
        header("location:homepage.php");
        exit();
    }
    else
        echo "Incorrect Password";
    }
else 
    echo "Username does not exist!";

$stmt->close();
$conn->close();
?>
