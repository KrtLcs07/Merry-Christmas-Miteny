@extends('layouts.app')
@section('title', 'ETU révélé')
@section('content')
<div class="mx-auto max-w-xl rounded-2xl border border-amber-200 bg-white p-6 shadow-sm">
    <p class="text-sm font-bold uppercase tracking-widest text-amber-700">Accès confidentiel · consultation journalisée</p>
    <h1 class="mt-2 text-2xl font-black">ETU du code {{ $code->reference }}</h1>
    <p class="mt-5 select-all rounded-xl bg-amber-50 p-5 text-2xl font-bold tracking-wider" aria-label="ETU révélé">{{ $etu }}</p>
    <p class="mt-4 text-sm text-slate-600">Ne copiez pas cette donnée sur un appareil partagé. Elle n’est pas conservée dans la session.</p>
    <a href="{{ route('admin.code', $code) }}" class="mt-5 inline-block rounded-lg bg-slate-900 px-4 py-3 font-bold text-white">Fermer cette consultation</a>
</div>
@endsection
