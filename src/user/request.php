<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS - My Requests</title>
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
            <a href="homepage.php">Home</a>
            <a href="catalog.php">Equipment Catalog</a>
            <a href="request.php" class="active">My Requests</a>
        </aside>
 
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
 
</body>
</html>
 