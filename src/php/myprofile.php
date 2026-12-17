<?php
session_start();
include 'connect.php';

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!isset($_SESSION['email'], $_SESSION['role'])) {
            header("Location: ../index.php");
            exit();
        }

        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');

        if ($first_name === '' || $last_name === '') {
            $profilePage = $_SESSION['role'] === 'admin'
                ? '../admin/myprofile.php'
                : '../user/myprofile.php';
            header("Location: {$profilePage}?error=invalid");
            exit();

        } else {
            if ($_SESSION['role'] === 'admin') {
                $updateProfile = $conn->prepare("UPDATE admin SET first_name = ?, last_name = ? WHERE email = ?");
                $profilePage = '../admin/myprofile.php';
            } elseif ($_SESSION['role'] === 'regular') {
                $updateProfile = $conn->prepare("UPDATE regular_user SET first_name = ?, last_name = ? WHERE email = ?");
                $profilePage = '../user/myprofile.php';
            } else {
                header("Location: ../index.php");
                exit();
            }

            $updateProfile->bind_param("sss", $first_name, $last_name, $_SESSION['email']);
            if (!$updateProfile->execute()) {
                echo "Database error: " . $updateProfile->error;
                exit();
            }

            $_SESSION['name'] = $first_name . ' ' . $last_name;
            header("Location: {$profilePage}?success=1");
            exit();
        }   
    }

?>