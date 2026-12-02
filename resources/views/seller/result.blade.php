@extends('layouts.app')
@section('title', 'Vente enregistrée')
@section('content')
<div class="mx-auto max-w-lg rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm">
    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-700" aria-hidden="true">✓</div>
    <h1 class="mt-4 text-2xl font-black">Vente enregistrée</h1>
    <p class="mt-3 text-slate-600">Le code <strong>{{ $sale->code->reference }}</strong> a été vendu le {{ $sale->sold_at->format('d/m/Y à H:i') }}.</p>
    <p class="mt-2 text-sm text-slate-500">L’ETU est chiffré et n’est pas affiché ici.</p>
    <a href="{{ route('seller.sale') }}" class="mt-6 inline-block rounded-xl bg-indigo-600 px-5 py-3 font-bold text-white">Vendre un autre code</a>
</div>
@endsection
