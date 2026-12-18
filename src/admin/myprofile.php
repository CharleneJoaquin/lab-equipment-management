<?php session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit();
}
require __DIR__ . '/../php/connect.php';

$user = $conn->prepare("SELECT * FROM admin WHERE email = ?");
$user->bind_param("s", $_SESSION['email']);
$user->execute();
$user = $user->get_result()->fetch_assoc() ?? ['first_name' => '', 'last_name' => '', 'email' => ''];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS - User My Profile</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/admin.css">
    <script src="../js/layout.js"></script>
</head>
 
<body class="admin-screen">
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
                <span class="sidebar-label">Requests</span>
            </a>
            <a href="profiles.php">
                <i data-lucide="users"></i>
                <span class="sidebar-label">User Profiles</span>
            </a>
        </nav>
 
        <main class="user-page profile-page">
 
            <div class="page-head">
                <div>
                    <h2>My Profile</h2>
                    <p class="muted">View and manage your profile information.</p>
                </div>
            </div>

            <!-- table -->
            <div class="table-box">
                <table>
                    <thead class="table-head-profile">
                        <tr>
                            <th>ID</th>
                            <th>First name</th>
                            <th>Last name</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody class="table-body-profile">
                        <?php if ($user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['admin_id'])?></td>
                                <td><?= htmlspecialchars($user['first_name'])?></td>
                                <td><?= htmlspecialchars($user['last_name'])?></td>
                                <td><?= htmlspecialchars($user['email'])?></td>
                                <td>
                                    <div class="actions">
                                        <button type="button" class="icon-button" title="Edit" aria-label="Edit" onclick="toggleEditProfileForm(this); document.getElementById('first_name').focus()">
                                            <i data-lucide="pencil"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="10">
                                    <form class="edit-profile-form" action="../php/myprofile.php" method="post">
                                        <div>
                                            <label for="first_name">First Name</label>
                                            <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>" required>
                                        </div>
                                        <div>
                                            <label for="last_name">Last Name</label>
                                            <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>" required>
                                        </div>
                                        <button type="submit">Save Changes</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
 
        </main>
    </div>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
</body>
</html>
 