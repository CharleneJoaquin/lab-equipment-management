<form class="add_equipment-form">
    <div>
        <label for="tracking_type">Tracking Type</label>
        <select id="tracking_type" required>
            <option value="" disabled selected hidden>Select tracking type</option>
            <option value="Count">Count</option>
            <option value="Serialized">Serialized</option>
        </select>
    </div>
    <div>
        <label for="equipment_name">Equipment Name</label>
        <input type="text" id="equipment_name" required>
    </div>
    <div>
        <label for="equipment_location">Location</label>
        <select id="equipment_location" required>
            <option>Chemistry lab</option>
            <option>KA basement</option>
        </select>
    </div>
    <div>
        <label for="equipment_category">Category</label>
        <select id="equipment_category" required>
            <option>All</option>
            <option>Glassware</option>
            <option>Electronics</option>
            <option>Instruments</option>
        </select>
    </div>
    <div>
        <label for="total_quantity">Total Quantity</label>
        <input type="text" id="total_quantity" required disabled>
    </div>
    <div>
        <label for="checked_out_count">Checked Out Quantity</label>
        <input type="text" id="checked_out_count" required disabled>
    </div>
    <div>
        <label for="under_maintenance_count">Under Maintenance Quantity</label>
        <input type="text" id="under_maintenance_count" required disabled>
    </div>
    <div>
        <label for="retired_count">Retired Quantity</label>
        <input type="text" id="retired_count" required disabled>
    </div>
    <div>
        <label for="serial_number">Serial Number</label>
        <input type="text" id="serial_number" required disabled>
    </div>
    <div>
        <label for="equipment_status">Status</label>
        <select id="equipment_status" required disabled>
            <option>All</option>
            <option>Available</option>
            <option>All borrowed</option>
            <option>Maintenance</option>
            <option>Unavailable</option>
        </select>
    </div>
    <div class="add-buttons">
        <button type="button" class="button">Add Equipment</button>
    </div>
</form>