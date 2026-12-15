<?php session_start();
if (!isset($_SESSION["email"])) {
    header("Location: ../index.php");
    exit();
}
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
                <a href="profile.php"><i data-lucide="user"></i>My Profile</a>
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
                    <p class="muted">Here is what's going on with your requests.</p>
                </div>
                <a href="request.php" class="button">+ New request</a>
            </div>

            <section class="stats">
                <div class="stat">
                    <strong>1</strong>
                    <span>Active</span>
                </div>
                <div class="stat">
                    <strong>2</strong>
                    <span>Pending</span>
                </div>
                <div class="stat">
                    <strong>3</strong>
                    <span>Completed</span>
                </div>
                <div class="stat">
                    <strong>0</strong>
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
                    <div class="item">
                        <h4>sample</h4>
                        <p class="muted">category, location</p>
                        <p>1 available</p>
                        <a href="request.php" class="button">Request</a>
                    </div>
                    <div class="item">
                        <h4>sample</h4>
                        <p class="muted">category, location</p>
                        <p>1 available</p>
                        <a href="request.php" class="button">Request</a>
                    </div>
                    <div class="item">
                        <h4>sample</h4>
                        <p class="muted">category, location</p>
                        <p>1 available</p>
                        <a href="request.php" class="button">Request</a>
                    </div>
                    <div class="item">
                        <h4>sample</h4>
                        <p class="muted">category, location</p>
                        <p>1 available</p>
                        <a href="request.php" class="button">Request</a>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
</body>
</html>