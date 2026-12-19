<?php
session_start();
require __DIR__ . '/connect.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$role = $_SESSION['role'] ?? '';
if (!isset($_SESSION['email']) || !in_array($role, ['admin', 'regular'], true)) {
    header("Location: ../index.php");
    exit();
}

$table = $role === 'admin' ? 'admin' : 'regular_user';
$back  = $role === 'admin' ? '../admin/myprofile.php' : '../user/myprofile.php';

function go(string $back, string $query): void {
    header("Location: " . $back . ($query !== '' ? "?" . $query : ""));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go($back, '');
}

$current = $_POST['current_password'] ?? '';
$new     = $_POST['new_password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if (strlen($new) < 8 || strlen($new) > 72) {  
    go($back, 'pwerror=length');
}
if ($new !== $confirm) {
    go($back, 'pwerror=mismatch');
}
if ($new === $current) {
    go($back, 'pwerror=same');
}

try {
    $stmt = $conn->prepare("SELECT password FROM $table WHERE email = ?");
    $stmt->bind_param("s", $_SESSION['email']);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row || empty($row['password']) || !password_verify($current, $row['password'])) {
        go($back, 'pwerror=current');
    }

    $hash = password_hash($new, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE $table SET password = ? WHERE email = ?");
    $stmt->bind_param("ss", $hash, $_SESSION['email']);
    $stmt->execute();

    session_regenerate_id(true);
    go($back, 'pw=changed');
} catch (mysqli_sql_exception $e) {
    error_log('Changing password failed: ' . $e->getMessage());
    go($back, 'pwerror=failed');
}