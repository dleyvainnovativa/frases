import Sortable from 'sortablejs';
import { Importer } from '../importer';
import { request } from './api';
import { Assistant } from './assistant';
import { bindDocumentActions } from './document-actions';
import { placeTools } from './phone-bar';
import { Section } from './section';
import { Toolbar } from './toolbar';

const $ = (selector, root = document) => root.querySelector(selector);

class Workspace {
    constructor(data) {
        this.url = data.url;
        this.assets = new Set(data.assets);
        this.page = $('#secciones');
        this.outline = $('#indice');
        this.toolbar = new Toolbar($('.toolbar'), this);
        this.sections = data.sections.map((section) => this.mount(new Section(section, this)));
        this.active = this.sections.find((section) => section.editor);
        this.sections.forEach((section) => section.fitTitle());
        document.fonts?.ready.then(() => this.sections.forEach((section) => section.fitTitle()));
        window.addEventListener('resize', () => this.sections.forEach((section) => section.fitTitle()));

        this.markActive();
        this.toolbar.refresh();
        placeTools($('.editor-bar'));
        this.bindOutline();
        this.bindDialogs();
        this.bindImport();
        this.bindOutlineToggle();
        this.bindZoom();
        this.bindLeaving();
        this.showSaveState();
        this.assistant = new Assistant(this, data);
    }

    mount(section, before = null) {
        const item = $('#indice-template').content.firstElementChild.cloneNode(true);
        item.dataset.id = section.id;
        $('.navitem', item).addEventListener('click', () => this.goTo(section));
        section.item = item;
        this.page.insertBefore(section.element, before?.element ?? null);
        this.outline.insertBefore(item, before?.item ?? null);
        this.sectionRenamed(section);
        return section;
    }

    get currentEditor() {
        return this.active?.editor ?? this.sections.find((section) => section.editor)?.editor;
    }

    activate(section) {
        if (this.active === section) return;
        this.active = section;
        this.markActive();
        this.toolbar.refresh();
        this.assistant?.refresh();
    }

    markActive() {
        this.sections.forEach((section) => {
            const current = section === this.active;
            section.element.classList.toggle('is-active', current);
            const button = $('.navitem', section.item);
            button.classList.toggle('active', current);
            current ? button.setAttribute('aria-current', 'true') : button.removeAttribute('aria-current');
        });
    }

    refreshToolbar(section) {
        if (section !== this.active) return;
        this.toolbar?.refresh();
        this.assistant?.refresh();
    }

    neighbor(section, step) {
        const editable = this.sections.filter((item) => item.editor);
        return editable[editable.indexOf(section) + step];
    }

    goTo(section) {
        section.element.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        section.editor ? section.editor.commands.focus('end', { scrollIntoView: false }) : section.title.focus({ preventScroll: true });
        this.activate(section);
    }

    sectionRenamed(section) {
        if (!section.item) return;
        $('.navitem-name', section.item).textContent = section.name;
        section.labelMenu();
    }

    // Save status

    showSaveState() {
        if (!this.sections) return;
        const states = this.sections.map((section) => section.state);
        const failed = this.sections.find((section) => section.state === 'error');
        const [name, text] = states.includes('conflict')
            ? ['problem', 'Hay una sección que necesita su decisión']
            : states.includes('session')
              ? ['problem', 'Su sesión venció. Inicie sesión en otra ventana y los cambios se guardarán aquí']
              : failed
                ? ['problem', failed.message || 'No se pudo guardar']
                : states.includes('offline')
                  ? ['problem', 'Sin conexión. Se guardará en cuanto regrese']
                  : states.some((state) => state !== 'saved')
                    ? ['saving', 'Guardando…']
                    : ['saved', 'Cambios guardados'];
        const status = $('#estado');
        if (status.dataset.state !== name || $('span', status).textContent !== text) {
            status.dataset.state = name;
            $('span', status).textContent = text;
        }
    }

    async saveAll(options) {
        const results = await Promise.all(this.sections.map((section) => section.save(options)));
        return results.every(Boolean);
    }

