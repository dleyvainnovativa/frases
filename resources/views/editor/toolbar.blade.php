<div class="toolbar" role="toolbar" aria-label="Formato del texto">
    <div class="tool-row">
        <div class="tool-group">
            <x-editor.tool command="undo" label="Deshacer" icon="undo" />
            <x-editor.tool command="redo" label="Rehacer" icon="redo" />
        </div>
        <div class="tool-group">
            <select class="form-select" data-command="font" aria-label="Tipo de letra" title="Tipo de letra">
                <option value="">Georgia</option>
                <option value="Arial">Arial</option>
                <option value="Verdana">Verdana</option>
                <option value="Times New Roman">Times</option>
            </select>
            <select class="form-select" data-command="size" aria-label="Tamaño de letra" title="Tamaño de letra">
                @foreach ([12, 14, 16, 18, 20, 24, 28, 32] as $size)
                    <option value="{{ $size === 14 ? '' : $size }}">{{ $size }}</option>
                @endforeach
            </select>
        </div>
        <div class="tool-group">
            <x-editor.tool command="bold" label="Negrita" class="tool-letter fw-bold">N</x-editor.tool>
            <x-editor.tool command="italic" label="Cursiva" class="tool-letter fst-italic">C</x-editor.tool>
            <x-editor.tool command="underline" label="Subrayado" class="tool-letter text-decoration-underline">S</x-editor.tool>
            <x-editor.swatches command="color" label="Color del texto" none="Color normal" :colors="['Verde' => '#205d50', 'Azul' => '#27508a', 'Rojo' => '#9a3027', 'Café' => '#7a5426', 'Gris' => '#52696d']">
                <span class="color-letter">A</span>
            </x-editor.swatches>
        </div>
        <div class="tool-group">
            <x-editor.tool command="align" value="left" label="Alinear a la izquierda" icon="align-left" />
            <x-editor.tool command="align" value="center" label="Centrar" icon="align-center" />
            <x-editor.tool command="bulletList" label="Lista con viñetas" icon="list" />
        </div>
        <button class="tool tool-text more-tools" type="button" data-bs-toggle="collapse" data-bs-target="#mas-formato" aria-expanded="false" aria-controls="mas-formato"><x-icon name="more" /><span>Más<span class="long"> opciones</span></span></button>
    </div>
    <div class="collapse" id="mas-formato">
        <div class="tool-row tool-row-more">
            <div class="tool-group">
                <select class="form-select" data-command="block" aria-label="Tipo de párrafo" title="Tipo de párrafo">
                    <option value="">Texto normal</option>
                    <option value="1">Subtítulo</option>
                    <option value="2">Subtítulo menor</option>
                </select>
                <select class="form-select" data-command="lineHeight" aria-label="Espacio entre líneas" title="Espacio entre líneas">
                    <option value="">Espacio normal</option>
                    <option value="1.2">Espacio sencillo</option>
                    <option value="1.5">Espacio 1.5</option>
                    <option value="2">Espacio doble</option>
                </select>
            </div>
            <x-editor.tool command="align" value="right" label="Alinear a la derecha" icon="align-right" text />
            <x-editor.tool command="align" value="justify" label="Justificar" icon="align-justify" text />
            <x-editor.tool command="orderedList" label="Lista numerada" icon="list-numbers" text />
            <x-editor.tool command="indent" value="1" label="Aumentar sangría" icon="indent" text />
            <x-editor.tool command="indent" value="-1" label="Reducir sangría" icon="outdent" text />
            <x-editor.tool command="blockquote" label="Cita" icon="quote" text />
            <x-editor.tool command="strike" label="Tachado" icon="strike" text />
            <x-editor.swatches command="highlight" label="Resaltar" none="Sin resaltar" :colors="['Amarillo' => '#fbeeb0', 'Verde' => '#d5ead9', 'Azul' => '#d3e4f3', 'Rosa' => '#f6dbdb']">
                <span class="highlight-letter">A</span> <span>Resaltar</span>
            </x-editor.swatches>
            <x-editor.tool command="link" label="Enlace" icon="link" text />
            <x-editor.tool command="image" label="Imagen" icon="image" text />
            <x-editor.tool command="table" label="Tabla" icon="table" text />
            <x-editor.tool command="separator" label="Línea divisoria" icon="separator" text />
            <x-editor.tool command="clear" label="Quitar formato" icon="clear" text />
        </div>
    </div>
    <div class="tool-row table-tools" hidden>
        <span class="fw-semibold">Tabla:</span>
        <x-editor.tool command="addRow" label="Agregar fila" icon="plus" text />
        <x-editor.tool command="addColumn" label="Agregar columna" icon="plus" text />
        <x-editor.tool command="deleteRow" label="Quitar fila" icon="close" text />
        <x-editor.tool command="deleteColumn" label="Quitar columna" icon="close" text />
        <x-editor.tool command="deleteTable" label="Eliminar tabla" icon="trash" text />
    </div>
</div>
