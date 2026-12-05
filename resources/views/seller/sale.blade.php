@extends('layouts.app')
@section('title', 'Vendre un code')
@section('content')
<div class="mx-auto max-w-xl">
    <p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Nouvelle vente</p><h1 class="mt-1 text-3xl font-black">Scanner un QR Code</h1>
    <p class="mt-3 text-slate-600">Appuyez sur le bouton de démarrage pour autoriser la caméra, puis placez le code dans le cadre. Le code est vérifié avant de vous demander l’ETU.</p>
    <section data-qr-scanner data-form="#seller-scan-form" class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
        <div id="seller-qr-reader" data-qr-reader class="overflow-hidden"></div>
        <div class="mt-4 flex flex-wrap gap-3">
            <button type="button" data-qr-start class="rounded-xl bg-indigo-600 px-5 py-3 font-bold text-white hover:bg-indigo-700 disabled:cursor-wait disabled:opacity-60">Démarrer la caméra</button>
            <button type="button" data-qr-stop hidden class="rounded-xl border border-slate-300 px-5 py-3 font-bold hover:bg-slate-50">Arrêter le scan</button>
        </div>
        <p data-qr-status role="status" aria-live="polite" class="mt-3 text-sm text-slate-600">Appuyez sur « Démarrer la caméra » pour autoriser l’accès.</p>
    </section>
    <form id="seller-scan-form" method="post" action="{{ route('seller.scan') }}" class="mt-4 rounded-2xl border border-slate-200 bg-white p-5">@csrf<input type="hidden" name="token"><p class="text-sm text-slate-600">Après lecture, vous serez redirigé vers le formulaire de confirmation.</p><noscript><label class="mt-3 block text-sm font-semibold">Token du QR<input name="token" required class="mt-1 block w-full rounded-lg border px-3 py-2"></label></noscript></form>
    <p class="mt-3 text-sm text-slate-500">La caméra nécessite HTTPS ou localhost. Si elle ne s’ouvre pas, vérifiez l’autorisation du navigateur.</p>
</div>
@endsection
