/** One toolbar for all sections. It always acts on the section used last. */
export class Toolbar {
    constructor(element, workspace) {
        this.element = element;
        this.workspace = workspace;
        this.more = element.querySelector('#mas-formato');
        this.tableTools = element.querySelector('.table-tools');

        // Pressing a button must not take the cursor out of the text.
        element.addEventListener('mousedown', (event) => {
            if (event.target.closest('button')) event.preventDefault();
        });
        element.addEventListener('click', (event) => {
            // The lists act on "change". Moving the focus on click would close them at once.
            const button = event.target.closest('button[data-command]');
            if (button) this.run(button.dataset.command, button.dataset.value);
        });
        element.addEventListener('change', (event) => {
            const select = event.target.closest('select[data-command]');
            if (select) this.run(select.dataset.command, select.value);
        });
    }

    run(command, value) {
        const editor = this.workspace.currentEditor;
        if (!editor) return;
        const chain = () => editor.chain().focus();
        const commands = {
            undo: () => chain().undo().run(),
            redo: () => chain().redo().run(),
            font: () => chain().setTextStyle({ fontFamily: value || null }).run(),
            size: () => chain().setTextStyle({ fontSize: value || null }).run(),
            color: () => chain().setTextStyle({ color: value || null }).run(),
            highlight: () => chain().setTextStyle({ backgroundColor: value || null }).run(),
            bold: () => chain().toggleBold().run(),
            italic: () => chain().toggleItalic().run(),
            underline: () => chain().toggleUnderline().run(),
            strike: () => chain().toggleStrike().run(),
            block: () => (value ? chain().setHeading({ level: Number(value) }).run() : chain().setParagraph().run()),
            align: () => (value === 'left' ? chain().unsetTextAlign().run() : chain().setTextAlign(value).run()),
            lineHeight: () => chain().updateAttributes('paragraph', { lineHeight: value || null }).updateAttributes('heading', { lineHeight: value || null }).run(),
            indent: () => chain().changeIndent(Number(value)).run(),
            bulletList: () => chain().toggleBulletList().run(),
            orderedList: () => chain().toggleOrderedList().run(),
            blockquote: () => chain().toggleBlockquote().run(),
            separator: () => chain().setHorizontalRule().run(),
            clear: () => chain().clearFormatting().run(),
            table: () => chain().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).keepLastLine().run(),
            addRow: () => chain().addRowAfter().run(),
            addColumn: () => chain().addColumnAfter().run(),
            deleteRow: () => chain().deleteRow().run(),
            deleteColumn: () => chain().deleteColumn().run(),
            deleteTable: () => chain().deleteTable().run(),
            link: () => this.workspace.openLinkDialog(),
            image: () => this.workspace.openImageDialog(),
        };
        commands[command]?.();
        // Tiptap moves the focus on the next frame, which would lose the first letters typed.
        if (!document.querySelector('dialog[open]')) editor.view.focus();
        this.refresh();
    }

    refresh() {
        cancelAnimationFrame(this.frame);
        this.frame = requestAnimationFrame(() => this.draw());
    }

    draw() {
        const editor = this.workspace.currentEditor;
        if (!editor || editor.isDestroyed) return;
        const style = editor.getAttributes('textStyle');
        const block = editor.isActive('heading') ? editor.getAttributes('heading') : editor.getAttributes('paragraph');
        const set = (command, value) => {
            const select = this.element.querySelector(`select[data-command="${command}"]`);
            if (select.value !== value) select.value = value;
        };
        set('font', style.fontFamily ?? '');
        set('size', String(style.fontSize ?? ''));
        set('block', editor.isActive('heading') ? String(block.level) : '');
        set('lineHeight', block.lineHeight ?? '');

        for (const name of ['bold', 'italic', 'underline', 'strike', 'bulletList', 'orderedList', 'blockquote', 'link']) {
            this.element.querySelector(`button[data-command="${name}"]`).setAttribute('aria-pressed', editor.isActive(name));
        }
        this.element.querySelectorAll('button[data-command="align"]').forEach((button) => {
            button.setAttribute('aria-pressed', (block.textAlign ?? 'left') === button.dataset.value);
        });
        this.element.querySelector('[data-command="undo"]').disabled = !editor.can().undo();
        this.element.querySelector('[data-command="redo"]').disabled = !editor.can().redo();
        this.tableTools.hidden = !editor.isActive('table');
    }
}
