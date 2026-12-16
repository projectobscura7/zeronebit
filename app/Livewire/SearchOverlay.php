<?php

namespace App\Livewire;

use App\Models\Product;
use Livewire\Component;

class SearchOverlay extends Component
{
    public $query = '';
    public $products = [];
    public $hasResults = false;
    public $totalCount = 0;

    public function updatedQuery()
    {
        $q = trim($this->query);

        if (strlen($q) < 2) {
            $this->products = [];
            $this->hasResults = false;
            $this->totalCount = 0;
            return;
        }

        $base = Product::where(function ($sub) use ($q) {
            $sub->where('title', 'like', "%{$q}%")
                ->orWhere('brand', 'like', "%{$q}%")
                ->orWhere('content', 'like', "%{$q}%");
        });

        $this->totalCount = $base->count();

        $this->products = $base->with(['productType', 'productCategory', 'productTier'])
            ->latest('created_at')
            ->take(15)
            ->get();

        $this->hasResults = $this->products->isNotEmpty();
    }

    public function clear()
    {
        $this->query = '';
        $this->products = [];
        $this->hasResults = false;
        $this->totalCount = 0;
        $this->dispatch('search-close');
    }

    public function render()
    {
        return view('livewire.search-overlay');
    }
}
