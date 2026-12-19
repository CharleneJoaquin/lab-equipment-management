<?php session_start();
if (!isset($_SESSION["email"])) {
    header("Location: ../index.php");
    exit();
}
require __DIR__ . '/../php/connect.php';

// Handle user's own cancel request
if (isset($_POST['cancel_request_id'])) {
    $cancelId = (int) $_POST['cancel_request_id'];
    $email = $_SESSION['email'];

    $stmt = $conn->prepare(
        "SELECT r.request_id, crs.request_status
         FROM request r
         JOIN regular_user ru ON ru.user_id = r.user_id
         JOIN current_request_status crs ON crs.request_id = r.request_id
         WHERE r.request_id = ? AND ru.email = ?"
    );
    $stmt->bind_param('is', $cancelId, $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row && in_array($row['request_status'], ['Pending', 'Approved'], true)) {
        $seqStmt = $conn->prepare(
            "SELECT COALESCE(MAX(status_sequence), 0) + 1 AS next_seq
             FROM request_status WHERE request_id = ?"
        );
        $seqStmt->bind_param('i', $cancelId);
        $seqStmt->execute();
        $nextSeq = (int) $seqStmt->get_result()->fetch_assoc()['next_seq'];

        $insStmt = $conn->prepare(
            "INSERT INTO request_status (request_id, status_sequence, admin_id, request_status, remark)
             VALUES (?, ?, NULL, 'Cancelled', 'Cancelled by requester')"
        );
        $insStmt->bind_param('ii', $cancelId, $nextSeq);
        $insStmt->execute();

        header('Location: request.php');
        exit();
    }
}

$statement = $conn->prepare("SELECT * FROM my_request_details WHERE email = ? ORDER BY request_id DESC");
$statement->bind_param("s", $_SESSION['email']);
$statement->execute();
$requests = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LENDS - My Requests</title>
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
                <span class="sidebar-label">My Requests</span>
            </a>
        </nav>
 
        <main class="user-page">
 
            <h2 class="page-title">My Requests</h2>
            <p class="muted">List of the current and past requests you have.</p>
 
            <div class="table-box">
                <table>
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
                        <?php foreach ($requests as $request): ?>
                            <tr>
                                <td><?= htmlspecialchars($request['item_name'])?></td>
                                <td><?= htmlspecialchars($request['quantity'])?></td>
                                <!--Month ##, ####-->
                                <td><?= date('M d, Y', strtotime($request['date']))?></td>
                                <!--##:##-##:##-->
                                <td>
                                    <?php [$start, $end] = explode('-', $request['timeslot']); ?>
                                    <?= date('G:i', strtotime($start))?>-<?= date('G:i', strtotime($end))?>
                                </td>
                                <td>
                                    <!--different classes per status (Under Maintenance would be under-maintenance) | used for styling different status tags-->
                                    <span class="status <?= strtolower(str_replace(' ', '-', $request['request_status']))?>">
                                        <?= htmlspecialchars($request['request_status'])?>
                                    </span>
                                </td>
                                <!--"-" if no remark from admin-->
                                <td><?= htmlspecialchars($request['remark'] ?? '-')?></td>
                                <td>
                                    <!--cancel only when status is pending or approved-->
                                    <?php if (in_array($request['request_status'], ['Pending', 'Approved'])): ?>
                                        <form method="POST" action="request.php" style="display:inline">
                                        <input type="hidden" name="cancel_request_id" value="<?= htmlspecialchars($request['request_id']) ?>">
                                        <button type="submit" class="button cancel"
                                            onclick="return confirm('Cancel this request?')">Cancel</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($requests)): ?>
                            <tr>
                                <td colspan="7">You have no requests yet.</td>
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
 