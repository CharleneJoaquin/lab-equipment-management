<?php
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
// is this a usable reservation slot?
function slot_is_valid(string $date, string $start, string $end): bool {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date && $date > date('Y-m-d')
        && preg_match('/^\d{2}:\d{2}$/', $start) && preg_match('/^\d{2}:\d{2}$/', $end)
        && $start >= '08:00' && $end <= '20:00' && $end > $start;
}
 

function slot_availability(mysqli $conn, string $date, string $start, string $end, ?int $onlyItem = null): array {
    $sql = "SELECT i.item_id,
                GREATEST(0,
                    CASE WHEN i.tracking_type = 'Serialized'
                         THEN (SELECT COUNT(*) FROM serialized_unit su
                               WHERE su.item_id = i.item_id AND su.item_status IN ('Available', 'Checked Out'))
                         ELSE i.total_quantity - i.under_maintenance_count - i.retired_count
                    END
                    - COALESCE((SELECT SUM(r.quantity)
                                FROM request r
                                JOIN current_request_status crs ON crs.request_id = r.request_id
                                JOIN timeslot t ON t.timeslot_id = r.timeslot_id
                                WHERE r.item_id = i.item_id
                                  AND crs.request_status NOT IN ('Pending', 'Rejected', 'Cancelled', 'Completed')
                                  AND (crs.request_status = 'Overdue'
                                       OR (t.`date` = ? AND t.start_time < ? AND t.end_time > ?))), 0)
                ) AS available
            FROM item i
            WHERE i.is_archived = FALSE";
    $types  = "sss";
    $params = [$date, $end, $start];
 
    if ($onlyItem !== null) {
        $sql .= " AND i.item_id = ?";
        $types   .= "i";
        $params[] = $onlyItem;
    }
 
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
 
    $out = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $out[(int)$row['item_id']] = (int)$row['available'];
    }
    return $out;
}
 function item_available(mysqli $conn, int $id, bool $slot_ok, string $date, string $start, string $end): int {
    if ($slot_ok) {
        return slot_availability($conn, $date, $start, $end, $id)[$id] ?? 0;
    }
    $stmt = $conn->prepare("SELECT available FROM item_availability WHERE item_id = ? AND is_archived = FALSE");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return (int)($stmt->get_result()->fetch_assoc()['available'] ?? 0);
}
 
$slot_date  = trim($_POST['req_date']  ?? $_GET['date']  ?? '');
$slot_start = trim($_POST['req_start'] ?? $_GET['start'] ?? '');
$slot_end   = trim($_POST['req_end']   ?? $_GET['end']   ?? '');
$slot_ok    = slot_is_valid($slot_date, $slot_start, $slot_end);
 
$errors  = [];
$success = ($_GET['success'] ?? '') === 'submitted'
    ? "Request submitted! Waiting for admin confirmation."
    : '';
// add to list
if (isset($_GET['add'])) {
    $id = (int)$_GET['add'];
    $stmt = $conn->prepare("SELECT item_name FROM item WHERE item_id = ? AND is_archived = FALSE");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
 
    if ($row) {
        $current = $_SESSION['cart'][$id]['qty'] ?? 0;
        if ($current < item_available($conn, $id, $slot_ok, $slot_date, $slot_start, $slot_end)) {
            $_SESSION['cart'][$id] = ['name' => $row['item_name'], 'qty' => $current + 1];
        }
    }
    header("Location: " . catalog_url([], ['add']));
    exit();
}
 
// decrease quantity (removes the item at 0)
if (isset($_GET['dec'])) {
    $id = (int)$_GET['dec'];
    if (isset($_SESSION['cart'][$id]) && --$_SESSION['cart'][$id]['qty'] < 1) {
        unset($_SESSION['cart'][$id]);
    }
    header("Location: " . catalog_url([], ['dec']));
    exit();
}
 
// remove from list
if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][(int)$_GET['remove']]);
    header("Location: " . catalog_url([], ['remove']));
    exit();
}
 
// clear the whole list
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header("Location: " . catalog_url([], ['clear']));
    exit();
}
 
