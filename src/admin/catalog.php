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
    <title> LENDS - Admin Equipment Catalog</title>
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
            <a href="catalog.php" class="active">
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
                    <h2>Equipment Catalog</h2>
                    <p class="muted">Manage the lab equipment.</p>
                </div>
                <!-- Add Equipment Panel -->
                <button type="button" class="button" id="add-equipment-toggle" aria-controls="add-equipment-panel" aria-expanded="false">+ Add equipment</button>
            </div>
 
            <!-- filters -->
            <form class="filters">
                <div>
                    <label for="id">ID</label>
                    <input type="text" id="id">
                </div>
                <div>
                    <label for="name">Equipment</label>
                    <input type="text" id="name">
                </div>
                <div>
                    <label for="location">Location</label>
                    <input type="text" id="location">
                </div>
                <div>
                    <label for="category">Category</label>
                    <select id="category">
                        <option>All</option>
                        <option>Glassware</option>
                        <option>Electronics</option>
                        <option>Instruments</option>
                    </select>
                </div>
                <div>
                    <label for="status">Status</label>
                    <select id="status">
                        <option>All</option>
                        <option>Available</option>
                        <option>All borrowed</option>
                        <option>Maintenance</option>
                        <option>Unavailable</option>
                    </select>
                </div>
                <div class="filter-buttons">
                    <a href="#" class="button">Search</a>
                    <a href="#" class="button outline">Clear search</a>
                </div>
            </form>

            <section id="add-equipment-panel" hidden>
                <h3>Add Equipment</h3>
                <?php require __DIR__ . "/add_equipment.php"; ?>
            </section>
 
            <!-- table -->
            <div class="table-box">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Equipment</th>
                            <th>Location</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th>Available</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>E-001</td>
                            <td>sample item 1</td>
                            <td>Chem Lab 1</td>
                            <td>Glassware</td>
                            <td><span class="status available">Available</span></td>
                            <td>10</td>
                            <td>7</td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button outline small">Edit</a>
                                    <a href="#" class="button outline small">Delete</a>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>E-002</td>
                            <td>sample item 2</td>
                            <td>Physics Lab</td>
                            <td>Electronics</td>
                            <td><span class="status borrowed">All borrowed</span></td>
                            <td>4</td>
                            <td>0</td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button outline small">Edit</a>
                                    <a href="#" class="button outline small">Delete</a>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>E-003</td>
                            <td>sample item 3</td>
                            <td>Chem Lab 2</td>
                            <td>Glassware</td>
                            <td><span class="status maintenance">Maintenance</span></td>
                            <td>2</td>
                            <td>0</td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button outline small">Edit</a>
                                    <a href="#" class="button outline small">Delete</a>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>E-004</td>
                            <td>sample item 4</td>
                            <td>Bio Lab</td>
                            <td>Instruments</td>
                            <td><span class="status available">Available</span></td>
                            <td>6</td>
                            <td>5</td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button outline small">Edit</a>
                                    <a href="#" class="button outline small">Delete</a>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>E-005</td>
                            <td>sample item 5</td>
                            <td>Physics Lab</td>
                            <td>Electronics</td>
                            <td><span class="status unavailable">Unavailable</span></td>
                            <td>1</td>
                            <td>0</td>
                            <td>
                                <div class="actions">
                                    <a href="#" class="button outline small">Edit</a>
                                    <a href="#" class="button outline small">Delete</a>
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
 