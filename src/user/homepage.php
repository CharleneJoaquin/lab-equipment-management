<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS - Home</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/user.css">
    <link rel="stylesheet" href="../css/layout.css">
</head>
 
<body class="reg-user-screen">
    <!-- retractable sidebar-->
    <input type="checkbox" id="menu-toggle">
    
    <!-- top bar -->
    <header class="topbar">
        <label for="menu-toggle" class="menu-button">
            &#9776; Dashboard
        </label>
        <div class="user-area">
            <!--update to drop down-->
            <span>student name</span>
            <a href="../php/logout.php" class="button">Logout</a>
        </div>
    </header>

    <div class="layout">
        <!-- sidebar -->
        <aside class="sidebar">
            <a href="homepage.php" class="active">Home</a>
            <a href="catalog.php">Equipment Catalog</a>
            <a href="request.php">My Requests</a>
        </aside>

        <main class="user-page">
 

            <div class="page-head">
                <div>
                    <h2>Welcome back!</h2>
                    <p class="muted">Here is what's going on with your requests.</p>
                </div>
                <a href="#" class="button">+ New request</a>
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
                    <a href="#">see all</a>
                </div>
 
                <div class="equipment-list">
                    <div class="item">
                        <h4>sample</h4>
                        <p class="muted">category, location</p>
                        <p>1 available</p>
                        <a href="#" class="button">Request</a>
                    </div>
                    <div class="item">
                        <h4>sample</h4>
                        <p class="muted">category, location</p>
                        <p>1 available</p>
                        <a href="#" class="button">Request</a>
                    </div>
                    <div class="item">
                        <h4>sample</h4>
                        <p class="muted">category, location</p>
                        <p>1 available</p>
                        <a href="#" class="button">Request</a>
                    </div>
                    <div class="item">
                        <h4>sample</h4>
                        <p class="muted">category, location</p>
                        <p>1 available</p>
                        <a href="#" class="button">Request</a>
                    </div>
                </div>
            </section>
 
        </main>
    </div>
 
</body>
</html>
 