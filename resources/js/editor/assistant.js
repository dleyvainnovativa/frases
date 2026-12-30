import { ApiError, request } from './api';

const $ = (selector, root = document) => root.querySelector(selector);
const POLL = 3000;
const POLL_HIDDEN = 15000;

/** The AI panel: asks for work, follows its progress and shows the suggestions. */
export class Assistant {
    constructor(workspace, data) {
        this.workspace = workspace;
        this.panel = $('#asistente');
        this.configured = data.configured;
        this.estimates = data.estimates;
        this.studies = data.studies;
        this.keys = new Map();
        this.watched = new Map();
        this.cards = new Map();
        this.ranges = new Map();
        this.bindVisibility();
        if (!this.configured) return;

        pesosPerDollar = data.pesosPerDollar;
        this.showSpent(data.spent);
        // Pressing an action must not take the selection out of the text.
        this.panel.addEventListener('mousedown', (event) => {
            if (event.target.closest('button')) event.preventDefault();
        });
        this.panel.addEventListener('click', (event) => {
            const action = event.target.closest('[data-operation]');
            if (action) this.act(action.dataset.operation, { target_tone: action.dataset.tone }, action);
            const run = event.target.closest('[data-run-action]');
            if (run) this.runAction(run.dataset.runAction, run);
            const stop = event.target.closest('[data-stop]');
            if (stop) this.attempt(() => request('POST', `${this.url}/generaciones/${stop.dataset.stop}/detener`), stop);
        });
        $('#pregunta').addEventListener('submit', async (event) => {
            event.preventDefault();
            const field = event.target.question;
            if (await this.act('question', { question: field.value }, $('[type=submit]', event.target))) field.value = '';
        });
        this.bindStudy();
        this.refresh();
        this.poll();
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && this.hasWork) this.poll();
        });
    }

    bindStudy() {
        const dialog = $('#dialogo-estudio');
        const form = $('form', dialog);
        const chosen = () => [...form.querySelectorAll('[name=perspectives]:checked')].map((box) => Number(box.value));
        const showCost = () => {
            const cost = this.studies?.[form.depth.value][chosen().length];
            const text = cost === undefined ? 'No se puede calcular el costo, porque el modelo de IA no tiene precio en Configuración.' : `Costo aproximado: ${pesos(cost)}.`;
            $('.study-cost', dialog).textContent = chosen().length ? text : 'Elija al menos una perspectiva.';
        };
        form.addEventListener('change', showCost);
        $('#escribir-estudio').addEventListener('click', () => {
            $('.dialog-error', dialog).hidden = true;
            showCost();
            dialog.showModal();
        });
        this.workspace.submitDialog(dialog, async () => {
            if (!chosen().length) throw new Error('Elija al menos una perspectiva.');
            if (!(await this.workspace.saveAll())) throw new Error('Espere a que se guarden sus cambios e inténtelo de nuevo.');
            const body = { perspectives: chosen(), depth: form.depth.value, tone: form.tone.value, instructions: form.instructions.value };
            await this.once(JSON.stringify(body), (key) => request('POST', `${this.url}/estudio`, { ...body, key }));
            // The study may add sections, so the page is loaded again.
            location.reload();
        });
    }

    get url() {
        return `${this.workspace.url}/asistente`;
    }

    bindVisibility() {
        const button = $('#mostrar-asistente');
        const show = (visible) => {
            this.panel.hidden = !visible;
            $('.workspace').classList.toggle('without-assistant', !visible);
            button.setAttribute('aria-expanded', visible);
        };
        // Below this width the panel covers the text, where the result appears.
        this.uncoverText = () => matchMedia('(min-width: 1200px)').matches || show(false);
        button.addEventListener('click', () => show(this.panel.hidden));
        $('.assistant-close', this.panel).addEventListener('click', () => {
            show(false);
            button.focus();
        });
        show(matchMedia('(min-width: 1200px)').matches);
    }

    /** Approximate costs for the text as it is now. The limits match what the server sends to OpenAI. */
    showPrices() {
        if (!this.estimates) return;
        const length = (section) => section?.editor?.state.doc.textContent.length ?? 0;
        const chars = {
            document: Math.min(60000, this.workspace.sections.reduce((sum, section) => sum + length(section), 0)),
            section: Math.min(30000, length(this.workspace.active)),
            selection: Math.min(8000, this.selection()?.text.length ?? 0),
        };
        const label = (operation) => {
            const cost = this.estimates[operation];
            const total = cost.fixed + cost.document * chars.document + cost.section * chars.section + cost.selection * chars.selection;
            return `aprox. ${pesos(total)}`;
        };
        this.panel.querySelectorAll('[data-operation]').forEach((button) => ($('.ai-price', button).textContent = label(button.dataset.operation)));
        this.panel.querySelectorAll('[data-price-of]').forEach((item) => (item.textContent = `Cada pregunta: ${label(item.dataset.priceOf)}`));
    }

    showSpent(cost) {
        $('[data-spent]', this.panel).textContent = pesos(cost);
    }

    /** The selected text of the active section, without the spaces around it. */
    selection() {
        const editor = this.workspace.active?.editor;
        if (!editor || editor.state.selection.empty || editor.state.selection.node) return null;
        const { from, to } = editor.state.selection;
        const text = readRange(editor, from, to);
        return text.trim() ? { from, to, text } : null;
    }

    /** Shows the actions that fit the active section or the selected text. */
    refresh() {
        if (!this.configured) return;
        clearTimeout(this.pricing);
        this.pricing = setTimeout(() => this.showPrices(), 150);
        const section = this.workspace.active;
        const selection = this.selection();
        const kind = selection ? 'selection' : section?.editor ? (section.editor.isEmpty ? 'empty' : 'section') : null;
        this.panel.querySelectorAll('[data-actions]').forEach((group) => (group.hidden = group.dataset.actions !== kind));
        $('.current', this.panel).hidden = !section;
        $('.current small', this.panel).textContent = selection ? 'Texto seleccionado en' : 'Está trabajando en';
        $('.current strong', this.panel).textContent = section?.name ?? '';
    }

    /** Repeating a request that got no answer must not be paid twice, so it keeps its key. */
    async once(name, send) {
        if (!this.keys.has(name)) this.keys.set(name, crypto.randomUUID?.() ?? `${Date.now()}-${Math.random()}`);
        try {
            await send(this.keys.get(name));
            this.keys.delete(name);
        } catch (error) {
            if (error instanceof ApiError && error.status < 500) this.keys.delete(name);
            throw error;
        }
    }

    async act(operation, extra, button) {
        const section = this.workspace.active;
        const selection = operation.startsWith('selection_') ? this.selection() : null;
        return this.attempt(async () => {
            if (!(await this.workspace.saveAll())) throw new Error('Espere a que se guarden sus cambios e inténtelo de nuevo.');
            const body = { operation, section: section?.id, selection, ...extra };
            await this.once(JSON.stringify(body), (key) => request('POST', `${this.url}/acciones`, { ...body, key }));
            if (selection) this.asked = { section, ...selection };
            this.uncoverText();
        }, button);
    }

    runAction(action, button) {
        return this.attempt(async () => {
            await request('POST', `${this.url}/estudios/${this.run.id}/${action}`);
        }, button);
    }

    async attempt(action, button) {
        if (button?.disabled) return false;
        if (button) button.disabled = true;
        try {
            await action();
            await this.poll();
            return true;
        } catch (error) {
            this.workspace.notify(error.message && !(error instanceof TypeError) ? error.message : 'No se pudo completar. Revise su conexión e inténtelo de nuevo.');
            return false;
        } finally {
            if (button) button.disabled = false;
        }
    }

    // Progress

    async poll() {
        clearTimeout(this.timer);
        const turn = (this.turn = (this.turn ?? 0) + 1);
        let delay = POLL;
        try {
            const status = await request('GET', this.url);
            if (turn !== this.turn) return;
            await this.show(status);
        } catch (error) {
            if (error instanceof ApiError && [401, 403, 404, 419].includes(error.status)) return;
            delay = POLL * 3;
        }
        if (turn === this.turn && this.hasWork) this.timer = setTimeout(() => this.poll(), document.hidden ? POLL_HIDDEN : delay);
    }

    async show(status) {
        this.hasWork = status.working.length > 0 || Boolean(status.run?.active);
        this.showSpent(status.spent);
        this.showRun(status.run);

        $('.ai-working', this.panel).replaceChildren(
            ...status.working.map((item) => {
                this.watched.set(item.id, item);
                const row = document.createElement('li');
                const label = document.createElement('span');
                label.textContent = `${item.label}: en proceso…`;
                const stop = document.createElement('button');
                Object.assign(stop, { type: 'button', className: 'btn btn-secondary', textContent: 'Detener' });
                stop.dataset.stop = item.id;
                row.append(label, stop);
                return row;
            }),
        );
        for (const item of status.finished) {
            if (!this.watched.delete(item.id)) continue;
            // A suggestion shows its own cost.
            if (item.error) this.workspace.notify([item.error, usage(item.usage)].filter(Boolean).join(' '));
            else if (!item.answered) this.workspace.notify(`${item.label}: terminada. ${usage(item.usage)}`);
        }

        await this.receiveWritten(status.written);
        this.showSuggestions(status.suggestions);
        this.ready = true;
    }

    showRun(run) {
        const previous = this.run;
        this.run = run;
        const box = $('.ai-run', this.panel);
        box.hidden = !run;
        $('#escribir-estudio').hidden = Boolean(run?.active);
        if (!run) return;
        const message = $('.ai-run-message', box);
        if (message.textContent !== run.message) message.textContent = run.message;
        const progress = $('progress', box);
        progress.max = run.total;
        progress.value = run.done;
        progress.hidden = !run.active;
        $('[data-run-action=detener]', box).hidden = !run.active;
        $('[data-run-action=reintentar]', box).hidden = run.active || run.complete;
        $('[data-run-action=cerrar]', box).hidden = run.active;
        if (previous?.active && !run.active && this.panel.hidden) this.workspace.notify(run.message);
    }

    /** Loads the sections that the assistant filled in, unless the person is changing them. */
    async receiveWritten(written) {
        for (const { id, revision } of written) {
            const section = this.workspace.sections.find((item) => item.id === id);
            if (!section || section.unsaved || section.revision >= revision) continue;
            const data = await request('GET', `${this.workspace.url}/secciones/${id}`);
            if (!section.unsaved && section.revision < data.revision) section.replace(data);
        }
        this.refresh();
    }

    // Suggestions

    showSuggestions(suggestions) {
        const current = new Set(suggestions.map((item) => item.id));
        for (const [id, card] of this.cards) {
            if (!current.has(id)) this.removeCard(id, card);
        }
        for (const item of suggestions) {
            if (!this.cards.has(item.id)) this.addCard(item);
        }
    }

    removeCard(id, card) {
        if (this.noticeFor === id) $('#aviso').hidden = true;
        card.remove();
        this.cards.delete(id);
        this.ranges.delete(id);
    }

    addCard(item) {
        const section = this.workspace.sections.find((candidate) => candidate.id === item.section);
        const holder = section ? $('.section-suggestions', section.element) : $('#sugerencias-documento');
        const card = $('#suggestion-template').content.firstElementChild.cloneNode(true);
        const button = (action) => $(`[data-suggestion-action=${action}]`, card);
        const canChange = Boolean(section?.editor);
        $('.suggestion-label', card).textContent = item.label;
        $('.suggestion-cost', card).textContent = usage(item.usage);
        $('.document-body', card).innerHTML = item.html; // Escaped by HtmlRenderer
        button('use').textContent = { replace: 'Reemplazar el texto', append: 'Agregar al texto', selection: 'Usar este texto' }[item.kind] ?? '';
        button('use').hidden = !canChange || item.kind === 'answer';
        button('append').hidden = !canChange || !['replace', 'answer'].includes(item.kind);
        button('discard').textContent = item.kind === 'answer' ? 'Cerrar' : 'Descartar';
        if (item.kind === 'replace' && canChange) {
            $('.suggestion-warning', card).hidden = !/"type":"(image|table)"|"(color|backgroundColor|fontFamily|fontSize)":"?[#\w]/.test(JSON.stringify(section.editor.getJSON()));
        }
        card.addEventListener('click', (event) => {
            const pressed = event.target.closest('[data-suggestion-action]');
            if (pressed) this.answer(item, section, card, pressed);
        });

        if (item.kind === 'selection' && section) {
            // Positions move while the person keeps typing, so follow them from the moment of asking.
            const asked = this.asked?.section === section && this.asked.text.trim() === item.selection.text.trim() ? this.asked : null;
            this.ranges.set(item.id, { section, from: asked?.from ?? item.selection.from, to: asked?.to ?? item.selection.to, text: item.selection.text.trim() });
            this.asked = asked ? null : this.asked;
        }
        holder.append(card);
        this.cards.set(item.id, card);
        if (this.ready && section && section === this.workspace.active) {
            card.scrollIntoView({ block: 'nearest' });
        } else if (this.ready) {
            this.noticeFor = item.id;
            this.workspace.notify(section ? `Hay una sugerencia en «${section.name}».` : 'La revisión está lista, al inicio del documento.', 'Ver', () => {
                card.scrollIntoView({ block: 'center' });
                card.focus({ preventScroll: true });
            });
        }
    }

    answer(item, section, card, button) {
        const action = button.dataset.suggestionAction;
        return this.attempt(async () => {
            if (action === 'discard') {
                await request('POST', `${this.url}/sugerencias/${item.id}/descartar`);
                return this.removeCard(item.id, card);
            }
            if (!(await section.save())) throw new Error('Espere a que se guarden sus cambios e inténtelo de nuevo.');
            const range = item.kind === 'selection' ? this.findRange(item.id) : null;
            if (item.kind === 'selection' && !range) throw new Error('El texto original cambió, así que no se puede sustituir. Puede copiar la sugerencia o descartarla.');
            const saved = await request('POST', `${this.url}/sugerencias/${item.id}/usar`, { append: action === 'append', revision: section.revision });
            this.removeCard(item.id, card);
            if (range) {
                const single = item.content.length === 1 && item.content[0].type === 'paragraph';
                section.editor.chain().focus().insertContentAt(range, single ? item.content[0].content : item.content).run();
            } else {
                section.replace(saved);
            }
            this.refresh();
        }, button);
    }

    // Selected text

    /** Called on every change of a section. */
    follow(section, transaction) {
        if (!transaction.docChanged) return;
        for (const range of [...this.ranges.values(), ...(this.asked ? [this.asked] : [])]) {
            if (range.section !== section) continue;
            range.from = transaction.mapping.map(range.from, 1);
            range.to = transaction.mapping.map(range.to, -1);
        }
    }

    findRange(id) {
        const { section, from, to, text } = this.ranges.get(id);
        const size = section.editor.state.doc.content.size;
        return from < to && to <= size && readRange(section.editor, from, to).trim() === text ? { from, to } : null;
    }
}

// Costs arrive in dollars, as OpenAI charges them, and are shown in pesos.
let pesosPerDollar = 1;
const pesos = (cost) => {
    const total = cost * pesosPerDollar;
    return total > 0 && total < 0.01 ? 'menos de $0.01 MXN' : `$${total.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} MXN`;
};
const count = (number) => number.toLocaleString('es-MX');
const usage = ({ cost, input, output }) =>
    input + output === 0 ? '' : `${cost === null ? 'Usó' : `Costó ${pesos(cost)}:`} ${count(input)} tokens de entrada y ${count(output)} de salida.`;
const readRange = (editor, from, to) => editor.state.doc.textBetween(from, to, '\n\n', ' ');
