import { request } from './editor/api';

const count = (number, one, many) => `${number.toLocaleString('es-MX')} ${number === 1 ? one : many}`;

/** Copies a text that may still be on its way. Safari only allows it if the copy starts with the click. */
async function copy(text) {
    try {
        if (window.ClipboardItem) {
            await navigator.clipboard.write([new ClipboardItem({ 'text/plain': text.then((value) => new Blob([value], { type: 'text/plain' })) })]);
        } else {
            await navigator.clipboard.writeText(await text);
        }
        return true;
    } catch {
        return false;
    }
}

const explain = (error) => (error.message && !(error instanceof TypeError) ? error.message : 'No se pudo completar. Revise su conexión e inténtelo de nuevo.');

/**
 * Carries a study by hand between the application and a chat: copy the instructions,
 * paste the answer, look at what arrived and store it. The import page and the editor share it.
 */
export class Importer {
    /** @param options.storeLabel(count) Text of the final button; options.store(answer) stores and ends. The answer is { texts, phrases } */
    constructor(root, options) {
        this.root = root;
        this.url = root.dataset.url;
        this.form = root.querySelector('form');
        this.options = options;
        this.part('copy').addEventListener('click', () => this.copyPrompt());
        this.part('copy-continuation').addEventListener('click', () => this.copyText(Promise.resolve(this.continuation), 'continuation-copied', 'Listo, el mensaje está copiado. Envíelo en la misma conversación.'));
        this.part('review').addEventListener('click', () => this.review());
        this.part('answer').addEventListener('paste', () => setTimeout(() => this.review()));
        this.part('store').addEventListener('click', () => this.store());
        this.part('restart').addEventListener('click', () => {
            this.reset();
            this.part('answer').focus();
        });
        this.part('file').addEventListener('change', async (event) => {
            const file = event.target.files[0];
            if (!file) return;
            this.part('answer').value = await file.text();
            event.target.value = '';
            this.review();
        });
        // Enter in a text field must not send the page away.
        this.form.addEventListener('submit', (event) => event.preventDefault());
        this.reset();
    }

    part(name) {
        return this.root.querySelector(`[data-import="${name}"]`);
    }

    reset() {
        this.texts = [];
        this.part('answer').value = '';
        this.part('continue').hidden = true;
        this.part('result').hidden = true;
        this.part('error').hidden = true;
        this.part('label').textContent = 'Respuesta de ChatGPT o Claude';
    }

    fail(name, error) {
        this.part(name).textContent = explain(error);
        this.part(name).hidden = false;
    }

    /** Runs one request at a time for each button. */
    async busy(button, action) {
        if (button.disabled) return;
        button.disabled = true;
        try {
            await action();
        } finally {
            button.disabled = false;
        }
    }

    /** The rows of documents/phrase-fields.blade.php. The server ignores blank ones. */
    phrases() {
        return [...this.form.querySelectorAll('[data-phrase]')].map((row) => ({
            text: row.querySelector('textarea').value,
            author: row.querySelector('input').value,
        }));
    }

    async copyPrompt() {
        if (!this.form.reportValidity()) return;
        await this.busy(this.part('copy'), async () => {
            const data = new FormData(this.form);
            const prompt = this.preparePrompt({ ...Object.fromEntries(data), phrases: this.phrases(), perspectives: data.getAll('perspectives'), types: data.getAll('types') });
            await this.copyText(prompt, 'copied', 'Listo, las instrucciones están copiadas. Ahora péguelas en ChatGPT o Claude.');
        });
    }

    async preparePrompt(choices) {
        await this.options.beforePrompt?.();
        const { prompt } = await request('POST', `${this.url}/instrucciones`, choices);
        const details = this.part('prompt');
        details.querySelector('textarea').value = prompt;
        details.hidden = false;
        return prompt;
    }

