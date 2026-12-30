/**
 * Tells the styles where the editor's tools are, and on phones keeps them above the
 * on-screen keyboard, which covers the page without changing its size.
 */
export function placeTools(bar) {
    const root = document.documentElement;
    const view = window.visualViewport;
    let keyboard = 0;
    const isAtBottom = () => getComputedStyle(bar).position === 'fixed';

    const place = () => {
        const fixed = isAtBottom();
        // While the page is magnified the tools stay with it.
        if (!fixed) keyboard = 0;
        else if (view && view.scale < 1.05) {
            const bottom = bar.getBoundingClientRect().bottom + keyboard;
            keyboard = Math.max(0, Math.round(bottom - view.offsetTop - view.height));
        }
        root.style.setProperty('--keyboard', `${keyboard}px`);
        root.style.setProperty('--visible-height', `${Math.round(view?.height ?? innerHeight)}px`);
        root.style.setProperty('--tools-height', fixed ? `${bar.offsetHeight}px` : '0px');
        root.style.setProperty('--tools-top', getComputedStyle(bar).position === 'sticky' ? `${bar.offsetHeight}px` : '0px');
    };

    /** The line being written must not end up behind the tools. */
    const showCursor = () => {
        const selection = getSelection();
        if (!isAtBottom() || !selection.isCollapsed || !selection.rangeCount || !document.activeElement?.closest('.ProseMirror')) return;
        const node = selection.focusNode;
        const line = selection.getRangeAt(0).getClientRects()[0] ?? (node.nodeType === Node.TEXT_NODE ? node.parentElement : node).getBoundingClientRect();
        const hidden = line.bottom + 16 - bar.getBoundingClientRect().top;
        if (hidden > 0) scrollBy({ top: hidden, behavior: 'instant' });
    };
    const update = () => {
        place();
        showCursor();
    };

    new ResizeObserver(update).observe(bar);
    addEventListener('resize', update);
    view?.addEventListener('resize', update);
    view?.addEventListener('scroll', place);
    document.addEventListener('selectionchange', () => requestAnimationFrame(showCursor));
    place();
}
