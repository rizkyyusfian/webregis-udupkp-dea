export function initializePwa() {
    if (!window.isSecureContext || !('serviceWorker' in navigator)) return;

    const register = () => navigator.serviceWorker.register('/sw.js').catch(() => {
        // Installation is optional; the online application remains usable.
    });
    if (document.readyState === 'complete') register();
    else window.addEventListener('load', register, { once: true });

    const panel = document.querySelector('[data-pwa-install]');
    if (!panel) return;
    const button = panel.querySelector('button');
    const instructions = panel.querySelector('[data-pwa-ios]');
    const status = panel.querySelector('[role="status"]');
    const standalone = window.matchMedia('(display-mode: standalone)');
    const installed = () => standalone.matches || navigator.standalone === true;
    const ios = /iPad|iPhone|iPod/.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    let installPrompt;

    const update = () => {
        panel.hidden = installed() || (!installPrompt && !ios);
        button.hidden = !installPrompt;
        instructions.hidden = !ios || !!installPrompt;
    };
    window.addEventListener('beforeinstallprompt', (event) => {
        if (installed()) return;
        event.preventDefault();
        installPrompt = event;
        update();
    });
    window.addEventListener('appinstalled', () => {
        installPrompt = null;
        panel.hidden = true;
    });
    standalone.addEventListener('change', update);
    button.addEventListener('click', async () => {
        if (!installPrompt) return;
        button.disabled = true;
        try {
            await installPrompt.prompt();
            await installPrompt.userChoice;
        } catch {
            status.textContent = 'Pemasangan belum tersedia. Anda tetap dapat menggunakan layanan melalui browser.';
        } finally {
            installPrompt = null;
            button.disabled = false;
            update();
            if (status.textContent && !installed()) panel.hidden = false;
        }
    });
    update();
}
