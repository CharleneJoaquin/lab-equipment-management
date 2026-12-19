<?php session_start();
if (($_SESSION['role'] ?? '') !== 'regular') {
    header("Location: ../index.php");
    exit();
}
require __DIR__ . '/../php/connect.php';

$user = $conn->prepare("SELECT * FROM regular_user WHERE email = ?");
$user->bind_param("s", $_SESSION['email']);
$user->execute();
$user = $user->get_result()->fetch_assoc() ?? ['first_name' => '', 'last_name' => '', 'email' => '', 'account_status' => ''];
$pw_messages = [
    'length'   => "New password must be 8 to 72 characters.",
    'mismatch' => "The new passwords don't match.",
    'same'     => "The new password must be different from the current one.",
    'current'  => "The current password is incorrect.",
    'failed'   => "Something went wrong. Please try again.",
];
$pw_error   = $pw_messages[$_GET['pwerror'] ?? ''] ?? '';
$pw_success = ($_GET['pw'] ?? '') === 'changed';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS - User My Profile</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/user.css?v=2">
    <script src="../js/layout.js"></script>
</head>
 
<body>
    <!-- top bar -->
    <header class="topbar">
        <div class="topbar-left">
            <button type="button" class="menu-button" id="sidebar-toggle">
                <i data-lucide="menu"></i>
            </button>
            <span class="brand">LENDS</span>
        </div>

        <!-- user dropdown -->
        <div class="user-menu">
            <button type="button" class="user-menu-button" id="user-menu-button">
                <i data-lucide="circle-user-round" class="user-menu-avatar"></i>
                <span><?= htmlspecialchars($_SESSION['name'] ?? '') ?></span>
                <i data-lucide="chevron-down" class="user-menu-caret"></i>
            </button>
            <div class="user-menu-list" id="user-menu-list" hidden>
                <a href="myprofile.php"><i data-lucide="user"></i>My Profile</a>
                <a href="../php/logout.php"><i data-lucide="log-out"></i>Log out</a>
            </div>
        </div>
    </header>

    <div class="layout">
        <!-- sidebar -->
        <nav class="sidebar">
            <a href="homepage.php">
                <i data-lucide="house"></i>
                <span class="sidebar-label">Home</span>
            </a>
            <a href="catalog.php">
                <i data-lucide="package"></i>
                <span class="sidebar-label">Equipment Catalog</span>
            </a>
            <a href="request.php">
                <i data-lucide="clipboard-list"></i>
                <span class="sidebar-label">My Requests</span>
            </a>
        </nav>
 
        <main class="user-page">

            <h2 class="profile-title">My Profile</h2>
            <?php if ($pw_success): ?><p style="text-align:center">Password changed.</p><?php endif; ?>

            <form class="profile-card" id="profile-card" action="../php/myprofile.php" method="post">
                <a href="#" class="icon-button profile-edit" id="profile-edit-btn" title="Edit" aria-label="Edit"><i data-lucide="pencil"></i></a>

                <div class="profile-row">
                    <i data-lucide="user"></i>
                    <span class="view"><?= htmlspecialchars($user['first_name']) ?></span>
                    <input class="edit" type="text" name="first_name" maxlength="100" required
                        value="<?= htmlspecialchars($user['first_name']) ?>">
                </div>
                <div class="profile-row">
                    <i data-lucide="user"></i>
                    <span class="view"><?= htmlspecialchars($user['last_name']) ?></span>
                    <input class="edit" type="text" name="last_name" maxlength="100" required
                        value="<?= htmlspecialchars($user['last_name']) ?>">
                </div>
                <div class="profile-row">
                    <i data-lucide="mail"></i>
                    <span><?= htmlspecialchars($user['email']) ?></span>
                </div>
                <div class="profile-row">
                    <i data-lucide="key-round"></i>
                    <span>************</span>
                    <a href="#" class="change-link" id="open-password">Change Password</a>
                </div>

                <div class="profile-status">
                    <span>Account status:</span>
                    <span class="status <?= ($user['account_status'] ?? '') === 'Active' ? 'user-active' : 'suspended' ?>">
                        <?= htmlspecialchars($user['account_status'] ?? '') ?>
                    </span>
                </div>

                <div class="profile-actions">
                    <button type="submit" class="button">Save</button>
                    <button type="button" class="button outline" id="profile-cancel">Cancel</button>
                </div>
            </form>

            <dialog id="password-dialog">
                <h3>Change Password</h3>

                <?php if ($pw_error): ?>
                    <p role="alert"><?= htmlspecialchars($pw_error) ?></p>
                <?php endif; ?>

                <form method="post" action="../php/change_password.php">
                    <label>Current password
                        <input type="password" name="current_password" autocomplete="current-password" required>
                    </label>
                    <label>New password
                        <input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" required>
                    </label>
                    <label>Confirm new password
                        <input type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required>
                    </label>
                    <div class="form-actions">
                        <button type="submit" class="button">Change password</button>
                        <button type="submit" formmethod="dialog" formnovalidate class="button outline">Cancel</button>
                    </div>
                </form>
            </dialog>

        </main>
    </div>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
    <script>
        const card     = document.getElementById('profile-card');
        const pwDialog = document.getElementById('password-dialog');

        // hide icon when editing 
        document.getElementById('profile-edit-btn').addEventListener('click', e => {
            e.preventDefault();
            card.classList.add('editing');
            card.querySelector('input[name="first_name"]').focus();
        });
        //icon goes back after edit
        document.getElementById('profile-cancel').addEventListener('click', () => {
            card.reset();
            card.classList.remove('editing');
        });
        // change password popup
        document.getElementById('open-password').addEventListener('click', e => {
            e.preventDefault();
            pwDialog.showModal();
        });
        pwDialog.addEventListener('click', e => { if (e.target === pwDialog) pwDialog.close(); });
        if (new URLSearchParams(location.search).has('pwerror')) pwDialog.showModal();
    </script>
</body>
</html>
 