@extends('layouts.app')
@section('title', 'Prévisualisation des QR')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Étape 1 / 2</p><h1 class="mt-1 text-3xl font-black">Vérifiez les QR Codes</h1><p class="mt-2 text-slate-600">Cet aperçu expire le {{ $preview->expires_at->format('d/m/Y à H:i') }}. Rien n’est enregistré avant validation.</p></div>
    <form method="post" action="{{ route('admin.preview.confirm', $preview) }}" onsubmit="return confirm('Valider définitivement cette génération ?')">@csrf<button class="rounded-xl bg-emerald-600 px-5 py-3 font-bold text-white hover:bg-emerald-700">Valider la génération ({{ count($images) }})</button></form>
</div>
<div class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
    @foreach($images as $item)
        <article class="rounded-xl border border-slate-200 bg-white p-3 text-center"><img class="mx-auto aspect-square w-full max-w-40" src="data:image/png;base64,{{ $item['image'] }}" alt="QR code {{ $item['reference'] }}"><p class="mt-2 break-all text-xs font-bold">{{ $item['reference'] }}</p></article>
    @endforeach
</div>
<a href="{{ route('admin.codes') }}" class="mt-6 inline-block text-sm font-semibold text-slate-600 hover:text-slate-900">Annuler et revenir aux codes</a>
@endsection
