<?php
require_once __DIR__ . '/mailer.php';

const REG_OTP_TTL      = 600;   // a code is valid for 10 minutes
const REG_OTP_RESEND   = 60;    // seconds before a new code can be requested
const REG_OTP_ATTEMPTS = 5;     // wrong tries allowed per code
function reg_otp_send(): bool {
    $p = $_SESSION['reg_pending'] ?? null;
    if (!$p) {
        return false;
    }

    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $name = htmlspecialchars($p['first']);

    $html = "<p>Hi {$name}, welcome to LENDS!</p>"
          . "<p>Your email verification code is:</p>"
          . "<p style=\"font-size:28px;font-weight:bold;letter-spacing:6px\">{$code}</p>"
          . "<p>It expires in 10 minutes. If you didn't try to register, you can ignore this email.</p>";
    $text = "Hi {$p['first']}, welcome to LENDS!\n\nYour email verification code is {$code}.\n"
          . "It expires in 10 minutes. If you didn't try to register, you can ignore this email.\n";

    if (!send_mail($p['email'], 'Verify your LENDS email', $html, $text)) {
        return false;
    }

    $_SESSION['reg_pending']['hash']     = password_hash($code, PASSWORD_DEFAULT);
    $_SESSION['reg_pending']['expires']  = time() + REG_OTP_TTL;
    $_SESSION['reg_pending']['sent_at']  = time();
    $_SESSION['reg_pending']['attempts'] = 0;
    return true;
}

function reg_otp_check(string $code): string {
    $p = $_SESSION['reg_pending'] ?? null;
    if (!$p || empty($p['hash'])) {
        return 'expired';
    }
    if ($p['attempts'] >= REG_OTP_ATTEMPTS) {
        return 'locked';
    }
    if (time() > $p['expires']) {
        return 'expired';
    }

    $_SESSION['reg_pending']['attempts']++;

    if (!preg_match('/^\d{6}$/', $code) || !password_verify($code, $p['hash'])) {
        return $_SESSION['reg_pending']['attempts'] >= REG_OTP_ATTEMPTS ? 'locked' : 'wrong';
    }
    return 'ok';
}