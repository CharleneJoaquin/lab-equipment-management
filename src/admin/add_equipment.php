<form class="add_equipment-form">
    <div>
        <label for="tracking_type">Tracking Type</label>
        <select id="tracking_type">
            <option>Count</option>
            <option>Serialized</option>
        </select>
    </div>
    <div>
        <label for="equipment_name">Equipment Name</label>
        <input type="text" id="equipment_name">
    </div>
    <div>
        <label for="equipment_location">Location</label>
        <select id="equipment_location">
            <option>Chemistry lab</option>
            <option>KA basement</option>
        </select>
    </div>
    <div>
        <label for="equipment_category">Category</label>
        <select id="equipment_category">
            <option>All</option>
            <option>Glassware</option>
            <option>Electronics</option>
            <option>Instruments</option>
        </select>
    </div>
    <div>
        <label for="total_quantity">Total Quantity</label>
        <input type="text" id="total_quantity">
    </div>
    <div>
        <label for="under_maintenance_count">Under Maintenance Quantity</label>
        <input type="text" id="under_maintenance_count">
    </div>
    <div>
        <label for="retired_count">Retired Quantity</label>
        <input type="text" id="retired_count">
    </div>
    <div>
        <label for="serial_number">Serial Number</label>
        <input type="text" id="serial_number">
    </div>
    <div>
        <label for="equipment_status">Status</label>
        <select id="equipment_status">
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