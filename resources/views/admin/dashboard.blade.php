@extends('layouts.app')
@section('title', 'Administration')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Administration</p><h1 class="mt-1 text-3xl font-black">Tableau de bord</h1></div>
    <a href="{{ route('admin.codes') }}" class="rounded-xl bg-indigo-600 px-5 py-3 font-bold text-white hover:bg-indigo-700">Gérer les codes</a>
</div>
@if(!$securityConfigured)
    <a href="{{ route('admin.security') }}" class="mt-6 block rounded-xl border border-amber-300 bg-amber-50 p-4 font-semibold text-amber-900">Configuration requise : définissez les trois mots de passe de sécurité.</a>
@endif
<div class="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach([['Utilisateurs', $usersCount], ['Codes générés', $codesCount], ['Codes disponibles', $availableCount], ['Codes vendus', $soldCount], ['Codes révoqués', $revokedCount], ['Ventes aujourd’hui', $todaySales]] as [$label, $value])
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm font-medium text-slate-500">{{ $label }}</p><p class="mt-2 text-3xl font-black">{{ number_format($value, 0, ',', ' ') }}</p></article>
    @endforeach
</div>
<div class="mt-8 grid gap-6 lg:grid-cols-2">
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="text-xl font-bold">Évolution des ventes · 7 jours</h2>
        <div class="mt-4 space-y-3">
            @foreach($weeklySales as $day)
                <div class="grid grid-cols-[4rem_1fr_2rem] items-center gap-3 text-sm">
                    <span class="text-slate-500">{{ $day['label'] }}</span>
                    <div class="h-3 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-indigo-500" style="width: {{ $day['count'] ? max(5, (int) round($day['count'] / $maximumDailySales * 100)) : 0 }}%"></div></div>
                    <span class="text-right font-semibold">{{ $day['count'] }}</span>
                </div>
            @endforeach
        </div>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="text-xl font-bold">Ventes récentes</h2>
        <div class="mt-4 divide-y divide-slate-100">
            @forelse($recentSales as $sale)
                <div class="flex justify-between gap-3 py-3 text-sm"><span class="font-semibold">{{ $sale->code->reference }}</span><span class="text-slate-500">{{ $sale->seller->name }} · {{ $sale->sold_at->format('d/m/Y H:i') }}</span></div>
            @empty <p class="py-4 text-slate-500">Aucune vente enregistrée.</p> @endforelse
        </div>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="text-xl font-bold">Activité récente</h2>
        <div class="mt-4 divide-y divide-slate-100">
            @forelse($recentActivity as $event)
                <div class="flex justify-between gap-3 py-3 text-sm"><span>{{ str_replace('_', ' ', $event->action) }}</span><span class="text-slate-500">{{ $event->user?->name ?? 'Système' }} · {{ $event->created_at->format('d/m H:i') }}</span></div>
            @empty <p class="py-4 text-slate-500">Aucune opération enregistrée.</p> @endforelse
        </div>
    </section>
</div>
@endsection
