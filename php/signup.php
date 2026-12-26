<?php
require_once "../db.php";

//Sign up query and handeling
$username=$_POST["username"];
$passwords=$_POST["password"];
$first_name=$_POST["first_name"];
$last_name=$_POST["last_name"];
$email=$_POST["email"];
$phone_number=$_POST["phone_number"];
$shipping_address=$_POST["shipping_address"];
$role=$_POST["role"];


$hashed_password = password_hash($passwords,PASSWORD_DEFAULT);

$sql="INSERT INTO Users (username,email,`password`,first_name,last_name,phone_number,shipping_address,role) VALUES (?,?,?,?,?,?,?,?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssssss",$username,$email,$hashed_password,$first_name,$last_name,$phone_number,$shipping_address,$role);
try 
    {
        if ($stmt->execute())
        {
            // $user_id = $conn->insert_id;
            // $sql = "SELECT * FROM Users WHERE user_id = ?";
            // $stmt2 = $conn->prepare($sql);
            // $stmt2->bind_param("i", $user_id);
            // $stmt2->execute();
            // $result = $stmt2->get_result();
            // $user = $result->fetch_assoc();

             session_start();
            // $_SESSION["user_id"] = $user["user_id"];
            // $_SESSION["username"] = $user["username"];
            // $_SESSION["role"] = $user["role"];
           // header("location:login.php");
            header("Location: ../html/login.html");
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