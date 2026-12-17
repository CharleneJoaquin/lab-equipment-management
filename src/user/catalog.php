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
    <title>LENDS - Equipment Catalog</title>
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
                <span class="sidebar-label">My Requests</span>
            </a>
        </nav>
        
        <main class="user-page">
 
            <h2 class="page-title">Equipment Catalog</h2>
            <p class="muted">Browse items you want to request.</p>
 
            <!-- filters(search etc.) -->
            <form class="filters">
                <div>
                    <label for="search">Search</label>
                    <input type="text" id="search" placeholder="Equipment name">
                </div>
                <div>
                    <label for="category">Category</label>
                    <select id="category">
                        <option>All</option>
                        <option>Glassware</option>
                        <option>Electronics</option>
                    </select>
                </div>
                <div>
                    <label for="date">Date</label>
                    <input type="date" id="date">
                </div>
                <div>
                    <label for="start">Start time</label>
                    <input type="time" id="start">
                </div>
                <div>
                    <label for="end">End time</label>
                    <input type="time" id="end">
                </div>
            </form>
 
            <div class="catalog-layout">
 
                <!-- equipments -->
                <section class="equipment-grid">
                    <div class="item">
                        <h4>sample item 1</h4>
                        <p class="muted">category, location</p>
                        <p>4 available</p>
                        <a href="#" class="button">Add to list</a>
                    </div>
                    <div class="item">
                        <h4>sample item 2</h4>
                        <p class="muted">category, location</p>
                        <p>2 available</p>
                        <a href="#" class="button">Add to list</a>
                    </div>
                    <div class="item">
                        <h4>sample item 3</h4>
                        <p class="muted">category, location</p>
                        <p>1 available</p>
                        <a href="#" class="button">Add to list</a>
                    </div>
                    <div class="item">
                        <h4>sample item 4</h4>
                        <p class="muted">category, location</p>
                        <p>3 available</p>
                        <a href="#" class="button">Add to list</a>
                    </div>
                    <div class="item">
                        <h4>sample item 5</h4>
                        <p class="muted">category, location</p>
                        <p>2 available</p>
                        <a href="#" class="button">Add to list</a>
                    </div>
                    <div class="item">
                        <h4>sample item 6</h4>
                        <p class="muted">category, location</p>
                        <p>5 available</p>
                        <a href="#" class="button">Add to list</a>
                    </div>
                    <div class="item unavailable">
                        <h4>sample item 7</h4>
                        <p class="muted">category, location</p>
                        <p>0 available</p>
                        <a href="#" class="button">Unavailable</a>
                    </div>
                </section>
 
                <!-- request on the right-->
                <aside class="request-list">
                    <form method="post" action="#">
                        <h3>Request List</h3>
                        <p class="muted">Items you picked</p>
 
                        <ul>
                            <li>sample item 1 <span>x1</span></li>
                            <li>sample item 4 <span>x2</span></li>
                            <li>Choose a date atleast 1 day later and time from 08:00 to 20:00 at increments of 30 mins for your reservation:</li>
                            <label for="req_date">Date:</label>
                            <input type="date" id="req_date" name="req_date" required/>
                            <label for="time_start">Time Start:</label>
                            <input type="time" id="time_start" name="time_start" min="08:00" max="19:30" value="08:00" step="1800" required/>
                            <label for="time_end">Time End:</label>
                            <input type="time" id="time_end" name="time_end" min="08:30" max="20:00" value="20:00" step="1800" required/>
                            <li></li>
                        </ul>
 
                        <label for="purpose">Purpose</label>
                        <textarea id="purpose" rows="4" placeholder="What is this for?"></textarea>
 
                        <button type="submit" class="button">Submit request</button>
                    </form>
                </aside>
            </div>
        </main>
    </div>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
</body>
</html>
 