// submit request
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
    } elseif ($date <= date('Y-m-d')) {
        $errors[] = "The date must be a future date.";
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
 
            // lock the items first (in id order) so two people can't take the last unit at the same time
            $ids = array_map('intval', array_keys($cart));
            sort($ids);
            $lock = $conn->prepare("SELECT item_id FROM item WHERE item_id = ? FOR UPDATE");
            foreach ($ids as $lock_id) {
                $lock->bind_param("i", $lock_id);
                $lock->execute();
                $lock->get_result();
            }
 
            // user id from the logged-in email
            $stmt = $conn->prepare("SELECT user_id FROM regular_user WHERE email = ? AND account_status = 'Active'");
            $stmt->bind_param("s", $_SESSION['email']);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            if (!$user) {
                throw new RuntimeException("Your account can't submit requests.");
            }
            $user_id = (int)$user['user_id'];
            $avail = slot_availability($conn, $date, $start, $end);
            foreach ($cart as $item_id => $c) {
                if ((int)$c['qty'] > ($avail[(int)$item_id] ?? 0)) {
                    throw new RuntimeException($c['name'] . " isn't available in that quantity for the chosen time.");
                }
            }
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
 
// with a chosen slot, show the availability for that slot instead of "right now"
if ($slot_ok) {
    $slot_avail = slot_availability($conn, $slot_date, $slot_start, $slot_end);
    foreach ($items as &$it) {
        $it['available'] = $slot_avail[(int)$it['item_id']] ?? 0;
    }
    unset($it);
}
 
$result = $conn->query("SELECT DISTINCT category FROM item WHERE is_archived = FALSE ORDER BY category");
$categories = array_column($result->fetch_all(MYSQLI_ASSOC), 'category');
 
// availability of the items already in the list (for the "not available" tag)
$cart_avail = [];
foreach (array_keys($_SESSION['cart']) as $cart_id) {
    $cart_avail[$cart_id] = item_available($conn, (int)$cart_id, $slot_ok, $slot_date, $slot_start, $slot_end);
}
 
$slot_label = $slot_ok
    ? strtoupper(DateTime::createFromFormat('Y-m-d', $slot_date)->format('M d')) . ' | '
      . date('G:i', strtotime($slot_start)) . '-' . date('G:i', strtotime($slot_end))
    : '';
 
$times = [];
for ($m = 8 * 60; $m <= 20 * 60; $m += 30) {
    $times[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
}
?>
 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS - Equipment Catalog</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/user.css?v=4">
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
                <a href="myprofile.php"><i data-lucide="user"></i>My Profile</a>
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
 
            <!-- filters -->
            <form class="filters" method="get">
                <div>
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" placeholder="Equipment name"
                           value="<?= htmlspecialchars($search) ?>">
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
                <input type="hidden" name="date"  value="<?= htmlspecialchars($slot_date) ?>">
                <input type="hidden" name="start" value="<?= htmlspecialchars($slot_start) ?>">
                <input type="hidden" name="end"   value="<?= htmlspecialchars($slot_end) ?>">
                <button type="submit" class="button">Filter</button>
            </form>
 
            <p class="slot-note">
                <?= $slot_label
                    ? 'Showing availability for ' . htmlspecialchars($slot_label)
                    : 'Showing availability right now. Pick a date and time in the request list to see availability for that time.' ?>
            </p>
 
            <div class="catalog-layout">
                <!-- equipments -->
                <section class="equipment-grid">
                    <?php if (empty($items)): ?>
                        <p class="muted">No items found.</p>
                    <?php endif; ?>
 
                    <?php foreach ($items as $item): ?>
                        <?php
                            $iid         = (int)$item['item_id'];
                            $unavailable = $item['available'] <= 0;
                            // how many of this item are already in the request list
                            $in_list     = (int)($_SESSION['cart'][$iid]['qty'] ?? 0);
                            // every available unit is already in the list, so there is nothing left to add
                            $maxed       = $in_list >= (int)$item['available'];
                        ?>
                        <div class="item <?= $unavailable ? 'unavailable' : '' ?>">
                            <h4>
                                <?= htmlspecialchars($item['item_name']) ?>
                                <?php if ($unavailable): ?><span class="pill">not available</span><?php endif; ?>
                            </h4>
                            <p class="muted">
                                <?= htmlspecialchars($item['category']) ?> | <?= htmlspecialchars($item['location']) ?> | <?= $iid ?>
                            </p>
                            <ul class="avail"><li><?= (int)$item['available'] ?> available</li></ul>
 
                            <?php if ($unavailable): ?>
                                <span class="button disabled">Unavailable</span>
                            <?php elseif ($maxed): ?>
                                <span class="button disabled" title="All available units are already in your list">Add to list</span>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars(catalog_url(['add' => $iid])) ?>" class="button">Add to list</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </section>
 
                <!-- request list -->
                <aside class="request-list">
                    <form method="post" action="<?= htmlspecialchars(catalog_url()) ?>">
                        <div class="rl-head">
                            <h3>Request List</h3>
                            <?php if ($_SESSION['cart']): ?>
                                <a href="<?= htmlspecialchars(catalog_url(['clear' => 1])) ?>" class="rl-close" title="Clear list" aria-label="Clear list"><i data-lucide="x"></i></a>
                            <?php endif; ?>
                        </div>
                        <p class="rl-slot">Items you picked</p>
 
                        <?php if ($success): ?>
                            <p class="form-success" role="status"><?= htmlspecialchars($success) ?></p>
                        <?php endif; ?>
                        <?php foreach ($errors as $err): ?>
                            <p style="color:red"><?= htmlspecialchars($err) ?></p>
                        <?php endforeach; ?>
 
                        <ul class="rl-items">
                            <?php if (empty($_SESSION['cart'])): ?>
                                <li class="muted">No items added yet.</li>
                            <?php else: ?>
                                <?php foreach ($_SESSION['cart'] as $id => $c): ?>
                                    <?php $avail = $cart_avail[$id] ?? 0; ?>
                                    <li class="rl-item">
                                        <span class="rl-name">
                                            <?= htmlspecialchars($c['name']) ?>
                                            <?php if ($c['qty'] > $avail): ?><span class="pill">not available</span><?php endif; ?>
                                        </span>
                                        <span class="stepper">
                                            <a href="<?= htmlspecialchars(catalog_url(['dec' => $id])) ?>" aria-label="Decrease">&minus;</a>
                                            <span class="qty"><?= (int)$c['qty'] ?></span>
                                            <a href="<?= htmlspecialchars(catalog_url(['add' => $id])) ?>"
                                               class="<?= $c['qty'] >= $avail ? 'off' : '' ?>" aria-label="Increase">+</a>
                                        </span>
                                        <a href="<?= htmlspecialchars(catalog_url(['remove' => $id])) ?>" class="rl-x" title="Remove" aria-label="Remove"><i data-lucide="x"></i></a>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
 
                        <label for="req_date">Date</label>
                        <input type="date" id="req_date" name="req_date" required
                               min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                               value="<?= htmlspecialchars($slot_date) ?>">
 
                        <div class="rl-times">
                            <div>
                                <label for="req_start">Start time</label>
                                <select id="req_start" name="req_start" required>
                                    <option value="">--:--</option>
                                    <?php foreach ($times as $t): ?>
                                        <?php if ($t === '20:00') continue; ?>
                                        <option value="<?= $t ?>" <?= $slot_start === $t ? 'selected' : '' ?>><?= $t ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="req_end">End time</label>
                                <select id="req_end" name="req_end" required>
                                    <option value="">--:--</option>
                                    <?php foreach ($times as $t): ?>
                                        <?php if ($t === '08:00') continue; ?>
                                        <option value="<?= $t ?>" <?= $slot_end === $t ? 'selected' : '' ?>><?= $t ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
 
                        <label for="purpose">Purpose of borrowing</label>
                        <textarea id="purpose" name="purpose" rows="4" maxlength="100" required><?= htmlspecialchars($_POST['purpose'] ?? '') ?></textarea>
 
                        <button type="submit" name="submit_request" class="button"
                                <?= $_SESSION['cart'] ? '' : 'disabled' ?>>Submit Request</button>
                    </form>
                </aside>
            </div>
        </main>
    </div>
 
    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
    <script>
        const dateEl  = document.getElementById('req_date');
        const startEl = document.getElementById('req_start');
        const endEl   = document.getElementById('req_end');
        let latest = 0;
 
        // the end time must be after the start time
        function syncEnd() {
            [...endEl.options].forEach(o => {
                o.disabled = o.value !== '' && startEl.value !== '' && o.value <= startEl.value;
            });
            if (endEl.value !== '' && startEl.value !== '' && endEl.value <= startEl.value) endEl.value = '';
        }
 
        // ask the server for the page with the chosen slot, and swap in only the parts that depend on it
        async function refreshSlot() {
            const mine = ++latest;
            const url  = new URL(location.href);
            const slot = { date: dateEl.value, start: startEl.value, end: endEl.value };
 
            for (const [key, value] of Object.entries(slot)) {
                value ? url.searchParams.set(key, value) : url.searchParams.delete(key);
                const hidden = document.querySelector(`.filters input[name="${key}"]`);
                if (hidden) hidden.value = value;     
            }
            url.searchParams.delete('success');
            history.replaceState(null, '', url);          
 
            try {
                const html = await (await fetch(url)).text();
                if (mine !== latest) return;            
 
                const doc = new DOMParser().parseFromString(html, 'text/html');
                ['.slot-note', '.equipment-grid', '.rl-items'].forEach(sel => {
                    const fresh   = doc.querySelector(sel);
                    const current = document.querySelector(sel);
                    if (fresh && current) current.innerHTML = fresh.innerHTML;
                });
                if (window.lucide) lucide.createIcons();
            } catch (err) {
                console.error('Could not refresh availability', err);
            }
        }
 
        startEl.addEventListener('change', () => { syncEnd(); refreshSlot(); });
        [dateEl, endEl].forEach(el => el.addEventListener('change', refreshSlot));
        syncEnd();
    </script>
</body>
</html>
