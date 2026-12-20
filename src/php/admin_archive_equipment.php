<?php session_start();
require __DIR__ . '/connect.php';

//only admins can archive equipment
if (($_SESSION['role'] ?? '') !== 'admin' || !isset($_POST['archive_equipment'])) {
    header("Location: ../admin/catalog.php");
    exit();
}

$item_id = (int) ($_POST['item_id'] ?? 0);

//reserved or borrowed items can't be archived
$stmt = $conn->prepare("SELECT request.request_id FROM request
    JOIN current_request_status ON current_request_status.request_id = request.request_id
    WHERE request.item_id = ? AND current_request_status.request_status IN ('Approved', 'Active', 'Overdue')");
$stmt->bind_param("i", $item_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    header("Location: ../admin/catalog.php?error=borrowed");
    exit();
}

//archived items are hidden from catalog but stay in database (for past requests)
$stmt = $conn->prepare("UPDATE item SET is_archived = TRUE WHERE item_id = ?");
$stmt->bind_param("i", $item_id);
$stmt->execute();

header("Location: ../admin/catalog.php?success=archived");
exit();