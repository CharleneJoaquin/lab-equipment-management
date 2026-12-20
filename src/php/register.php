<?php
include 'connect.php';

if(isset($_POST['signIn'])){
   $email= strtolower(trim($_POST['email']));
   $password=$_POST['password'];
   
   //checks regular user
   $stmt = $conn->prepare(
    "SELECT user_id, first_name, last_name, password FROM regular_user WHERE email = ? LIMIT 1"
   );
   if ($stmt === false) {
       echo "Database error: " . $conn->error;
       exit;
   }
   $stmt->bind_param("s", $email);
   if (!$stmt->execute()) {
       echo "Database error: " . $stmt->error;
       exit;
   }
   $user = $stmt->get_result()->fetch_assoc();

   if ($user && password_verify($password, $user["password"])) {
       session_start();
       $_SESSION["email"] = $email;
       $_SESSION["role"] = "regular";
       $_SESSION["user_id"] = $user["user_id"];
       $_SESSION["name"] = $user["first_name"] . " " . $user["last_name"];
       header("Location: ../user/homepage.php");
       exit();
   }

   //checks admin
   $stmt = $conn->prepare(
       "SELECT admin_id, first_name, last_name, password FROM admin WHERE email = ? LIMIT 1"
   );
   if ($stmt === false) {
       echo "Database error: " . $conn->error;
       exit;
   }
   $stmt->bind_param("s", $email);
   if (!$stmt->execute()) {
       echo "Database error: " . $stmt->error;
       exit;
   }
   $admin = $stmt->get_result()->fetch_assoc();

   if ($admin && password_verify($password, $admin["password"])) {
       session_start();
       $_SESSION["email"] = $email;
       $_SESSION["role"] = "admin";
       $_SESSION["admin_id"] = $admin["admin_id"];
       $_SESSION["name"] = $admin["first_name"] . " " . $admin["last_name"];
       header("Location: ../admin/homepage.php");
       exit();
   }

    header("Location: ../index.php?error=invalid");
    exit;
}
?>