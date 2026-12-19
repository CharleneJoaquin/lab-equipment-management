<?php session_start();
if (!isset($_SESSION["email"])) {
    header("Location: ../index.php");
    exit();
}
require __DIR__ . '/../php/connect.php';

$statement = $conn->prepare("SELECT * FROM user_request_counts WHERE email = ?");
$statement->bind_param("s", $_SESSION['email']);
$statement->execute();
$stats = $statement->get_result()->fetch_assoc() ?? ['active' => 0, 'pending' => 0, 'completed' => 0, 'overdue' => 0];

$items = $conn->query("SELECT * FROM item_availability WHERE is_archived = FALSE AND available > 0 ORDER BY item_name LIMIT 4")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS - Home</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/user.css">
    <link rel="stylesheet" href="../css/layout.css">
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
            <a href="homepage.php" class="active">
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

            <div class="page-head">
                <div>
                    <h2>Welcome back!</h2>
                    <p class="muted">You have <?= $stats['pending'] ?> pending request<?= $stats['pending'] == 1 ? '' : 's' ?>.</p>
                </div>
                <a href="catalog.php" class="button">+ New request</a>
            </div>

            <section class="stats">
                <div class="stat">
                    <i data-lucide="clipboard-list"></i>
                    <strong><?= $stats['active'] ?></strong>
                    <span>Active</span>
                </div>
                <div class="stat">
                    <i data-lucide="clock-3"></i>
                    <strong><?= $stats['pending'] ?></strong>
                    <span>Pending</span>
                </div>
                <div class="stat">
                    <i data-lucide="circle-check"></i>
                    <strong><?= $stats['completed'] ?></strong>
                    <span>Completed</span>
                </div>
                <div class="stat">
                    <i data-lucide="circle-alert"></i>
                    <strong><?= $stats['overdue'] ?></strong>
                    <span>Overdue</span>
                </div>
            </section>

            <!-- equipment -->
            <section>
                <div class="section-head">
                    <h3>Browse equipment</h3>
                    <a href="catalog.php">see all</a>
                </div>
 
                <div class="equipment-list">
                    <?php foreach ($items as $item): ?>
                        <div class="item">
                            <h4><?= htmlspecialchars($item['item_name'])?></h4>
                            <p class="muted"><?= htmlspecialchars($item['category'])?>, <?= htmlspecialchars($item['location'])?></p>
                            <p><?= (int)$item['available'] ?> available</p>
                            <!--adds the item to the request list in the catalog-->
                            <a href="catalog.php?add=<?= (int)$item['item_id'] ?>" class="button">Add to Request List</a>
                        </div>
                    <?php endforeach; ?>

                    <?php if (empty($items)): ?>
                        <p class="muted">No equipment available at the moment.</p>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
</body>
</html>