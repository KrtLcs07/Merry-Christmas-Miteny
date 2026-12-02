@extends('layouts.app')
@section('title', 'Codes QR')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Inventaire</p><h1 class="mt-1 text-3xl font-black">Codes QR</h1></div>
    <a href="{{ route('admin.scan') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-3 font-semibold hover:bg-slate-100">Rechercher / scanner</a>
</div>
<form method="post" action="{{ route('admin.preview.create') }}" class="mt-6 flex flex-wrap items-end gap-3 rounded-2xl border border-indigo-100 bg-indigo-50 p-5">
    @csrf
    <label class="text-sm font-semibold">Nombre de codes à générer
        <input type="number" name="quantity" min="1" max="{{ config('qr-security.generation_limit') }}" value="{{ old('quantity', 10) }}" required class="mt-1 block w-44 rounded-lg border border-slate-300 bg-white px-3 py-2">
    </label>
    <button class="rounded-lg bg-indigo-600 px-5 py-2.5 font-bold text-white hover:bg-indigo-700">Prévisualiser</button>
    <span class="text-sm text-slate-600">Maximum {{ config('qr-security.generation_limit') }} par génération</span>
</form>
<form method="get" class="mt-6 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
    <input name="reference" value="{{ request('reference') }}" placeholder="Référence" class="rounded-lg border border-slate-300 px-3 py-2">
    <select name="status" class="rounded-lg border border-slate-300 px-3 py-2"><option value="">Tous les états</option>@foreach(['available' => 'Disponible', 'sold' => 'Vendu', 'revoked' => 'Révoqué'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
    <select name="seller" class="rounded-lg border border-slate-300 px-3 py-2"><option value="">Tous les vendeurs</option>@foreach($sellers as $seller)<option value="{{ $seller->id }}" @selected(request('seller') == $seller->id)>{{ $seller->name }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ request('from') }}" class="rounded-lg border border-slate-300 px-3 py-2" aria-label="Généré après">
    <div class="flex gap-2"><input type="date" name="to" value="{{ request('to') }}" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2" aria-label="Généré avant"><button class="rounded-lg bg-slate-900 px-4 py-2 font-semibold text-white">Filtrer</button></div>
</form>
<div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="bg-slate-100 text-xs uppercase tracking-wide text-slate-600"><tr><th class="px-4 py-3">Référence</th><th class="px-4 py-3">Généré le</th><th class="px-4 py-3">État</th><th class="px-4 py-3">Vendu le</th><th class="px-4 py-3">Vendeur</th><th class="px-4 py-3">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($codes as $code)
                <tr><td class="px-4 py-3 font-bold">{{ $code->reference }}</td><td class="px-4 py-3">{{ $code->generated_at->format('d/m/Y H:i') }}</td><td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $code->status === 'sold' ? 'bg-emerald-100 text-emerald-800' : ($code->status === 'revoked' ? 'bg-rose-100 text-rose-800' : 'bg-sky-100 text-sky-800') }}">{{ ['available' => 'Disponible', 'sold' => 'Vendu', 'revoked' => 'Révoqué'][$code->status] }}</span></td><td class="px-4 py-3">{{ $code->sale?->sold_at?->format('d/m/Y H:i') ?? '—' }}</td><td class="px-4 py-3">{{ $code->sale?->seller?->name ?? '—' }}</td><td class="px-4 py-3"><a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.code', $code) }}">Détails</a></td></tr>
            @empty <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Aucun code ne correspond aux filtres.</td></tr> @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 p-4">{{ $codes->links() }}</div>
</div>
<h2 class="mt-9 text-xl font-bold">Dernières générations</h2>
<div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white">
    @foreach($batches as $batch)
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 last:border-0"><span class="font-semibold">{{ $batch->reference }} <span class="font-normal text-slate-500">· {{ $batch->quantity }} codes · {{ $batch->created_at->format('d/m/Y H:i') }}</span></span><a class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold hover:bg-slate-50" href="{{ route('admin.batches.download', $batch) }}">Télécharger ZIP</a></div>
    @endforeach
</div>
@endsection
