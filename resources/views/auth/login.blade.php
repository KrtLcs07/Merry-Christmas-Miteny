@extends('layouts.app')
@section('title', 'Connexion')
@section('content')
<div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Espace sécurisé</p>
    <h1 class="mt-2 text-3xl font-black">Connexion</h1>
    <p class="mt-2 text-slate-600">Connectez-vous avec votre compte administrateur ou vendeur.</p>
    <form method="post" action="{{ route('login.store') }}" class="mt-7 space-y-5">
        @csrf
        <label class="block text-sm font-semibold">Nom d’utilisateur
            <input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
        </label>
        <label class="block text-sm font-semibold">Mot de passe
            <input type="password" name="password" autocomplete="current-password" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
        </label>
        <button class="w-full rounded-xl bg-indigo-600 px-4 py-3 font-bold text-white hover:bg-indigo-700">Se connecter</button>
    </form>
</div>
@endsection
