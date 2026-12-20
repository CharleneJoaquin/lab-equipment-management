<?php session_start();
require __DIR__ . '/connect.php';

//only admins can edit equipment
if (($_SESSION['role'] ?? '') !== 'admin' || !isset($_POST['edit_equipment'])) {
    header("Location: ../admin/catalog.php");
    exit();
}

$item_id = $_POST['item_id'];
$name = $_POST['equipment_name'];
$location = $_POST['equipment_location'];
$category = $_POST['equipment_category'];

//BY COUNT error checking, total cant be less than borrowed, under maintenance and retired units
if (!isset($_POST['unit_id'])) {
    $total = (int) $_POST['total_quantity'];
    $maintenance = (int) $_POST['under_maintenance_count'];
    $retired = (int) $_POST['retired_count'];

    $stmt = $conn->prepare("SELECT checked_out FROM item_availability WHERE item_id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $borrowed = $stmt->get_result()->fetch_assoc()['checked_out'];

    if ($maintenance < 0 || $retired < 0 || $total < $borrowed + $maintenance + $retired) {
        header("Location: ../admin/catalog.php?error=quantity");
        exit();
    }
}

try {
    //nothing is saved until commit
    $conn->begin_transaction();

    //update the details that all items have
    $stmt = $conn->prepare("UPDATE item SET item_name = ?, location = ?, category = ? WHERE item_id = ?");
    $stmt->bind_param("sssi", $name, $location, $category, $item_id);
    $stmt->execute();

    if (isset($_POST['unit_id'])) {
        //SERIALIZED
        $unit_id = $_POST['unit_id'];
        $serial_number = $_POST['serial_number'];
        $status = $_POST['equipment_status'];
        $condition = $_POST['unit_condition'];

        if ($unit_id === 'new') {
            //add unit and increase the total
            $stmt = $conn->prepare("INSERT INTO serialized_unit (item_id, serial_number, item_status, unit_condition) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $item_id, $serial_number, $status, $condition);
            $stmt->execute();

            $stmt = $conn->prepare("UPDATE item SET total_quantity = total_quantity + 1 WHERE item_id = ?");
            $stmt->bind_param("i", $item_id);
            $stmt->execute();
        } else {
            //update selected unit
            $stmt = $conn->prepare("UPDATE serialized_unit SET serial_number = ?, item_status = ?, unit_condition = ? WHERE unit_id = ?");
            $stmt->bind_param("sssi", $serial_number, $status, $condition, $unit_id);
            $stmt->execute();
        }
    } else {
        //BY COUNT update the quantities
        $stmt = $conn->prepare("UPDATE item SET total_quantity = ?, under_maintenance_count = ?, retired_count = ? WHERE item_id = ?");
        $stmt->bind_param("iiii", $total, $maintenance, $retired, $item_id);
        $stmt->execute();
    }

    $conn->commit();
    header("Location: ../admin/catalog.php?success=edited");
} catch (mysqli_sql_exception $e) {
    //try catch error handling (ex. when item name is alr in use)
    error_log('Editing equipment failed: ' . $e->getMessage());
    header("Location: ../admin/catalog.php?error=failed");
}
exit();
