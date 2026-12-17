<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['email'])) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../php/connect.php";

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function catalog_url(array $extra = [], array $remove = []) {
    $q = $_GET;
    unset($q['success']);
    foreach ($remove as $key) unset($q[$key]);
    $q = array_merge($q, $extra);
    return "catalog.php" . ($q ? "?" . http_build_query($q) : "");
}

$errors  = [];
$success = ($_GET['success'] ?? '') === 'submitted'
    ? "Request submitted! Waiting for admin confirmation."
    : '';

//add to list
if (isset($_GET['add'])) {
    $id = (int)$_GET['add'];
    $stmt = $conn->prepare("SELECT item_name, available FROM item_availability WHERE item_id = ? AND is_archived = FALSE");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row) {
        $current = $_SESSION['cart'][$id]['qty'] ?? 0;
        if ($current < $row['available']) {
            $_SESSION['cart'][$id] = ['name' => $row['item_name'], 'qty' => $current + 1];
        }
    }
    header("Location: " . catalog_url([], ['add']));
    exit();
}

//remove from list
if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][(int)$_GET['remove']]);
    header("Location: " . catalog_url([], ['remove']));
    exit();
}

//submit request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $date    = trim($_POST['req_date'] ?? '');
    $start   = trim($_POST['req_start'] ?? '');
    $end     = trim($_POST['req_end'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');
    $cart    = $_SESSION['cart'];

    // validation
    if (empty($cart)) {
        $errors[] = "Your request list is empty.";
    }

    $date_obj = DateTime::createFromFormat('Y-m-d', $date);
    if ($date_obj === false || $date_obj->format('Y-m-d') !== $date) {
        $errors[] = "Please choose a valid date.";
    } elseif ($date < date('Y-m-d')) {
        $errors[] = "The date can't be in the past.";
    }

    if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) {
        $errors[] = "Please choose a valid start and end time.";
    } elseif ($end <= $start) {
        $errors[] = "End time must be after start time.";
    } elseif ($start < '08:00' || $end > '20:00') {
        $errors[] = "Reservations must be between 08:00 and 20:00.";
    }

    if ($purpose === '' || strlen($purpose) > 100) {
        $errors[] = "Purpose is required (100 characters max).";
    }

    // save
    if (!$errors) {
        $transaction_started = false;
        try {
            $conn->begin_transaction();
            $transaction_started = true;

            // user id from the logged-in email
            $stmt = $conn->prepare("SELECT user_id FROM regular_user WHERE email = ? AND account_status = 'Active'");
            $stmt->bind_param("s", $_SESSION['email']);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            if (!$user) {
                throw new RuntimeException("Your account can't submit requests.");
            }
            $user_id = (int)$user['user_id'];

            // re-check availability
            $avail_stmt = $conn->prepare("SELECT available FROM item_availability WHERE item_id = ? AND is_archived = FALSE");
            foreach ($cart as $item_id => $c) {
                $item_id = (int)$item_id;
                $avail_stmt->bind_param("i", $item_id);
                $avail_stmt->execute();
                $row = $avail_stmt->get_result()->fetch_assoc();
                if (!$row || (int)$c['qty'] > (int)$row['available']) {
                    throw new RuntimeException($c['name'] . " is no longer available in that quantity.");
                }
            }

            // reuse the timeslot if it exists, otherwise create it
            $slot_stmt = $conn->prepare(
                "INSERT INTO timeslot (`date`, start_time, end_time) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE timeslot_id = LAST_INSERT_ID(timeslot_id)"
            );
            $slot_stmt->bind_param("sss", $date, $start, $end);
            $slot_stmt->execute();
            $timeslot_id = $conn->insert_id;
            $req_stmt = $conn->prepare(
                "INSERT INTO request (user_id, item_id, timeslot_id, quantity, purpose) VALUES (?, ?, ?, ?, ?)"
            );
            $status_stmt = $conn->prepare(
                "INSERT INTO request_status (request_id, status_sequence, request_status) VALUES (?, 1, 'Pending')"
            );

            foreach ($cart as $item_id => $c) {
                $item_id = (int)$item_id;
                $qty = (int)$c['qty'];

                $req_stmt->bind_param("iiiis", $user_id, $item_id, $timeslot_id, $qty, $purpose);
                $req_stmt->execute();
                $request_id = $conn->insert_id;

                $status_stmt->bind_param("i", $request_id);
                $status_stmt->execute();
            }

            $conn->commit();
            $_SESSION['cart'] = [];
            header("Location: catalog.php?success=submitted");
            exit();
        } catch (mysqli_sql_exception $e) {
            if ($transaction_started) {
                $conn->rollback();
            }
            error_log('Submitting request failed: ' . $e->getMessage());
            $errors[] = "Something went wrong saving your request. Please try again.";
        } catch (RuntimeException $e) {
            if ($transaction_started) {
                $conn->rollback();
            }
            $errors[] = $e->getMessage();
        }
    }
}

