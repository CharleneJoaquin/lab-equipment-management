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
                $stmt = $conn->prepare(
                    "INSERT INTO regular_user (first_name, last_name, email, password) VALUES (?, ?, ?, ?)"
                );
                $stmt->bind_param("ssss", $pending['first'], $pending['last'], $pending['email'], $pending['password_hash']);
                $stmt->execute();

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
    <style>
        .otp-card { max-width: 380px; margin: 80px auto; padding: 28px; background: #fff; border: 1px solid #ccc; border-radius: 16px; text-align: center; }
        .otp-card h2 { color: #7b0000; margin-top: 0; }
        .otp-card input[name="code"] { width: 100%; box-sizing: border-box; height: 48px; margin: 14px 0; font-size: 24px; letter-spacing: 8px; text-align: center; border: 1px solid #aaa; border-radius: 8px; }
        .otp-card .button { width: 100%; box-sizing: border-box; }
        .otp-card .links { margin-top: 14px; display: flex; justify-content: space-between; font-size: 13px; }
        .otp-card .links button { background: none; border: 0; padding: 0; color: #1a0dab; cursor: pointer; font: inherit; }
        .otp-card .links a { color: #555; }
        .otp-error { color: #b00020; }
        .otp-info { color: #2e7d32; }
    </style>
</head>
<body>
    <div class="otp-card">
        <h2>Verify your email</h2>

        <?php if ($ended): ?>
            <p class="otp-error"><?= htmlspecialchars($ended) ?></p>
            <a href="register.php" class="button">Back to register</a>
        <?php else: ?>
            <p>We sent a 6-digit code to <strong><?= htmlspecialchars(mask_email($pending['email'])) ?></strong>.</p>

            <?php if ($error): ?><p class="otp-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <?php if ($info): ?><p class="otp-info"><?= htmlspecialchars($info) ?></p><?php endif; ?>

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