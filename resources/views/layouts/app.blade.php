<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Arca do Aventureiro')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/characters.css') }}">
    <link rel="stylesheet" href="{{ asset('css/catalog-picker.css') }}">
    <script src="{{ asset('js/catalog-picker.js') }}" defer></script>
    @stack('styles')
</head>
@php($activeSystem = trim($__env->yieldContent('system-code', 'OP')))
<body data-system="{{ $activeSystem }}">
    <header class="topbar">
        <a class="brand" href="{{ route('characters.index') }}">Arca do Aventureiro</a>
        @auth
            <div class="topbar-actions">
                <a href="{{ route('characters.index') }}">Personagens</a>
                <a href="{{ route('catalog.index', ['system' => $activeSystem]) }}">Catálogo</a>
                <span>{{ auth()->user()->nome_usuario }}</span>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="button button-quiet">Sair</button></form>
            </div>
        @endauth
    </header>
    <main class="container">
        @if (session('status')) <p class="notice">{{ session('status') }}</p> @endif
        @yield('content')
    </main>
</body>
</html>
