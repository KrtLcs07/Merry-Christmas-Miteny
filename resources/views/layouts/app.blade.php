<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'QR Campus') · QR Campus</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('admin.dashboard') : route('seller.dashboard')) : route('login') }}" class="text-xl font-black tracking-tight text-indigo-700">QR Campus</a>
            @auth
                <nav class="flex flex-wrap items-center justify-end gap-x-4 gap-y-2 text-sm font-medium">
                    @if(auth()->user()->isAdmin())
                        <a class="hover:text-indigo-700" href="{{ route('admin.dashboard') }}">Tableau de bord</a>
                        <a class="hover:text-indigo-700" href="{{ route('admin.codes') }}">Codes</a>
                        <a class="hover:text-indigo-700" href="{{ route('admin.scan') }}">Scanner</a>
                        <a class="hover:text-indigo-700" href="{{ route('admin.users') }}">Utilisateurs</a>
                        <a class="hover:text-indigo-700" href="{{ route('admin.security') }}">Sécurité</a>
                        <a class="hover:text-indigo-700" href="{{ route('admin.audit') }}">Audit</a>
                    @else
                        <a class="hover:text-indigo-700" href="{{ route('seller.dashboard') }}">Accueil</a>
                        <a class="hover:text-indigo-700" href="{{ route('seller.sale') }}">Vendre un code</a>
                        <a class="hover:text-indigo-700" href="{{ route('seller.sales') }}">Mes ventes</a>
                    @endif
                    <span class="hidden text-slate-500 sm:inline">{{ auth()->user()->name }}</span>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="rounded-lg border border-slate-300 px-3 py-2 hover:bg-slate-100">Déconnexion</button></form>
                </nav>
            @endauth
        </div>
    </header>
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if(session('success'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-rose-800" role="alert">
                <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
    @livewireScripts
</body>
</html>
