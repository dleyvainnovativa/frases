/**
 * The document's buttons and its save status stay in view: at the head of the section
 * list while it stands beside the text, and over the editor the rest of the time.
 * Returns the function that puts them in their place.
 */
export function bindDocumentActions(outline, editor) {
    const actions = document.querySelector('.document-actions');
    const head = outline.querySelector('.outline-head');
    const beside = matchMedia('(min-width: 992px)');

    const place = () => {
        const inOutline = beside.matches && !outline.hidden;
        const home = inOutline ? head : editor;
        if (actions.parentElement !== home) home === head ? head.append(actions) : editor.prepend(actions);
        measure();
    };
    const measure = () =>
        document.documentElement.style.setProperty('--actions-height', actions.parentElement === editor ? `${actions.offsetHeight}px` : '0px');

    new ResizeObserver(measure).observe(actions);
    beside.addEventListener('change', place);
    return place;
}
