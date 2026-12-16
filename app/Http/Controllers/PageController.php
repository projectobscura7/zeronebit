<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Support\Facades\View;

class PageController extends Controller
{
    public function blogAjax()
    {
        // Reuse the blog query logic but return JSON
        $contentType = request('content_type', 'all');
        $query = \App\Models\Product::with(['productType', 'productCategory']);

        if ($contentType !== 'all') {
            $query->where('type', $contentType);
        }

        if ($search = request('blog_search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%");
            });
        }

        if ($type = request('type')) {
            $query->where('product_type_id', $type);
        }
        if ($brand = request('brand')) {
            $query->where('brand', $brand);
        }
        if ($category = request('category')) {
            $query->where('product_category_id', $category);
        }
        if ($tier = request('tier')) {
            $query->where('product_tier_id', $tier);
        }
        if ($priceRange = request('price_range')) {
            $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) > 0');
            match ($priceRange) {
                '0-500' => $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) <= 500'),
                '500-1000' => $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) BETWEEN 500 AND 1000'),
                '1000-2000' => $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) BETWEEN 1000 AND 2000'),
                '2000-3000' => $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) BETWEEN 2000 AND 3000'),
                '3000-plus' => $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) >= 3000'),
                default => null,
            };
        }

        $query->latest('created_at');
        $products = $query->paginate(15);

        $posts = $products->map(function($p) {
            $type = $p->type;
            $cats = [];
            if ($p->productCategory) $cats[] = $p->productCategory->name;
            if ($p->productType) $cats[] = $p->productType->name;

            if ($type === 'camera') {
                $typeIcon = 'fa-camera'; $typeLabel = 'Camera Review';
            } elseif ($type === 'lens') {
                $typeIcon = 'fa-camera-retro'; $typeLabel = 'Lens Review';
            } elseif ($type === 'accessory') {
                $typeIcon = 'fa-box-open'; $typeLabel = 'Accessory';
            } else {
                $typeIcon = 'fa-file-alt'; $typeLabel = 'Article';
            }

            return [
                'id' => $p->id,
                'type' => $type,
                'title' => $p->title,
                'url' => $p->url(),
                'thumbnail' => $p->thumbnail_url,
                'brand' => $p->brand,
                'badge' => $p->badge ?? '',
                'rating' => (float)$p->rating,
                'excerpt' => \Illuminate\Support\Str::limit($p->excerpt ?? $p->subtitle ?? '', 140),
                'price' => data_get($p->specs, 'price', ''),
                'buy_link' => $p->amazon_link ?? '',
                'buy_label' => 'Amazon',
                'categories' => $cats,
                'typeIcon' => $typeIcon,
                'typeLabel' => $typeLabel,
            ];
        });

        return response()->json([
            'posts' => $posts,
            'total' => $products->total(),
            'has_more' => $products->hasMorePages(),
        ]);
    }

    public function show(string $slug)
    {
        // Redirect CMS "Home" page to the actual homepage
        if (in_array(strtolower($slug), ['home'])) {
            return app(HomeController::class)();
        }

        if ($slug === 'blog') {
            return $this->blogPage();
        }

        $page = Page::where('slug', $slug)->published()->firstOrFail();
        return $this->renderPage($page);
    }

    /**
     * Render a page using its assigned template, falling back to default.
     */
    private function renderPage(Page $page)
    {
        $template = $page->template ?: 'default';
        $view = "pages.templates.{$template}";

        $data = compact('page');

        // Provide data for the reviews template
        if ($template === 'reviews') {
            $type = request()->get('type', 'all');
            $query = \App\Models\Product::with(['productType', 'productCategory', 'seo'])
                ->when($type !== 'all', fn($q) => $q->where('type', $type))
                ->when(request()->search, fn($q) => $q->where(function ($s) {
                    $s->where('title', 'like', '%'.request()->search.'%')
                      ->orWhere('brand', 'like', '%'.request()->search.'%');
                }))
                ->when(request()->brand, fn($q) => $q->where('brand', request()->brand))
                ->when(request()->min_rating, fn($q) => $q->where('rating', '>=', (float) request()->min_rating))
                ->latest('created_at');

            $products = $query->paginate(15)->appends(request()->query());
            $totalCount = \App\Models\Product::count();
            $cameraCount = \App\Models\Product::where('type', 'camera')->count();
            $lensCount = \App\Models\Product::where('type', 'lens')->count();
            $accessoryCount = \App\Models\Product::where('type', 'accessory')->count();
            $brands = \App\Models\Product::distinct()->pluck('brand')->filter()->sort()->values();
            $editorPick = \App\Models\Product::with('productType')->whereNotNull('rating')->where('rating', '>=', 4.5)->latest()->first();

            $data += compact('products', 'type', 'totalCount', 'cameraCount', 'lensCount', 'accessoryCount', 'brands', 'editorPick');
        }

        if (View::exists($view)) {
            return view($view, $data);
        }

        return view('pages.show', $data);
    }

    private function blogPage()
    {
        $contentType = request('content_type', 'all');
        $query = \App\Models\Product::with(['seo', 'productType', 'productCategory']);

        // Content type filter
        if ($contentType !== 'all') {
            $query->where('type', $contentType);
        }

        if ($search = request('blog_search') ?: request('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%");
            });
        }

        if ($type = request('type')) {
            $query->where('product_type_id', $type);
        }
        if ($brand = request('brand')) {
            $query->where('brand', $brand);
        }
        if ($category = request('category')) {
            $query->where('product_category_id', $category);
        }
        if ($tier = request('tier')) {
            $query->where('product_tier_id', $tier);
        }
        if ($minRating = request('min_rating')) {
            $query->where('rating', '>=', (float) $minRating);
        }

        // Price range filter
        if ($priceRange = request('price_range')) {
            $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) > 0');
            match ($priceRange) {
                '0-500' => $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) <= 500'),
                '500-1000' => $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) BETWEEN 500 AND 1000'),
                '1000-2000' => $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) BETWEEN 1000 AND 2000'),
                '2000-3000' => $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) BETWEEN 2000 AND 3000'),
                '3000-plus' => $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) >= 3000'),
                default => null,
            };
        }

        $sort = request('sort', 'newest');
        $query = match ($sort) {
            'oldest' => $query->oldest('created_at'),
            'top_rated' => $query->orderByDesc('rating'),
            'name_az' => $query->orderBy('title'),
            'price_asc' => $query->orderByRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) ASC'),
            'price_desc' => $query->orderByRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) DESC'),
            default => $query->latest('created_at'),
        };

        $products = $query->paginate(15)->appends(request()->query());
        $brands = \App\Models\Product::distinct()->pluck('brand')->filter()->sort()->values();
        $categories = \App\Models\ProductCategory::orderBy('sort_order')->get();
        $tiers = \App\Models\ProductTier::orderBy('sort_order')->get();
        $types = \App\Models\ProductType::orderBy('sort_order')->get();

        // Filter maps for dependent selects (JS)
        $filterCategoryMap = [
            'camera' => \App\Models\ProductCategory::whereHas('products', fn($q) => $q->where('type','camera'))->orderBy('sort_order')->get()->map(fn($c) => ['value' => $c->id, 'label' => $c->name])->toArray(),
            'lens' => \App\Models\ProductCategory::whereHas('products', fn($q) => $q->where('type','lens'))->orderBy('sort_order')->get()->map(fn($c) => ['value' => $c->id, 'label' => $c->name])->toArray(),
            'accessories' => \App\Models\ProductCategory::whereHas('products', fn($q) => $q->where('type','accessory'))->orderBy('sort_order')->get()->map(fn($c) => ['value' => $c->id, 'label' => $c->name])->toArray(),
            'post' => [],
        ];
        $filterTypeMap = [
            'camera' => \App\Models\ProductType::whereHas('products', fn($q) => $q->where('type','camera'))->orderBy('sort_order')->get()->map(fn($t) => ['value' => $t->id, 'label' => $t->name])->toArray(),
            'lens' => \App\Models\ProductType::whereHas('products', fn($q) => $q->where('type','lens'))->orderBy('sort_order')->get()->map(fn($t) => ['value' => $t->id, 'label' => $t->name])->toArray(),
            'accessories' => \App\Models\ProductType::whereHas('products', fn($q) => $q->where('type','accessory'))->orderBy('sort_order')->get()->map(fn($t) => ['value' => $t->id, 'label' => $t->name])->toArray(),
        ];
        $filterBrandMap = [
            'camera' => \App\Models\Product::where('type','camera')->distinct()->pluck('brand')->filter()->sort()->values()->toArray(),
            'lens' => \App\Models\Product::where('type','lens')->distinct()->pluck('brand')->filter()->sort()->values()->toArray(),
            'accessories' => \App\Models\Product::where('type','accessory')->distinct()->pluck('brand')->filter()->sort()->values()->toArray(),
        ];

        $selected = [
            'content_type' => $contentType,
            'category' => request('category', ''),
            'type' => request('type', ''),
            'tier' => request('tier', ''),
            'brand' => request('brand', ''),
            'price_range' => request('price_range', ''),
            'blog_search' => request('blog_search', request('search', '')),
        ];

        $posts = $products->map(function($p) {
            $type = $p->type;
            $cats = [];
            if ($p->productCategory) $cats[] = $p->productCategory->name;
            if ($p->productType) $cats[] = $p->productType->name;
            return (object)[
                'id' => $p->id,
                'type' => $type,
                'title' => $p->title,
                'url' => $p->url(),
                'thumbnail' => $p->thumbnail_url,
                'brand' => $p->brand,
                'badge' => $p->badge ?? '',
                'rating' => $p->rating,
                'excerpt' => $p->excerpt ?? $p->subtitle ?? '',
                'price' => data_get($p->specs, 'price', ''),
                'buy_link' => $p->amazon_link ?? '',
                'buy_label' => 'Amazon',
                'categories' => $cats,
            ];
        });

        $totalResults = $products->total();
        $paginationHtml = $products->links()->toHtml();

        return view('pages.blog', compact(
            'products', 'brands', 'categories', 'tiers', 'types',
            'filterCategoryMap', 'filterTypeMap', 'filterBrandMap',
            'selected', 'posts', 'totalResults', 'paginationHtml'
        ));
    }
}
