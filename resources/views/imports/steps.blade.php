{{-- Steps 2 and 3 of an import. resources/js/importer.js gives them life. --}}
<section class="import-step">
    <h2><span class="step-number">2</span> Pídalo en ChatGPT o Claude</h2>
    <p>Copie las instrucciones, abra ChatGPT o Claude, péguelas en una conversación nueva y envíelas.</p>
    <div class="import-actions">
        <button class="btn btn-primary" type="button" data-import="copy"><x-icon name="copy" /> Copiar las instrucciones</button>
        <a class="btn btn-secondary" href="https://chatgpt.com/" target="_blank" rel="noopener noreferrer">Abrir ChatGPT</a>
        <a class="btn btn-secondary" href="https://claude.ai/new" target="_blank" rel="noopener noreferrer">Abrir Claude</a>
    </div>
    <p class="import-message" role="status" data-import="copied"></p>
    <details data-import="prompt" hidden>
        <summary>Ver las instrucciones</summary>
        <textarea class="form-control" rows="8" readonly aria-label="Instrucciones"></textarea>
    </details>
</section>

<section class="import-step">
    <h2><span class="step-number">3</span> Pegue aquí la respuesta</h2>
    <p id="importar-ayuda">Cuando termine de escribir, copie la respuesta completa y péguela en este cuadro. No importa si trae texto de más.</p>
    <div class="alert alert-warning import-continue" data-import="continue" tabindex="-1" hidden>
        <p><strong>La respuesta llegó incompleta.</strong> Lo que ya pegó está guardado en esta página. Para recibir el resto:</p>
        <ol>
            <li>Copie este mensaje y envíelo <strong>en la misma conversación</strong>.</li>
            <li>Copie la nueva respuesta y péguela abajo.</li>
        </ol>
        <button class="btn btn-primary" type="button" data-import="copy-continuation"><x-icon name="copy" /> Copiar el mensaje para continuar</button>
        <p class="import-message" role="status" data-import="continuation-copied"></p>
    </div>
    <label class="form-label" for="importar-respuesta" data-import="label">Respuesta de ChatGPT o Claude</label>
    <textarea class="form-control import-answer" id="importar-respuesta" rows="6" data-import="answer" aria-describedby="importar-ayuda" spellcheck="false" autocomplete="off"></textarea>
    <p class="dialog-error mt-3 mb-0" role="alert" data-import="error" hidden></p>
    <div class="import-actions mt-3">
        <button class="btn btn-primary" type="button" data-import="review"><x-icon name="check" /> Revisar la respuesta</button>
        <label class="btn btn-secondary import-file"><x-icon name="file" /> Elegir un archivo
            <input class="visually-hidden" type="file" accept=".json,.txt,application/json,text/plain" data-import="file">
        </label>
    </div>
</section>

<section class="import-step import-result" data-import="result" tabindex="-1" hidden>
    <h2><x-icon name="check" /> Esto es lo que llegó</h2>
    <p class="import-title" data-import="title"></p>
    <p data-import="description"></p>
    <div data-import="phrases">
        <h3></h3>
        <ul></ul>
    </div>
    <ol data-import="sections"></ol>
    <p class="alert alert-warning" data-import="marks"><x-icon name="info" /> <span></span></p>
    <p data-import="notes"></p>
    <div class="import-actions">
        <button class="btn btn-primary" type="button" data-import="store"><x-icon name="plus" /> <span></span></button>
        <button class="btn btn-secondary" type="button" data-import="restart">Pegar otra respuesta</button>
    </div>
    <p class="dialog-error mt-3 mb-0" role="alert" data-import="store-error" hidden></p>
</section>
