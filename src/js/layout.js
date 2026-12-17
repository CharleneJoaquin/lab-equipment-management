const SIDEBAR_KEY = "lends-sidebar-collapsed";
const root = document.documentElement;

//gets current state
function loadCollapsed() {
    try {
        return localStorage.getItem(SIDEBAR_KEY) === "true";
    } catch {}
}

//saves current state
function saveCollapsed(collapsed) {
    try {
        localStorage.setItem(SIDEBAR_KEY, String(collapsed));
    } catch {}
}

root.classList.toggle("sidebar-collapsed", loadCollapsed());

//runs as soon as the page loads
function initializePage() {
    //initialize lucide icons if lucide is loaded
    if (window.lucide) {
        lucide.createIcons();
    }

    //initialize sidebar and user menu 
    setUpSidebar();
    setUpUserMenu();
    //initialize add equipment panel and tracking fields in admin_add_equipment
    setUpAddEquipmentPanel();
    setUpTrackingFields();
    //updates appropriate input fields in user catalog.php for reservation date and time
    updateReservationDateMin();
    updateEndTime();
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initializePage);
} else {
    initializePage();
}

function setUpSidebar() {
    const toggle = document.getElementById("sidebar-toggle");
    if (!toggle) return;

    toggle.addEventListener("click", function () {
        const collapsed = root.classList.toggle("sidebar-collapsed");
        saveCollapsed(collapsed);
    });
}

function setUpUserMenu() {
    const button = document.getElementById("user-menu-button");
    const list = document.getElementById("user-menu-list");
    if (!button || !list) return;

    const menu = button.parentElement;

    button.addEventListener("click", function () {
        list.hidden = !list.hidden;
    });

    document.addEventListener("click", function (event) {
        if (!menu.contains(event.target)) {
            list.hidden = true;
        }
    });
}

// Toggles the visibility of the add equipment panel and focuses on the first input field when expanded
function setUpAddEquipmentPanel() {
    const button = document.getElementById("add-equipment-toggle");
    const panel = document.getElementById("add-equipment-panel");
    if (!button || !panel) return;

    button.addEventListener("click", function () {
        const isExpanded = button.getAttribute("aria-expanded") === "true";
        button.setAttribute("aria-expanded", String(!isExpanded));
        panel.hidden = isExpanded;

        if (!isExpanded) {
            const firstInput = panel.querySelector("input, select");
            if (firstInput) firstInput.focus();
        }
    });
}

// Disables input fields based on the selected tracking type in admin_add_equipment (Serialized or Count)
function setUpTrackingFields() {
    const trackingType = document.getElementById("tracking_type");
    if (!trackingType) return;

    const serializedFields = [
        document.getElementById("serial_number"),
        document.getElementById("equipment_status"),
        document.getElementById("unit_condition")
    ];
    const quantityFields = [
        document.getElementById("total_quantity"),
        document.getElementById("under_maintenance_count"),
        document.getElementById("retired_count")
    ];

    function updateFields() {
        const isSerialized = trackingType.value === "Serialized";
        const isCount = trackingType.value === "Count";

        serializedFields.forEach(function (field) {
            if (field) field.disabled = !isSerialized;
        });
        quantityFields.forEach(function (field) {
            if (field) field.disabled = !isCount;
        });
    }

    trackingType.addEventListener("change", updateFields);
    updateFields();
}

// Updates the minimum date for the reservation date input to be at least 1 day later than today
function updateReservationDateMin() {
    const reqDateInput = document.getElementById("req_date");
    if (!reqDateInput) return;

    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    reqDateInput.min = tomorrow.toISOString().split("T")[0];
}

// Updates the end time input based on the selected start time to ensure it is at least 30 minutes later and within the allowed range
function updateEndTime() {
    const startTimeInput = document.getElementById("time_start");
    const endTimeInput = document.getElementById("time_end");
    if (!startTimeInput || !endTimeInput) return;
    
    const startTime = startTimeInput.value;
    if (startTime) {
        const [hours, minutes] = startTime.split(":").map(Number);
        const endDate = new Date();
        endDate.setHours(hours, minutes + 30); // Add 30 minutes
        endTimeInput.min = endDate.toTimeString().slice(0, 5);
    }
}