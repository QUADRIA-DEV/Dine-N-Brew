export function createDetailDrawer(element) {
    if (!element || !window.bootstrap?.Offcanvas) return null;

    const panel = window.bootstrap.Offcanvas.getOrCreateInstance(element);
    const title = element.querySelector('[data-admin-drawer-title]');
    const body = element.querySelector('.offcanvas-body');
    const close = element.querySelector('[data-bs-dismiss="offcanvas"]');
    let opener;
    element.addEventListener('shown.bs.offcanvas', () => close.focus());
    element.addEventListener('hidden.bs.offcanvas', () => {
        if (opener?.isConnected && opener.getClientRects().length) opener.focus({ preventScroll: true });
        opener = null;
    });

    return {
        element,
        title,
        body,
        show(trigger) {
            opener = trigger;
            body.scrollTop = 0;
            panel.show(trigger);
        },
    };
}
