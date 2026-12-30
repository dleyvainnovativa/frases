@php $tones = App\Enums\WritingTone::cases(); @endphp
<aside class="panel assistant" id="asistente" aria-label="Asistente de IA">
    <div class="assistant-head">
        <span class="ai-icon"><x-icon name="spark" /></span>
        <h2>Asistente de IA</h2>
        <button class="btn assistant-close" type="button" aria-label="Cerrar el asistente"><x-icon name="close" /></button>
    </div>
    @if ($aiConfigured)
        <div class="ai-run" hidden>
            <p class="ai-run-message" role="status"></p>
            <progress aria-label="Avance del estudio"></progress>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-secondary" type="button" data-run-action="detener"><x-icon name="stop" /> Detener</button>
                <button class="btn btn-primary" type="button" data-run-action="reintentar"><x-icon name="refresh" /> Terminar lo que falta</button>
                <button class="btn btn-secondary" type="button" data-run-action="cerrar">Entendido</button>
            </div>
        </div>
        <button class="btn btn-primary w-100 mb-3" type="button" id="escribir-estudio"><x-icon name="spark" /> Escribir el estudio</button>
        <p class="ai-spent">Costo de este documento: <strong data-spent></strong></p>
        <div class="current"><small></small><strong></strong></div>
        <ul class="ai-working" aria-live="polite"></ul>

        <div class="ai-actions" data-actions="empty">
            <x-editor.ai-action operation="generate" icon="edit">Escribir esta sección</x-editor.ai-action>
        </div>
        <div class="ai-actions" data-actions="section">
            <x-editor.ai-action operation="expand" icon="expand">Ampliar el análisis</x-editor.ai-action>
            <x-editor.ai-action operation="summarize" icon="short">Resumir el texto</x-editor.ai-action>
            <x-editor.ai-action operation="improve" icon="edit">Mejorar la redacción</x-editor.ai-action>
            <x-editor.ai-action operation="references" icon="book">Sugerir referencias</x-editor.ai-action>
            <x-editor.ai-action operation="generate" icon="refresh">Generar otra versión</x-editor.ai-action>
            <details>
                <summary>Más acciones</summary>
                <x-editor.ai-action operation="arguments" icon="plus">Agregar argumentos</x-editor.ai-action>
                @foreach ($tones as $tone)
                    <x-editor.ai-action operation="tone" icon="edit" :tone="$tone->value">Tono {{ mb_strtolower($tone->label()) }}</x-editor.ai-action>
                @endforeach
            </details>
        </div>
        <div class="ai-actions" data-actions="selection">
            <x-editor.ai-action operation="selection_clarify" icon="edit">Hacerlo más claro</x-editor.ai-action>
            <x-editor.ai-action operation="selection_correct" icon="check">Corregir la ortografía</x-editor.ai-action>
            <x-editor.ai-action operation="selection_expand" icon="expand">Ampliarlo</x-editor.ai-action>
            <x-editor.ai-action operation="selection_summarize" icon="short">Resumirlo</x-editor.ai-action>
            <x-editor.ai-action operation="selection_explain" icon="info">Explicar los conceptos</x-editor.ai-action>
            <details>
                <summary>Más acciones</summary>
                <x-editor.ai-action operation="selection_rewrite" icon="refresh">Decirlo de otra forma</x-editor.ai-action>
                @foreach ($tones as $tone)
                    <x-editor.ai-action operation="selection_tone" icon="edit" :tone="$tone->value">Tono {{ mb_strtolower($tone->label()) }}</x-editor.ai-action>
                @endforeach
            </details>
        </div>

        <hr>
        <form id="pregunta">
            <label class="form-label" for="texto-pregunta">Hacer una pregunta</label>
            <textarea class="form-control mb-2" id="texto-pregunta" name="question" rows="3" maxlength="1000" placeholder="Por ejemplo: ¿Cómo se relaciona esta idea con el deber moral?"></textarea>
            <button class="btn btn-secondary w-100" type="submit"><x-icon name="send" /> Consultar</button>
            <p class="ai-price mt-2 mb-0" data-price-of="question"></p>
        </form>
        <hr>
        <div class="ai-actions">
            <x-editor.ai-action operation="review" icon="check">Revisar la coherencia del documento</x-editor.ai-action>
        </div>
        <p class="help-note"><x-icon name="info" /> <span>Usted decide si usa cada sugerencia. La IA puede equivocarse: revise las citas y referencias.</span></p>
    @else
        <p class="mb-0">El asistente todavía no está configurado. Avise a su administrador.</p>
    @endif
</aside>
