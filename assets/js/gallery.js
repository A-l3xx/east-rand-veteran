'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const filterButtons = [...document.querySelectorAll('.media-filter[data-gallery-filter]')];
    const collectionButtons = [...document.querySelectorAll('.collection-card[data-collection-filter]')];
    const cards = [...document.querySelectorAll('.media-card[data-gallery-category]')];
    const emptyState = document.getElementById('mediaEmptyState');
    const archive = document.getElementById('mediaArchive');
    const lightbox = document.getElementById('mediaLightbox');
    const items = Array.isArray(window.eastRandMediaItems) ? window.eastRandMediaItems : [];

    let currentIndex = 0;
    let lastFocusedElement = null;

    const applyFilter = (category) => {
        let visible = 0;

        cards.forEach((card) => {
            const show = category === 'all' || card.dataset.galleryCategory === category;
            card.classList.toggle('is-hidden', !show);
            if (show) visible += 1;
        });

        filterButtons.forEach((button) => {
            const active = button.dataset.galleryFilter === category;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        if (emptyState) {
            emptyState.hidden = visible > 0;
        }
    };

    filterButtons.forEach((button) => {
        button.setAttribute('aria-pressed', button.classList.contains('active') ? 'true' : 'false');
        button.addEventListener('click', () => applyFilter(button.dataset.galleryFilter || 'all'));
    });

    collectionButtons.forEach((button) => {
        button.addEventListener('click', () => {
            applyFilter(button.dataset.collectionFilter || 'all');
            archive?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    const image = document.getElementById('mediaLightboxImage');
    const category = document.getElementById('mediaLightboxCategory');
    const title = document.getElementById('mediaLightboxTitle');
    const description = document.getElementById('mediaLightboxDescription');
    const date = document.getElementById('mediaLightboxDate');
    const closeButton = lightbox?.querySelector('[data-lightbox-close]');

    const renderLightbox = () => {
        const item = items[currentIndex];
        if (!item || !image || !category || !title || !description || !date) return;

        image.src = item.image;
        image.alt = item.title;
        category.textContent = item.category;
        title.textContent = item.title;
        description.textContent = item.description;
        date.textContent = item.date;
    };

    const openLightbox = (index, trigger) => {
        if (!lightbox || !items.length) return;
        currentIndex = index;
        lastFocusedElement = trigger || document.activeElement;
        renderLightbox();
        lightbox.hidden = false;
        document.body.classList.add('media-lightbox-open');
        closeButton?.focus();
    };

    const closeLightbox = () => {
        if (!lightbox) return;
        lightbox.hidden = true;
        document.body.classList.remove('media-lightbox-open');
        if (lastFocusedElement instanceof HTMLElement) lastFocusedElement.focus();
    };

    const changeLightbox = (direction) => {
        if (!items.length) return;
        currentIndex = (currentIndex + direction + items.length) % items.length;
        renderLightbox();
    };

    document.querySelectorAll('[data-lightbox-index]').forEach((button) => {
        button.addEventListener('click', () => {
            const index = Number.parseInt(button.dataset.lightboxIndex || '0', 10);
            openLightbox(Number.isNaN(index) ? 0 : index, button);
        });
    });

    lightbox?.querySelector('[data-lightbox-close]')?.addEventListener('click', closeLightbox);
    lightbox?.querySelector('[data-lightbox-prev]')?.addEventListener('click', () => changeLightbox(-1));
    lightbox?.querySelector('[data-lightbox-next]')?.addEventListener('click', () => changeLightbox(1));

    lightbox?.addEventListener('click', (event) => {
        if (event.target === lightbox) closeLightbox();
    });

    document.addEventListener('keydown', (event) => {
        if (!lightbox || lightbox.hidden) return;
        if (event.key === 'Escape') closeLightbox();
        if (event.key === 'ArrowLeft') changeLightbox(-1);
        if (event.key === 'ArrowRight') changeLightbox(1);
    });
});
