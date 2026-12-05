@extends('layouts.app')
@section('title', 'Scanner administrateur')
@section('content')
<div class="mx-auto max-w-2xl">
    <p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Recherche sécurisée</p>
    <h1 class="mt-1 text-3xl font-black">Scanner ou retrouver un code</h1>
    <section data-qr-scanner data-form="#admin-scan-form" class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
        <div id="admin-qr-reader" data-qr-reader class="overflow-hidden"></div>
        <div class="mt-4 flex flex-wrap gap-3">
            <button type="button" data-qr-start class="rounded-xl bg-indigo-600 px-5 py-3 font-bold text-white hover:bg-indigo-700 disabled:cursor-wait disabled:opacity-60">Démarrer la caméra</button>
            <button type="button" data-qr-stop hidden class="rounded-xl border border-slate-300 px-5 py-3 font-bold hover:bg-slate-50">Arrêter le scan</button>
        </div>
        <p data-qr-status role="status" aria-live="polite" class="mt-3 text-sm text-slate-600">Appuyez sur « Démarrer la caméra » pour autoriser l’accès.</p>
    </section>
    <form id="admin-scan-form" method="post" action="{{ route('admin.scan.lookup') }}" class="mt-5 space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf
        <input type="hidden" name="token">
        <label class="block text-sm font-semibold">Ou saisir la référence interne
            <input name="reference" maxlength="64" class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-3 font-normal" placeholder="QR-...">
        </label>
        <button class="rounded-lg bg-indigo-600 px-5 py-3 font-bold text-white">Rechercher</button>
    </form>
    <p class="mt-3 text-sm text-slate-500">L’accès caméra nécessite une connexion HTTPS (ou localhost). L’ETU ne sera jamais montré ici.</p>
</div>
@endsection
