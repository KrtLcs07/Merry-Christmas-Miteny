@extends('layouts.app')
@section('title', 'Mes ventes')
@section('content')
<p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Espace vendeur</p><h1 class="mt-1 text-3xl font-black">Mes ventes</h1>
<div class="mt-6 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
<table class="w-full min-w-[500px] text-left text-sm"><thead class="bg-slate-100 text-xs uppercase text-slate-600"><tr><th class="px-4 py-3">Code</th><th class="px-4 py-3">Date et heure</th><th class="px-4 py-3">État</th></tr></thead>
<tbody class="divide-y divide-slate-100">@forelse($sales as $sale)<tr><td class="px-4 py-3 font-bold">{{ $sale->code->reference }}</td><td class="px-4 py-3">{{ $sale->sold_at->format('d/m/Y H:i') }}</td><td class="px-4 py-3">Vendu</td></tr>@empty<tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">Vous n’avez pas encore de ventes.</td></tr>@endforelse</tbody></table>
</div><div class="mt-4">{{ $sales->links() }}</div>
@endsection
