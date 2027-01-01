<dialog class="panel dialog-wide" id="dialogo-importar" aria-labelledby="titulo-importar" data-url="{{ route('documents.sections.import.store', $document, absolute: false) }}">
    <div class="import-head">
        <h2 id="titulo-importar">Traer secciones de ChatGPT o Claude</h2>
        <button class="btn btn-secondary" type="button" data-close><x-icon name="close" /> Cerrar</button>
    </div>
    <p>Las secciones se agregan a este documento. Nada de lo que ya escribió se reemplaza.</p>
    <form class="import-step">
        <h2><span class="step-number">1</span> Elija las secciones que quiere</h2>
        <fieldset class="mb-3">
            <legend class="form-label">Perspectivas</legend>
            <div class="choice-grid">
                @foreach ($perspectives as $perspective)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="perspectives" value="{{ $perspective->id }}" id="importar-perspectiva-{{ $perspective->id }}">
                        <label class="form-check-label" for="importar-perspectiva-{{ $perspective->id }}">{{ $perspective->name }}</label>
                    </div>
                @endforeach
            </div>
        </fieldset>
        <fieldset class="mb-3">
            <legend class="form-label">Otras secciones</legend>
            <div class="choice-grid">
                @foreach (App\Enums\SectionType::cases() as $type)
                    @unless (in_array($type, [App\Enums\SectionType::CentralPhrase, App\Enums\SectionType::Custom, App\Enums\SectionType::PhilosophicalAnalysis], true))
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="types" value="{{ $type->value }}" id="importar-tipo-{{ $type->value }}">
                            <label class="form-check-label" for="importar-tipo-{{ $type->value }}">{{ $type->label() }}</label>
                        </div>
                    @endunless
                @endforeach
            </div>
        </fieldset>
        <fieldset class="mb-3">
            <legend class="form-label">Frases del documento</legend>
            @include('editor.phrases', ['phrases' => $document->phrases])
            <p class="form-text">Puede añadir más. Se guardan en el documento junto con las secciones, tal como usted las escriba.</p>
            @include('imports.phrase-rows', ['min' => 0])
        </fieldset>
        <label class="form-label" for="importar-titulo">Una sección con otro título (opcional)</label>
        <input class="form-control mb-3" id="importar-titulo" name="custom" maxlength="255" placeholder="Por ejemplo: La dignidad en el oficio notarial">
        @include('imports.writing-fields', ['settings' => $document->settings])
        <p class="form-text mt-2 mb-0">Las instrucciones incluyen el texto de este documento, para que las secciones nuevas concuerden con él.</p>
    </form>
    @include('imports.steps')
    <div class="import-place" data-import="place" hidden>
        <label class="form-label" for="importar-lugar">Colocar las secciones nuevas después de</label>
        <select class="form-select" id="importar-lugar"></select>
    </div>
</dialog>
