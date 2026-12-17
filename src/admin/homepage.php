<?php session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit();
}
require __DIR__ . '/../php/connect.php';

$requests = $conn->query("SELECT * FROM request_details ORDER BY request_id DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS - Admin</title>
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
                <span class="sidebar-label">Requests</span>
            </a>
            <a href="profiles.php">
                <i data-lucide="users"></i>
                <span class="sidebar-label">User Profiles</span>
            </a>
        </nav>

        <main class="user-page">
 

            <div class="page-head">
                <div>
                    <h2>Overview</h2>
                    <p class="muted">you have 2 pending approvals</p>
                </div>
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
                    <span>Overdue</span>
                </div>
                <div class="stat">
                    <strong>0</strong>
                    <span>Under Maintenance</span>
                </div>
            </section>
 
            <!-- recent requests -->
            <section>
                <div class="section-head">
                  <h3>Recent Requests</h3>
                  <a href="#">see all</a>
                </div>
              
                <div class="table-box">
                <table>
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Requester</th>
                      <th>Equipment</th>
                      <th>Qty</th>
                      <th>Date</th>
                      <th>Time</th>
                      <th>Purpose</th>
                      <th>Status</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>###</td>
                      <td>Juan Dela Cruz</td>
                      <td>sample</td>
                      <td>5</td>
                      <td>Dec 7</td>
                      <td>9:00–10:30</td>
                      <td>yoyo</td>
                      <td><span class="status pending">Pending</span></td>
                      <td>
                        <a href="#" class="button-approve">Approve</a>
                        <a href="#" class="button-reject">Reject</a>
                      </td>
                    </tr>
                    <tr>
                    <td>###</td>
                    <td>Juan Dela Cruz</td>
                    <td>sample</td>
                    <td>5</td>
                    <td>Dec 7</td>
                    <td>9:00–10:30</td>
                    <td>yoyo</td>
                      <td><span class="status approved">Approved</span></td>
                      <td>
                        <a href="#" class="button-checkout">Check Out</a>
                        <a href="#" class="button-cancel">Cancel</a>
                      </td>
                    </tr>
                    <tr>
                    <td>###</td>
                    <td>Juan Dela Cruz</td>
                    <td>sample</td>
                    <td>5</td>
                    <td>Dec 7</td>
                    <td>9:00–10:30</td>
                    <td>yoyo</td>
                      <td><span class="status rejected">Rejected</span></td>
                      <td>—</td>
                    </tr>
                  </tbody>
                </table>
                </div>
              </section>
 
        </main>
    </div>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
</body>
</html>
 