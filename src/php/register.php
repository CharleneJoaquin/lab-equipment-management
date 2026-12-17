<?php
include 'connect.php';

if(isset($_POST['signUp'])){
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = strtolower(trim($_POST['email']));
    $password = $_POST['password'];

    // Check if any of the required fields are empty
    if ($first_name === '' || $last_name === '' || $email === '' || $password === '') {
        header("Location: ../register.php?error=invalid");
        exit();
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Check if the user is an admin
    $findAdmin = $conn->prepare(
        "SELECT admin_id FROM admin
         WHERE LOWER(first_name) = LOWER(?)
           AND LOWER(last_name) = LOWER(?)
           AND LOWER(email) = LOWER(?)
         LIMIT 1"
    );
    if ($findAdmin === false) {
        echo "Database error: " . $conn->error;
        exit();
    }

    $findAdmin->bind_param("sss", $first_name, $last_name, $email);
    if (!$findAdmin->execute()) {
        echo "Database error: " . $findAdmin->error;
        exit();
    }
    $admin = $findAdmin->get_result()->fetch_assoc();

    if ($admin) {
        $checkEmailUser = $conn->prepare("SELECT email FROM regular_user WHERE email = ? LIMIT 1");
        if ($checkEmailUser === false) {
            echo "Database error: " . $conn->error;
            exit();
        }

        $checkEmailUser->bind_param("s", $email);
        if (!$checkEmailUser->execute()) {
            echo "Database error: " . $checkEmailUser->error;
            exit();
        }
        if ($checkEmailUser->get_result()->num_rows > 0) {
            header("Location: ../register.php?error=already_exists");
            exit();
        }

        $updateAdmin = $conn->prepare("UPDATE admin SET password = ? WHERE admin_id = ?");
        if ($updateAdmin === false) {
            echo "Database error: " . $conn->error;
            exit();
        }

        $updateAdmin->bind_param("si", $passwordHash, $admin['admin_id']);
        if ($updateAdmin->execute()) {
            header("Location: ../index.php?success=registered");
            exit();
        }

        echo "Error:" . $updateAdmin->error;
        exit();
    }

    // Check if the email already exists in either the regular_user or admin tables
    $checkEmailUser = $conn->prepare("SELECT email FROM regular_user WHERE email = ? LIMIT 1");
    $checkEmailAdmin = $conn->prepare("SELECT email FROM admin WHERE email = ? LIMIT 1");
    if ($checkEmailUser === false || $checkEmailAdmin === false) {
        echo "Database error: " . $conn->error;
        exit();
    }

    $checkEmailUser->bind_param("s", $email);
    $checkEmailAdmin->bind_param("s", $email);
    
    // Check user email existence
    if (!$checkEmailUser->execute()) {
    exit("User email check failed: " . $checkEmailUser->error);
    }
    $userExists = $checkEmailUser->get_result()->num_rows > 0;

    if (!$checkEmailAdmin->execute()) {
        exit("Admin email check failed: " . $checkEmailAdmin->error);
    }
    $adminExists = $checkEmailAdmin->get_result()->num_rows > 0;

    if ($userExists || $adminExists) {
        header("Location: ../register.php?error=already_exists");
        exit();
    }

    $insertQuery = $conn->prepare(
        "INSERT INTO regular_user (first_name, last_name, email, password) VALUES (?, ?, ?, ?)"
    );
    if ($insertQuery === false) {
        echo "Database error: " . $conn->error;
        exit();
    }

    $insertQuery->bind_param("ssss", $first_name, $last_name, $email, $passwordHash);
    if ($insertQuery->execute()) {
        header("Location: ../index.php?success=registered");
        exit();
    }

    echo "Error:" . $insertQuery->error;

}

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