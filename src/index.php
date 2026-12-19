<?php session_start();
if (isset($_SESSION["email"]) && isset($_SESSION["role"])) {
    if ($_SESSION["role"] === "admin") {
        header("Location: admin/homepage.php");
        exit();
    } else if ($_SESSION["role"] === "regular") {
        header("Location: user/homepage.php");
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
        <h1 class="form-title">Log In</h1>
         <!-- success message -->
        <p id="registered-message" class="form-success" role="status" hidden>Account created successfully. Please log in.</p>
        <form method="post" action="php/register.php">
            <div class="input-field">
                <i data-lucide="mail"></i>
                <input type="email" name="email" id="email" placeholder="Email" pattern=".+@up.edu.ph$" title="Please enter a valid UP email address" required>
                <label class="field-label" for="email">Email</label>
            </div>

            <div class="input-field">
                <i data-lucide="lock"></i>
                <input type="password" name="password" id="password" placeholder="Password" required>
                <label class="field-label" for="password">Password</label>
                <p id="login-error" class="field-error" role="alert" hidden>Invalid email or password.</p>
                <p id="email-invalid-error" class="field-error" role="alert" hidden>Please enter a valid UP email address.</p>
            </div>

            <div class="input-button">
                <button type="submit" class="button" id="submit-button" name="signIn">Log In</button>
            </div>
        </form>

        <p class="form-footer"><a href="register.php">Don't have an account? Register here</a></p>
    </main>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
    <script>lucide.createIcons();</script>
    <!-- for error handling invalid input -->
    <script>
        if (new URLSearchParams(window.location.search).get("error") === "invalid") {
            document.getElementById("login-error").hidden = false;
            document.getElementById("email-invalid-error").hidden = false;
            document.getElementById("email").classList.add("input-error");
            document.getElementById("password").classList.add("input-error");
        }
        if (new URLSearchParams(window.location.search).get("success") === "registered") {
            document.getElementById("registered-message").hidden = false;
        }
    </script>
</body>
<!--END OF BODY-->

</html>