<form class="add_equipment-form" action="../php/admin_add_equipment.php" method="post">
    <input type="hidden" id="item_id" name="item_id">
    <div>
        <label for="tracking_type">Tracking Type</label>
        <select id="tracking_type" name="tracking_type" required>
            <option value="" disabled selected hidden>Select tracking type</option>
            <option value="Count">Count</option>
            <option value="Serialized">Serialized</option>
        </select>
    </div>
    <div>
        <label for="equipment_name">Equipment Name</label>
        <input type="text" id="equipment_name" name="equipment_name" required>
    </div>
    <div>
        <label for="equipment_location">Location</label>
        <select id="equipment_location" name="equipment_location" required>
            <option value="" disabled selected hidden>Select location</option>
            <option value="Chemistry lab">Chemistry lab</option>
            <option value="KA basement">KA basement</option>
        </select>
    </div>
    <div>
        <label for="equipment_category">Category</label>
        <select id="equipment_category" name="equipment_category" required>
            <option value="" disabled selected hidden>All</option>
            <option value="Glassware">Glassware</option>
            <option value="Electronics">Electronics</option>
            <option value="Instruments">Instruments</option>
        </select>
    </div>
    <div>
        <label for="total_quantity">Total Quantity</label>
        <input type="number" min="0" id="total_quantity" name="total_quantity" required disabled>
    </div>
    <div>
        <label for="under_maintenance_count">Under Maintenance Quantity</label>
        <input type="number" min="0" id="under_maintenance_count" name="under_maintenance_count" required disabled>
    </div>
    <div>
        <label for="retired_count">Retired Quantity</label>
        <input type="number" min="0" id="retired_count" name="retired_count" required disabled>
    </div>
    <!-- only shown when editing a serialized item: lists all of its units -->
    <div id="unit_picker" hidden>
        <label for="unit_id">Unit</label>
        <select id="unit_id" name="unit_id"></select>
    </div>
    <div>
        <label for="serial_number">Serial Number</label>
        <input type="text" id="serial_number" name="serial_number" required disabled>
    </div>
    <div>
        <label for="equipment_status">Status</label>
        <select id="equipment_status" name="equipment_status" required disabled>
            <option value="" disabled selected hidden>All</option>
            <option value="Available">Available</option>
            <option value="Checked Out">Checked Out</option>
            <option value="Under Maintenance">Under Maintenance</option>
            <option value="Retired">Retired</option>
        </select>
    </div>
    <div>
        <label for="unit_condition">Unit Condition</label>
        <input type="text" id="unit_condition" name="unit_condition" required disabled>
    </div>
    <div class="popup-buttons">
        <button type="button" class="button outline" onclick="this.closest('dialog').close()">Cancel</button>
        <button type="submit" class="button" id="submit-button" name="add_equipment">Add Equipment</button>
    </div>
</form>