@extends('layouts.app')
@section('title', 'Révélation sécurisée')
@section('content')
<div class="mx-auto max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <p class="text-sm font-bold uppercase tracking-widest text-amber-600">Révélation de l’ETU</p>
    <h1 class="mt-1 text-2xl font-black">Validation {{ $nextSlot }} sur 5</h1>
    <p class="mt-3 text-slate-600">Demandez au responsable <strong>{{ $slot->label }}</strong> de saisir son secret. La demande expire le {{ $revelation->expires_at->format('H:i') }}.</p>
    <div class="mt-5 flex gap-2" aria-label="Progression des validations">@foreach(range(1, 5) as $step)<span class="h-2 flex-1 rounded-full {{ $step < $nextSlot ? 'bg-emerald-500' : ($step === $nextSlot ? 'bg-amber-500' : 'bg-slate-200') }}"></span>@endforeach</div>
    <form method="post" action="{{ route('admin.revelation.validate', $revelation) }}" class="mt-6 space-y-4">@csrf
        <label class="block text-sm font-semibold">Mot de passe du responsable {{ $nextSlot }}
            <input type="password" name="password" required autofocus autocomplete="off" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3">
        </label>
        <button class="w-full rounded-xl bg-amber-500 px-4 py-3 font-bold text-white hover:bg-amber-600">Valider ce secret</button>
    </form>
    <form method="post" action="{{ route('admin.revelation.cancel', $revelation) }}" class="mt-4">@csrf<button class="text-sm font-semibold text-slate-600 hover:underline">Annuler la demande</button></form>
</div>
@endsection
