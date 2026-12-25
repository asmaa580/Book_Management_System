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
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"] = $user["role"];
        header("location:homepage.php");
        exit();
    }
    else
    {
        header("Location: ../html/login.html?error=incorrect_password");
        exit();
    }
    }

else
    {
        header("Location: ../html/login.html?error=username_not_found");
        exit();
    }


$stmt->close();
$conn->close();
?>
