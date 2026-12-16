<?php

namespace App\Livewire;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductGroup;
use App\Models\ProductTier;
use App\Models\ProductType;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class SearchResults extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public $query = '';

    #[Url(as: 'type')]
    public $productType = '';

    #[Url(as: 'brand')]
    public $brand = '';

    #[Url(as: 'group')]
    public $groupId = '';

    #[Url(as: 'type_id')]
    public $typeId = '';

    #[Url(as: 'category_id')]
    public $categoryId = '';

    #[Url(as: 'tier_id')]
    public $tierId = '';

    #[Url(as: 'price')]
    public $priceRange = '';

    #[Url(as: 'rating')]
    public $minRating = '';

    #[Url(as: 'sort')]
    public $sort = 'newest';

    #[Url(as: 'per_page')]
    public $perPage = 24;

    #[Url(as: 'deal')]
    public $hasDeal = false;

    public function mount(): void
    {
        if (! in_array((int) $this->perPage, [12, 24, 48], true)) {
            $this->perPage = 24;
        }

        if (! in_array($this->sort, ['newest', 'oldest', 'price_asc', 'price_desc', 'top_rated', 'name_az'], true)) {
            $this->sort = 'newest';
        }

        if (! in_array($this->productType, ['', 'camera', 'lens', 'accessory'], true)) {
            $this->productType = '';
        }

        $this->hasDeal = filter_var($this->hasDeal, FILTER_VALIDATE_BOOLEAN);
    }

    public function updatingQuery() { $this->resetPage(); }
    public function updatingProductType() { $this->resetPage(); $this->typeId = ''; $this->tierId = ''; $this->categoryId = ''; }
    public function updatingBrand() { $this->resetPage(); }
    public function updatingGroupId() { $this->resetPage(); $this->typeId = ''; $this->tierId = ''; $this->categoryId = ''; }
    public function updatingTypeId() { $this->resetPage(); }
    public function updatingCategoryId() { $this->resetPage(); }
    public function updatingTierId() { $this->resetPage(); }
    public function updatingPriceRange() { $this->resetPage(); }
    public function updatingMinRating() { $this->resetPage(); }
    public function updatingSort() { $this->resetPage(); }
    public function updatingPerPage() { $this->resetPage(); }
    public function updatingHasDeal() { $this->resetPage(); }

    public function clearAll()
    {
        $this->reset(['query', 'productType', 'brand', 'groupId', 'typeId', 'categoryId', 'tierId', 'priceRange', 'minRating', 'hasDeal']);
        $this->sort = 'newest';
        $this->perPage = 24;
        $this->resetPage();
    }

    public function clearGroupFilter(): void
    {
        $this->groupId = '';
        $this->typeId = '';
        $this->categoryId = '';
        $this->tierId = '';
        $this->resetPage();
    }

    public function clearTypeFilter(): void
    {
        $this->typeId = '';
        $this->resetPage();
    }

    public function clearCategoryFilter(): void
    {
        $this->categoryId = '';
        $this->resetPage();
    }

    public function clearTierFilter(): void
    {
        $this->tierId = '';
        $this->resetPage();
    }

    public function render()
    {
        $query = Product::query()
            ->when($this->query, fn($q) => $q->where(function ($sub) {
                $sub->where('title', 'like', "%{$this->query}%")
                    ->orWhere('content', 'like', "%{$this->query}%")
                    ->orWhere('brand', 'like', "%{$this->query}%");
            }))
            ->when($this->productType, fn($q) => $q->where('type', $this->productType))
            ->when($this->brand, fn($q) => $q->where('brand', $this->brand))
            ->when($this->groupId, fn($q) => $q->where('product_group_id', $this->groupId))
            ->when($this->typeId, fn($q) => $q->where('product_type_id', $this->typeId))
            ->when($this->categoryId, fn($q) => $q->where('product_category_id', $this->categoryId))
            ->when($this->tierId, fn($q) => $q->where('product_tier_id', $this->tierId))
            ->when($this->minRating !== '' && $this->minRating !== null,
                fn($q) => $q->where('rating', '>=', (float) $this->minRating)
            )
            ->when($this->hasDeal,
                fn($q) => $q->whereNotNull('amazon_link')->where('amazon_link', '!=', '')
            )
            ->with(['seo', 'productType', 'productCategory', 'productTier', 'group']);

        // Sort
        $query = match ($this->sort) {
            'oldest'     => $query->oldest('created_at'),
            'price_asc'  => $query->orderByRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) ASC'),
            'price_desc' => $query->orderByRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) DESC'),
            'top_rated'  => $query->orderByDesc('rating'),
            'name_az'    => $query->orderBy('title'),
            default      => $query->latest('created_at'),
        };

        // Price range – collection filter before pagination
        $ranges = [
            '0-500' => [0, 500], '500-1000' => [500, 1000],
            '1000-2000' => [1000, 2000], '2000-3000' => [2000, 3000], '3000-plus' => [3000, 999999],
        ];

        if ($this->priceRange && isset($ranges[$this->priceRange])) {
            [$min, $max] = $ranges[$this->priceRange];
            $allResults = $query->get()->filter(function ($p) use ($min, $max) {
                $specs = $p->specs ?? [];
                $price = $specs['price'] ?? '';
                if ($price && is_string($price)) {
                    $val = floatval(preg_replace('/[^0-9.]/', '', $price));
                    return $val >= $min && $val <= $max;
                }
                return false;
            });
            $products = new \Illuminate\Pagination\LengthAwarePaginator(
                $allResults->forPage(\Illuminate\Pagination\Paginator::resolveCurrentPage(), (int) $this->perPage),
                $allResults->count(),
                (int) $this->perPage,
                \Illuminate\Pagination\Paginator::resolveCurrentPage(),
                ['path' => request()->url(), 'query' => request()->query()]
            );
        } else {
            $products = $query->paginate((int) $this->perPage);
        }

        $brands = Product::distinct()->pluck('brand')->filter()->sort()->values();
        $groups = ProductGroup::orderBy('sort_order')->get();
        $types  = $this->groupId ? ProductType::where('product_group_id', $this->groupId)->orderBy('sort_order')->get() : collect();
        $categories = $this->groupId ? ProductCategory::where('product_group_id', $this->groupId)->orderBy('sort_order')->get() : collect();
        $tiers  = $this->groupId ? ProductTier::where('product_group_id', $this->groupId)->orderBy('sort_order')->get() : collect();

        $products->appends(array_filter([
            'q' => $this->query,
            'type' => $this->productType,
            'brand' => $this->brand,
            'group' => $this->groupId,
            'type_id' => $this->typeId,
            'category_id' => $this->categoryId,
            'tier_id' => $this->tierId,
            'price' => $this->priceRange,
            'rating' => $this->minRating,
            'sort' => $this->sort,
            'per_page' => $this->perPage,
            'deal' => $this->hasDeal ? 1 : null,
        ], fn ($value) => $value !== null && $value !== '' && $value !== false));

        $priceRangeLabels = [
            '0-500' => 'Under $500', '500-1000' => '$500 – $1,000',
            '1000-2000' => '$1,000 – $2,000', '2000-3000' => '$2,000 – $3,000', '3000-plus' => '$3,000+',
        ];

        $sortOptions = [
            'newest' => 'Newest First', 'oldest' => 'Oldest First',
            'price_asc' => 'Price: Low to High', 'price_desc' => 'Price: High to Low',
            'top_rated' => 'Top Rated', 'name_az' => 'Name (A-Z)',
        ];

        $ratingOptions = ['4' => '4+ Stars', '3' => '3+ Stars', '2' => '2+ Stars', '1' => '1+ Star'];

        $hasActiveFilter = $this->query || $this->productType || $this->brand || $this->groupId
            || $this->typeId || $this->categoryId || $this->tierId || $this->priceRange
            || ($this->minRating !== '' && $this->minRating !== null) || $this->hasDeal;

        return view('livewire.search-results', compact(
            'products', 'brands', 'groups', 'types', 'categories', 'tiers',
            'priceRangeLabels', 'sortOptions', 'ratingOptions', 'hasActiveFilter'
        ));
    }
}
