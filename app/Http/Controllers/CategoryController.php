<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ProductGroup;
use App\Models\ProductTier;
use App\Models\ProductType;

class CategoryController extends Controller
{
    public function show(Category $category)
    {
        // Map navigation category to a product group
        $groupMap = [
            'compact' => 'cameras', 'mirrorless' => 'cameras', 'aps-c-mirrorless' => 'cameras',
            'full-frame-mirrorless' => 'cameras', 'dslr' => 'cameras',
            'vlogging' => 'cameras', 'aerial' => 'cameras', '360' => 'cameras',
            'lenses' => 'lenses', 'accessories' => 'accessories',
        ];
        $groupSlug = $groupMap[$category->slug] ?? null;
        $group = $groupSlug ? ProductGroup::where('slug', $groupSlug)->first() : null;

        $products = $category->products()
            ->when(request('brand'), fn($q) => $q->where('brand', request('brand')))
            ->when(request('min_rating'), fn($q) => $q->where('rating', '>=', (float) request('min_rating')))
            ->when(request('type') && $group, fn($q) => $q->where('product_type_id', request('type')))
            ->when(request('tier') && $group, fn($q) => $q->where('product_tier_id', request('tier')))
            ->when(request('category') && $group, fn($q) => $q->where('product_category_id', request('category')))
            ->with(['seo', 'productType', 'productTier', 'productCategory'])
            ->paginate(24)
            ->withQueryString();

        $brands = $category->products()->distinct()->pluck('brand')->filter();
        $types  = $group ? $group->types : collect();
        $tiers  = $group ? $group->tiers : collect();

        return view('categories.show', compact('category', 'products', 'brands', 'group', 'types', 'tiers'));
    }
}
