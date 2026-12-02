@extends('layouts.app')
@section('title', 'Vendre un code')
@section('content')
<div class="mx-auto max-w-xl">
    <p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Nouvelle vente</p><h1 class="mt-1 text-3xl font-black">Scanner un QR Code</h1>
    <p class="mt-3 text-slate-600">Autorisez la caméra puis placez le code dans le cadre. Le code est vérifié avant de vous demander l’ETU.</p>
    <div id="seller-qr-reader" data-qr-scanner data-form="#seller-scan-form" class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white p-3"></div>
    <form id="seller-scan-form" method="post" action="{{ route('seller.scan') }}" class="mt-4 rounded-2xl border border-slate-200 bg-white p-5">@csrf<input type="hidden" name="token"><p class="text-sm text-slate-600">Après lecture, vous serez redirigé vers le formulaire de confirmation.</p><noscript><label class="mt-3 block text-sm font-semibold">Token du QR<input name="token" required class="mt-1 block w-full rounded-lg border px-3 py-2"></label></noscript></form>
    <p class="mt-3 text-sm text-slate-500">La caméra nécessite HTTPS ou localhost. Si elle ne s’ouvre pas, vérifiez l’autorisation du navigateur.</p>
</div>
@endsection
