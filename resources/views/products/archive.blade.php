<x-app-layout>
    @php $count = $products->total(); @endphp
    @push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/camera-archive.css') }}?v=11">
    @endpush
    @push('scripts')
    <script>
    window.cameraFilterData = {
        categories: {!! json_encode(array_merge(
            ['all' => $categories->map(fn($c) => ['value' => $c->id, 'label' => $c->name])->values()->toArray()],
            $categories->filter(fn($c) => $c->product_type_id)->groupBy('product_type_id')->map(fn($g) => $g->map(fn($c) => ['value' => $c->id, 'label' => $c->name])->values()->toArray())->toArray()
        )) !!},
        brands: {!! json_encode(['camera' => $brands]) !!},
        tiers: {!! json_encode(['camera' => $tiers->map(fn($t) => ['value' => $t->id, 'label' => $t->name])]) !!}
    };
    </script>
    <script src="{{ asset('js/pages/camera-archive.js') }}?v=2" defer></script>
    @endpush

    {{-- Filter + Content --}}
    <section class="camera-archive-content" id="filter-section">
        <div class="container">

            {{-- Archive Hero --}}
            <section class="camera-archive-hero" aria-label="{{ $title }}">
                <div class="hero-content">
                    <div class="category-badge">
                        <span class="category-badge-dot"></span>
                        <span class="category-icon" aria-hidden="true">{{ $icon }}</span>
                        {{ $group?->name ?? ucfirst($type) }} Reviews
                    </div>
                    <h1 class="archive-title">
                        Find Your <span class="archive-title-accent">Perfect {{ $group?->name ?? ucfirst($type) }}</span>
                    </h1>
                    <p class="archive-description">
                        {{ $group?->description ?? 'Explore our complete collection of ' . strtolower($type) . ' reviews. Expert-tested, honestly rated — use the filters below to find your perfect match.' }}
                    </p>
                    <div class="hero-stats">
                        <div class="hero-stat-item"><span class="hero-stat-num">{{ number_format($count) }}</span><span class="hero-stat-lbl">Reviews</span></div>
                        <div class="hero-stat-item"><span class="hero-stat-num">{{ $types->count() }}</span><span class="hero-stat-lbl">Types</span></div>
                        <div class="hero-stat-item"><span class="hero-stat-num">{{ $brands->count() }}</span><span class="hero-stat-lbl">Brands</span></div>
                    </div>
                </div>
            </section>

            {{-- Filter Bar --}}
            <div class="camera-filter-section zn-filter-glass">
                <form method="get" action="#filter-section" class="camera-filter-form">
                    <div class="filter-header">
                        <h3 class="filter-title"><i class="fas fa-filter"></i> Filter {{ $group?->name ?? ucfirst($type) }}s</h3>
                        <button type="button" class="filter-toggle-mobile" aria-label="Toggle filters">
                            <i class="fas fa-sliders-h"></i> <span>Filters</span>
                        </button>
                        @if($hasFilter)
                            <a href="{{ request()->url() }}#filter-section" class="filter-clear-all"><i class="fas fa-times-circle"></i> Clear All</a>
                        @endif
                    </div>

                    <div class="filter-content">
                        {{-- Search --}}
                        <div class="filter-group search-group">
                            <label class="filter-label" for="archiveSearch"><i class="fas fa-search"></i> Search</label>
                            <input type="text" id="archiveSearch" name="search" class="filter-search-input"
                                   placeholder="Search {{ strtolower($type) }}s..." value="{{ request('search') }}" autocomplete="off">
                        </div>

                        {{-- Type --}}
                        <div class="filter-group">
                            <label class="filter-label" for="archiveType"><i class="fas fa-cube"></i> Type</label>
                            <select name="type_id" id="archiveType" class="filter-select">
                                <option value="">All Types</option>
                                @foreach($types as $t)
                                    <option value="{{ $t->id }}" {{ request('type_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Category --}}
                        <div class="filter-group is-passive" id="catFilterGroup">
                            <label class="filter-label" for="archiveCategory"><i class="fas fa-layer-group"></i> Category</label>
                            <select name="category_id" id="archiveCategory" class="filter-select" disabled>
                                <option value="">All Categories</option>
                                @foreach($categories as $c)
                                    <option value="{{ $c->id }}" {{ request('category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Tier --}}
                        <div class="filter-group is-passive" id="tierFilterGroup">
                            <label class="filter-label" for="archiveTier"><i class="fas fa-trophy"></i> Tier</label>
                            <select name="tier_id" id="archiveTier" class="filter-select" disabled>
                                <option value="">All Tiers</option>
                                @foreach($tiers as $t)
                                    <option value="{{ $t->id }}" {{ request('tier_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Brand --}}
                        <div class="filter-group is-passive" id="brandFilterGroup">
                            <label class="filter-label" for="archiveBrand"><i class="fas fa-industry"></i> Brand</label>
                            <select name="brand" id="archiveBrand" class="filter-select" disabled>
                                <option value="">All Brands</option>
                                @foreach($brands as $b)
                                    <option value="{{ $b }}" {{ request('brand') == $b ? 'selected' : '' }}>{{ $b }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Price Range --}}
                        <div class="filter-group">
                            <label class="filter-label" for="archivePrice"><i class="fas fa-dollar-sign"></i> Price Range</label>
                            <select name="price" id="archivePrice" class="filter-select">
                                <option value="">Any Price</option>
                                @foreach($priceRangeLabels as $val => $label)
                                    <option value="{{ $val }}" {{ request('price') == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Rating --}}
                        <div class="filter-group">
                            <label class="filter-label" for="archiveRating"><i class="fas fa-star"></i> Min Rating</label>
                            <select name="min_rating" id="archiveRating" class="filter-select">
                                <option value="">Any Rating</option>
                                @foreach($ratingOptions as $val => $label)
                                    <option value="{{ $val }}" {{ request('min_rating') == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Sort --}}
                        <div class="filter-group">
                            <label class="filter-label" for="archiveSort"><i class="fas fa-sort"></i> Sort</label>
                            <select name="sort" id="archiveSort" class="filter-select">
                                @foreach($sortOptions as $val => $label)
                                    <option value="{{ $val }}" {{ request('sort','newest') == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Has Deal --}}
                        <div class="filter-group filter-checkbox-group">
                            <label class="filter-checkbox-label">
                                <input type="checkbox" name="has_deal" value="1" {{ request('has_deal') ? 'checked' : '' }}>
                                <span>Has Buy Link</span>
                            </label>
                        </div>

                        {{-- Apply --}}
                        <div class="filter-group filter-actions">
                            <button type="submit" class="filter-apply-btn">
                                Apply Filters
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Active Filter Tags --}}
                @if($hasFilter)
                <div class="active-filters">
                    <span class="active-filters-label"><i class="fas fa-filter"></i> Active Filters:</span>
                    <div class="active-filters-tags">
                        @if(request('search'))
                            <span class="filter-tag search-tag"><i class="fas fa-search"></i> "{{ request('search') }}"
                                <a href="?{{ http_build_query(request()->except(['search','page'])) }}#filter-section" class="filter-tag-remove">×</a>
                            </span>
                        @endif
                        @if(request('type_id') && ($t = $types->firstWhere('id', request('type_id'))))
                            <span class="filter-tag category-tag"><i class="fas fa-list"></i> {{ $t->name }}
                                <a href="?{{ http_build_query(request()->except(['type_id','page'])) }}#filter-section" class="filter-tag-remove">×</a>
                            </span>
                        @endif
                        @if(request('category_id') && ($c = $categories->firstWhere('id', request('category_id'))))
                            <span class="filter-tag category-tag" style="background:{{ $c->color }}15;color:{{ $c->color }}"><i class="fas fa-layer-group"></i> {{ $c->name }}
                                <a href="?{{ http_build_query(request()->except(['category_id','page'])) }}#filter-section" class="filter-tag-remove">×</a>
                            </span>
                        @endif
                        @if(request('tier_id') && ($tr = $tiers->firstWhere('id', request('tier_id'))))
                            <span class="filter-tag tier-tag" style="background:{{ $tr->color }}15;color:{{ $tr->color }}"><i class="fas fa-trophy"></i> {{ $tr->name }}
                                <a href="?{{ http_build_query(request()->except(['tier_id','page'])) }}#filter-section" class="filter-tag-remove">×</a>
                            </span>
                        @endif
                        @if(request('brand'))
                            <span class="filter-tag brand-tag"><i class="fas fa-industry"></i> {{ request('brand') }}
                                <a href="?{{ http_build_query(request()->except(['brand','page'])) }}#filter-section" class="filter-tag-remove">×</a>
                            </span>
                        @endif
                        @if(request('price'))
                            <span class="filter-tag price-tag"><i class="fas fa-dollar-sign"></i> {{ $priceRangeLabels[request('price')] ?? request('price') }}
                                <a href="?{{ http_build_query(request()->except(['price','page'])) }}#filter-section" class="filter-tag-remove">×</a>
                            </span>
                        @endif
                        @if(request('min_rating'))
                            <span class="filter-tag rating-tag"><i class="fas fa-star"></i> {{ request('min_rating') }}+ Stars
                                <a href="?{{ http_build_query(request()->except(['min_rating','page'])) }}#filter-section" class="filter-tag-remove">×</a>
                            </span>
                        @endif
                        @if(request('has_deal'))
                            <span class="filter-tag deal-tag"><i class="fas fa-shopping-cart"></i> Has Buy Link
                                <a href="?{{ http_build_query(request()->except(['has_deal','page'])) }}#filter-section" class="filter-tag-remove">×</a>
                            </span>
                        @endif
                    </div>
                </div>
                @endif
            </div>

            {{-- Results Count --}}
            <div class="camera-results-summary">
                <p class="results-count">
                    <i class="fas fa-camera"></i>
                    @if($count > 0)
                        Showing <strong>{{ $products->firstItem() }}</strong> to <strong>{{ $products->lastItem() }}</strong> of <strong>{{ number_format($count) }}</strong> {{ strtolower($type) }}s
                    @else No {{ strtolower($type) }}s found @endif
                </p>
            </div>

            {{-- Product Grid --}}
            @if($products->count() > 0)
                <div class="zn-product-grid">
                    @foreach($products as $product)
                        <article class="zn-product-card">
                            <div class="zn-product-card-image">
                                @if($product->thumbnail_url)
                                    <a href="{{ $product->url() }}">
                                        <img src="{{ $product->thumbnail_url }}" alt="{{ $product->title }}" loading="lazy" onerror="this.parentElement.innerHTML='<div class=\'zn-product-card-placeholder\'><i class=\'fas fa-camera\'></i></div>'">
                                    </a>
                                @else
                                    <a href="{{ $product->url() }}">
                                        <div class="zn-product-card-placeholder"><i class="fas fa-camera"></i></div>
                                    </a>
                                @endif
                                @if($product->brand)
                                    <span class="zn-product-card-badge">{{ $product->brand }}</span>
                                @endif
                                @if($product->productTier)
                                    <span class="zn-product-card-tier" style="background:{{ $product->productTier->color }}20;color:{{ $product->productTier->color }}">{{ $product->productTier->icon }} {{ $product->productTier->name }}</span>
                                @endif
                                <div class="zn-product-card-overlay">
                                    <a href="{{ $product->url() }}" class="zn-product-card-view">View Review <i class="fas fa-arrow-right"></i></a>
                                </div>
                            </div>
                            <div class="zn-product-card-body">
                                @if($product->productCategory || $product->productType)
                                    <div class="zn-product-card-cats">
                                        @if($product->productCategory)
                                            <span class="zn-product-card-cat" style="background:{{ $product->productCategory->color }}15;color:{{ $product->productCategory->color }}">{{ $product->productCategory->icon }} {{ $product->productCategory->name }}</span>
                                        @endif
                                        @if($product->productType)
                                            <span class="zn-product-card-cat" style="background:{{ $product->productType->color }}15;color:{{ $product->productType->color }}">{{ $product->productType->icon }} {{ $product->productType->name }}</span>
                                        @endif
                                    </div>
                                @endif
                                <h2 class="zn-product-card-title">
                                    <a href="{{ $product->url() }}">{{ $product->title }}</a>
                                </h2>
                                @if($product->rating)
                                    <div class="zn-product-card-rating">
                                        <span class="zn-product-card-stars">
                                            @for($i = 1; $i <= 5; $i++)
                                                {{ $i <= floor($product->rating) ? '★' : '☆' }}
                                            @endfor
                                        </span>
                                        <span class="zn-product-card-rating-val">{{ number_format((float)$product->rating, 1) }}/5</span>
                                    </div>
                                @endif
                                <p class="zn-product-card-excerpt">
                                    @if($product->subtitle)
                                        "{{ $product->subtitle }}"
                                    @else
                                        {{ \Illuminate\Support\Str::limit(strip_tags($product->excerpt ?: $product->content), 100) }}
                                    @endif
                                </p>
                            </div>
                            <div class="zn-product-card-footer">
                                @if($product->amazon_link)
                                    <a href="{{ $product->url() }}" class="zn-product-card-read">Full Review →</a>
                                    <a href="{{ route('out.redirect', $product) }}" class="zn-product-card-buy" target="_blank" rel="nofollow noopener"><i class="fab fa-amazon"></i> Amazon</a>
                                @else
                                    @php $price = data_get($product->specs, 'price'); @endphp
                                    @if($price)
                                        <span class="zn-product-card-price">{{ $price }}</span>
                                    @endif
                                    <a href="{{ $product->url() }}" class="zn-product-card-read">Full Review →</a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Pagination --}}
                @if($products->hasPages())
                    <nav class="camera-archive-pagination">
                        {{ $products->links() }}
                    </nav>
                @endif

            @else
                <div class="zn-empty-state">
                    <span class="zn-empty-state-icon">🔍</span>
                    <h3>No {{ $group?->name ?? ucfirst($type) }}s Found</h3>
                    <p>Try adjusting your filters or search terms.</p>
                    <a href="?#filter-section" class="lens-browse-btn"><i class="fas fa-redo"></i> Reset All Filters</a>
                </div>
            @endif

        </div>
    </section>
</x-app-layout>
