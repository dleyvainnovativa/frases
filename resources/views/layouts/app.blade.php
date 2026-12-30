@extends('layouts.base')

@section('body')
    <a class="visually-hidden-focusable position-absolute p-2 bg-white" href="#contenido">Ir al contenido</a>
    @php
        $user = auth()->user();
        $main = array_filter([
            ['documents.index', 'file', 'Mis documentos', 'documents.*'],
            ['library.index', 'book', 'Estudios', null],
            $user->can('reviewDocuments') ? ['reviews.index', 'check', 'Por revisar', 'reviews.*'] : null,
        ]);
        $admin = $user->can('administer') ? [
            ['admin.dashboard', 'dashboard', 'Panel de control'], ['admin.users.index', 'user', 'Usuarios'], ['admin.invitations.index', 'mail', 'Invitaciones'],
            ['admin.documents', 'file', 'Documentos'], ['admin.publications', 'book', 'Publicaciones'], ['admin.categories.index', 'list', 'Categorías'],
            ['admin.perspectives.index', 'scale', 'Perspectivas'], ['admin.templates.index', 'copy', 'Plantillas'], ['admin.ai-usage', 'chart', 'Uso de la IA de todos'],
            ['admin.system', 'archive', 'Sistema'], ['admin.settings.edit', 'more', 'Configuración'],
        ] : [];
    @endphp
    <header class="app-bar" data-bar>
        <x-brand />
        <nav class="bar-nav" aria-label="Principal">
            <ul class="navbar-nav me-auto">
                @foreach ($main as [$route, $icon, $label, $pattern])
                    <li class="nav-item"><a @class(['nav-link', 'active' => $pattern && request()->routeIs($pattern)]) @if ($pattern && request()->routeIs($pattern)) aria-current="page" @endif href="{{ route($route) }}"><x-icon :name="$icon" /> {{ $label }}</a></li>
                @endforeach
                @if ($admin)
                    <li class="nav-item dropdown">
                        <button @class(['nav-link dropdown-toggle', 'active' => request()->routeIs('admin.*')]) type="button" data-bs-toggle="dropdown" aria-expanded="false">Administración <x-icon name="down" /></button>
                        <ul class="dropdown-menu admin-menu">
                            @foreach ($admin as [$route, $icon, $label])
                                <li><a class="dropdown-item text-decoration-none" href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif><x-icon :name="$icon" /> {{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @endif
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('usage.*')]) href="{{ route('usage.index') }}"><x-icon name="chart" /> Uso de la IA</a></li>
                <li class="nav-item dropdown">
                    <button class="nav-link dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        Mi cuenta <x-icon name="down" />
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item text-decoration-none" href="{{ route('account.edit') }}">Mis datos y contraseña</a></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item" type="submit">Cerrar sesión</button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </nav>
        <button class="btn btn-secondary menu-button" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="menu"><x-icon name="menu" /> Menú</button>
    </header>
    <dialog class="side-drawer app-drawer" id="menu" aria-labelledby="menu-titulo">
        <div class="drawer-head">
            <h2 id="menu-titulo">Menú</h2>
            <button type="button" data-close aria-label="Cerrar el menú"><x-icon name="close" /></button>
        </div>
        <nav aria-label="Menú">
            <ul>
                @foreach ([...$main, ['usage.index', 'chart', 'Uso de la IA', 'usage.*'], ['account.edit', 'user', 'Mi cuenta', 'account.*']] as [$route, $icon, $label, $pattern])
                    <li><a href="{{ route($route) }}" @if ($pattern && request()->routeIs($pattern)) aria-current="page" @endif><x-icon :name="$icon" /> {{ $label }}</a></li>
                @endforeach
            </ul>
            @if ($admin)
                <h3>Administración</h3>
                <ul>
                    @foreach ($admin as [$route, $icon, $label])
                        <li><a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif><x-icon :name="$icon" /> {{ $label }}</a></li>
                    @endforeach
                </ul>
            @endif
        </nav>
        <form class="drawer-actions" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-secondary w-100" type="submit">Cerrar sesión</button>
        </form>
    </dialog>
    <main class="container-fluid page @yield('page-class')" id="contenido">
        <x-status />
        @yield('content')
    </main>
@endsection
