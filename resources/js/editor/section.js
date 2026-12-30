import { Editor } from '@tiptap/core';
import { cleanPastedHtml, extensions } from './extensions';
import { ApiError, request } from './api';

const SAVE_DELAY = 1200;

/** One document section: its editor, its title and its own autosave. */
export class Section {
    constructor(data, workspace) {
        this.id = data.id;
        this.type = data.type;
        this.revision = data.revision;
        this.workspace = workspace;
        this.state = 'saved'; // saved, pending, saving, offline, session, error, conflict
        this.attempts = 0;

        const template = document.getElementById(this.showsPhrases ? 'phrases-template' : 'section-template');
        this.element = template.content.firstElementChild.cloneNode(true);
        this.element.id = `seccion-${this.id}`;
        this.title = this.element.querySelector('.section-name');
        this.title.value = data.title;
        this.title.addEventListener('input', () => {
            this.fitTitle();
            workspace.sectionRenamed(this);
            this.changed();
        });
        this.title.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                this.editor?.commands.focus('start');
            }
        });
        this.element.addEventListener('focusin', () => workspace.activate(this));
        this.element.addEventListener('click', (event) => {
            const action = event.target.closest('[data-section-action]')?.dataset.sectionAction;
            if (action) workspace.sectionAction(this, action);
        });

        if (!this.showsPhrases) this.createEditor(data.content);
        this.labelMenu();
    }

    get showsPhrases() {
        return this.type === 'central_phrase';
    }

    get name() {
        return this.title.value.trim() || 'Sin título';
    }

    get unsaved() {
        return this.state !== 'saved';
    }

    createEditor(content) {
        this.editor = new Editor({
            element: this.element.querySelector('.section-text'),
            extensions,
            content,
            editorProps: {
                attributes: { class: 'document-body', role: 'textbox', 'aria-multiline': 'true', 'aria-label': `Texto de ${this.name}`, spellcheck: 'true' },
                transformPastedHTML: (html) => cleanPastedHtml(html, this.workspace.assets),
                handlePaste: (view, event) => this.receiveFiles(event.clipboardData?.files, event),
                handleDrop: (view, event) => this.receiveFiles(event.dataTransfer?.files, event),
                handleKeyDown: (view, event) => this.crossBoundary(view, event),
            },
            onUpdate: () => this.changed(),
            onTransaction: ({ transaction }) => {
                this.workspace.assistant?.follow(this, transaction);
                this.workspace.refreshToolbar(this);
            },
        });
    }

    receiveFiles(files, event) {
        const image = [...(files ?? [])].find((file) => file.type.startsWith('image/'));
        if (!image) return false;
        event.preventDefault();
        this.workspace.openImageDialog(image);
        return true;
    }

    /** The arrow keys move between sections, as in a single document. */
    crossBoundary(view, event) {
        if (!['ArrowUp', 'ArrowDown'].includes(event.key) || event.shiftKey || event.ctrlKey || event.metaKey || event.altKey) return false;
        const { selection, doc } = view.state;
        const up = event.key === 'ArrowUp';
        if (!selection.empty || !view.endOfTextblock(up ? 'up' : 'down')) return false;
        const outer = selection.$head.depth ? (up ? selection.$head.index(0) === 0 : selection.$head.index(0) === doc.childCount - 1) : true;
        if (!outer || selection.$head.depth > 1) return false;
        const neighbor = this.workspace.neighbor(this, up ? -1 : 1);
        if (!neighbor) return false;
        neighbor.editor.commands.focus(up ? 'end' : 'start');
        return true;
    }

    fitTitle() {
        this.title.style.height = 'auto';
        this.title.style.height = `${this.title.scrollHeight}px`;
    }

    labelMenu() {
        this.element.querySelector('.section-menu')?.setAttribute('aria-label', `Opciones de ${this.name}`);
        this.title.setAttribute('aria-label', 'Título de la sección');
    }

    setState(state, message = '') {
        this.state = state;
        this.message = message;
        this.workspace.showSaveState();
    }

    changed() {
        this.version = (this.version ?? 0) + 1;
        if (this.state === 'conflict') return;
        if (this.state !== 'saving') this.setState('pending');
        this.schedule(SAVE_DELAY);
    }

    schedule(delay) {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.save(), delay);
    }

    /** Resolves to true when everything typed so far is stored. */
    async save(options = {}) {
        clearTimeout(this.timer);
        if (this.saving) {
            await this.saving;
            return this.unsaved ? this.save(options) : true;
        }
        if (!this.unsaved) return true;
        if (this.state === 'conflict') return false;
        this.saving = this.send(options);
        await this.saving;
        this.saving = null;
        return !this.unsaved;
    }

    async send(options) {
        const version = this.version;
        this.setState('saving');
        try {
            const saved = await request('PUT', `${this.workspace.url}/secciones/${this.id}`, {
                title: this.title.value,
                content: JSON.stringify(this.editor?.getJSON() ?? { type: 'doc' }),
                revision: this.revision,
            }, options);
            this.revision = saved.revision;
            this.attempts = 0;
            if (version === this.version) {
                this.setState('saved');
            } else {
                this.setState('pending');
                this.schedule(SAVE_DELAY);
            }
        } catch (error) {
            this.failed(error);
        }
    }

    failed(error) {
        const status = error instanceof ApiError ? error.status : 0;
        if (status === 409) {
            this.remote = error.data.section;
            this.element.querySelector('.section-conflict').hidden = false;
            return this.setState('conflict');
        }
        if (status === 401 || status === 419) {
            this.setState('session');
        } else if (status === 404 || status === 403 || status === 422) {
            return this.setState('error', error.message);
        } else {
            this.setState('offline');
        }
        this.attempts += 1;
        this.schedule(Math.min(30000, 2000 * 2 ** Math.min(this.attempts, 4)));
    }

    resolveConflict(keepMine) {
        this.element.querySelector('.section-conflict').hidden = true;
        if (keepMine) {
            this.revision = this.remote.revision;
            this.setState('pending');
            this.save();
        } else {
            this.replace(this.remote);
        }
        this.remote = null;
        (this.editor ?? this.title).focus?.();
    }

    /** Shows content that is already stored on the server. */
    replace(data) {
        clearTimeout(this.timer);
        this.revision = data.revision;
        this.title.value = data.title;
        this.fitTitle();
        this.editor?.commands.setContent(data.content, { emitUpdate: false });
        this.workspace.sectionRenamed(this);
        this.setState('saved');
    }

    destroy() {
        clearTimeout(this.timer);
        this.editor?.destroy();
        this.element.remove();
    }
}
