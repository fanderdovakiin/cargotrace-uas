document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('sidebar-toggle');
    const backdrop = document.getElementById('sidebar-backdrop');

    const setOpen = (open) => {
        document.body.classList.toggle('mobile-nav-open', open);
        backdrop?.classList.toggle('hidden', !open);
    };

    toggle?.addEventListener('click', () => setOpen(!document.body.classList.contains('mobile-nav-open')));
    backdrop?.addEventListener('click', () => setOpen(false));

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
});