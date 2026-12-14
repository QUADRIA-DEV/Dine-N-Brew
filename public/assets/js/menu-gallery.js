(() => {
    const modal = document.querySelector('#cafe-menu');
    if (!modal) return;

    const body = modal.querySelector('.modal-body');
    const gallery = modal.querySelector('[data-menu-gallery]');
    const enlarged = modal.querySelector('[data-menu-enlarged]');
    const image = enlarged.querySelector('img');
    const back = enlarged.querySelector('[data-menu-back]');
    const close = modal.querySelector('[data-bs-dismiss="modal"]');
    let opener;
    let galleryScroll = 0;

    gallery.addEventListener('click', event => {
        const link = event.target.closest('.menu-photo');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        opener = link;
        galleryScroll = body.scrollTop;
        image.alt = link.querySelector('img').alt;
        image.src = link.href;
        gallery.hidden = true;
        enlarged.hidden = false;
        body.scrollTop = 0;
        back.focus({ preventScroll: true });
    });

    function showGallery() {
        enlarged.hidden = true;
        gallery.hidden = false;
        image.removeAttribute('src');
    }

    back.addEventListener('click', () => {
        showGallery();
        body.scrollTop = galleryScroll;
        opener?.focus({ preventScroll: true });
        opener = null;
    });

    modal.addEventListener('shown.bs.modal', () => close.focus({ preventScroll: true }));
    modal.addEventListener('hidden.bs.modal', () => {
        showGallery();
        opener = null;
        body.scrollTop = 0;
    });
})();