    bindLeaving() {
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') this.saveAll({ keepalive: true });
        });
        window.addEventListener('online', () => this.saveAll());
        window.addEventListener('beforeunload', (event) => {
            if (this.sections.some((section) => section.unsaved)) event.preventDefault();
        });
        document.addEventListener('click', async (event) => {
            const link = event.target.closest('a[href]');
            if (!link || link.target || event.ctrlKey || event.metaKey || !this.sections.some((section) => section.unsaved)) return;
            event.preventDefault();
            await this.saveAll();
            location.href = link.href;
        });
    }

    // Sections

    bindOutline() {
        Sortable.create(this.outline, {
            handle: '.drag-handle',
            animation: 150,
            onEnd: () => {
                const ids = [...this.outline.children].map((item) => Number(item.dataset.id));
                this.applyOrder(ids.map((id) => this.sections.find((section) => section.id === id)));
            },
        });
    }

    async applyOrder(sections) {
        const previous = this.sections;
        const show = (list) => {
            this.sections = list;
            list.forEach((section) => {
                this.page.append(section.element);
                this.outline.append(section.item);
            });
        };
        show(sections);
        await this.attempt(
            () => request('PUT', `${this.url}/orden`, { sections: sections.map((section) => section.id) }),
            () => show(previous),
        );
    }

    async sectionAction(section, action) {
        const index = this.sections.indexOf(section);
        const move = (step) => {
            const list = [...this.sections];
            list.splice(index, 1);
            list.splice(index + step, 0, section);
            return this.applyOrder(list);
        };
        if (action === 'up' && index > 0) await move(-1);
        if (action === 'down' && index < this.sections.length - 1) await move(1);
        if (action === 'duplicate') await this.duplicate(section);
        if (action === 'delete') await this.remove(section);
        if (action === 'versions') await this.openVersions(section);
        if (action === 'keep-mine') section.resolveConflict(true);
        if (action === 'use-other') section.resolveConflict(false);
        if (action === 'up' || action === 'down') section.element.scrollIntoView({ block: 'nearest' });
    }

    insert(data, index) {
        const section = this.mount(new Section(data, this), this.sections[index]);
        this.sections.splice(index, 0, section);
        section.fitTitle();
        return section;
    }

    async add(title, type) {
        const after = this.active ?? this.sections.at(-1);
        const perspective = type.match(/^perspective:(\d+)$/)?.[1];
        const data = await request('POST', `${this.url}/secciones`, {
            title,
            type: perspective ? 'philosophical_analysis' : type,
            perspective,
            after: after?.id,
        });
        this.goTo(this.insert(data, after ? this.sections.indexOf(after) + 1 : 0));
    }

    async duplicate(section) {
        await this.attempt(async () => {
            if (!(await section.save())) throw new Error('Guarde primero los cambios de esta sección.');
            const data = await request('POST', `${this.url}/secciones/${section.id}/duplicar`);
            this.goTo(this.insert(data, this.sections.indexOf(section) + 1));
        });
    }

    async remove(section) {
        await this.attempt(async () => {
            if (!(await section.save())) throw new Error('No se eliminó porque tiene cambios sin guardar.');
            await request('DELETE', `${this.url}/secciones/${section.id}`);
            const index = this.sections.indexOf(section);
            this.sections.splice(index, 1);
            section.item.remove();
            section.destroy();
            if (this.active === section) {
                this.active = this.sections[index] ?? this.sections.at(-1);
                this.markActive();
                this.toolbar.refresh();
            }
            this.showSaveState();
            this.notify(`Se eliminó «${section.name}».`, 'Deshacer', () =>
                this.attempt(async () => {
                    const data = await request('POST', `${this.url}/secciones/${section.id}/recuperar`);
                    const restored = this.insert(data, Math.min(index, this.sections.length));
                    await this.applyOrder(this.sections);
                    this.goTo(restored);
                }),
            );
        });
    }

    async attempt(action, onError) {
        try {
            await action();
        } catch (error) {
            onError?.();
            this.notify(error.message && !(error instanceof TypeError) ? error.message : 'No se pudo completar. Revise su conexión e inténtelo de nuevo.');
        }
    }

    notify(message, actionLabel, action) {
        const notice = $('#aviso');
        const button = $('.notice-action', notice);
        $('.notice-text', notice).textContent = message;
        button.hidden = !action;
        button.textContent = actionLabel ?? '';
        button.onclick = () => {
            notice.hidden = true;
            action();
        };
        $('.notice-close', notice).onclick = () => (notice.hidden = true);
        notice.hidden = false;
    }

    // Dialogs

    bindDialogs() {
        document.querySelectorAll('dialog').forEach((dialog) => {
            dialog.addEventListener('click', (event) => {
                if (event.target.closest('[data-close]')) dialog.close();
            });
        });
        const submit = (dialog, action) => this.submitDialog(dialog, action);

        const add = $('#dialogo-seccion');
        $('#agregar-seccion').addEventListener('click', () => {
            $('form', add).reset();
            add.showModal();
        });
        const type = $('[name=type]', add);
        const title = $('[name=title]', add);
        type.addEventListener('change', () => {
            title.value = type.value === 'custom' ? '' : type.selectedOptions[0].text;
        });
        submit(add, (form) => this.add(form.title.value.trim(), form.type.value));

        submit($('#dialogo-enlace'), async (form) => {
            let href = form.href.value.trim();
            if (/^[^\s@:/]+@[^\s@]+$/.test(href)) href = `mailto:${href}`;
            else if (!/^(https?:\/\/|mailto:)/i.test(href)) href = `https://${href}`;
            if (/\s/.test(href) || !URL.canParse(href)) throw new Error('Escriba una dirección válida, por ejemplo www.ejemplo.com');
            const editor = this.currentEditor;
            const chain = editor.chain().focus();
            if (editor.state.selection.empty && !editor.isActive('link')) {
                chain.insertContent({ type: 'text', text: href.replace(/^mailto:/, ''), marks: [{ type: 'link', attrs: { href } }] }).run();
            } else {
                chain.extendMarkRange('link').setLink({ href }).run();
            }
        });
        $('#quitar-enlace').addEventListener('click', () => {
            this.currentEditor.chain().focus().extendMarkRange('link').unsetLink().run();
            $('#dialogo-enlace').close();
        });

        submit($('#dialogo-imagen'), async (form) => {
            const file = this.droppedImage ?? form.image.files[0];
            if (!file) throw new Error('Elija una imagen de su computadora.');
            const editor = this.currentEditor;
            const body = new FormData();
            body.append('image', file);
            const asset = await request('POST', `${this.url}/imagenes`, body);
            this.assets.add(asset.id);
            editor.chain().focus().insertImage({ assetId: asset.id, alt: form.alt.value.trim() }).run();
        });
    }

    /** Sections written in ChatGPT or Claude. */
    bindImport() {
        const dialog = $('#dialogo-importar');
        const place = $('#importar-lugar');
        const saved = async () => {
            if (!(await this.saveAll())) throw new Error('Hay cambios sin guardar. Espere a que diga «Cambios guardados» e inténtelo de nuevo.');
        };
        const importer = new Importer(dialog, {
            storeLabel: (total) => (total === 1 ? 'Agregar esta sección' : `Agregar estas ${total} secciones`),
            beforePrompt: saved,
            onReview: (study) => {
                // The place only matters for sections that do not fill an empty one.
                $('[data-import=place]', dialog).hidden = study.sections.every((section) => section.fills);
                place.replaceChildren(...this.sections.map((section) => new Option(section.name, section.id)));
                const closing = ['synthesis', 'conclusions', 'references', 'glossary'];
                place.value = this.sections.findLast((section) => !closing.includes(section.type))?.id ?? this.sections.at(-1)?.id ?? '';
            },
            phrasesLabel: (total) => (total === 1 ? 'Frase nueva' : 'Frases nuevas'),
            store: async (answer) => {
                await saved();
                const { sections, phrases } = await request('POST', dialog.dataset.url, { ...answer, after: place.value || null });
                document.querySelectorAll('[data-document-phrases]').forEach((element) => (element.outerHTML = phrases)); // Escaped by Blade
                $('[data-phrases]', dialog).replaceChildren();
                this.receive(sections, Number(place.value));
                importer.reset();
                dialog.close();
            },
        });
        // Beside the list of sections, before the button that stores them.
        $('[data-import=store]', dialog).parentElement.before($('[data-import=place]', dialog));
        $('#traer-secciones').addEventListener('click', () => dialog.showModal());
    }

    receive(items, afterId) {
        let index = this.sections.findIndex((section) => section.id === afterId) + 1 || this.sections.length;
        const received = items.map((item) => {
            const existing = item.filled && this.sections.find((section) => section.id === item.id);
            if (!existing) return this.insert(item, index++);
            existing.replace(item);
            return existing;
        });
        this.goTo(received[0]);
        this.assistant?.refresh();
        this.notify(items.length === 1 ? `Se agregó «${received[0].name}».` : `Se agregaron ${items.length} secciones.`);
    }

    submitDialog(dialog, action) {
        const form = $('form', dialog);
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const error = $('.dialog-error', dialog);
            const button = $('[type=submit]', form);
            error.hidden = true;
            button.disabled = true;
            try {
                await action(form);
                dialog.close();
            } catch (problem) {
                error.textContent = problem.message && !(problem instanceof TypeError) ? problem.message : 'No se pudo completar. Revise su conexión e inténtelo de nuevo.';
                error.hidden = false;
            } finally {
                button.disabled = false;
            }
        });
    }

    openLinkDialog() {
        const dialog = $('#dialogo-enlace');
        const href = this.currentEditor.getAttributes('link').href ?? '';
        $('.dialog-error', dialog).hidden = true;
        $('[name=href]', dialog).value = href.replace(/^mailto:/, '');
        $('#quitar-enlace').hidden = !href;
        dialog.showModal();
    }

    openImageDialog(file = null) {
        const dialog = $('#dialogo-imagen');
        $('form', dialog).reset();
        $('.dialog-error', dialog).hidden = true;
        this.droppedImage = file;
        $('.image-picker', dialog).hidden = Boolean(file);
        $('.image-chosen', dialog).textContent = file ? `Imagen elegida: ${file.name}` : '';
        dialog.showModal();
    }

    async openVersions(section) {
        await this.attempt(async () => {
            await section.save();
            const versions = await request('GET', `${this.url}/secciones/${section.id}/versiones`);
            const dialog = $('#dialogo-versiones');
            const list = $('.version-list', dialog);
            $('.version-section', dialog).textContent = section.name;
            $('.version-empty', dialog).hidden = versions.length > 0;
            list.replaceChildren(
                ...versions.map((version) => {
                    const item = $('#version-template').content.firstElementChild.cloneNode(true);
                    $('.version-date', item).textContent = version.date;
                    $('.version-reason', item).textContent = version.reason;
                    $('.version-name', item).textContent = version.title;
                    $('.document-body', item).innerHTML = version.html; // Escaped by HtmlRenderer
                    $('button', item).addEventListener('click', () =>
                        this.attempt(async () => {
                            section.replace(await request('POST', `${this.url}/secciones/${section.id}/versiones/${version.id}/recuperar`));
                            dialog.close();
                            this.notify(`Se recuperó el texto del ${version.date}.`);
                        }),
                    );
                    return item;
                }),
            );
            dialog.showModal();
        });
    }

    bindOutlineToggle() {
        const button = $('#mostrar-secciones');
        const outline = $('.outline');
        const placeActions = bindDocumentActions(outline, $('.editor'));
        const show = (visible) => {
            outline.hidden = !visible;
            $('.workspace').classList.toggle('without-outline', !visible);
            button.setAttribute('aria-expanded', visible);
            $('span', button).textContent = visible ? 'Ocultar secciones' : 'Mostrar secciones';
            placeActions();
        };
        button.addEventListener('click', () => {
            show(outline.hidden);
            if (!outline.hidden) outline.scrollIntoView({ block: 'nearest' });
        });
        show(matchMedia('(min-width: 992px)').matches);
    }

    bindZoom() {
        const select = $('#zoom');
        const apply = () => {
            $('.editor').style.setProperty('--zoom', Number(select.value) / 100);
            this.sections.forEach((section) => section.fitTitle());
        };
        try {
            const stored = localStorage.getItem('zoom');
            if (stored && [...select.options].some((option) => option.value === stored)) select.value = stored;
        } catch {
            // Storage can be blocked. The zoom then lasts until the page closes.
        }
        apply();
        select.addEventListener('change', () => {
            apply();
            try {
                localStorage.setItem('zoom', select.value);
            } catch {
                // See above.
            }
        });
    }
}

new Workspace(JSON.parse($('#datos').textContent));
