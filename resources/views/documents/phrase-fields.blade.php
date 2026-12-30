@php $error = $errors->first("phrases.$index.text"); @endphp
<div class="phrase-fields" data-phrase>
    <label class="form-label" for="frase-{{ $index }}">Frase</label>
    <textarea @class(['form-control', 'is-invalid' => $error]) id="frase-{{ $index }}" name="phrases[{{ $index }}][text]" rows="3" maxlength="3000" @if ($error) aria-invalid="true" aria-describedby="error-frase-{{ $index }}" @endif>{{ $phrase['text'] ?? '' }}</textarea>
    @if ($error)<div class="invalid-feedback" id="error-frase-{{ $index }}">{{ $error }}</div>@endif
    <label class="form-label mt-3" for="autor-{{ $index }}">Autor (opcional)</label>
    <input class="form-control" id="autor-{{ $index }}" name="phrases[{{ $index }}][author]" maxlength="255" value="{{ $phrase['author'] ?? '' }}">
    <button class="btn btn-outline-danger mt-3" type="button" data-remove-phrase><x-icon name="trash" /> Quitar esta frase</button>
</div>
