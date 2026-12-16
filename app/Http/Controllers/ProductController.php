<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductGroup;
use App\Support\GearGroups;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class ProductController extends Controller
{
    public function indexCameras(Request $request) { return $this->archive('camera', '📷', 'Camera Reviews', $request); }
    public function indexLenses(Request $request) { return $this->archive('lens', '🔍', 'Lens Reviews', $request); }
    public function indexAccessories(Request $request) { return $this->archive('accessory', '🔧', 'Accessory Reviews', $request); }

    public function indexGroup(ProductGroup $group, Request $request)
    {
        $perPage = $this->perPage($request);

        $products = $this->paginateArchive(
            $this->archiveQuery($request, null, $group),
            $request,
            $perPage
        );

        $types = $group->types;
        $categories = $group->categories;
        $tiers = $group->tiers;
        $brands = Product::where('product_group_id', $group->id)
            ->distinct()->pluck('brand')->filter()->sort()->values();

        $hasFilter = $request->anyFilled(['search', 'type_id', 'category_id', 'tier_id', 'brand', 'price', 'min_rating', 'has_deal']);

        [
            'priceRangeLabels' => $priceRangeLabels,
            'sortOptions' => $sortOptions,
            'ratingOptions' => $ratingOptions,
        ] = $this->filterOptions();

        $presentation = GearGroups::presentation($group);

        $view = View::exists("products.archives.{$group->slug}")
            ? "products.archives.{$group->slug}"
            : 'products.gear-archive';

        return view($view, array_merge(compact(
            'products', 'group', 'types', 'categories', 'tiers', 'brands', 'hasFilter',
            'priceRangeLabels', 'sortOptions', 'ratingOptions', 'perPage'
        ), [
            'accent' => $presentation['accent'],
            'accentAlt' => $presentation['accentAlt'],
            'artGroup' => $presentation['artGroup'],
        ]));
    }

    private function archive(string $type, string $icon, string $title, Request $request)
    {
        $group = ProductGroup::where('slug', match ($type) {
            'camera' => 'cameras',
            'lens' => 'lenses',
            default => 'accessories',
        })->first();

        $perPage = $this->perPage($request);

        $products = $this->paginateArchive(
            $this->archiveQuery($request, $type),
            $request,
            $perPage
        );

        $types = $group ? $group->types : collect();
        $categories = $group ? $group->categories : collect();
        $tiers = $group ? $group->tiers : collect();
        $brands = Product::where('type', $type)->distinct()->pluck('brand')->filter()->sort()->values();
        $mounts = $type === 'lens' ? Product::where('type', 'lens')->whereNotNull('specs->mount')
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(specs, '$.mount')) as mount_name")
            ->distinct()->pluck('mount_name')->filter()->sort()->values() : collect();
        $hasFilter = $request->anyFilled(['search', 'type_id', 'category_id', 'tier_id', 'brand', 'mount', 'price', 'min_rating', 'has_deal']);

        [
            'priceRanges' => $priceRanges,
            'priceRangeLabels' => $priceRangeLabels,
            'sortOptions' => $sortOptions,
            'ratingOptions' => $ratingOptions,
        ] = $this->filterOptions();

        $view = match($type) {
            'camera' => 'products.archive', 'lens' => 'products.lens-archive',
            'accessory' => 'products.accessories-archive', default => 'products.archive',
        };

        return view($view, compact(
            'products', 'type', 'icon', 'title', 'group',
            'types', 'categories', 'tiers', 'brands', 'mounts', 'hasFilter',
            'priceRanges', 'priceRangeLabels', 'sortOptions', 'ratingOptions', 'perPage'
        ));
    }

    private function perPage(Request $request): int
    {
        return in_array((int) $request->per_page, [12, 24, 48], true) ? (int) $request->per_page : 12;
    }

    private function archiveQuery(Request $request, ?string $type, ?ProductGroup $group = null)
    {
        $query = $group
            ? Product::where('product_group_id', $group->id)
            : Product::where('type', $type);

        $query = $query
            ->when($request->search, fn($q) => $q->where(function ($s) use ($request) {
                $s->where('title', 'like', "%{$request->search}%")
                  ->orWhere('brand', 'like', "%{$request->search}%")
                  ->orWhere('content', 'like', "%{$request->search}%");
            }))
            ->when($request->type_id, fn($q) => $q->where('product_type_id', $request->type_id))
            ->when($request->category_id, fn($q) => $q->where('product_category_id', $request->category_id))
            ->when($request->tier_id, fn($q) => $q->where('product_tier_id', $request->tier_id))
            ->when($request->brand, fn($q) => $q->where('brand', $request->brand))
            ->when($request->mount, fn($q) => $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(specs, '$.mount')) = ?", [$request->mount]))
            ->when($request->min_rating, fn($q) => $q->where('rating', '>=', (float) $request->min_rating))
            ->when($request->has_deal, fn($q) => $q->whereNotNull('amazon_link')->where('amazon_link', '!=', ''))
            ->with(['seo', 'productType', 'productCategory', 'productTier', 'group']);

        return match ($request->sort) {
            'oldest' => $query->oldest('created_at'),
            'price_asc' => $query->orderByRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) ASC'),
            'price_desc' => $query->orderByRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) DESC'),
            'top_rated' => $query->orderByDesc('rating'),
            'name_az' => $query->orderBy('title'),
            default => $query->latest('created_at'),
        };
    }

    private function paginateArchive($query, Request $request, int $perPage)
    {
        $priceRanges = $this->filterOptions()['priceRanges'];

        if ($request->price && isset($priceRanges[$request->price])) {
            [$min, $max] = $priceRanges[$request->price];
            $allResults = $query->get()->filter(function ($p) use ($min, $max) {
                $specs = $p->specs ?? [];
                $price = $specs['price'] ?? '';
                if ($price && is_string($price)) {
                    $val = floatval(preg_replace('/[^0-9.]/', '', $price));
                    return $val >= $min && $val <= $max;
                }
                return false;
            });

            return new \Illuminate\Pagination\LengthAwarePaginator(
                $allResults->forPage(\Illuminate\Pagination\Paginator::resolveCurrentPage(), $perPage),
                $allResults->count(), $perPage,
                \Illuminate\Pagination\Paginator::resolveCurrentPage(),
                ['path' => request()->url(), 'query' => request()->query()]
            );
        }

        return $query->paginate($perPage)->withQueryString();
    }

    private function filterOptions(): array
    {
        return [
            'priceRanges' => [
                '0-500' => [0, 500], '500-1000' => [500, 1000],
                '1000-2000' => [1000, 2000], '2000-3000' => [2000, 3000], '3000-plus' => [3000, 999999],
            ],
            'priceRangeLabels' => ['0-500' => 'Under $500', '500-1000' => '$500 – $1,000', '1000-2000' => '$1,000 – $2,000', '2000-3000' => '$2,000 – $3,000', '3000-plus' => '$3,000+'],
            'sortOptions' => ['newest' => 'Newest First', 'oldest' => 'Oldest First', 'price_asc' => 'Price: Low to High', 'price_desc' => 'Price: High to Low', 'top_rated' => 'Top Rated', 'name_az' => 'Name (A-Z)'],
            'ratingOptions' => ['4' => '4+ Stars', '3' => '3+ Stars', '2' => '2+ Stars', '1' => '1+ Star'],
        ];
    }

    // ─── Single Product Pages ───────────────────────────────────────────

    public function showCamera(Product $product)
    {
        abort_if($product->type !== 'camera', 404);
        $product->load(['seo', 'categories', 'pipeline', 'productType', 'productCategory', 'productTier']);
        $data = $this->loadSidebarData($product, 'camera');
        return view('products.show-camera', array_merge(compact('product'), $data));
    }

    public function showLens(Product $product)
    {
        abort_if($product->type !== 'lens', 404);
        $product->load(['seo', 'categories', 'pipeline', 'productType', 'productCategory', 'productTier']);
        $data = $this->loadSidebarData($product, 'lens');
        return view('products.show-lens', array_merge(compact('product'), $data));
    }

    public function showAccessory(Product $product)
    {
        abort_if($product->type !== 'accessory', 404);
        $product->load(['seo', 'categories', 'pipeline', 'productType', 'productCategory', 'productTier']);
        $data = $this->loadSidebarData($product, 'accessory');
        return view('products.show-accessory', array_merge(compact('product'), $data));
    }

    /**
     * Generic product page for any ProductGroup type that does not have a
     * bespoke show view yet. Known camera/lens/accessory products are
     * redirected to their existing SEO pages.
     */
    public function showGear(Product $product)
    {
        if (in_array($product->type, ['camera', 'lens', 'accessory'], true)) {
            return redirect()->to($product->url(), 301);
        }

        $product->load(['seo', 'categories', 'pipeline', 'productType', 'productCategory', 'productTier', 'group']);

        $data = $this->loadSidebarData($product, $product->type);
        $group = $product->group;
        $groupUrl = $group?->archiveUrl() ?? url('/');

        $presentation = $group
            ? GearGroups::presentation($group)
            : [
                'accent' => GearGroups::accentForType($product->type),
                'accentAlt' => '#22d3ee',
                'artGroup' => GearGroups::artGroupForType($product->type),
            ];

        $view = $group && View::exists("products.shows.{$group->slug}")
            ? "products.shows.{$group->slug}"
            : 'products.show-gear';

        return view($view, array_merge(
            compact('product', 'group', 'groupUrl'),
            $data,
            [
                'accent' => $presentation['accent'],
                'accentAlt' => $presentation['accentAlt'],
                'artGroup' => $presentation['artGroup'],
            ]
        ));
    }

    private function loadSidebarData(Product $product, string $type): array
    {
        $dateField = 'created_at';
        $dateValue = $product->created_at;

        try {
            $related = Product::where('type', $type)->where('id', '!=', $product->id)
                ->where(function ($q) use ($product) {
                    if ($product->product_category_id) $q->where('product_category_id', $product->product_category_id);
                    if ($product->product_type_id) $q->orWhere('product_type_id', $product->product_type_id);
                })->latest('created_at')->take(3)->get();

            $otherTypes = Product::where('type', $type)->where('id', '!=', $product->id)
                ->where('product_type_id', '!=', $product->product_type_id)
                ->with('productType')->latest('created_at')->take(6)->get()->groupBy('product_type_id');

            $similar = Product::where('type', $type)->where('id', '!=', $product->id)
                ->with('productType')->inRandomOrder()->take(4)->get();

            $prevRecord = Product::where('type', $type)
                ->where($dateField, '<', $dateValue)
                ->latest($dateField)->first();

            $nextRecord = Product::where('type', $type)
                ->where($dateField, '>', $dateValue)
                ->oldest($dateField)->first();
        } catch (\Exception $e) {
            $related = collect(); $otherTypes = collect(); $similar = collect();
            $prevRecord = null; $nextRecord = null;
        }

        $slashService = app(\App\Services\Ai\AiSlashModuleService::class);
        $aiModules = $slashService->resolveForProduct($product);
        $slashCommands = \App\Services\Ai\AiSlashModuleService::COMMANDS;

        return compact('related', 'otherTypes', 'similar', 'prevRecord', 'nextRecord', 'aiModules', 'slashCommands');
    }
}
