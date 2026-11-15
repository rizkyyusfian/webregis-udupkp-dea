export function initializeAdminShell() {
    const shell = document.querySelector('[data-admin-shell]');
    if (!shell) return;

    const sidebar = shell.querySelector('[data-admin-sidebar]');
    const collapseToggle = shell.querySelector('[data-sidebar-toggle]');
    const mobileToggle = shell.querySelector('[data-sidebar-mobile-toggle]');
    const backdrop = shell.querySelector('[data-sidebar-backdrop]');
    const storageKey = 'admin-sidebar-collapsed';
    const mobileViewport = window.matchMedia('(max-width: 991.98px)');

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
        const wasOpen = shell.hasAttribute('data-mobile-sidebar-open');
        open = mobileViewport.matches && open;
        shell.toggleAttribute('data-mobile-sidebar-open', open);
        mobileToggle?.setAttribute('aria-expanded', String(open));
        if (backdrop) backdrop.hidden = !open;
        if (sidebar) sidebar.inert = mobileViewport.matches && !open;
        shell.querySelector('main').inert = open;
        shell.querySelector('.admin-topbar-actions').inert = open;
        if (open) sidebar?.querySelector('a')?.focus();
        else if (wasOpen) mobileToggle?.focus();
    };

    try { setCollapsed(localStorage.getItem(storageKey) === 'true'); } catch (_) { setCollapsed(false); }
    setMobileOpen(false);
    mobileViewport.addEventListener('change', () => setMobileOpen(false));
    collapseToggle?.addEventListener('click', () => setCollapsed(shell.dataset.sidebarState !== 'collapsed'));
    mobileToggle?.addEventListener('click', () => setMobileOpen(!shell.hasAttribute('data-mobile-sidebar-open')));
    backdrop?.addEventListener('click', () => setMobileOpen(false));
    sidebar?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
        if (window.matchMedia('(max-width: 991.98px)').matches) setMobileOpen(false);
    }));
    document.addEventListener('keydown', (event) => {
        if (!shell.hasAttribute('data-mobile-sidebar-open')) return;
        if (event.key === 'Escape') setMobileOpen(false);
        if (event.key === 'Tab') {
            const targets = [...sidebar.querySelectorAll('a, button')].filter((element) => element.getClientRects().length);
            const first = targets[0];
            const last = targets.at(-1);
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last?.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first?.focus();
            }
        }
    });
}
