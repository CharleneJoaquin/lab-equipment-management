<?php session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit();
}
require __DIR__ . '/../php/connect.php';
$category = $_GET['category'] ?? 'All';
if ($category === '') {
    $category = 'All';
}

$locations = ['Chemistry lab', 'KA basement'];
$statuses = ['Available', 'All borrowed', 'Maintenance', 'Unavailable'];

//read filters
$id = trim($_GET['id'] ?? '');
$name = trim($_GET['name'] ?? '');
$location = $_GET['location'] ?? 'All';
$category = $_GET['category'] ?? 'All';
$status = $_GET['status'] ?? 'All';

if ($location !== 'All' && !in_array($location, $locations, true)) {
    $location = 'All';
}
if ($status !== 'All' && !in_array($status, $statuses, true)) {
    $status = 'All';
}
if ($category === '') {
    $category = 'All';
}

$id_value = filter_var($id, FILTER_VALIDATE_INT);

// build query
$sql = "SELECT * FROM item_availability WHERE is_archived = FALSE";
$types  = "";
$params = [];

if ($id !== '' && $id_value !== false) {
    $sql .= " AND item_id = ?";
    $types   .= "i";
    $params[] = $id_value;
}
if ($name !== '') {
    $sql .= " AND item_name LIKE ?";
    $types   .= "s";
    $params[] = "%$name%";
}
if ($location !== 'All') {
    $sql .= " AND location = ?";
    $types   .= "s";
    $params[] = $location;
}
if ($category !== 'All') {
    $sql .= " AND category = ?";
    $types   .= "s";
    $params[] = $category;
}


