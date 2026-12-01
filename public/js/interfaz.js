const menuToggle = document.querySelector('.menu-toggle');

if (menuToggle) {
    document.body.dataset.menuListo = '';
    menuToggle.addEventListener('click', () => {
        const abierto = menuToggle.getAttribute('aria-expanded') === 'true';
        menuToggle.setAttribute('aria-expanded', String(!abierto));
    });

    const panel = document.getElementById(menuToggle.getAttribute('aria-controls'));
    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menuToggle.getClientRects().length) {
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.focus();
        }
    });
}

if (window.lucide) {
    lucide.createIcons();
}
