@extends('layouts.app')
@section('title', 'Journal d’audit')
@section('content')
<p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Traçabilité</p><h1 class="mt-1 text-3xl font-black">Journal d’audit</h1>
<div class="mt-6 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
<table class="w-full min-w-[700px] text-left text-sm">
    <thead class="bg-slate-100 text-xs uppercase text-slate-600"><tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Utilisateur</th><th class="px-4 py-3">Action</th><th class="px-4 py-3">Objet</th><th class="px-4 py-3">Détails</th></tr></thead>
    <tbody class="divide-y divide-slate-100">@forelse($logs as $log)
        <tr><td class="whitespace-nowrap px-4 py-3">{{ $log->created_at->format('d/m/Y H:i:s') }}</td><td class="px-4 py-3">{{ $log->user?->name ?? 'Système' }}</td><td class="px-4 py-3 font-semibold">{{ str_replace('_', ' ', $log->action) }}</td><td class="px-4 py-3">{{ $log->entity_type ?? '—' }} {{ $log->entity_id ?? '' }}</td><td class="px-4 py-3">{{ json_encode($log->details, JSON_UNESCAPED_UNICODE) }}</td></tr>
    @empty <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Aucune entrée.</td></tr> @endforelse</tbody>
</table></div><div class="mt-4">{{ $logs->links() }}</div>
@endsection