if ($status === 'Available') {
    $sql .= " AND available > 0";
} elseif ($status === 'All borrowed') {
    $sql .= " AND available <= 0 AND checked_out > 0";
} elseif ($status === 'Maintenance') {
    $sql .= " AND under_maintenance > 0";
} elseif ($status === 'Unavailable') {
    $sql .= " AND available <= 0";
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

//serialized units of each item, used to fill the edit pop-up
$units = [];
foreach ($conn->query("SELECT * FROM serialized_unit ORDER BY serial_number")->fetch_all(MYSQLI_ASSOC) as $unit) {
    $units[$unit['item_id']][] = $unit;
}

//error and succes messages
$errors = ['invalid' => "Error. Please fill in all fields, and use 0 or more for quantity.",
    'quantity' => "Error. The total cannot be less than borrowed, under maintenance and retired units.",
    'borrowed' => "Error. Equipment is currently reserved or borrowed.",
    'failed' => "Error. Name or serial number may already be in use.",];

$successes = ['added' => "Equipment added.", 'edited' => "Changes saved.", 'archived' => "Equipment archived."];
$error = $errors[$_GET['error'] ?? ''] ?? '';
$success = $successes[$_GET['success'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> LENDS - Admin Equipment Catalog</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/admin.css">
    <script src="../js/layout.js?v=<?= filemtime(__DIR__ . '/../js/layout.js') ?>" defer></script>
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
            <a href="catalog.php" class="active">
                <i data-lucide="package"></i>
                <span class="sidebar-label">Equipment Catalog</span>
            </a>
            <a href="request.php">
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
                    <h2>Equipment Catalog</h2>
                    <p class="muted">Manage the lab equipment.</p>
                </div>
                <!-- opens the add equipment pop-up -->
                <button type="button" class="button" id="add-equipment-toggle" onclick="openEquipmentDialog()">+ Add equipment</button>
            </div>

            <?php if ($error): ?><p class="form-error" role="alert"><?= $error ?></p><?php endif; ?>
            <?php if ($success): ?><p class="form-success" role="status"><?= $success ?></p><?php endif; ?>
 
            <form class="filters" method="get">
                <div>
                    <label for="id">ID</label>
                    <input type="number" min="1" id="id" name="id" value="<?= htmlspecialchars($id) ?>">
                </div>
                <div>
                    <label for="name">Equipment</label>
                    <input type="text" id="name" name="name" value="<?= htmlspecialchars($name) ?>">
                </div>
                <div>
                    <label for="location">Location</label>
                    <select id="location" name="location">
                        <option value="All" <?= $location === 'All' ? 'selected' : '' ?>>All</option>
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?= htmlspecialchars($loc) ?>" <?= $loc === $location ? 'selected' : '' ?>>
                                <?= htmlspecialchars($loc) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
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
                    <a href="catalog.php" class="button outline">Clear search</a>
                </div>
            </form>
            <dialog class="popup" id="add-equipment-dialog" closedby="any">
                <h3>Add Equipment</h3>
                <?php require __DIR__ . "/add_equipment.php"; ?>
            </dialog>
 
            <!-- table -->
            <div class="table-box">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Equipment</th>
                            <th>Location</th>
                            <th>Category</th>
                            <th>Tracking</th>
                            <th>Total</th>
                            <th>Available</th>
                            <th>Checked out</th>
                            <th>Retired</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['item_id'])?></td>
                                <td><?= htmlspecialchars($item['item_name'])?></td>
                                <td><?= htmlspecialchars($item['location'])?></td>
                                <td><?= htmlspecialchars($item['category'])?></td>
                                <td><span class="tracking"><?= $item['tracking_type'] === 'Serialized' ? 'Serialized' : 'By count' ?></span></td>
                                <td><?= htmlspecialchars($item['total_quantity'])?></td>
                                <td><?= htmlspecialchars($item['available'])?></td>
                                <td><?= htmlspecialchars($item['checked_out'])?></td>
                                <td><?= htmlspecialchars($item['retired'])?></td>

                                <td>
                                    <div class="actions">
                                        <a href="#" class="icon-button" title="Edit" aria-label="Edit"
                                           data-item="<?= htmlspecialchars(json_encode($item + ['units' => $units[$item['item_id']] ?? []])) ?>"
                                           onclick="openEquipmentDialog(JSON.parse(this.dataset.item)); return false;"><i data-lucide="pencil"></i></a>
                                        <a href="#" class="icon-button delete" title="Archive" aria-label="Archive"
                                           onclick="this.closest('td').querySelector('dialog').showModal(); return false;"><i data-lucide="archive"></i></a>
                                    </div>

                                    <!--ARCHIVE-->
                                    <dialog class="popup" closedby="any">
                                        <form method="POST" action="../php/admin_archive_equipment.php">
                                            <h3>Archive Equipment</h3>
                                            <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                                            <p>Remove <?= htmlspecialchars($item['item_name']) ?> from the catalog?</p>
                                            <div class="popup-buttons">
                                                <button formmethod="dialog" formnovalidate class="button outline">Back</button>
                                                <button type="submit" class="button" name="archive_equipment">Confirm</button>
                                            </div>
                                        </form>
                                    </dialog>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="10">No equipment found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>

    <!--for icons-->
    <script src="https://unpkg.com/lucide@0.469.0"></script>
    <!--opens the equipment pop-up with item values-->
    <script>
        function openEquipmentDialog(item) {
            const dialog = document.getElementById('add-equipment-dialog');
            const form = dialog.querySelector('form');
            const fields = form.elements;
            const submit = document.getElementById('submit-button');

            form.reset();
            form.action = item ? '../php/admin_edit_equipment.php' : '../php/admin_add_equipment.php';
            dialog.querySelector('h3').textContent = item ? 'Edit Equipment' : 'Add Equipment';
            submit.textContent = item ? 'Save' : 'Add Equipment';
            submit.name = item ? 'edit_equipment' : 'add_equipment';
            const units = item ? item.units : [];
            fields.unit_id.innerHTML = '';
            units.forEach(unit => fields.unit_id.add(new Option(unit.serial_number + ' (' + unit.item_status + ')', unit.unit_id)));
            //option to add new serialized unit
            const newUnit = {serial_number: '', item_status: 'Available', unit_condition: ''};
            if (units.length) fields.unit_id.add(new Option('+ Add new unit', 'new'));
            fields.unit_id.onchange = () => fillUnit(units[fields.unit_id.selectedIndex] || newUnit);
            document.getElementById('unit_picker').hidden = units.length === 0;

            function fillUnit(unit) {
                fields.serial_number.value = unit.serial_number;
                fields.equipment_status.value = unit.item_status;
                fields.unit_condition.value = unit.unit_condition;
            }

            if (item) {
                fields.item_id.value = item.item_id;
                fields.tracking_type.value = item.tracking_type;
                fields.equipment_name.value = item.item_name;
                fields.equipment_location.value = item.location;
                fields.equipment_category.value = item.category;
                fields.total_quantity.value = item.total_quantity;
                fields.under_maintenance_count.value = item.under_maintenance_count;
                fields.retired_count.value = item.retired_count;
                if (units.length) fillUnit(units[0]);
                if (fields.equipment_category.value !== item.category) {
                    fields.equipment_category.add(new Option(item.category));
                    fields.equipment_category.value = item.category;
                }
            }
            // tracking type can't be changed when editing
            fields.tracking_type.disabled = !!item;
            // turns on the fields for the selected tracking type
            fields.tracking_type.dispatchEvent(new Event('change'));
            dialog.showModal();
        }
    </script>
</body>
</html>