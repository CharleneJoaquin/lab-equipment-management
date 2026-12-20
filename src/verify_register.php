<?php
session_start();
require __DIR__ . '/php/connect.php';
require __DIR__ . '/php/register_otp.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (isset($_GET['cancel'])) {
    unset($_SESSION['reg_pending']);
    header("Location: register.php");
    exit();
}

$pending = $_SESSION['reg_pending'] ?? null;
if (!$pending) {
    header("Location: register.php");
    exit();
}

function mask_email(string $email): string {
    [$user, $domain] = explode('@', $email, 2) + [1 => ''];
    return substr($user, 0, 1) . str_repeat('*', max(strlen($user) - 1, 2)) . '@' . $domain;
}

$error = '';
$info  = '';
$ended = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['resend'])) {
        $wait = REG_OTP_RESEND - (time() - ($pending['sent_at'] ?? 0));
        if ($wait > 0) {
            $error = "Please wait {$wait} seconds before asking for a new code.";
        } elseif (reg_otp_send()) {
            $info = "A new code has been sent.";
        } else {
            $error = "We couldn't send the email. Please try again.";
        }
    } else {
        $result = reg_otp_check(trim($_POST['code'] ?? ''));

        if ($result === 'ok') {
            // create acc if the code is right
            try {
                //check if email belongs to unregistered admin acc
                $stmt = $conn->prepare("SELECT admin_id FROM admin WHERE email = ? AND password IS NULL");
                $stmt->bind_param("s", $pending['email']);
                $stmt->execute();
                $admin = $stmt->get_result();

                if ($admin->num_rows > 0) {
                    //ADMIN ACC, only sets the password
                    $stmt = $conn->prepare("UPDATE admin SET password = ? WHERE email = ?");
                    $stmt->bind_param("ss", $pending['password_hash'], $pending['email']);
                    $stmt->execute();
                } else {
                    //NOT AN ADMIN, creates regular user acc
                    $stmt = $conn->prepare("INSERT INTO regular_user (first_name, last_name, email, password) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("ssss", $pending['first'], $pending['last'], $pending['email'], $pending['password_hash']);
                    $stmt->execute();
                }

                unset($_SESSION['reg_pending']);
                header("Location: index.php?registered=1");
                exit();
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() === 1062) {              // the email got registered meanwhile
                    unset($_SESSION['reg_pending']);
                    $ended = "That email is already registered.";
                } else {
                    error_log('Registration failed: ' . $e->getMessage());
                    $error = "Something went wrong creating your account. Please try again.";
                }
            }
        } elseif ($result === 'locked') {
            unset($_SESSION['reg_pending']);
            $ended = "Too many incorrect attempts. Please register again.";
        } elseif ($result === 'expired') {
            $error = "That code has expired or was never sent. Press 'Send a new code'.";
        } else {
            $left  = REG_OTP_ATTEMPTS - $_SESSION['reg_pending']['attempts'];
            $error = "Incorrect code. {$left} attempt(s) left.";
        }
    }
    $pending = $_SESSION['reg_pending'] ?? null;
} elseif (empty($pending['hash'])) {
    $error = "We couldn't send your code yet. Press 'Send a new code'.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS - Verify your email</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/log-in-register.css">
</head>
<body class="log-in-register-page">
    <div class="otp-card">
        <h2>Verify your email</h2>

        <?php if ($ended): ?>
            <p class="form-error" role="alert"><?= htmlspecialchars($ended) ?></p>
            <a href="register.php" class="button">Back to register</a>
        <?php else: ?>
            <p>We sent a 6-digit code to <strong><?= htmlspecialchars(mask_email($pending['email'])) ?></strong>.</p>

            <?php if ($error): ?><p class="form-error" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <?php if ($info): ?><p class="form-success" role="status"><?= htmlspecialchars($info) ?></p><?php endif; ?>

            <form method="post">
                <input type="text" name="code" inputmode="numeric" pattern="\d{6}" maxlength="6"
                       autocomplete="one-time-code" placeholder="------" required autofocus>
                <button type="submit" class="button">Verify and create account</button>
            </form>

            <div class="links">
                <form method="post"><button type="submit" name="resend" value="1">Send a new code</button></form>
                <a href="verify_register.php?cancel=1">Wrong email? Start over</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>