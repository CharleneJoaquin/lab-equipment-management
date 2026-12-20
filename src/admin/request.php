<?php session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit();
}
require __DIR__ . '/../php/connect.php';
require_once __DIR__ . '/../php/update.php';

//updates item status on checkout, returned and completed (the only stages where item_status change)
function update_items(mysqli $conn, int $requestId, string $action, int $pickedCount, string $pickedUnits): ?string {
    if (!in_array($action, ['checkout', 'returned', 'completed'], true)) {
        return null;
    }

    $stmt = $conn->prepare("SELECT r.item_id, r.quantity, r.damaged_count, i.tracking_type FROM request r JOIN item i ON i.item_id = r.item_id WHERE r.request_id = ?");
    
    $stmt->bind_param('i', $requestId);
    $stmt->execute();
    $req = $stmt->get_result()->fetch_assoc();

    //stops function when request is not found
    if (!$req) {return null;}

    $itemId = (int) $req['item_id'];
    $qty    = (int) $req['quantity'];

    //ITEMS BY COUNT
    if ($req['tracking_type'] === 'Count') {
        $maintenance = 0;
        $retiredCount = 0;
        if ($action === 'returned') {
            //adds to "under maintenance" depending on admin input
            $maintenance = min($pickedCount, $qty);
        } elseif ($action === 'completed') {
            //remove items from "under maintenance"
            $maintenance = -(int) $req['damaged_count'];
            //adds to "retired" depending on admin input
            $retiredCount = min($pickedCount, (int) $req['damaged_count']);
        }
        $stmt = $conn->prepare("UPDATE item SET under_maintenance_count = under_maintenance_count + ?,retired_count = retired_count + ? WHERE item_id = ?");
        $stmt->bind_param('iii', $maintenance, $retiredCount, $itemId);
        $stmt->execute();
        return null;
    }

    //ITEMS SERIALIZED
    if ($action === 'checkout') {
        $stmt = $conn->prepare("SELECT unit_id FROM serialized_unit WHERE item_id = ? AND item_status = 'Available' ORDER BY unit_id LIMIT ? FOR UPDATE");

        $stmt->bind_param('ii', $itemId, $qty);
        $stmt->execute();
        $units = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'unit_id');

        if (count($units) < $qty) {
            return "Not enough available units to check out.";
        }

        $stmt = $conn->prepare("DELETE FROM request_unit WHERE request_id = ?");
        $stmt->bind_param('i', $requestId);
        $stmt->execute();

        $link = $conn->prepare("INSERT INTO request_unit (request_id, unit_id) VALUES (?, ?)");
        $mark = $conn->prepare("UPDATE serialized_unit SET item_status = 'Checked Out' WHERE unit_id = ?");
        foreach ($units as $unitId) {
            $unitId = (int) $unitId;
            $link->bind_param('ii', $requestId, $unitId);
            $link->execute();
            $mark->bind_param('i', $unitId);
            $mark->execute();
        }
    }
    //returned, admin selected units go to maintenance while the rest are marked available
    elseif ($action === 'returned') {
        $stmt = $conn->prepare(
            "UPDATE serialized_unit su
             JOIN request_unit ru ON ru.unit_id = su.unit_id
             SET su.item_status = IF(FIND_IN_SET(su.unit_id, ?), 'Under Maintenance', 'Available')
             WHERE ru.request_id = ? AND su.item_status = 'Checked Out'"
        );
        $stmt->bind_param('si', $pickedUnits, $requestId);
        $stmt->execute();
    }
    //completed, admin selected units are retired while the rest are marked available
    else {
        $stmt = $conn->prepare(
            "UPDATE serialized_unit su
             JOIN request_unit ru ON ru.unit_id = su.unit_id
             SET su.item_status = IF(FIND_IN_SET(su.unit_id, ?), 'Retired', 'Available')
             WHERE ru.request_id = ? AND su.item_status = 'Under Maintenance'"
        );
        $stmt->bind_param('si', $pickedUnits, $requestId);
        $stmt->execute();
    }

    return null;
}

