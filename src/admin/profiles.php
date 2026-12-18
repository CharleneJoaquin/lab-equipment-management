<?php session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit();
}
require __DIR__ . '/../php/connect.php';

if (isset($_POST['user_id'], $_POST['account_status'])) {
    $stmt = $conn->prepare("UPDATE regular_user SET account_status = ? WHERE user_id = ?");
    $stmt->bind_param('si', $_POST['account_status'], $_POST['user_id']);
    $stmt->execute();
    header('Location: profiles.php');
    exit();
}

$users = $conn->query("SELECT * FROM user_request_counts ORDER BY user_id")->fetch_all(MYSQLI_ASSOC);
$statuses = ['Active', 'Suspended'];
//read filters
$user_id    = trim($_GET['user_id'] ?? '');
$first_name = trim($_GET['first_name'] ?? '');
$last_name  = trim($_GET['last_name'] ?? '');
$email      = trim($_GET['email'] ?? '');
$status     = $_GET['status'] ?? 'All';

if ($status !== 'All' && !in_array($status, $statuses, true)) {
    $status = 'All';
}
$user_id_value = filter_var($user_id, FILTER_VALIDATE_INT);   // false if empty or not a number

// build query
$sql    = "SELECT * FROM user_request_counts WHERE 1 = 1";
$types  = "";
$params = [];

if ($user_id !== '' && $user_id_value !== false) {
    $sql .= " AND user_id = ?";
    $types   .= "i";
    $params[] = $user_id_value;
}
if ($first_name !== '') {
    $sql .= " AND first_name LIKE ?";
    $types   .= "s";
    $params[] = "%$first_name%";
}
if ($last_name !== '') {
    $sql .= " AND last_name LIKE ?";
    $types   .= "s";
    $params[] = "%$last_name%";
}
if ($email !== '') {
    $sql .= " AND email LIKE ?";
    $types   .= "s";
    $params[] = "%$email%";
}
if ($status !== 'All') {
    $sql .= " AND account_status = ?";
    $types   .= "s";
    $params[] = $status;
}
$sql .= " ORDER BY user_id";

$stmt = $conn->prepare($sql);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$has_filters = ($user_id !== '' || $first_name !== '' || $last_name !== '' || $email !== '' || $status !== 'All');
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS - User Profiles</title>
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
            <a href="profiles.php" class="active">
                <i data-lucide="users"></i>
                <span class="sidebar-label">User Profiles</span>
            </a>
        </nav>
 
        <main class="user-page">
 
            <div class="page-head">
                <div>
                    <h2>User Profiles</h2>
                    <p class="muted">View and manage registered users.</p>
                </div>
            </div>
 
            <form class="filters" method="get">
                <div>
                    <label for="user-id">ID</label>
                    <input type="number" min="1" id="user-id" name="user_id"
                        value="<?= htmlspecialchars($user_id) ?>">
                </div>
                <div>
                    <label for="first-name">First name</label>
                    <input type="text" id="first-name" name="first_name"
                        value="<?= htmlspecialchars($first_name) ?>">
                </div>
                <div>
                    <label for="last-name">Last name</label>
                    <input type="text" id="last-name" name="last_name"
                        value="<?= htmlspecialchars($last_name) ?>">
                </div>
                <div>
                    <label for="email">Email</label>
                    <input type="text" id="email" name="email"
                        value="<?= htmlspecialchars($email) ?>">
                </div>
                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="All" <?= $status === 'All' ? 'selected' : '' ?>>All</option>
                        <?php foreach ($statuses as $s): ?>
                            <option value="<?= htmlspecialchars($s) ?>" <?= $s === $status ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-buttons">
                    <button type="submit" class="button">Search</button>
                    <a href="profiles.php" class="button outline">Clear search</a>
                </div>
            </form>
 
            <!-- table -->
            <div class="table-box">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>First name</th>
                            <th>Last name</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Active</th>
                            <th>Pending</th>
                            <th>Completed</th>
                            <th>Overdue</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['user_id'])?></td>
                                <td><?= htmlspecialchars($user['first_name'])?></td>
                                <td><?= htmlspecialchars($user['last_name'])?></td>
                                <td><?= htmlspecialchars($user['email'])?></td>
                                <td><span class="status <?=$user['account_status'] === 'Active' ? 'user-active' : 'suspended' ?>"><?= htmlspecialchars($user['account_status'])?></span></td>
                                <td><?= htmlspecialchars($user['active'])?></td>
                                <td><?= htmlspecialchars($user['pending'])?></td>
                                <td><?= htmlspecialchars($user['completed'])?></td>
                                <td><?= htmlspecialchars($user['overdue'])?></td>
                                
                                <td>
                                    <div class="actions">
                                        <a href="#" class="icon-button" title="Edit" aria-label="Edit" onclick="this.nextElementSibling.showModal(); return false;"><i data-lucide="pencil"></i></a>

                                        <dialog class="status-dialog" closedby="any" onclose="this.querySelector('form').reset()">
                                            <form method="POST">
                                                <h3>Edit account status</h3>
                                                <strong><p><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></p></strong>
                                                <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                                <div class="status-dialog-options">
                                                    <label>
                                                        <input type="radio" name="account_status" value="Active" <?= $user['account_status'] === 'Active' ? 'checked' : '' ?>>
                                                        Active
                                                    </label>
                                                    <label>
                                                        <input type="radio" name="account_status" value="Suspended" <?= $user['account_status'] === 'Suspended' ? 'checked' : '' ?>>
                                                        Suspended
                                                    </label>
                                                </div>

                                                <div class="status-dialog-buttons">
                                                    <button formmethod="dialog" class="button outline">Cancel</button>
                                                    <button type="submit" class="button">Save</button>
                                                </div>
                                            </form>
                                        </dialog>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="10">No users found.</td>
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
 