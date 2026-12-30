/** A dialog that slides in from the side, and the button that opens it. */
export function bindDrawer(drawer, toggle) {
    toggle.addEventListener('click', () => {
        drawer.showModal();
        toggle.setAttribute('aria-expanded', 'true');
    });
    drawer.addEventListener('close', () => toggle.setAttribute('aria-expanded', 'false'));
    drawer.addEventListener('click', (event) => {
        // The dark area around the drawer belongs to the dialog itself.
        const box = drawer.getBoundingClientRect();
        const outside = event.target === drawer && (event.clientX > box.right || event.clientX < box.left);
        if (outside || event.target.closest('[data-close], a')) drawer.close();
    });
    // On a wide screen the button gives way to the full menu or index.
    new ResizeObserver(() => {
        if (drawer.open && getComputedStyle(toggle).display === 'none') drawer.close();
    }).observe(document.documentElement);
}
