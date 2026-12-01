document.querySelectorAll('[data-map-dialog]').forEach((dialog) => {
    const openButton = document.querySelector('[data-map-open]');
    const closeButton = dialog.querySelector('[data-map-close]');
    let opener = null;

    openButton?.addEventListener('click', () => {
        opener = openButton;
        dialog.showModal();
        closeButton?.focus();
    });

    closeButton?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => {
        opener?.focus();
        opener = null;
    });
});
