// Use for destructive action buttons like reject, cancel, or delete
document.addEventListener('click', function (event) {
    const link = event.target.closest('a[data-confirm]');
    if (!link) return;

    const message = link.getAttribute('data-confirm');
    if (!confirm(message)) {
        event.preventDefault();
    }
});