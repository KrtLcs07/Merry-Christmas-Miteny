@extends('layouts.app')
@section('title', 'Espace vendeur')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Espace vendeur</p><h1 class="mt-1 text-3xl font-black">Bonjour, {{ auth()->user()->name }}</h1></div>
    <a href="{{ route('seller.sale') }}" class="rounded-xl bg-indigo-600 px-6 py-4 text-lg font-bold text-white shadow-sm hover:bg-indigo-700">Vendre un code</a>
</div>
<div class="mt-7 grid gap-4 sm:grid-cols-2">
    <article class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm font-medium text-slate-500">Ventes aujourd’hui</p><p class="mt-2 text-3xl font-black">{{ $todaySales }}</p></article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm font-medium text-slate-500">Total de mes ventes</p><p class="mt-2 text-3xl font-black">{{ $totalSales }}</p></article>
</div>
<section class="mt-8 rounded-2xl border border-slate-200 bg-white p-5"><h2 class="text-xl font-bold">Ventes récentes</h2><livewire:recent-sales /></section>
@endsection
