'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('headerToggle');
    const navigation = document.getElementById('mainNavigation');
    const overlay = document.getElementById('headerMenuOverlay');

    if (!toggle || !navigation || !overlay) {
        return;
    }

    const openMenu = () => {
        navigation.classList.add('active');
        toggle.classList.add('active');
        overlay.classList.add('active');
        document.body.classList.add('mobile-menu-open');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Close navigation menu');
        overlay.setAttribute('aria-hidden', 'false');
    };

    const closeMenu = () => {
        navigation.classList.remove('active');
        toggle.classList.remove('active');
        overlay.classList.remove('active');
        document.body.classList.remove('mobile-menu-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open navigation menu');
        overlay.setAttribute('aria-hidden', 'true');
    };

    toggle.addEventListener('click', () => {
        navigation.classList.contains('active') ? closeMenu() : openMenu();
    });

    overlay.addEventListener('click', closeMenu);

    navigation.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMenu();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 1180) {
            closeMenu();
        }
    });
});
