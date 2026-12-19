<?php session_start();
require __DIR__ . '/connect.php';

//only admins can archive equipment
if (($_SESSION['role'] ?? '') !== 'admin' || !isset($_POST['archive_equipment'])) {
    header("Location: ../admin/catalog.php");
    exit();
}

$item_id = (int) ($_POST['item_id'] ?? 0);

//archived items are hidden from catalog but stay in database (for past requests)
$stmt = $conn->prepare("UPDATE item SET is_archived = TRUE WHERE item_id = ?");
$stmt->bind_param("i", $item_id);
$stmt->execute();

header("Location: ../admin/catalog.php?success=archived");
exit();