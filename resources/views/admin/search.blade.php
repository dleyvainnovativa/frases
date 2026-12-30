{{-- Search with one optional list to filter by. --}}
<form class="filter-row" method="GET">
    <div>
        <label class="form-label" for="buscar">Buscar</label>
        <input class="form-control" type="search" name="buscar" id="buscar" value="{{ $search }}" maxlength="100">
    </div>
    @isset($filter)
        <x-form.select :name="$filter['name']" :label="$filter['label']" :options="$filter['options']" :value="$filter['value']" />
    @endisset
    <button class="btn btn-secondary" type="submit"><x-icon name="search" /> Buscar</button>
</form>
