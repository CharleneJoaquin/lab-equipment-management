<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS - Equipment Catalog</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/user.css">
    <link rel="stylesheet" href="../css/layout.css">
</head>
 
<body class="reg-user-screen">
    <input type="checkbox" id="menu-toggle">
    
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
            <a href="homepage.php">Home</a>
            <a href="catalog.php" class="active">Equipment Catalog</a>
            <a href="request.php">My Requests</a>
        </aside>
        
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
 
                <!-- rquest on the right-->
                <aside class="request-list">
                    <h3>Request List</h3>
                    <p class="muted">Items you picked</p>
 
                    <ul>
                        <li>sample item 1 <span>x1</span></li>
                        <li>sample item 4 <span>x2</span></li>
                    </ul>
 
                    <label for="purpose">Purpose</label>
                    <textarea id="purpose" rows="4" placeholder="What is this for?"></textarea>
 
                    <a href="#" class="button">Submit request</a>
                </aside>
 
            </div>
        </main>
    </div>
 
</body>
</html>
 