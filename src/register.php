<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
if (isset($_SESSION["email"]) && isset($_SESSION["role"])) {
    if ($_SESSION["role"] === "admin") {
        header("Location: admin/homepage.php");
        exit();
    } else if ($_SESSION["role"] === "regular") {
        header("Location: user/homepage.php");
        exit();
    }
}
require __DIR__ . '/php/connect.php';
require __DIR__ . '/php/register_otp.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$errors = [];
$first = $last = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first    = trim($_POST['first_name'] ?? '');
    $last     = trim($_POST['last_name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($first === '' || $last === '' || strlen($first) > 100 || strlen($last) > 100) {
        $errors[] = "Please enter your first and last name.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 || !str_ends_with($email, '@up.edu.ph')) {
        $errors[] = "Please enter a valid UP email address.";
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = "Password must be 8 to 72 characters.";
    } elseif ($password !== $confirm) {
        $errors[] = "The passwords don't match.";
    }
    // stops someone from using the form to send lots of emails
    if (time() - ($_SESSION['reg_last_start'] ?? 0) < 30) {
        //send user to otp input page incase submit button is accidentally double clicked
        if (($_SESSION['reg_pending']['email'] ?? '') === $email) {
            header("Location: verify_register.php");
            exit();
        }
        $errors[] = "Please wait a few seconds before trying again.";
    }

    // the email must not be used by a user or an admin (admins with no password yet can still register)
    if (!$errors) {
        $stmt = $conn->prepare("SELECT 1 FROM regular_user WHERE email = ? UNION SELECT 1 FROM admin WHERE email = ? AND password IS NOT NULL");
        $stmt->bind_param("ss", $email, $email);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $errors[] = "That email is already registered.";
        }
    }

    if (!$errors) {
        $_SESSION['reg_last_start'] = time();
        $_SESSION['reg_pending'] = [
            'first'         => $first,
            'last'          => $last,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),   // never the plain password
        ];
        reg_otp_send();     // if sending fails, the verify page offers "Send a new code"
        header("Location: verify_register.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/log-in-register.css">
</head>

<!--START OF BODY-->
<body class="log-in-register-page">
    <main class="log-in-register-card">
        <h1 class="form-title">Register</h1>

        <?php foreach ($errors as $err): ?>
            <p class="form-error" role="alert"><?= htmlspecialchars($err) ?></p>
        <?php endforeach; ?>

        <form method="post">
            <div class="input-field">
                <i data-lucide="user"></i>
                <input type="text" name="first_name" id="first_name" placeholder="First Name" maxlength="100"
                       value="<?= htmlspecialchars($first) ?>" required>
                <label class="field-label" for="first_name">First Name</label>
            </div>

            <div class="input-field">
                <i data-lucide="user"></i>
                <input type="text" name="last_name" id="last_name" placeholder="Last Name" maxlength="100"
                       value="<?= htmlspecialchars($last) ?>" required>
                <label class="field-label" for="last_name">Last Name</label>
            </div>

            <div class="input-field">
                <i data-lucide="mail"></i>
                <input type="email" name="email" id="email" placeholder="Email" maxlength="100"
                       pattern="[^@\s]+@up\.edu\.ph" title="Please enter a valid UP email address"
                       value="<?= htmlspecialchars($email) ?>" required>
                <label class="field-label" for="email">Email</label>
            </div>

            <div class="input-field">
                <i data-lucide="lock"></i>
                <input type="password" name="password" id="password" placeholder="Password"
                       minlength="8" maxlength="72" required>
                <label class="field-label" for="password">Password</label>
            </div>

            <div class="input-field">
                <i data-lucide="lock"></i>
                <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm Password"
                       minlength="8" maxlength="72" required>
                <label class="field-label" for="confirm_password">Confirm Password</label>
            </div>

            <div class="input-button">
                <button type="submit" class="button" id="submit-button">Create Account</button>
            </div>
        </form>

        <p class="form-footer"><a href="index.php">Already have an account? Log in here</a></p>
    </main>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
    <script>lucide.createIcons();</script>
</body>
<!--END OF BODY-->

</html>