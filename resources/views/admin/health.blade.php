<ul class="health">
    @foreach ($checks as $check)
        <li @class(['needs-attention' => ! $check['ok']])>
            <x-icon :name="$check['ok'] ? 'check' : 'info'" />
            <div><strong>{{ $check['name'] }}{{ $check['ok'] ? '' : ': requiere atención' }}</strong><span class="d-block">{{ $check['detail'] }}</span></div>
        </li>
    @endforeach
</ul>
