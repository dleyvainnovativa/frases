@extends('layouts.base')

@section('body')
    <main class="auth">
        <x-brand />
        <div class="auth-sheet">
            <h1>@yield('title')</h1>
            <x-status />
            @yield('content')
        </div>
    </main>
@endsection
