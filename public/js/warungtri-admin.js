document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('.admin-sidebar');
    const toggle = document.querySelector('.admin-menu-toggle');
    const closeButton = document.querySelector('[data-admin-sidebar-close]');
    const backdrop = document.querySelector('[data-admin-sidebar-backdrop]');
    const mobileBreakpoint = window.matchMedia('(max-width: 760px)');

    const setSidebarOpen = (isOpen) => {
        sidebar?.classList.toggle('is-open', isOpen);
        backdrop?.classList.toggle('is-open', isOpen);
        document.body.classList.toggle('admin-menu-open', isOpen);
        toggle?.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        toggle?.setAttribute('aria-label', isOpen ? 'Tutup navigasi admin' : 'Buka navigasi admin');
    };

    toggle?.addEventListener('click', () => {
        setSidebarOpen(!sidebar?.classList.contains('is-open'));
    });

    closeButton?.addEventListener('click', () => setSidebarOpen(false));
    backdrop?.addEventListener('click', () => setSidebarOpen(false));

    document.querySelectorAll('.admin-nav a').forEach((link) => {
        link.addEventListener('click', () => {
            if (mobileBreakpoint.matches) {
                setSidebarOpen(false);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar?.classList.contains('is-open')) {
            setSidebarOpen(false);
            toggle?.focus();
        }
    });

    mobileBreakpoint.addEventListener('change', (event) => {
        if (!event.matches) {
            setSidebarOpen(false);
        }
    });

    document.querySelectorAll('[data-confirm]').forEach((element) => {
        element.addEventListener('click', (event) => {
            if (!window.confirm(element.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
});
