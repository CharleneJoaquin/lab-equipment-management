<?php session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit();
}
require __DIR__ . '/../php/connect.php';

$requests = $conn->query("SELECT * FROM request_details ORDER BY request_id DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$stats = $conn->query("SELECT * FROM dashboard_stats")->fetch_assoc();
$report = $conn->query("SELECT * FROM equipment_report ORDER BY requests DESC, item_name")->fetch_all(MYSQLI_ASSOC);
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
                    <p class="muted">You have <?= $stats['pending'] ?> pending approval<?= $stats['pending'] == 1 ? '' : 's' ?>.</p>
                </div>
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
                    <i data-lucide="circle-alert"></i>
                    <strong><?= $stats['overdue'] ?></strong>
                    <span>Overdue</span>
                </div>
                <div class="stat">
                    <i data-lucide="wrench"></i>
                    <strong><?= $stats['under_maintenance'] ?></strong>
                    <span>Under Maintenance</span>
                </div>
            </section>
 
            <!--equipment summary-->
            <section class="report">
                <!--bar graph-->
                <div class="table-box report-graph">
                    <canvas id="report-graph"></canvas>
                </div>

                <!--equipment summary table-->
                <div class="table-box report-table">
                <table>
                    <thead>
                        <tr>
                            <th>Equipment</th>
                            <th>Requests</th>
                            <th>Maintenance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['item_name'])?></td>
                                <td><?= $row['requests'] ?></td>
                                <td><?= $row['maintenance'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </section>

            <!-- recent requests -->
            <section>
                <div class="section-head">
                  <h3>Recent Requests</h3>
                  <a href="request.php">see all</a>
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
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $request): ?>
                            <tr>
                                <td><?= htmlspecialchars($request['request_id'])?></td>
                                <td>
                                    <?= htmlspecialchars($request['full_name'])?>
                                    <?php if ($request['account_status'] === 'Suspended'): ?>
                                        <span class="suspended-tag">Suspended</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($request['item_name'])?></td>
                                <td><?= htmlspecialchars($request['quantity'])?></td>
                                <!--Month ##, ####-->
                                <td><?= date('M d, Y', strtotime($request['date']))?></td>
                                <!--##:##-##:##-->
                                <td>
                                    <?php [$start, $end] = explode('-', $request['timeslot']); ?>
                                    <?= date('G:i', strtotime($start))?>-<?= date('G:i', strtotime($end))?>
                                </td>
                                <td><?= htmlspecialchars($request['purpose'])?></td>
                                <td>
                                    <!--different classes per status (Under Maintenance would be under-maintenance) | used for styling different status tags-->
                                    <span class="status <?= strtolower(str_replace(' ', '-', $request['request_status']))?>">
                                        <?= htmlspecialchars($request['request_status'])?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($requests)): ?>
                            <tr>
                                <td colspan="8">No requests found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </section>
 
        </main>
    </div>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
    <!--for bar graph-->
    <script src="https://unpkg.com/chart.js@4.4.4"></script>
    <script src="../js/bargraph.js"></script>
</body>
</html>
 