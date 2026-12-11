<?php 

include 'connect.php';

if(isset($_POST['signUp'])){
    $first_name=$_POST['first_name'];
    $last_name=$_POST['last_name'];
    $email=$_POST['email'];
    $password=$_POST['password'];
    $password = password_hash($password, PASSWORD_DEFAULT);

     $checkEmail="SELECT * From users where email='$email'";
     $result=$conn->query($checkEmail);
     if($result->num_rows>0){
        echo "Email Address Already Exists !";
     }
     else{
        $insertQuery= $conn->prepare("INSERT INTO users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)");
        $insertQuery->bind_param("sss", $first_name, $last_name, $email, $password);
            if($insertQuery->execute()==TRUE){
                header("location: index.html");
            }
            else{
                echo "Error:".$conn->error;
            }
     }
   

}

if(isset($_POST['signIn'])){
   $email=$_POST['email'];
   $password=$_POST['password'];
   $password = password_hash($password, PASSWORD_DEFAULT);
   
   $sql=$conn->prepare("SELECT password FROM users WHERE email=?");
   $sql->bind_param("s",$email);
   $success= $sql->execute();
   $result=null;
   if($success){
       $result = $sql->get_result();
   }
   if($result->num_rows>0){
    session_start();
    $row=$result->fetch_assoc();
    $_SESSION['email']=$row['email'];
    header("Location: homepage.html");
    exit();
   }
   else{
    echo "Not Found, Incorrect Email or Password";
   }

}
?>