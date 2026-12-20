<?php session_start();
require __DIR__ . '/connect.php';

//only admins can add equipment
if (($_SESSION['role'] ?? '') !== 'admin' || $_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['add_equipment'])) {
    header("Location: ../admin/catalog.php");
    exit();
}

$tracking_type = trim($_POST['tracking_type'] ?? '');
$equipment_name = trim($_POST['equipment_name'] ?? '');
$equipment_location = trim($_POST['equipment_location'] ?? '');
$equipment_category = trim($_POST['equipment_category'] ?? '');

if (
    $equipment_name === '' || $equipment_location === '' || $equipment_category === '' || !in_array($tracking_type, ['Count', 'Serialized'], true)
) {
    header("Location: ../admin/catalog.php?error=invalid");
    exit();
}

if ($tracking_type === 'Count') {
    $total_quantity = filter_var($_POST['total_quantity'] ?? null, FILTER_VALIDATE_INT);
    $under_maintenance_count = filter_var($_POST['under_maintenance_count'] ?? null, FILTER_VALIDATE_INT);
    $retired_count = filter_var($_POST['retired_count'] ?? null, FILTER_VALIDATE_INT);

    if (
        $total_quantity === false || $under_maintenance_count === false || $retired_count === false ||
        $total_quantity < 0 ||
        $under_maintenance_count < 0 ||
        $retired_count < 0 ||
        $total_quantity < $under_maintenance_count + $retired_count
    ) {
        header("Location: ../admin/catalog.php?error=invalid");
        exit();
    }
} else {
    $serial_number = trim($_POST['serial_number'] ?? '');
    $equipment_status = trim($_POST['equipment_status'] ?? '');
    $unit_condition = trim($_POST['unit_condition'] ?? '');
    $valid_statuses = ['Available', 'Checked Out', 'Under Maintenance', 'Retired'];

    if (
        $serial_number === '' ||
        $unit_condition === '' ||
        !in_array($equipment_status, $valid_statuses, true)
    ) {
        header("Location: ../admin/catalog.php?error=invalid");
        exit();
    }
}

$transaction_started = false;
try {
    $conn->begin_transaction();
    $transaction_started = true;

    if ($tracking_type === 'Count') {
        $stmt = $conn->prepare(
            "INSERT INTO item (tracking_type, item_name, location, category, total_quantity, under_maintenance_count, retired_count)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "ssssiii",
            $tracking_type,
            $equipment_name,
            $equipment_location,
            $equipment_category,
            $total_quantity,
            $under_maintenance_count,
            $retired_count
        );
        $stmt->execute();
    } else {
        $item_total = 1;
        $item_stmt = $conn->prepare(
            "INSERT INTO item (tracking_type, item_name, location, category, total_quantity)
             VALUES (?, ?, ?, ?, ?)"
        );
        $item_stmt->bind_param(
            "ssssi",
            $tracking_type,
            $equipment_name,
            $equipment_location,
            $equipment_category,
            $item_total
        );
        $item_stmt->execute();

        $item_id = $conn->insert_id;
        $unit_stmt = $conn->prepare(
            "INSERT INTO serialized_unit (item_id, serial_number, item_status, unit_condition)
             VALUES (?, ?, ?, ?)"
        );
        $unit_stmt->bind_param(
            "isss",
            $item_id,
            $serial_number,
            $equipment_status,
            $unit_condition
        );
        $unit_stmt->execute();
    }

    $conn->commit();
    header("Location: ../admin/catalog.php?success=added");
    exit();
} catch (mysqli_sql_exception $e) {
    if ($transaction_started) {
        $conn->rollback();
    }
    error_log('Adding equipment failed: ' . $e->getMessage());
    header("Location: ../admin/catalog.php?error=failed");
    exit();
}
