@php
$selectedPostType = $selected['content_type'] ?? 'all';
$selectedCategory = $selected['category'] ?? '';
$selectedType = $selected['type'] ?? '';
$selectedTier = $selected['tier'] ?? '';
$selectedBrand = $selected['brand'] ?? '';
$selectedPrice = $selected['price_range'] ?? '';
$searchQuery = $selected['blog_search'] ?? '';

$typeLabels = [
    'all' => 'All Types',
    'post' => 'Articles',
    'camera' => 'Cameras',
    'lens' => 'Lenses',
    'accessories' => 'Accessories',
];

$priceLabels = [
    '0-500' => 'Under $500',
    '500-1000' => '$500 - $1,000',
    '1000-2000' => '$1,000 - $2,000',
    '2000-3000' => '$2,000 - $3,000',
    '3000-plus' => '$3,000+',
];

$categoryLabel = function ($value) use ($filterCategoryMap) {
    foreach ($filterCategoryMap as $group) {
        foreach ($group as $item) {
            if ((string)$item['value'] === (string)$value) return $item['label'];
        }
    }
    return str_replace(['_', '-'], [' ', ' '], $value);
};

$activeFilters = [];
if ($selectedPostType !== 'all') {
    $activeFilters[] = ['label' => $typeLabels[$selectedPostType] ?? ucfirst($selectedPostType), 'removeQuery' => 'content_type'];
}
if ($selectedType) {
    $activeFilters[] = ['label' => \App\Models\ProductType::find($selectedType)?->name ?? 'Type #'.$selectedType, 'removeQuery' => 'type'];
}
if ($searchQuery) {
    $activeFilters[] = ['label' => '"' . $searchQuery . '"', 'removeQuery' => 'blog_search'];
}
if ($selectedCategory) {
    $activeFilters[] = ['label' => $categoryLabel($selectedCategory), 'removeQuery' => 'category'];
}
if ($selectedBrand) {
    $activeFilters[] = ['label' => $selectedBrand, 'removeQuery' => 'brand'];
}
if ($selectedPrice) {
    $activeFilters[] = ['label' => $priceLabels[$selectedPrice] ?? $selectedPrice, 'removeQuery' => 'price_range'];
}
@endphp

