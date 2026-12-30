<div class="dropdown">
    <button class="btn section-menu" type="button" data-bs-toggle="dropdown" aria-expanded="false"><x-icon name="dots" /></button>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><button class="dropdown-item" type="button" data-section-action="up"><x-icon name="up" /> Subir</button></li>
        <li><button class="dropdown-item" type="button" data-section-action="down"><x-icon name="arrow-down" /> Bajar</button></li>
        @unless ($phrases ?? false)
            <li><button class="dropdown-item" type="button" data-section-action="duplicate"><x-icon name="copy" /> Duplicar</button></li>
            <li><button class="dropdown-item" type="button" data-section-action="versions"><x-icon name="history" /> Ver textos anteriores</button></li>
            <li><button class="dropdown-item text-danger" type="button" data-section-action="delete"><x-icon name="trash" /> Eliminar sección</button></li>
        @endunless
    </ul>
</div>
