@extends('layouts.app')
@section('title', 'Confirmer la vente')
@section('content')
<div class="mx-auto max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Code disponible</p><h1 class="mt-1 text-3xl font-black">Confirmer la vente</h1>
    <p class="mt-3 rounded-xl bg-slate-50 p-4">Référence du code : <strong>{{ $code->reference }}</strong></p>
    <form method="post" action="{{ route('seller.sell', $code) }}" class="mt-6 space-y-5">@csrf
        <input type="hidden" name="submission_key" value="{{ $submissionKey }}">
        <label class="block text-sm font-semibold">ETU de l’acheteur
            <input name="etu" maxlength="100" required autocomplete="off" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal" placeholder="Saisir l’ETU">
        </label>
        <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 text-sm"><input type="checkbox" name="confirm" value="1" required class="mt-1"><span>Je confirme l’association de cet ETU à ce code. La vente ne pourra pas être modifiée.</span></label>
        <button class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-bold text-white hover:bg-emerald-700">Confirmer et enregistrer la vente</button>
    </form>
</div>
@endsection