<x-app-layout>
    @push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/blog-page.css') }}">
    @endpush

    <div class="blog-content">
        <div class="container">

            {{-- Hero --}}
            <section class="blog-hero-section" aria-label="Reviews">
                <div class="blog-hero-bg" aria-hidden="true">
                    <div class="blog-hero-orb blog-hero-orb--1"></div>
                    <div class="blog-hero-orb blog-hero-orb--2"></div>
                </div>
                <div class="blog-hero-content">
                    <div class="blog-hero-badge">
                        <span class="blog-hero-badge-dot"></span>
                        Expert Reviews & Guides
                    </div>
                    <h1 class="blog-hero-title">
                        Find Your <span class="blog-hero-title-accent">Perfect Gear</span>
                    </h1>
                    <p class="blog-hero-desc">
                        Honest, in-depth camera reviews, lens comparisons, and photography guides. We test everything so you can buy with confidence.
                    </p>
                    <div class="blog-hero-stats">
                        <div class="blog-hero-stat"><span class="blog-hero-stat-num" data-count="{{ $totalResults }}">{{ number_format($totalResults) }}</span><span class="blog-hero-stat-lbl">Reviews</span></div>
                        <div class="blog-hero-stat"><span class="blog-hero-stat-num">{{ App\Models\Product::count() }}</span><span class="blog-hero-stat-lbl">Products</span></div>
                        <div class="blog-hero-stat"><span class="blog-hero-stat-num">{{ App\Models\Product::distinct('brand')->count('brand') }}</span><span class="blog-hero-stat-lbl">Brands</span></div>
                    </div>
                </div>
            </section>

            {{-- Filter Section --}}
            <section class="blog-filter-section" id="blog-filters">
                <form method="get" action="{{ url()->current() }}#blog-filters" class="blog-filter-form" id="blogFilterForm">
                    <div class="filter-header">
                        <h3 class="filter-title"><i class="fas fa-filter"></i> Filter Content</h3>
                        <button type="button" class="filter-toggle-mobile" aria-label="Toggle filters">
                            <i class="fas fa-sliders-h"></i> Filters
                        </button>
                        @if($selectedPostType !== 'all' || $selectedCategory || $selectedBrand || $selectedPrice || $searchQuery)
                            <a href="{{ url()->current() }}#blog-filters" class="filter-clear-all">
                                <i class="fas fa-times-circle"></i> Clear All
                            </a>
                        @endif
                    </div>

                    <div class="filter-content">
                        <div class="filter-group search-group">
                            <label class="filter-label" for="blogSearchInput"><i class="fas fa-search"></i> Search</label>
                            <input id="blogSearchInput" type="text" name="blog_search" class="filter-search-input"
                                placeholder="Search posts..." value="{{ $searchQuery }}" autocomplete="off">
                        </div>

                        <div class="filter-group">
                            <label class="filter-label" for="postTypeFilter"><i class="fas fa-layer-group"></i> Content</label>
                            <select name="content_type" class="filter-select" id="postTypeFilter">
                                <option value="all"{{ $selectedPostType === 'all' ? ' selected' : '' }}>All Types</option>
                                <option value="camera"{{ $selectedPostType === 'camera' ? ' selected' : '' }}>Cameras</option>
                                <option value="lens"{{ $selectedPostType === 'lens' ? ' selected' : '' }}>Lenses</option>
                                <option value="accessories"{{ $selectedPostType === 'accessories' ? ' selected' : '' }}>Accessories</option>
                            </select>
                        </div>

                        <div class="filter-group{{ $selectedPostType !== 'all' ? '' : ' is-passive' }}" id="typeFilterGroup">
                            <label class="filter-label" for="typeFilter"><i class="fas fa-cube"></i> Type</label>
                            <select name="type" class="filter-select" id="typeFilter"
                                data-selected-value="{{ $selectedType }}"{{ $selectedPostType === 'all' ? ' disabled' : '' }}>
                                <option value="">All Types</option>
                            </select>
                        </div>

                        <div class="filter-group{{ $selectedPostType !== 'all' ? '' : ' is-passive' }}" id="categoryFilterGroup">
                            <label class="filter-label" for="categoryFilter"><i class="fas fa-tags"></i> Category</label>
                            <select name="category" class="filter-select" id="categoryFilter"
                                data-selected-value="{{ $selectedCategory }}"{{ $selectedPostType === 'all' ? ' disabled' : '' }}>
                                <option value="">All Categories</option>
                            </select>
                        </div>

                        <div class="filter-group{{ in_array($selectedPostType, ['camera','lens','accessories']) ? '' : ' is-passive' }}" id="brandFilterGroup">
                            <label class="filter-label" for="brandFilter"><i class="fas fa-industry"></i> Brand</label>
                            <select name="brand" class="filter-select" id="brandFilter"
                                data-selected-value="{{ $selectedBrand }}"{{ in_array($selectedPostType, ['camera','lens','accessories']) ? '' : ' disabled' }}>
                                <option value="">All Brands</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label" for="priceRangeFilter"><i class="fas fa-dollar-sign"></i> Price Range</label>
                            <select name="price_range" class="filter-select" id="priceRangeFilter">
                                <option value="">Any Price</option>
                                @foreach($priceLabels as $value => $label)
                                    <option value="{{ $value }}"{{ $selectedPrice === $value ? ' selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label" for="sortFilter"><i class="fas fa-sort"></i> Sort</label>
                            <select name="sort" class="filter-select">
                                <option value="newest" {{ request('sort','newest')=='newest'?'selected':'' }}>Newest</option>
                                <option value="oldest" {{ request('sort')=='oldest'?'selected':'' }}>Oldest</option>
                                <option value="top_rated" {{ request('sort')=='top_rated'?'selected':'' }}>Top Rated</option>
                                <option value="price_asc" {{ request('sort')=='price_asc'?'selected':'' }}>Price Low-High</option>
                                <option value="price_desc" {{ request('sort')=='price_desc'?'selected':'' }}>Price High-Low</option>
                            </select>
                        </div>

                        <div class="filter-group filter-actions">
                            <button type="submit" class="filter-apply-btn"><i class="fas fa-check"></i> Apply Filters</button>
                        </div>
                    </div>
                </form>

                @if(count($activeFilters))
                    <div class="active-filters">
                        <span class="active-filters-label"><i class="fas fa-filter"></i> Active Filters:</span>
                        <div class="active-filters-tags">
                            @foreach($activeFilters as $filter)
                                @php
                                    $tagQuery = request()->query();
                                    unset($tagQuery[$filter['removeQuery']]);
                                @endphp
                                <span class="filter-tag">
                                    {{ $filter['label'] }}
                                    <a href="{{ url()->current() }}{{ count($tagQuery) ? '?' . http_build_query($tagQuery) : '' }}#blog-filters" class="filter-tag-remove" aria-label="Remove filter">×</a>
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            {{-- Results Summary --}}
            <section class="blog-results-summary">
                <p class="results-count">
                    <i class="fas fa-list"></i>
                    @if($totalResults > 0)
                        <strong>{{ number_format($totalResults) }}</strong> {{ \Illuminate\Support\Str::plural('result', $totalResults) }} found
                    @else
                        No results found
                    @endif
                </p>
            </section>

            {{-- Posts Grid --}}
            @if(isset($posts) && $posts->count())
                <div class="blog-grid">
                    @foreach($posts as $post)
                        @php
                            $postType = $post->type ?? 'post';
                            if ($postType === 'camera') {
                                $typeLabel = 'Camera Review'; $typeIcon = 'fa-camera';
                            } elseif ($postType === 'lens') {
                                $typeLabel = 'Lens Review'; $typeIcon = 'fa-camera-retro';
                            } elseif ($postType === 'accessory') {
                                $typeLabel = 'Accessory'; $typeIcon = 'fa-box-open';
                            } else {
                                $typeLabel = 'Article'; $typeIcon = 'fa-file-alt';
                            }
                            $hasCTA = !empty($post->buy_link);
                            $ctaLabel = $post->buy_label ?? 'Buy Now';
                        @endphp

                        <article class="content-card {{ $postType }}-card">
                            <div class="content-card-image">
                                @if(!empty($post->thumbnail))
                                    <a href="{{ $post->url }}">
                                        <img src="{{ $post->thumbnail }}" alt="{{ $post->title }}" class="content-card-thumbnail" loading="lazy">
                                    </a>
                                @else
                                    <a href="{{ $post->url }}" class="content-card-placeholder">
                                        <i class="fas {{ $typeIcon }}"></i>
                                    </a>
                                @endif

                                @if(!empty($post->brand))
                                    <span class="card-badge card-brand-badge">{{ $post->brand }}</span>
                                @endif

                                @if(!empty($post->badge))
                                    <span class="card-badge card-status-badge">{{ $post->badge }}</span>
                                @endif

                                <div class="content-card-overlay">
                                    <a href="{{ $post->url }}" class="card-view-btn">View Review <i class="fas fa-arrow-right"></i></a>
                                </div>
                            </div>

                            <div class="content-card-body">
                                @if(!empty($post->categories))
                                    <div class="content-meta">
                                        @foreach($post->categories as $category)
                                            <span class="category-badge">{{ $category }}</span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="content-type-pill">
                                    <i class="fas {{ $typeIcon }}"></i> {{ $typeLabel }}
                                </div>

                                <h2 class="content-title"><a href="{{ $post->url }}">{{ \Illuminate\Support\Str::limit($post->title, 50) }}</a></h2>

                                @if(!empty($post->rating))
                                    <div class="content-rating">
                                        <span class="content-stars">
                                            @for($i = 1; $i <= 5; $i++)
                                                {{ $i <= floor($post->rating / 2) ? '★' : '☆' }}
                                            @endfor
                                        </span>
                                        <span class="content-rating-val">{{ number_format((float)$post->rating, 1) }}/10</span>
                                    </div>
                                @endif

                                <p class="content-excerpt">{{ \Illuminate\Support\Str::limit($post->excerpt ?? '', 120) }}</p>

                                <div class="content-footer">
                                    @if($hasCTA)
                                        <a href="{{ $post->buy_link }}" class="content-cta" target="_blank" rel="nofollow sponsored"><i class="fab fa-amazon"></i> {{ $ctaLabel }}</a>
                                    @elseif(!empty($post->price))
                                        <span class="content-price">{{ $post->price }}</span>
                                    @endif
                                    <a href="{{ $post->url }}" class="content-read-more"><i class="fas fa-star"></i> Review →</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if(!empty($paginationHtml))
                    <div class="blog-pagination">{!! $paginationHtml !!}</div>
                @endif
            @else
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h3>No Results Found</h3>
                    <p>Try adjusting your filters or search terms.</p>
                    <a href="{{ url()->current() }}" class="btn-reset-filters"><i class="fas fa-redo"></i> Reset All Filters</a>
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
    <script>
    window.blogFilterData = {
        categories: {!! json_encode($filterCategoryMap) !!},
        brands: {!! json_encode($filterBrandMap) !!},
        types: {!! json_encode($filterTypeMap) !!}
    };
    </script>
    <script src="{{ asset('js/pages/blog-page.js') }}"></script>
    @endpush
</x-app-layout>
