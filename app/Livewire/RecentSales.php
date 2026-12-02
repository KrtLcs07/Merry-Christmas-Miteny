<?php

namespace App\Livewire;

use App\Models\Sale;
use Livewire\Component;

class RecentSales extends Component
{
    public function render()
    {
        $user = auth()->user();
        $sales = Sale::query()
            ->with(['code', 'seller'])
            ->when(! $user->isAdmin(), fn ($query) => $query->where('seller_id', $user->id))
            ->latest('sold_at')
            ->limit(8)
            ->get();

        return view('livewire.recent-sales', compact('sales'));
    }
}