// Handle request actions (approve, reject, checkout, cancel, returned, completed)
$actionError = null;
if (isset($_POST['action'], $_POST['request_id'])) {
    $requestId = (int) $_POST['request_id'];
    $action = $_POST['action'];
    $remark = trim($_POST['remark'] ?? '') ?: null;
    //array of admin selected serial numbers
    $pickedUnits = array_filter(array_map('intval', (array) ($_POST['damaged_units'] ?? $_POST['retired_units'] ?? [])));

    if ($pickedUnits) {
        //SERIALIZED, count admin selected units
        $pickedCount = count($pickedUnits);
    } else {
        //BY COUNT, uses number from admin input
        $number = (int) ($_POST['damaged_count'] ?? $_POST['retired_count'] ?? 0);
        $pickedCount = max(0, $number);
    }
    
    if ($action === 'completed') {
        if ($pickedCount > 0) {
            $remark = "$pickedCount retired";
        } else {
            $remark = 'Fixed';
        }
    }

    $transitions = [
        'approve' => [['Pending'], 'Approved'],
        'reject' => [['Pending'], 'Rejected'],
        'checkout' => [['Approved'], 'Active'],
        'cancel' => [['Approved'], 'Cancelled'],
        'returned' => [['Active', 'Overdue'], 'Completed'],
        'completed' => [['Under Maintenance'], 'Completed'],
    ];

    if ($requestId < 1 || !isset($transitions[$action])) {
        $actionError = 'Invalid request action.';
    } else {
        $adminId = $_SESSION['admin_id'] ?? null;
        if ($adminId === null && isset($_SESSION['email'])) {
            $adminStmt = $conn->prepare("SELECT admin_id FROM admin WHERE email = ?");
            $adminStmt->bind_param('s', $_SESSION['email']);
            if ($adminStmt->execute()) {
                $admin = $adminStmt->get_result()->fetch_assoc();
                $adminId = $admin['admin_id'] ?? null;
                if ($adminId !== null) {
                    $_SESSION['admin_id'] = (int) $adminId;
                }
            }
        }

        if ($adminId === null) {
            $actionError = 'Could not identify the signed-in administrator. Please sign out and sign in again.';
        } else {
            [$allowedStatuses, $newStatus] = $transitions[$action];
            if ($action === 'returned' && $pickedCount > 0) {
                $newStatus = 'Under Maintenance';
            }
            $statusStmt = $conn->prepare(
                "SELECT request_status, account_status, TIMESTAMP(date, LEFT(timeslot, 8)) > NOW() + INTERVAL 30 MINUTE AS too_early FROM request_details WHERE request_id = ?"
            );
            $statusStmt->bind_param('i', $requestId);

            if (!$statusStmt->execute()) {
                $actionError = 'Could not check the current request status.';
            } else {
                $current = $statusStmt->get_result()->fetch_assoc();
                if (!$current || !in_array($current['request_status'], $allowedStatuses, true)) {
                    $actionError = "Error. Action not available, please refresh page.";
                } elseif (in_array($action, ['approve', 'checkout'], true) && $current['account_status'] === 'Suspended') {
                    //suspended users can't have requests approved or checked out
                    $actionError = "Error. Requester's account is suspended.";
                } elseif ($action === 'checkout' && $current['too_early']) {
                    //checks if it is within 30 mins before scheduled time before accepting checkout
                    $actionError = "Check out is only available at most 30 minutes before the scheduled time.";
                } else {
                    $sequenceStmt = $conn->prepare(
                        "SELECT COALESCE(MAX(status_sequence), 0) + 1 AS next_sequence
                         FROM request_status WHERE request_id = ?"
                    );
                    $sequenceStmt->bind_param('i', $requestId);

                    if (!$sequenceStmt->execute()) {
                        $actionError = 'Could not prepare the request status update.';
                    } else {
                        $nextSequence = (int) $sequenceStmt->get_result()->fetch_assoc()['next_sequence'];
                        $insertStmt = $conn->prepare(
                            "INSERT INTO request_status
                             (request_id, status_sequence, admin_id, request_status, remark)
                             VALUES (?, ?, ?, ?, ?)"
                        );
                        $insertStmt->bind_param('iiiss', $requestId, $nextSequence, $adminId, $newStatus, $remark);

                        if ($action === 'approve') {
                            $transactionStarted = false;
                            try {
                                $reqStmt = $conn->prepare("SELECT r.item_id, r.quantity, t.date, t.start_time, t.end_time FROM request r JOIN timeslot t ON t.timeslot_id = r.timeslot_id WHERE r.request_id = ?");
                                $reqStmt->bind_param('i', $requestId);
                                $reqStmt->execute();
                                $req = $reqStmt->get_result()->fetch_assoc();

                                $conn->begin_transaction();
                                $transactionStarted = true;

                                //locking (while one admin is in the process of approving)
                                //prevents 2 diff admins from approving the same LAST item at the same time (data integrity)
                                $conn->query("SELECT item_id FROM item WHERE item_id = {$req['item_id']} FOR UPDATE");

                                //check if enough items are there before approving
                                $available = slot_availability($conn, $req['date'], $req['start_time'], $req['end_time'], $req['item_id'])[$req['item_id']] ?? 0;

                                if ($available < $req['quantity']) {
                                    $actionError = "Can't approve: {$req['quantity']} requested but only $available available for that time.";
                                } elseif ($insertStmt->execute()) {
                                    cancel_pending_requests_unavailable_after_approval($conn, $requestId);
                                    $conn->commit();
                                    $transactionStarted = false;
                                    header('Location: request.php');
                                    exit();
                                }

                                $conn->rollback();
                                $transactionStarted = false;
                                $actionError ??= 'Could not save the request status update: ' . $insertStmt->error;
                            } catch (mysqli_sql_exception | UnexpectedValueException $e) {
                                if ($transactionStarted) {
                                    $conn->rollback();
                                }
                                error_log('Request approval failed: ' . $e->getMessage());
                                $actionError = 'Something went wrong approving the request and updating overlapping requests.';
                            }
                        } elseif (in_array($action, ['checkout', 'returned', 'completed'], true)) {
                            try {
                                $conn->begin_transaction();
                                $unitError = update_items($conn, $requestId, $action, $pickedCount, implode(',', $pickedUnits));

                                if ($unitError === null && $insertStmt->execute()) {
                                    //note how many items damaged (used whenever req is marked completed)
                                    if ($action === 'returned') {
                                        $damagedStmt = $conn->prepare("UPDATE request SET damaged_count = LEAST(?, quantity) WHERE request_id = ?");
                                        $damagedStmt->bind_param('ii', $pickedCount, $requestId);
                                        $damagedStmt->execute();
                                    }

                                    //borrower is suspended while any of their requests are under maintenance or overdue (returned to active once none are left)
                                    if ($action === 'returned' || $action === 'completed') {
                                        $userStmt = $conn->prepare("UPDATE regular_user SET account_status = IF(EXISTS
                                                (SELECT 1 FROM request r JOIN current_request_status c ON c.request_id = r.request_id
                                                WHERE r.user_id = regular_user.user_id AND c.request_status IN ('Under Maintenance', 'Overdue')), 'Suspended', 'Active')
                                                WHERE user_id = (SELECT user_id FROM request WHERE request_id = ?)"
                                        );
                                        $userStmt->bind_param('i', $requestId);
                                        $userStmt->execute();
                                    }

                                    $conn->commit();
                                    header('Location: request.php');
                                    exit();
                                }

                                $conn->rollback();
                                $actionError = $unitError ?? ('Could not save the request status update: ' . $insertStmt->error);
                            } catch (mysqli_sql_exception $e) {
                                $conn->rollback();
                                error_log('Request action failed: ' . $e->getMessage());
                                $actionError = 'Something went wrong updating the request.';
                            }
                        } else {
                            if ($insertStmt->execute()) {
                                header('Location: request.php');
                                exit();
                            }
                            $actionError = 'Could not save the request status update: ' . $insertStmt->error;
                        }
                    }
                }
            }
        }
    }
}

