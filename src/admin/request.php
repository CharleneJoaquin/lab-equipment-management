<?php session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit();
}
require __DIR__ . '/../php/connect.php';

// Handle request actions (approve, reject, checkout, cancel, returned, completed)
$actionError = null;
if (isset($_POST['action'], $_POST['request_id'])) {
    $requestId = (int) $_POST['request_id'];
    $action = $_POST['action'];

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
            $statusStmt = $conn->prepare(
                "SELECT request_status FROM current_request_status WHERE request_id = ?"
            );
            $statusStmt->bind_param('i', $requestId);

            if (!$statusStmt->execute()) {
                $actionError = 'Could not check the current request status.';
            } else {
                $current = $statusStmt->get_result()->fetch_assoc();
                if (!$current || !in_array($current['request_status'], $allowedStatuses, true)) {
                    $actionError = "This action is not available for the request's current status.";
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
                             (request_id, status_sequence, admin_id, request_status)
                             VALUES (?, ?, ?, ?)"
                        );
                        $insertStmt->bind_param('iiis', $requestId, $nextSequence, $adminId, $newStatus);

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

// Fetch all requests with the latest status and user details
$requests = $conn->query(
    "SELECT * FROM request_details ORDER BY request_id"
)->fetch_all(MYSQLI_ASSOC);

if (!$requests) {
    $requests = [];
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
                <p role="alert"><?= htmlspecialchars($actionError) ?></p>
            <?php endif; ?>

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
                                                <button type="submit" class="button-reject" name="action" value="reject">
                                                    Reject</button>
                                            <?php elseif ($request['request_status'] === 'Approved'): ?>
                                                <button type="submit" class="button-checkout" name="action" value="checkout">
                                                    Check Out</button>
                                                <button type="submit" class="button-cancel" name="action" value="cancel">
                                                    Cancel</button>
                                            <?php elseif (in_array($request['request_status'], ['Active', 'Overdue'])): ?>
                                                <button type="submit" class="button-returned" name="action" value="returned">
                                                    Mark Returned</button>
                                            <?php elseif ($request['request_status'] === 'Under Maintenance'): ?>
                                                <button type="submit" class="button-completed" name="action" value="completed">
                                                    Mark Completed</button>
                                            <?php endif; ?>
                                        </div>
                                    </form>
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

        </main>
    </div>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
</body>
</html>