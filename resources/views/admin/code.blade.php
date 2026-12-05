@extends('layouts.app')
@section('title', 'Fiche code')
@section('content')
<a href="{{ route('admin.codes') }}" class="text-sm font-semibold text-indigo-700 hover:underline">← Retour à la liste</a>
<div class="mt-4 max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div><p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Fiche de code</p><h1 class="mt-1 text-3xl font-black">{{ $code->reference }}</h1></div>
        <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-bold">{{ ['available' => 'Disponible', 'sold' => 'Vendu', 'revoked' => 'Révoqué'][$code->status] }}</span>
    </div>
    <dl class="mt-6 grid gap-4 sm:grid-cols-2">
        <div><dt class="text-sm text-slate-500">Généré le</dt><dd class="font-semibold">{{ $code->generated_at->format('d/m/Y H:i') }}</dd></div>
        <div><dt class="text-sm text-slate-500">Génération</dt><dd class="font-semibold">{{ $code->batch->reference }}</dd></div>
        <div><dt class="text-sm text-slate-500">Vendu le</dt><dd class="font-semibold">{{ $code->sale?->sold_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
        <div><dt class="text-sm text-slate-500">Vendeur</dt><dd class="font-semibold">{{ $code->sale?->seller?->name ?? '—' }}</dd></div>
        @if($code->revoked_at)<div><dt class="text-sm text-slate-500">Révoqué le</dt><dd class="font-semibold">{{ $code->revoked_at->format('d/m/Y H:i') }}</dd></div><div><dt class="text-sm text-slate-500">Motif de révocation</dt><dd>{{ $code->revocation_reason }}</dd></div>@endif
    </dl>
    @if($code->sale)
        <div class="mt-7 border-t border-slate-100 pt-5">
            <p class="text-sm text-slate-600">L’ETU est masqué dans cette fiche. Sa révélation exige les trois mots de passe configurés.</p>
            <form method="post" action="{{ route('admin.revelation.request', $code->sale) }}" class="mt-3" onsubmit="return confirm('Démarrer une nouvelle révélation nécessitant les trois secrets ?')">@csrf<button class="rounded-lg bg-amber-500 px-4 py-3 font-bold text-white hover:bg-amber-600">Demander la révélation de l’ETU</button></form>
        </div>
    @endif
    @if($code->status !== 'revoked')
        <form method="post" action="{{ route('admin.code.revoke', $code) }}" class="mt-7 border-t border-slate-100 pt-5" onsubmit="return confirm('Révoquer ce code ? Cette action est irréversible.')">
            @csrf
            <label class="block text-sm font-semibold">Motif obligatoire
                <textarea name="reason" minlength="4" maxlength="1000" required class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 font-normal"></textarea>
            </label>
            <button class="mt-3 rounded-lg border border-rose-300 px-4 py-2.5 font-bold text-rose-700 hover:bg-rose-50">Révoquer le code</button>
        </form>
    @endif
</div>
@endsection