// read filters
$statuses = ['Pending', 'Approved', 'Rejected', 'Cancelled', 'Active', 'Overdue', 'Under Maintenance', 'Completed'];
$request_id = trim($_GET['request_id'] ?? '');
$requester  = trim($_GET['requester'] ?? '');
$equipment  = trim($_GET['equipment'] ?? '');
$date       = trim($_GET['date'] ?? '');
$status     = $_GET['status'] ?? 'All';

if ($status !== 'All' && !in_array($status, $statuses, true)) {
    $status = 'All';
}
$date_obj = DateTime::createFromFormat('Y-m-d', $date);
if ($date_obj === false || $date_obj->format('Y-m-d') !== $date) {
    $date = '';
}
$request_id_value = filter_var($request_id, FILTER_VALIDATE_INT);

$sql    = "SELECT * FROM request_details WHERE 1 = 1";
$types  = "";
$params = [];

if ($request_id !== '' && $request_id_value !== false) {
    $sql .= " AND request_id = ?";
    $types   .= "i";
    $params[] = $request_id_value;
}
if ($requester !== '') {
    $sql .= " AND full_name LIKE ?";
    $types   .= "s";
    $params[] = "%$requester%";
}
if ($equipment !== '') {
    $sql .= " AND item_name LIKE ?";
    $types   .= "s";
    $params[] = "%$equipment%";
}
if ($date !== '') {
    $sql .= " AND `date` = ?";
    $types   .= "s";
    $params[] = $date;
}
if ($status !== 'All') {
    $sql .= " AND request_status = ?";
    $types   .= "s";
    $params[] = $status;
}
$sql .= " ORDER BY request_id";

$stmt = $conn->prepare($sql);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

