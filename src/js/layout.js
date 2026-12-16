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

    //initialize sidebar and user menu
    setUpSidebar();
    setUpUserMenu();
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