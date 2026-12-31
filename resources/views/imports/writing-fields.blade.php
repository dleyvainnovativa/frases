{{-- Length, tone and wishes, shared by the import page and the editor's dialog. --}}
@php $settings = $settings ?? []; @endphp
<div class="row g-3 mb-3">
    <div class="col-sm-6">
        <label class="form-label" for="importar-extension">Extensión de cada sección</label>
        <select class="form-select" id="importar-extension" name="depth">
            @foreach (App\Enums\AnalysisDepth::cases() as $depth)
                <option value="{{ $depth->value }}" @selected(($settings['depth'] ?? 'standard') === $depth->value)>{{ $depth->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="importar-tono">Tono</label>
        <select class="form-select" id="importar-tono" name="tone">
            @foreach (App\Enums\WritingTone::cases() as $tone)
                <option value="{{ $tone->value }}" @selected(($settings['tone'] ?? 'reflective') === $tone->value)>{{ $tone->label() }}</option>
            @endforeach
        </select>
    </div>
</div>
<label class="form-label" for="importar-indicaciones">Indicaciones (opcional)</label>
<textarea class="form-control" id="importar-indicaciones" name="instructions" rows="2" maxlength="1000" placeholder="Por ejemplo: relacionarlo con el oficio del notario">{{ $settings['instructions'] ?? '' }}</textarea>
