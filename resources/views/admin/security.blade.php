@extends('layouts.app')
@section('title', 'Mots de passe de sécurité')
@section('content')
<div class="max-w-3xl">
    <p class="text-sm font-bold uppercase tracking-widest text-indigo-600">Sécurité à trois secrets</p>
    <h1 class="mt-1 text-3xl font-black">{{ $configured ? 'Remplacer les secrets' : 'Initialiser les secrets' }}</h1>
    <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Les secrets ne pourront pas être récupérés en clair. Trois mots de passe distincts sont exigés. Leur saisie prouve la connaissance des secrets, pas l’identité de trois personnes différentes. Aucun mot de passe de secours n’est prévu.</p>
    <form method="post" action="{{ route('admin.security.save') }}" class="mt-6 space-y-4 rounded-2xl border border-slate-200 bg-white p-5">@csrf @method('PUT')
        <label class="block text-sm font-semibold">Confirmez votre mot de passe administrateur
            <input type="password" name="current_password" required autocomplete="current-password" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        @foreach(range(1, 3) as $index)
            @php($existing = $passwords->firstWhere('slot_number', $index))
            <fieldset class="rounded-xl border border-slate-200 p-4">
                <legend class="px-2 font-bold">Secret {{ $index }} {{ $existing ? '· actuellement '.$existing->label : '' }}</legend>
                <div class="grid gap-3 sm:grid-cols-3">
                    <label class="text-sm font-semibold">Responsable<input name="slots[{{ $index - 1 }}][label]" maxlength="100" required value="{{ old('slots.'.$index - 1 .'.label', $existing?->label) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                    <label class="text-sm font-semibold">Nouveau secret<input type="password" name="slots[{{ $index - 1 }}][password]" minlength="12" maxlength="255" required autocomplete="new-password" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                    <label class="text-sm font-semibold">Confirmer<input type="password" name="slots[{{ $index - 1 }}][confirmation]" minlength="12" maxlength="255" required autocomplete="new-password" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                </div>
            </fieldset>
        @endforeach
        <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="confirm_replacement" value="1" required class="mt-1"><span>Je confirme le remplacement des trois secrets. Tous les secrets devront être ressaisis lors d’une révélation future.</span></label>
        <button class="rounded-xl bg-indigo-600 px-5 py-3 font-bold text-white">Enregistrer les trois secrets</button>
    </form>
</div>
@endsection
