<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductTier;
use App\Models\ProductType;
use Illuminate\Http\Request;

class TaxonomyController extends Controller
{
    public function type(ProductType $productType, Request $request)
    {
        if (!$productType->isPublished() && !$request->has('preview')) {
            abort(404);
        }

        $products = $this->filteredProducts($request, [
            'product_type_id' => $productType->id,
        ]);

        $brands = Product::where('product_type_id', $productType->id)
            ->distinct()->pluck('brand')->filter()->sort()->values();

        return view('taxonomy.show', [
            'entity' => $productType,
            'entityType' => 'type',
            'products' => $products,
            'brands' => $brands,
            'sortOptions' => $this->sortOptions(),
            'ratingOptions' => $this->ratingOptions(),
        ]);
    }

    public function category(ProductCategory $productCategory, Request $request)
    {
        if (!$productCategory->isPublished() && !$request->has('preview')) {
            abort(404);
        }

        $products = $this->filteredProducts($request, [
            'product_category_id' => $productCategory->id,
        ]);

        $brands = Product::where('product_category_id', $productCategory->id)
            ->distinct()->pluck('brand')->filter()->sort()->values();

        return view('taxonomy.show', [
            'entity' => $productCategory,
            'entityType' => 'category',
            'products' => $products,
            'brands' => $brands,
            'sortOptions' => $this->sortOptions(),
            'ratingOptions' => $this->ratingOptions(),
        ]);
    }

    public function tier(ProductTier $productTier, Request $request)
    {
        if (!$productTier->isPublished() && !$request->has('preview')) {
            abort(404);
        }

        $products = $this->filteredProducts($request, [
            'product_tier_id' => $productTier->id,
        ]);

        $brands = Product::where('product_tier_id', $productTier->id)
            ->distinct()->pluck('brand')->filter()->sort()->values();

        return view('taxonomy.show', [
            'entity' => $productTier,
            'entityType' => 'tier',
            'products' => $products,
            'brands' => $brands,
            'sortOptions' => $this->sortOptions(),
            'ratingOptions' => $this->ratingOptions(),
        ]);
    }

    private function filteredProducts(Request $request, array $baseFilter): \Illuminate\Pagination\LengthAwarePaginator
    {
        return Product::where($baseFilter)
            ->when($request->brand, fn($q) => $q->where('brand', $request->brand))
            ->when($request->min_rating, fn($q) => $q->where('rating', '>=', (float) $request->min_rating))
            ->when($request->search, fn($q) => $q->where(function ($s) use ($request) {
                $s->where('title', 'like', "%{$request->search}%")
                  ->orWhere('brand', 'like', "%{$request->search}%");
            }))
            ->when($request->sort, function ($q) use ($request) {
                match ($request->sort) {
                    'oldest' => $q->oldest('created_at'),
                    'top_rated' => $q->orderByDesc('rating'),
                    'name_az' => $q->orderBy('title'),
                    'price_asc' => $q->orderByRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) ASC'),
                    'price_desc' => $q->orderByRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) DESC'),
                    default => $q->latest('created_at'),
                };
            })
            ->with(['productType', 'productCategory', 'productTier', 'seo'])
            ->paginate(24)
            ->appends($request->query());
    }

    private function sortOptions(): array
    {
        return [
            'newest' => 'Newest', 'oldest' => 'Oldest',
            'top_rated' => 'Top Rated', 'name_az' => 'Name A-Z',
            'price_asc' => 'Price Low-High', 'price_desc' => 'Price High-Low',
        ];
    }

    private function ratingOptions(): array
    {
        return ['4' => '4+ Stars', '3' => '3+ Stars', '2' => '2+ Stars'];
    }
}