//serial numbers for marked returned and mark completed pop up
$requestUnits = [];
$unitResult = $conn->query("SELECT ru.request_id, su.unit_id, su.serial_number, su.item_status
    FROM request_unit ru JOIN serialized_unit su ON su.unit_id = ru.unit_id
    WHERE su.item_status IN ('Checked Out', 'Under Maintenance') ORDER BY su.serial_number"
);
foreach ($unitResult as $unit) {
    $requestUnits[$unit['request_id']][$unit['item_status']][] = $unit;
}

//damaged items per request for mark completed pop up
$damagedCounts = array_column($conn->query("SELECT request_id, damaged_count FROM request")->fetch_all(MYSQLI_ASSOC), 'damaged_count', 'request_id');

$has_filters = ($request_id !== '' || $requester !== '' || $equipment !== '' || $date !== '' || $status !== 'All');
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
    <script src="../js/popup.js"></script>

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
            <?php if ($actionError !== null): ?>
                <p class="form-error" role="alert"><?= htmlspecialchars($actionError) ?></p>
            <?php endif; ?>

            <form class="filters" method="get">
                <div>
                    <label for="req-id">Request ID</label>
                    <input type="number" min="1" id="req-id" name="request_id"
                        value="<?= htmlspecialchars($request_id) ?>">
                </div>
                <div>
                    <label for="requester">Requester</label>
                    <input type="text" id="requester" name="requester"
                        value="<?= htmlspecialchars($requester) ?>">
                </div>
                <div>
                    <label for="equipment">Equipment</label>
                    <input type="text" id="equipment" name="equipment"
                        value="<?= htmlspecialchars($equipment) ?>">
                </div>
                <div>
                    <label for="date">Date</label>
                    <input type="date" id="date" name="date" value="<?= htmlspecialchars($date) ?>">
                </div>
                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="All" <?= $status === 'All' ? 'selected' : '' ?>>All</option>
                        <?php foreach ($statuses as $s): ?>
                            <option value="<?= htmlspecialchars($s) ?>" <?= $s === $status ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-buttons">
                    <button type="submit" class="button">Search</button>
                    <a href="request.php" class="button outline">Clear search</a>
                </div>
            </form>

            <!-- table -->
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
                            <th>Action</th>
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

                                <td>
                                    <form method="POST" action="../admin/request.php">
                                        <input type="hidden" name="request_id" value="<?= htmlspecialchars($request['request_id']) ?>">
                                        <div class="actions">
                                            <?php if ($request['request_status'] === 'Pending'): ?>
                                                <button type="submit" class="button-approve" name="action" value="approve">
                                                    Approve</button>
                                                <button type="button" class="button-reject" value="reject" onclick="openPopup('reason-popup', this)">
                                                    Reject</button>
                                            <?php elseif ($request['request_status'] === 'Approved'): ?>
                                                <button type="submit" class="button-checkout" name="action" value="checkout">
                                                    Check Out</button>
                                                <button type="button" class="button-cancel" value="cancel" onclick="openPopup('reason-popup', this)">
                                                    Cancel</button>
                                            <?php elseif (in_array($request['request_status'], ['Active', 'Overdue'])): ?>
                                                <button type="button" class="button-returned" onclick="this.closest('td').querySelector('dialog').showModal()">
                                                    Mark Returned</button>
                                            <?php elseif ($request['request_status'] === 'Under Maintenance'): ?>
                                                <button type="button" class="button-completed" onclick="this.closest('td').querySelector('dialog').showModal()">
                                                    Mark Completed</button>
                                            <?php endif; ?>
                                        </div>
                                    </form>
                                    
                                    <?php if (in_array($request['request_status'], ['Active', 'Overdue'])): ?>
                                        <!--MARK RETURNED-->
                                        <?php $units = $requestUnits[$request['request_id']]['Checked Out'] ?? []; ?>

                                        <dialog class="popup" closedby="any" onclose="this.querySelector('form').reset()">
                                            <form method="POST">
                                                <h3>Mark Returned</h3>
                                                <input type="hidden" name="request_id" value="<?= $request['request_id'] ?>">
                                                <p>Are any of the item/s damaged?</p>
                                                <!--accounts for items serializable-->
                                                <?php if ($units): ?>
                                                    <div class="popup-options">
                                                        <label>
                                                            <!--none selected by default, selecting others will clear it-->
                                                            <input type="checkbox" name="none_damaged" checked onchange="this.form.querySelectorAll('[name^=damaged_units]').forEach(u => u.checked = false); this.checked = true">
                                                            None
                                                        </label>
                                                        <!--checkbox for each other unit-->
                                                        <?php foreach ($units as $unit): ?>
                                                            <label>
                                                                <input type="checkbox" name="damaged_units[]" value="<?= $unit['unit_id'] ?>" onchange="this.form.none_damaged.checked = !this.form.querySelector('[name^=damaged_units]:checked')">
                                                                <?= htmlspecialchars($unit['serial_number']) ?>
                                                            </label>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php else: ?>
                                                <!--accounts for items tracked by count-->
                                                    <label for="damaged-<?= $request['request_id'] ?>">Damaged (out of <?= $request['quantity'] ?>)</label>
                                                    <input type="number" class="popup-input" id="damaged-<?= $request['request_id'] ?>" name="damaged_count" min="0" max="<?= $request['quantity'] ?>" value="0" required>
                                                <?php endif; ?>
                                                <div class="popup-buttons">
                                                    <button formmethod="dialog" formnovalidate class="button outline">Back</button>
                                                    <button type="submit" class="button" name="action" value="returned">Confirm</button>
                                                </div>
                                            </form>
                                        </dialog>
                                    
                                    <?php elseif ($request['request_status'] === 'Under Maintenance'): ?>
                                        <!--MARK COMPLETED-->
                                        <?php
                                        $units = $requestUnits[$request['request_id']]['Under Maintenance'] ?? [];
                                        $damaged = (int) ($damagedCounts[$request['request_id']] ?? 0);
                                        ?>

                                        <dialog class="popup" closedby="any" onclose="this.querySelector('form').reset()">
                                            <form method="POST">
                                                <h3>Mark Completed</h3>
                                                <input type="hidden" name="request_id" value="<?= $request['request_id'] ?>">
                                                <p>Outcome of the damaged item/s?</p>
                                                <!--accounts for items serializable-->
                                                <?php if ($units): ?>
                                                    <?php foreach ($units as $unit): ?>
                                                        <label><?= htmlspecialchars($unit['serial_number']) ?></label>
                                                        <div class="popup-options">
                                                            <!--fixed is selected by default-->
                                                            <label><input type="radio" name="retired_units[<?= $unit['unit_id'] ?>]" value="0" checked> Fixed (will be marked available)</label>
                                                            <label><input type="radio" name="retired_units[<?= $unit['unit_id'] ?>]" value="<?= $unit['unit_id'] ?>"> Retired</label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <!--accounts for items tracked by count where damage is 0 or 1-->
                                                <?php elseif ($damaged <= 1): ?>
                                                    <div class="popup-options">
                                                        <label><input type="radio" name="retired_count" value="0" checked> Fixed (will be marked available)</label>
                                                        <label><input type="radio" name="retired_count" value="1"> Retired</label>
                                                    </div>
                                                <!--accounts for items tracked by count where damage is more than 1-->
                                                <?php else: ?>
                                                    <!--number inputs auto-adjust so that it ALWAYS adds up to number of damaged items-->
                                                    <label for="fixed-<?= $request['request_id'] ?>">Fixed (will be marked available)</label>
                                                    <input type="number" class="popup-input" id="fixed-<?= $request['request_id'] ?>" name="fixed_count" min="0" max="<?= $damaged ?>" value="<?= $damaged ?>" required
                                                        oninput="this.form.retired_count.value = <?= $damaged ?> - this.value">
                                                    <label for="retired-<?= $request['request_id'] ?>">Retired</label>
                                                    <input type="number" class="popup-input" id="retired-<?= $request['request_id'] ?>" name="retired_count" min="0" max="<?= $damaged ?>" value="0" required
                                                        oninput="this.form.fixed_count.value = <?= $damaged ?> - this.value">
                                                <?php endif; ?>
                                                <div class="popup-buttons">
                                                    <button formmethod="dialog" formnovalidate class="button outline">Back</button>
                                                    <button type="submit" class="button" name="action" value="completed">Confirm</button>
                                                </div>
                                            </form>
                                        </dialog>

                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($requests)): ?>
                            <tr>
                                <td colspan="9">No requests found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!--pop up for cancel or reject asking for admin reason-->
            <dialog class="popup" id="reason-popup" closedby="any" onclose="this.querySelector('form').reset()">
                <form method="POST">
                    <h3></h3>
                    <input type="hidden" name="request_id">
                    <input type="hidden" name="action">
                    <label for="reason">Reason</label>
                    <input type="text" class="popup-input" id="reason" name="remark" maxlength="100" required>
                    <div class="popup-buttons">
                        <button formmethod="dialog" formnovalidate class="button outline">Back</button>
                        <button type="submit" class="button">Confirm</button>
                    </div>
                </form>
            </dialog>

        </main>
    </div>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
</body>
</html>