    async copyText(text, status, done) {
        const message = this.part(status);
        message.classList.remove('is-error');
        message.textContent = '';
        const copied = await copy(text);
        try {
            const value = await text;
            message.textContent = done;
            if (copied) return;
            // Without permission or HTTPS, the old way still works in most browsers.
            const details = this.part('prompt');
            const area = details.querySelector('textarea');
            area.value = value;
            details.hidden = false;
            details.open = true;
            area.select();
            if (!document.execCommand('copy')) message.textContent = 'El navegador no permitió copiar. El texto está seleccionado abajo: cópielo con Ctrl+C.';
        } catch (error) {
            message.classList.add('is-error');
            message.textContent = explain(error);
        }
    }

    async review() {
        await this.busy(this.part('review'), async () => {
            const answer = this.part('answer');
            this.part('error').hidden = true;
            try {
                const texts = [...this.texts, answer.value];
                const phrases = this.phrases();
                const study = await request('POST', `${this.url}/revisar`, { texts, phrases });
                this.texts = texts;
                // What gets stored is what the person is about to see.
                this.reviewedPhrases = phrases;
                answer.value = '';
                this.show(study);
            } catch (error) {
                this.fail('error', error);
            }
        });
    }

    show(study) {
        const text = (name, value) => {
            this.part(name).textContent = value ?? '';
            this.part(name).hidden = !value;
        };
        const marks = study.sections.reduce((sum, section) => sum + section.marks, 0);
        const total = study.sections.length;
        this.continuation = study.continuation;
        text('title', study.title);
        text('description', study.description);
        const phrases = this.part('phrases');
        phrases.hidden = study.phrases.length === 0;
        phrases.querySelector('h3').textContent = this.options.phrasesLabel(study.phrases.length);
        phrases.querySelector('ul').replaceChildren(
            ...study.phrases.map((phrase) => {
                const item = document.createElement('li');
                item.textContent = phrase.author ? `${phrase.text} (${phrase.author})` : phrase.text;
                return item;
            }),
        );
        text('notes', study.skipped ? `${count(study.skipped, 'sección llegó vacía', 'secciones llegaron vacías')} y no se guardará${study.skipped === 1 ? '' : 'n'}.` : '');
        this.part('sections').replaceChildren(
            ...study.sections.map((section) => {
                const item = document.createElement('li');
                const name = document.createElement('strong');
                const detail = document.createElement('span');
                name.textContent = section.title;
                detail.textContent = [
                    count(section.words, 'palabra', 'palabras'),
                    section.cut && 'llegó cortada',
                    section.fills && 'llenará la sección vacía del documento',
                ].filter(Boolean).join(', ');
                item.append(name, detail);
                return item;
            }),
        );
        this.part('marks').hidden = marks === 0;
        this.part('marks').querySelector('span').textContent = `${count(marks, 'cita o referencia quedará marcada', 'citas o referencias quedarán marcadas')} con «Requiere verificación». Compruébelas antes de publicar, porque la IA puede inventarlas.`;

        const store = this.part('store');
        store.hidden = total === 0;
        store.querySelector('span').textContent = study.continuation ? 'Usar solo lo que llegó' : this.options.storeLabel(total);
        store.classList.toggle('btn-primary', !study.continuation);
        store.classList.toggle('btn-secondary', Boolean(study.continuation));
        this.part('store-error').hidden = true;
        this.part('continuation-copied').textContent = '';
        this.part('continue').hidden = !study.continuation;
        this.part('label').textContent = study.continuation ? 'Resto de la respuesta' : 'Respuesta de ChatGPT o Claude';
        this.part('result').hidden = false;
        this.options.onReview?.(study);

        const target = this.part(study.continuation ? 'continue' : 'result');
        target.focus({ preventScroll: true });
        target.scrollIntoView({ block: 'start' });
    }

    async store() {
        await this.busy(this.part('store'), async () => {
            this.part('store-error').hidden = true;
            try {
                await this.options.store({ texts: this.texts, phrases: this.reviewedPhrases });
            } catch (error) {
                this.fail('store-error', error);
            }
        });
    }
}
