@extends('layouts.app')
@section('title', 'Utilisateurs')
@section('content')
<p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Administration</p><h1 class="mt-1 text-3xl font-black">Utilisateurs</h1>
<details class="mt-6 rounded-2xl border border-slate-200 bg-white p-5" open>
    <summary class="cursor-pointer text-lg font-bold">Créer un compte vendeur</summary>
    <form method="post" action="{{ route('admin.users.create') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
        @csrf
        <label class="text-sm font-semibold">Nom complet<input name="name" required maxlength="255" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-semibold">Nom d’utilisateur<input name="username" required maxlength="80" pattern="[A-Za-z0-9_-]+" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <label class="text-sm font-semibold">Promotion (facultatif)<input name="promotion" maxlength="100" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <div class="grid grid-cols-2 gap-3"><label class="text-sm font-semibold">Mot de passe<input type="password" name="password" required minlength="12" autocomplete="new-password" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2"></label><label class="text-sm font-semibold">Confirmation<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2"></label></div>
        <button class="w-fit rounded-lg bg-indigo-600 px-5 py-3 font-bold text-white">Créer le vendeur</button>
    </form>
</details>
<div class="mt-6 space-y-4">
@foreach($users as $user)
    <article class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="text-lg font-bold">{{ $user->name }} <span class="text-sm font-normal text-slate-500">(@{{ $user->username }})</span></h2><span class="rounded-full px-3 py-1 text-xs font-bold {{ $user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">{{ $user->is_active ? 'Actif' : 'Inactif' }} · {{ $user->role }} · {{ $user->sales_count }} ventes</span></div>
        <form method="post" action="{{ route('admin.users.update', $user) }}" class="mt-4 grid gap-3 sm:grid-cols-3">@csrf @method('PUT')
            <label class="text-xs font-semibold text-slate-500">Nom<input name="name" value="{{ $user->name }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900"></label>
            <label class="text-xs font-semibold text-slate-500">Nom d’utilisateur<input name="username" value="{{ $user->username }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900"></label>
            <label class="text-xs font-semibold text-slate-500">Promotion<input name="promotion" value="{{ $user->promotion }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900"></label>
            <button class="w-fit rounded-lg border border-slate-300 px-4 py-2 text-sm font-bold hover:bg-slate-50">Enregistrer</button>
        </form>
        <div class="mt-3 flex flex-wrap gap-3">
            @if($user->role === 'vendeur')
                <form method="post" action="{{ route('admin.users.toggle', $user) }}">@csrf<button class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-semibold text-amber-800">{{ $user->is_active ? 'Désactiver' : 'Activer' }}</button></form>
            @endif
            <details><summary class="cursor-pointer rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Réinitialiser le mot de passe</summary>
                <form method="post" action="{{ route('admin.users.password', $user) }}" class="mt-2 flex flex-wrap gap-2">@csrf @method('PUT')
                    <input type="password" name="password" placeholder="Nouveau mot de passe (12+ caractères)" required minlength="12" class="min-w-64 rounded-lg border border-slate-300 px-3 py-2">
                    <input type="password" name="password_confirmation" placeholder="Confirmer" required minlength="12" class="min-w-48 rounded-lg border border-slate-300 px-3 py-2">
                    <button class="rounded-lg bg-slate-900 px-4 py-2 font-semibold text-white">Remplacer</button>
                </form>
            </details>
        </div>
    </article>
@endforeach
</div>
<div class="mt-5">{{ $users->links() }}</div>
@endsection
