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
 
            <!-- filters -->
            <form class="filters">
                <div>
                    <label for="user-id">ID</label>
                    <input type="text" id="user-id">
                </div>
                <div>
                    <label for="first-name">First name</label>
                    <input type="text" id="first-name">
                </div>
                <div>
                    <label for="last-name">Last name</label>
                    <input type="text" id="last-name">
                </div>
                <div>
                    <label for="email">Email</label>
                    <input type="text" id="email">
                </div>
                <div>
                    <label for="status">Status</label>
                    <select id="status">
                        <option>All</option>
                        <option>Active</option>
                        <option>Suspended</option>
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
                            <th>ID</th>
                            <th>First name</th>
                            <th>Last name</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Active</th>
                            <th>Pending</th>
                            <th>Completed</th>
                            <th>Overdue</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>U-001</td>
                            <td>Juan</td>
                            <td>Dela Cruz</td>
                            <td>jdcruz@up.edu.ph</td>
                            <td><span class="status user-active">Active</span></td>
                            <td>1</td>
                            <td>0</td>
                            <td>4</td>
                            <td>0</td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button outline small">Edit</a>
                                    <a href="#" class="button outline small">Suspend</a>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>U-002</td>
                            <td>Maria</td>
                            <td>Dela Cruz</td>
                            <td>mdcruz@up.edu.ph</td>
                            <td><span class="status user-active">Active</span></td>
                            <td>0</td>
                            <td>2</td>
                            <td>3</td>
                            <td>1</td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button outline small">Edit</a>
                                    <a href="#" class="button outline small">Suspend</a>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>U-003</td>
                            <td>Pedro</td>
                            <td>Reyes</td>
                            <td>pdreyes@up.edu.ph</td>
                            <td><span class="status suspended">Suspended</span></td>
                            <td>0</td>
                            <td>0</td>
                            <td>1</td>
                            <td>2</td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button outline small">Edit</a>
                                    <a href="#" class="button outline small">Activate</a>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>U-004</td>
                            <td>Ana</td>
                            <td>Lopez</td>
                            <td>anlopez@up.edu.ph</td>
                            <td><span class="status user-active">Active</span></td>
                            <td>2</td>
                            <td>1</td>
                            <td>7</td>
                            <td>0</td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button outline small">Edit</a>
                                    <a href="#" class="button outline small">Suspend</a>
                                </div>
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
 