// Article page: reading progress, index and text size.
import { bindDrawer } from './drawer';

const bar = document.querySelector('.masthead');
const progress = document.querySelector('.reading-line span');
const links = [...document.querySelectorAll('.study-index a')];
const sections = [...document.querySelectorAll('.study-section[id]')];

bindDrawer(document.querySelector('.index-drawer'), document.querySelector('.index-toggle'));

let waiting = false;
const update = () => {
    waiting = false;
    const length = document.documentElement.scrollHeight - innerHeight;
    progress.style.transform = `scaleX(${length > 0 ? Math.min(1, Math.max(0, scrollY / length)) : 0})`;
    const line = bar.getBoundingClientRect().bottom + 48;
    const passed = sections.filter((section) => section.getBoundingClientRect().top <= line);
    // A short last section never reaches the top.
    const atEnd = length > 0 && scrollY >= length - 2;
    const current = (atEnd ? sections.at(-1) : (passed.at(-1) ?? sections[0]))?.id;
    for (const link of links) {
        const active = decodeURIComponent(link.hash.slice(1)) === current;
        if (active === link.hasAttribute('aria-current')) continue;
        if (!active) {
            link.removeAttribute('aria-current');
            continue;
        }
        link.setAttribute('aria-current', 'location');
        const rail = link.closest('.reader-rail');
        if (rail && rail.scrollHeight > rail.clientHeight) rail.scrollTop = link.offsetTop - rail.clientHeight / 2;
    }
};
const schedule = () => {
    if (!waiting) requestAnimationFrame(update);
    waiting = true;
};
addEventListener('scroll', schedule, { passive: true });
addEventListener('resize', schedule);
update();

const KEY = 'reader-text-size';
const sizes = [...document.querySelectorAll('[data-size]')];
const setSize = (size) => {
    document.body.dataset.textSize = size;
    sizes.forEach((button) => button.setAttribute('aria-pressed', button.dataset.size === size));
    schedule();
};
let saved = null;
try {
    saved = localStorage.getItem(KEY);
} catch {
    // Private windows may forbid it; the size then lasts for this page only.
}
setSize(['small', 'medium', 'large'].includes(saved) ? saved : 'medium');
sizes.forEach((button) =>
    button.addEventListener('click', () => {
        setSize(button.dataset.size);
        try {
            localStorage.setItem(KEY, button.dataset.size);
        } catch {
            // See above.
        }
    }),
);
