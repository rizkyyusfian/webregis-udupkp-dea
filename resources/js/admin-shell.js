export function initializeAdminShell() {
    const shell = document.querySelector('[data-admin-shell]');
    if (!shell) return;

    const sidebar = shell.querySelector('[data-admin-sidebar]');
    const collapseToggle = shell.querySelector('[data-sidebar-toggle]');
    const mobileToggle = shell.querySelector('[data-sidebar-mobile-toggle]');
    const backdrop = shell.querySelector('[data-sidebar-backdrop]');
    const storageKey = 'admin-sidebar-collapsed';

    const setCollapsed = (collapsed) => {
        shell.dataset.sidebarState = collapsed ? 'collapsed' : 'expanded';
        collapseToggle?.setAttribute('aria-expanded', String(!collapsed));
        if (collapseToggle) {
            const label = collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar';
            collapseToggle.setAttribute('aria-label', label);
            collapseToggle.setAttribute('title', label);
        }
        try { localStorage.setItem(storageKey, String(collapsed)); } catch (_) {}
    };

    const setMobileOpen = (open) => {
        shell.toggleAttribute('data-mobile-sidebar-open', open);
        mobileToggle?.setAttribute('aria-expanded', String(open));
        if (backdrop) backdrop.hidden = !open;
        if (!open) mobileToggle?.focus();
    };

    try { setCollapsed(localStorage.getItem(storageKey) === 'true'); } catch (_) { setCollapsed(false); }
    collapseToggle?.addEventListener('click', () => setCollapsed(shell.dataset.sidebarState !== 'collapsed'));
    mobileToggle?.addEventListener('click', () => setMobileOpen(!shell.hasAttribute('data-mobile-sidebar-open')));
    backdrop?.addEventListener('click', () => setMobileOpen(false));
    sidebar?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
        if (window.matchMedia('(max-width: 991.98px)').matches) setMobileOpen(false);
    }));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && shell.hasAttribute('data-mobile-sidebar-open')) setMobileOpen(false);
    });
}
