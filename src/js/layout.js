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
document.addEventListener("DOMContentLoaded", function () {
    //initialize lucide icons if lucide is loaded
    if (window.lucide) {
        lucide.createIcons();
    }

    //initialize sidebar, user menu, and add equipment panel
    setUpSidebar();
    setUpUserMenu();
    setUpAddEquipmentPanel();
});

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