import 'bootstrap/js/dist/alert';
import 'bootstrap/js/dist/collapse';
import 'bootstrap/js/dist/dropdown';
import { bindDrawer } from './drawer';

// The fixed bar grows when the reader enlarges the text, and everything below it needs to know.
const bar = document.querySelector('[data-bar]');

if (bar) {
    new ResizeObserver(() => {
        document.documentElement.style.setProperty('--bar-height', getComputedStyle(bar).position === 'sticky' ? `${bar.offsetHeight}px` : '0px');
    }).observe(bar);
}

const menu = document.querySelector('.app-drawer');

if (menu) bindDrawer(menu, document.querySelector('.menu-button'));

// Phrase rows in the document form.
const phrases = document.querySelector('[data-phrases]');

if (phrases) {
    const template = document.querySelector('[data-phrase-template]');
    let next = phrases.children.length;
    const least = Number(phrases.dataset.min ?? 1);
    const showRemove = () => {
        phrases.querySelectorAll('[data-remove-phrase]').forEach((button) => (button.hidden = phrases.children.length <= least));
    };

    document.querySelector('[data-add-phrase]').addEventListener('click', () => {
        phrases.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', next++));
        phrases.lastElementChild.querySelector('textarea').focus();
        showRemove();
    });
    phrases.addEventListener('click', (event) => {
        event.target.closest('[data-remove-phrase]')?.closest('[data-phrase]').remove();
        showRemove();
    });
    showRemove();
}

// "Copiar enlace" buttons.
document.querySelectorAll('[data-copy]').forEach((button) => {
    const label = button.querySelector('span');
    const text = label.textContent;
    label.setAttribute('role', 'status');
    button.addEventListener('click', async () => {
        if (button.dataset.share && navigator.share) {
            // Phones and some browsers offer their own list of ways to share.
            return navigator.share({ title: button.dataset.share, url: button.dataset.copy }).catch(() => {});
        }
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            label.textContent = 'Enlace copiado';
        } catch {
            // Without permission or HTTPS the address is shown so the person can copy it.
            label.textContent = button.dataset.copy;
        }
        setTimeout(() => (label.textContent = text), 4000);
    });
});
