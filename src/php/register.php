<?php
include 'connect.php';

if(isset($_POST['signUp'])){
    $first_name=$_POST['first_name'];
    $last_name=$_POST['last_name'];
    $email=$_POST['email'];
    $password=$_POST['password'];
    $password = password_hash($password, PASSWORD_DEFAULT);

    // Check if the email already exists in the regular_user table
    $checkEmailUser= $conn->prepare("SELECT * From regular_user where email=?");
    if ($checkEmailUser === false) {
        echo "Database error: " . $conn->error;
        exit;
    }
    $checkEmailUser->bind_param("s", $email);
    if (!$checkEmailUser->execute()) {
        echo "Database error: " . $checkEmailUser->error;
        exit;
    }
    $result1 = $checkEmailUser->get_result();
    
    if($result1->num_rows==0){
        // Create a new user if the email does not exist in the regular_user table
        $insertQuery= $conn->prepare("INSERT INTO regular_user (first_name, last_name, email, password) VALUES (?, ?, ?, ?)");
        if ($insertQuery === false) {
            echo "Database error: " . $conn->error;
            exit;
        }
        $insertQuery->bind_param("ssss", $first_name, $last_name, $email, $password);
        if($insertQuery->execute()==TRUE){
            header("location: ../index.html");
            exit();
        }
        else{
            echo "Error:" . $insertQuery->error;
        }
    }
    else{
        header("Location: ../register.html?error=already_exists");
        exit;
    }

}

if(isset($_POST['signIn'])){
   $email=$_POST['email'];
   $password=$_POST['password'];
   
   $stmt = $conn->prepare(
    "SELECT password FROM regular_user WHERE email = ? LIMIT 1"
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
       header("Location: ../user/homepage.html");
       exit();
   }

   $stmt = $conn->prepare(
       "SELECT password FROM admin WHERE email = ? LIMIT 1"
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
       header("Location: ../admin/admin-homepage.html");
       exit();
   }

header("Location: ../index.html?error=invalid");
exit;
}
?>