$search   = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? 'All';
if ($category === '') {
    $category = 'All';
}

$sql = "SELECT item_id, item_name, category, location, available
        FROM item_availability
        WHERE is_archived = FALSE";
$types  = "";
$params = [];

if ($search !== '') {
    $sql .= " AND item_name LIKE ?";
    $types   .= "s";
    $params[] = "%$search%";
}
if ($category !== 'All') {
    $sql .= " AND category = ?";
    $types   .= "s";
    $params[] = $category;
}
$sql .= " ORDER BY item_name";

$stmt = $conn->prepare($sql);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$result = $conn->query("SELECT DISTINCT category FROM item WHERE is_archived = FALSE ORDER BY category");
$categories = array_column($result->fetch_all(MYSQLI_ASSOC), 'category');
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
 
            <!-- filters(search etc.) and search doesn't disappear every reload -->
            <form class="filters" method="get">
                <div>
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" placeholder="Equipment name" 
                    value="<?=htmlspecialchars($search) ?>">
                </div>
                <div>
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="All" <?= $category === 'All' ? 'selected' : '' ?>>All</option>
                        <?php foreach ($categories as $categ): ?>
                            <option value="<?= htmlspecialchars($categ) ?>" <?= $categ === $category ? 'selected' : '' ?>>
                                <?= htmlspecialchars($categ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="date">Date</label>
                    <input type="date" id="date" name="date" value="<?=htmlspecialchars($_GET['date'] ?? '') ?>">
                </div>
                <div>
                    <label for="start">Start time</label>
                    <input type="time" id="start" name ="start" value="<?=htmlspecialchars($_GET['start'] ?? '') ?>">
                </div>
                <div>
                    <label for="end">End time</label>
                    <input type="time" id="end" name = "end" value="<?=htmlspecialchars($_GET['end'] ?? '') ?>">
                </div>
                <button type="submit" class="button">Filter</button>
            </form>
 
            <div class="catalog-layout">
                <!-- equipments -->
                <section class="equipment-grid">
                    <?php if (empty($items)): ?>
                        <p class="muted">No items found.</p>
                    <?php endif; ?>

                    <?php foreach ($items as $item): ?>
                        <?php $unavailable = $item['available'] <= 0; ?>
                        <div class="item <?= $unavailable ? 'unavailable' : '' ?>">
                            <h4><?= htmlspecialchars($item['item_name']) ?></h4>
                            <p class="muted">
                                <?= htmlspecialchars($item['category']) ?>, <?= htmlspecialchars($item['location']) ?>
                            </p>
                            <p><?= (int)$item['available'] ?> available</p>
                            <?php if ($unavailable): ?>
                                <a href="#" class="button">Unavailable</a>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars(catalog_url(['add' => (int)$item['item_id']])) ?>" class="button">Add to list</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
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
                <!-- request list-->
    <aside class="request-list">
        <form method="post" action="catalog.php">
            <h3>Request List</h3>
            <p class="muted">Items you picked</p>

        <?php if ($success): ?>
            <p><?= htmlspecialchars($success) ?></p>
        <?php endif; ?>
        <?php foreach ($errors as $err): ?>
            <p style="color:red"><?= htmlspecialchars($err) ?></p>
        <?php endforeach; ?>

        <ul>
            <?php if (empty($_SESSION['cart'])): ?>
                <li class="muted">No items added yet.</li>
            <?php else: ?>
                <?php foreach ($_SESSION['cart'] as $id => $c): ?>
                    <li>
                        <?= htmlspecialchars($c['name']) ?> <span>x<?= (int)$c['qty'] ?></span>
                        <a href="<?= htmlspecialchars(catalog_url(['remove' => $id])) ?>">remove</a>
                    </li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>

        <label for="req_date">Date</label>
        <input type="date" id="req_date" name="req_date" min="<?= date('Y-m-d') ?>"
               value="<?= htmlspecialchars($_POST['req_date'] ?? $_GET['date'] ?? '') ?>" required>

        <label for="req_start">Start time</label>
        <input type="time" id="req_start" name="req_start" min="08:00" max="20:00" step="1800"
               value="<?= htmlspecialchars($_POST['req_start'] ?? $_GET['start'] ?? '') ?>" required>

        <label for="req_end">End time</label>
        <input type="time" id="req_end" name="req_end" min="08:00" max="20:00" step="1800"
               value="<?= htmlspecialchars($_POST['req_end'] ?? $_GET['end'] ?? '') ?>" required>

        <label for="purpose">Purpose</label>
        <textarea id="purpose" name="purpose" rows="4" maxlength="100"
                  placeholder="What is this for?" required><?= htmlspecialchars($_POST['purpose'] ?? '') ?></textarea>

        <button type="submit" name="submit_request" class="button">Submit request</button>
    </form>
</aside>
            </div>
        </main>
    </div>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
</body>
</html>
