<?php session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS - View Requests</title>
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
                    <h2>Requests</h2>
                    <p class="muted">Review and manage borrow requests.</p>
                </div>
            </div>

            <!-- filters -->
            <form class="filters">
                <div>
                    <label for="req-id">Request ID</label>
                    <input type="text" id="req-id">
                </div>
                <div>
                    <label for="requester">Requester</label>
                    <input type="text" id="requester">
                </div>
                <div>
                    <label for="equipment">Equipment</label>
                    <input type="text" id="equipment">
                </div>
                <div>
                    <label for="date">Date</label>
                    <input type="date" id="date">
                </div>
                <div>
                    <label for="status">Status</label>
                    <select id="status">
                        <option>All</option>
                        <option>Pending</option>
                        <option>Approved</option>
                        <option>Rejected</option>
                        <option>Returned</option>
                        <option>Overdue</option>
                    </select>
                </div>
                <div class="filter-buttons">
                    <a href="#" class="button">Search</a>
                    <a href="#" class="button outline">Clear search</a>
                </div>
            </form>

            <!-- table -->
            <div class="table-box">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Request ID</th>
                            <th>Requester</th>
                            <th>Equipment</th>
                            <th>Qty</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>R-001</td>
                            <td>Juan Dela Cruz</td>
                            <td>sample item 1</td>
                            <td>1</td>
                            <td>Dec 15, 2026</td>
                            <td>9:00 - 10:00 AM</td>
                            <td><span class="status pending">Pending</span></td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button-approve small">Approve</a>
                                    <a href="#" class="button-reject small">Reject</a>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>R-002</td>
                            <td>Juan Dela Cruz</td>
                            <td>sample item 4</td>
                            <td>2</td>
                            <td>Dec 16, 2026</td>
                            <td>1:00 - 3:00 PM</td>
                            <td><span class="status pending">Pending</span></td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button-approve small">Approve</a>
                                    <a href="#" class="button-reject small">Reject</a>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>R-003</td>
                            <td>Juan Dela Cruz</td>
                            <td>sample item 2</td>
                            <td>1</td>
                            <td>Dec 13, 2026</td>
                            <td>10:00 - 11:00 AM</td>
                            <td><span class="status approved">Approved</span></td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button outline small">Mark returned</a>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>R-004</td>
                            <td>Juan Dela Cruz</td>
                            <td>sample item 3</td>
                            <td>1</td>
                            <td>Dec 10, 2026</td>
                            <td>2:00 - 4:00 PM</td>
                            <td><span class="status overdue">Overdue</span></td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button outline small">Mark returned</a>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>R-005</td>
                            <td>Juan Dela Cruz</td>
                            <td>sample item 5</td>
                            <td>1</td>
                            <td>Dec 09, 2026</td>
                            <td>8:00 - 9:00 AM</td>
                            <td><span class="status rejected">Rejected</span></td>
                            <td>
                                
                            </td>
                        </tr>
                        <tr>
                            <td>R-006</td>
                            <td>Juan Dela Cruz</td>
                            <td>sample item 7</td>
                            <td>3</td>
                            <td>Dec 05, 2026</td>
                            <td>3:00 - 5:00 PM</td>
                            <td><span class="status returned">Returned</span></td>
                            <td>
                                
                            </td>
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