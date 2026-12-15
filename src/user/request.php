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
    <title>LENDS - My Requests</title>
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
                <span>student name</span>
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
            <a href="homepage.php">
                <i data-lucide="house"></i>
                <span class="sidebar-label">Home</span>
            </a>
            <a href="catalog.php">
                <i data-lucide="package"></i>
                <span class="sidebar-label">Equipment Catalog</span>
            </a>
            <a href="request.php" class="active">
                <i data-lucide="clipboard-list"></i>
                <span class="sidebar-label">My Requests</span>
            </a>
        </nav>
 
        <main class="user-page">
 
            <h2 class="page-title">My Requests</h2>
            <p class="muted">List of the current and past requests you have.</p>
 
            <div class="table-box">
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th>Equipment</th>
                            <th>Qty</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Remarks</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <?php
                    $conn = lendsDB
                    <tbody>
                        <tr>
                            <td>sample item 1</td>
                            <td>1</td>
                            <td>Dec 15, 2026</td>
                            <td>9:00 - 10:00 AM</td>
                            <td><span class="status pending">Pending</span></td>
                            <td>-</td>
                            <td><a href="#" class="button cancel">Cancel</a></td>
                        </tr>
                        <tr>
                            <td>sample item 4</td>
                            <td>2</td>
                            <td>Dec 16, 2026</td>
                            <td>1:00 - 3:00 PM</td>
                            <td><span class="status approved">Approved</span></td>
                            <td>-</td>
                            <td><a href="#" class="button cancel">Cancel</a></td>
                        </tr>
                        <tr>
                            <td>sample item 2</td>
                            <td>1</td>
                            <td>Dec 10, 2026</td>
                            <td>10:00 - 11:00 AM</td>
                            <td><span class="status rejected">Rejected</span></td>
                            <td>Not available that day</td>
                            <td></td>
                        </tr>
                        <tr>
                            <td>sample item 7</td>
                            <td>1</td>
                            <td>Dec 05, 2026</td>
                            <td>2:00 - 4:00 PM</td>
                            <td><span class="status returned">Returned</span></td>
                            <td>-</td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
 
        </main>
    </div>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
</body>
</html>
 