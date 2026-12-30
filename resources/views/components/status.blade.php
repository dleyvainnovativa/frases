@php
    $messages = [
        'profile-information-updated' => 'Sus datos se guardaron.',
        'password-updated' => 'Su contraseña se cambió.',
    ];
@endphp
@if (session('status'))
    <div class="alert alert-success" role="status"><x-icon name="check" /> {{ $messages[session('status')] ?? session('status') }}</div>
@endif
