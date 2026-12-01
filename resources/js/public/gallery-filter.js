// Filter work albums and navigate their photos in an accessible native dialog.
document.querySelectorAll('[data-gallery-grid]').forEach((grid) => {
    const section = grid.closest('section');
    const page = grid.closest('main') ?? document;
    const cards = [...grid.querySelectorAll('[data-gallery-item]')];
    const filters = page.querySelectorAll('[data-gallery-filter]');
    const emptyState = section?.querySelector('[data-gallery-empty]');
    const status = page.querySelector('[data-gallery-filter-status]');
    const dialog = section?.querySelector('[data-gallery-lightbox]');
    const dialogImage = dialog?.querySelector('[data-gallery-dialog-image]');
    const dialogCaption = dialog?.querySelector('[data-gallery-dialog-caption]');
    const counter = dialog?.querySelector('[data-gallery-counter]');
    let opener = null;
    let photos = [];
    let currentIndex = 0;

    if (!section || !cards.length) return;

    const applyFilter = (category) => {
        let visibleCount = 0;
        cards.forEach((card) => {
            const visible = category === 'all' || card.dataset.category === category;
            card.hidden = !visible;
            visibleCount += Number(visible);
        });
        filters.forEach((filter) => filter.setAttribute('aria-pressed', String(filter.dataset.galleryFilter === category)));
        if (emptyState) emptyState.hidden = visibleCount > 0;
        if (status) status.textContent = `${visibleCount} karya ditampilkan.`;
    };

    filters.forEach((filter) => filter.addEventListener('click', () => applyFilter(filter.dataset.galleryFilter ?? 'all')));
    section.querySelector('[data-gallery-reset]')?.addEventListener('click', () => {
        applyFilter('all');
        filters[0]?.focus();
    });

    if (!dialog || !dialogImage) return;

    const showPhoto = (index) => {
        if (!photos.length) return;
        currentIndex = (index + photos.length) % photos.length;
        const photo = photos[currentIndex];
        dialogImage.src = photo.url;
        dialogImage.alt = photo.alt ?? '';
        if (counter) counter.textContent = `${currentIndex + 1} dari ${photos.length} foto`;
        const multi = photos.length > 1;
        dialog.querySelector('[data-gallery-prev]')?.toggleAttribute('hidden', !multi);
        dialog.querySelector('[data-gallery-next]')?.toggleAttribute('hidden', !multi);
    };

    section.addEventListener('click', (event) => {
        const button = event.target instanceof Element ? event.target.closest('[data-gallery-open]') : null;
        if (!button) return;
        try {
            photos = JSON.parse(button.dataset.galleryPhotos ?? '[]');
        } catch {
            photos = [];
        }
        if (!photos.length) return;
        opener = button;
        const card = button.closest('[data-gallery-item]');
        if (dialogCaption) dialogCaption.textContent = card?.querySelector('h2')?.textContent?.trim() ?? 'Foto karya';
        showPhoto(0);
        dialog.showModal();
        dialog.querySelector('[data-gallery-close]')?.focus();
    });

    dialog.querySelector('[data-gallery-prev]')?.addEventListener('click', () => showPhoto(currentIndex - 1));
    dialog.querySelector('[data-gallery-next]')?.addEventListener('click', () => showPhoto(currentIndex + 1));
    dialog.querySelector('[data-gallery-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => {
        dialogImage.removeAttribute('src');
        if (opener instanceof HTMLElement) opener.focus();
        opener = null;
        photos = [];
    });
    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft' && photos.length > 1) showPhoto(currentIndex - 1);
        if (event.key === 'ArrowRight' && photos.length > 1) showPhoto(currentIndex + 1);
    });
});
