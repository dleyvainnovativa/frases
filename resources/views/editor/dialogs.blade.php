<dialog class="panel" id="dialogo-seccion" aria-labelledby="titulo-seccion">
    <form method="dialog">
        <h2 id="titulo-seccion">Añadir sección</h2>
        <label class="form-label" for="tipo">Tipo de sección</label>
        <select class="form-select mb-3" id="tipo" name="type">
            <option value="custom">Sección libre</option>
            @foreach (App\Enums\SectionType::cases() as $type)
                @unless (in_array($type, [App\Enums\SectionType::CentralPhrase, App\Enums\SectionType::Custom, App\Enums\SectionType::PhilosophicalAnalysis], true))
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                @endunless
            @endforeach
            <optgroup label="Perspectivas">
                @foreach ($perspectives as $perspective)
                    <option value="perspective:{{ $perspective->id }}">{{ $perspective->name }}</option>
                @endforeach
            </optgroup>
        </select>
        <label class="form-label" for="titulo-nuevo">Título</label>
        <input class="form-control mb-3" id="titulo-nuevo" name="title" maxlength="255" required>
        <p class="dialog-error" role="alert" hidden></p>
        <div class="dialog-actions">
            <button class="btn btn-primary" type="submit"><x-icon name="plus" /> Añadir</button>
            <button class="btn btn-secondary" type="button" data-close>Cancelar</button>
        </div>
    </form>
</dialog>

<dialog class="panel" id="dialogo-enlace" aria-labelledby="titulo-enlace">
    <form method="dialog">
        <h2 id="titulo-enlace">Enlace</h2>
        <label class="form-label" for="direccion">Dirección de la página o correo</label>
        <input class="form-control" id="direccion" name="href" maxlength="2000" autocomplete="off" required aria-describedby="ayuda-enlace">
        <p class="form-text mb-3" id="ayuda-enlace">Por ejemplo: www.ejemplo.com</p>
        <p class="dialog-error" role="alert" hidden></p>
        <div class="dialog-actions">
            <button class="btn btn-primary" type="submit"><x-icon name="check" /> Aplicar</button>
            <button class="btn btn-outline-danger" type="button" id="quitar-enlace" hidden>Quitar enlace</button>
            <button class="btn btn-secondary" type="button" data-close>Cancelar</button>
        </div>
    </form>
</dialog>

<dialog class="panel" id="dialogo-imagen" aria-labelledby="titulo-imagen">
    <form method="dialog">
        <h2 id="titulo-imagen">Insertar imagen</h2>
        <div class="image-picker mb-3">
            <label class="form-label" for="imagen">Imagen de su computadora</label>
            <input class="form-control" type="file" id="imagen" name="image" accept="image/jpeg,image/png,image/webp,image/gif" aria-describedby="ayuda-imagen">
            <p class="form-text mb-0" id="ayuda-imagen">JPG, PNG, WEBP o GIF, de hasta 8 MB.</p>
        </div>
        <p class="image-chosen mb-2"></p>
        <label class="form-label" for="descripcion-imagen">Descripción de la imagen</label>
        <input class="form-control" id="descripcion-imagen" name="alt" maxlength="500" aria-describedby="ayuda-descripcion">
        <p class="form-text mb-3" id="ayuda-descripcion">Ayuda a quienes no pueden verla.</p>
        <p class="dialog-error" role="alert" hidden></p>
        <div class="dialog-actions">
            <button class="btn btn-primary" type="submit"><x-icon name="image" /> Insertar</button>
            <button class="btn btn-secondary" type="button" data-close>Cancelar</button>
        </div>
    </form>
</dialog>

<dialog class="panel dialog-wide" id="dialogo-versiones" aria-labelledby="titulo-versiones">
    <h2 id="titulo-versiones">Textos anteriores de «<span class="version-section"></span>»</h2>
    <p class="version-empty">Todavía no hay textos anteriores. Se guarda una copia cada diez minutos mientras escribe.</p>
    <ul class="version-list"></ul>
    <div class="dialog-actions"><button class="btn btn-secondary" type="button" data-close>Cerrar</button></div>
</dialog>

<template id="version-template">
    <li>
        <details>
            <summary><strong class="version-date"></strong> <span class="version-reason"></span></summary>
            <p class="fw-semibold version-name"></p>
            <div class="document-body"></div>
            <button class="btn btn-primary" type="button"><x-icon name="history" /> Recuperar este texto</button>
        </details>
    </li>
</template>

<dialog class="panel dialog-wide" id="dialogo-estudio" aria-labelledby="titulo-estudio">
    <form method="dialog">
        <h2 id="titulo-estudio">Escribir el estudio completo</h2>
        <p>El asistente escribe la introducción, una sección por perspectiva, su comparación y las conclusiones. No cambia las secciones que ya tienen texto: ahí le deja una sugerencia.</p>
        <fieldset class="mb-3">
            <legend class="form-label">Perspectivas</legend>
            <div class="choice-grid">
                @foreach ($perspectives as $perspective)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="perspectives" value="{{ $perspective->id }}" id="perspectiva-{{ $perspective->id }}" @checked(in_array($perspective->id, $chosenPerspectives, true))>
                        <label class="form-check-label" for="perspectiva-{{ $perspective->id }}">{{ $perspective->name }}</label>
                    </div>
                @endforeach
            </div>
        </fieldset>
        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <label class="form-label" for="profundidad">Extensión</label>
                <select class="form-select" id="profundidad" name="depth">
                    @foreach (App\Enums\AnalysisDepth::cases() as $depth)
                        <option value="{{ $depth->value }}" @selected(($document->settings['depth'] ?? 'standard') === $depth->value)>{{ $depth->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="tono">Tono</label>
                <select class="form-select" id="tono" name="tone">
                    @foreach (App\Enums\WritingTone::cases() as $tone)
                        <option value="{{ $tone->value }}" @selected(($document->settings['tone'] ?? 'reflective') === $tone->value)>{{ $tone->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <label class="form-label" for="indicaciones">Indicaciones para el asistente (opcional)</label>
        <textarea class="form-control mb-3" id="indicaciones" name="instructions" rows="2" maxlength="1000" placeholder="Por ejemplo: relacionarlo con el oficio del notario">{{ $document->settings['instructions'] ?? '' }}</textarea>
        <p class="study-cost" role="status"></p>
        <p class="dialog-error" role="alert" hidden></p>
        <div class="dialog-actions">
            <button class="btn btn-primary" type="submit"><x-icon name="spark" /> Escribir el estudio</button>
            <button class="btn btn-secondary" type="button" data-close>Cancelar</button>
        </div>
    </form>
</dialog>

<template id="suggestion-template">
    <article class="suggestion" tabindex="-1">
        <h4><x-icon name="spark" /><span class="suggestion-label"></span></h4>
        <div class="document-body"></div>
        <p class="suggestion-cost"></p>
        <p class="suggestion-warning" hidden>Si reemplaza el texto, se quitarán las imágenes, tablas y colores de esta sección.</p>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="button" data-suggestion-action="use"></button>
            <button class="btn btn-secondary" type="button" data-suggestion-action="append">Agregar al final</button>
            <button class="btn btn-secondary" type="button" data-suggestion-action="discard">Descartar</button>
        </div>
    </article>
</template>
