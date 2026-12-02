<div class="mt-4 divide-y divide-slate-100">
    @forelse($sales as $sale)
        <div class="flex flex-wrap justify-between gap-3 py-3 text-sm">
            <span class="font-semibold">{{ $sale->code->reference }}</span>
            <span class="text-slate-500">{{ $sale->seller->name }} · {{ $sale->sold_at->format('d/m/Y H:i') }}</span>
        </div>
    @empty
        <p class="py-4 text-slate-500">Aucune vente enregistrée.</p>
    @endforelse
</div>
