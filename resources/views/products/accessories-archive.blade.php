<x-app-layout>
    @php $count = $products->total(); @endphp
    @push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/archive-accessories.css') }}?v=3">
    @endpush
    @push('scripts')
    <script>
    window.accFilterData = {
        categories: {!! json_encode(array_merge(
            ['all' => $categories->map(fn($c) => ['value' => $c->id, 'label' => $c->name])->values()->toArray()],
            []
        )) !!},
        brands: {!! json_encode(['accessory' => $brands]) !!},
        tiers: {!! json_encode(['accessory' => $tiers->map(fn($t) => ['value' => $t->id, 'label' => $t->name])]) !!}
    };
    </script>
    <script src="{{ asset('js/pages/archive-accessories.js') }}?v=2" defer></script>
    @endpush

    {{-- Products Section --}}
    <section class="acc-products-section" id="acc-products">
        <div class="acc-container">

            {{-- Hero --}}
            <section class="acc-archive-hero" aria-label="{{ $title }}">
                <div class="hero-content">
                    <div class="category-badge">
                        <span class="category-badge-dot"></span>
                        <span class="category-icon" aria-hidden="true">{{ $icon }}</span>
                        {{ $group?->name ?? 'Accessory' }} Reviews
                    </div>
                    <h1 class="archive-title">
                        Find Your <span class="archive-title-accent">Perfect {{ $group?->name ?? 'Accessory' }}</span>
                    </h1>
                    <p class="archive-description">
                        {{ $group?->description ?? 'Explore our complete collection of accessory reviews — tripods, bags, filters, lighting, audio & more. Use the filters below to find your perfect match.' }}
                    </p>
                    <div class="hero-stats">
                        <div class="hero-stat-item"><span class="hero-stat-num">{{ number_format($count) }}</span><span class="hero-stat-lbl">Reviews</span></div>
                        <div class="hero-stat-item"><span class="hero-stat-num">{{ $types->count() }}</span><span class="hero-stat-lbl">Types</span></div>
                        <div class="hero-stat-item"><span class="hero-stat-num">{{ $brands->count() }}</span><span class="hero-stat-lbl">Brands</span></div>
                    </div>
                </div>
            </section>

            {{-- Filter Bar --}}
            <div class="acc-filter-section" id="acc-filter-section">
                <form method="get" action="#acc-products" class="acc-filter-form">
                    <div class="filter-header">
                        <h3 class="filter-title"><i class="fas fa-filter"></i> Filter Accessories</h3>
                        <button type="button" class="filter-toggle-mobile" aria-label="Toggle filters">
                            <i class="fas fa-sliders-h"></i> <span>Filters</span>
                        </button>
                        @if($hasFilter)
                            <a href="{{ request()->url() }}#acc-products" class="filter-clear-all"><i class="fas fa-times-circle"></i> Clear All</a>
                        @endif
                    </div>

                    <div class="filter-content">
                        <div class="filter-group search-group">
                            <label class="filter-label" for="accSearch"><i class="fas fa-search"></i> Search</label>
                            <input type="text" id="accSearch" name="search" class="filter-search-input"
                                placeholder="Search..." value="{{ request('search') }}" autocomplete="off">
                        </div>

                        <div class="filter-group">
                            <label class="filter-label" for="accType"><i class="fas fa-cube"></i> Type</label>
                            <select name="type_id" id="accType" class="filter-select">
                                <option value="">All Types</option>
                                @foreach($types as $t)
                                    <option value="{{ $t->id }}" {{ request('type_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="filter-group is-passive" id="accCatGroup">
                            <label class="filter-label" for="accCategory"><i class="fas fa-layer-group"></i> Category</label>
                            <select name="category_id" id="accCategory" class="filter-select" disabled>
                                <option value="">All Categories</option>
                            </select>
                        </div>

                        <div class="filter-group is-passive" id="accTierGroup">
                            <label class="filter-label" for="accTier"><i class="fas fa-trophy"></i> Tier</label>
                            <select name="tier_id" id="accTier" class="filter-select" disabled>
                                <option value="">All Tiers</option>
                            </select>
                        </div>

                        <div class="filter-group is-passive" id="accBrandGroup">
                            <label class="filter-label" for="accBrand"><i class="fas fa-industry"></i> Brand</label>
                            <select name="brand" id="accBrand" class="filter-select" disabled>
                                <option value="">All Brands</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label" for="accPrice"><i class="fas fa-dollar-sign"></i> Price Range</label>
                            <select name="price" id="accPrice" class="filter-select">
                                <option value="">Any Price</option>
                                @foreach($priceRangeLabels as $val => $label)
                                    <option value="{{ $val }}" {{ request('price') == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label" for="accRating"><i class="fas fa-star"></i> Min Rating</label>
                            <select name="min_rating" id="accRating" class="filter-select">
                                <option value="">Any Rating</option>
                                @foreach($ratingOptions as $val => $label)
                                    <option value="{{ $val }}" {{ request('min_rating') == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label" for="accSort"><i class="fas fa-sort"></i> Sort</label>
                            <select name="sort" id="accSort" class="filter-select">
                                @foreach($sortOptions as $val => $label)
                                    <option value="{{ $val }}" {{ request('sort','newest') == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="filter-group filter-checkbox-group">
                            <label class="filter-checkbox-label">
                                <input type="checkbox" name="has_deal" value="1" {{ request('has_deal') ? 'checked' : '' }}>
                                <span>Has Buy Link</span>
                            </label>
                        </div>

                        <div class="filter-group filter-actions">
                            <button type="submit" class="filter-apply-btn">Apply</button>
                        </div>
                    </div>
                </form>

                @if($hasFilter)
                <div class="active-filters">
                    <span class="active-filters-label"><i class="fas fa-filter"></i> Active:</span>
                    <div class="active-filters-tags">
                        @if(request('search'))<span class="filter-tag">"{{ request('search') }}"<a href="?{{ http_build_query(request()->except(['search','page'])) }}#acc-products" class="filter-tag-remove">×</a></span>@endif
                        @if(request('type_id') && ($t = $types->firstWhere('id', request('type_id'))))<span class="filter-tag">{{ $t->name }}<a href="?{{ http_build_query(request()->except(['type_id','page'])) }}#acc-products" class="filter-tag-remove">×</a></span>@endif
                        @if(request('category_id') && ($c = $categories->firstWhere('id', request('category_id'))))<span class="filter-tag" style="background:{{ $c->color }}15;color:{{ $c->color }}">{{ $c->name }}<a href="?{{ http_build_query(request()->except(['category_id','page'])) }}#acc-products" class="filter-tag-remove">×</a></span>@endif
                        @if(request('tier_id') && ($tr = $tiers->firstWhere('id', request('tier_id'))))<span class="filter-tag" style="background:{{ $tr->color }}15;color:{{ $tr->color }}">{{ $tr->name }}<a href="?{{ http_build_query(request()->except(['tier_id','page'])) }}#acc-products" class="filter-tag-remove">×</a></span>@endif
                        @if(request('brand'))<span class="filter-tag">{{ request('brand') }}<a href="?{{ http_build_query(request()->except(['brand','page'])) }}#acc-products" class="filter-tag-remove">×</a></span>@endif
                        @if(request('price'))<span class="filter-tag">{{ $priceRangeLabels[request('price')]??request('price') }}<a href="?{{ http_build_query(request()->except(['price','page'])) }}#acc-products" class="filter-tag-remove">×</a></span>@endif
                        @if(request('min_rating'))<span class="filter-tag">{{ request('min_rating') }}+ Stars<a href="?{{ http_build_query(request()->except(['min_rating','page'])) }}#acc-products" class="filter-tag-remove">×</a></span>@endif
                    </div>
                </div>
                @endif
            </div>

            {{-- Results --}}
            <div class="acc-results-summary">
                <p class="results-count"><i class="fas fa-box-open"></i>
                    @if($count > 0) <strong>{{ number_format($count) }}</strong> accessories found
                    @else No accessories found @endif
                </p>
            </div>

            {{-- Grid --}}
            @if($products->count() > 0)
                <div class="acc-archive-grid">
                    @foreach($products as $product)
                        <article class="acc-archive-card">
                            <div class="acc-card-image">
                                @if($product->thumbnail_url)
                                    <a href="{{ $product->url() }}"><img src="{{ $product->thumbnail_url }}" alt="{{ $product->title }}" loading="lazy"></a>
                                @else
                                    <a href="{{ $product->url() }}"><div class="acc-card-placeholder"><i class="fas fa-box-open"></i></div></a>
                                @endif
                                @if($product->brand)<span class="acc-brand-badge">{{ $product->brand }}</span>@endif
                                @if($product->productTier)<span class="acc-tier-badge" style="background:{{ $product->productTier->color }}20;color:{{ $product->productTier->color }};border-color:{{ $product->productTier->color }}33">{{ $product->productTier->name }}</span>@endif
                                <div class="acc-card-overlay"><a href="{{ $product->url() }}" class="acc-view-btn">View Review <i class="fas fa-arrow-right"></i></a></div>
                            </div>
                            <div class="acc-card-content">
                                @if($product->productCategory || $product->productType)
                                    <div class="acc-card-terms">
                                        @if($product->productType)<span class="acc-term-badge" style="background:{{ $product->productType->color }}15;color:{{ $product->productType->color }}">{{ $product->productType->name }}</span>@endif
                                        @if($product->productCategory)<span class="acc-term-badge" style="background:{{ $product->productCategory->color }}15;color:{{ $product->productCategory->color }}">{{ $product->productCategory->name }}</span>@endif
                                    </div>
                                @endif
                                <h2 class="acc-card-title"><a href="{{ $product->url() }}">{{ $product->title }}</a></h2>
                                @if($product->rating)
                                    <div class="acc-card-rating">
                                        <span class="acc-card-stars">@for($i=1;$i<=5;$i++){{ $i<=floor($product->rating)?'★':'☆' }}@endfor</span>
                                        <span class="acc-card-rating-val">{{ number_format((float)$product->rating,1) }}/5</span>
                                    </div>
                                @endif
                                <p class="acc-card-excerpt">{{ $product->subtitle ? '"'.$product->subtitle.'"' : \Illuminate\Support\Str::limit(strip_tags($product->excerpt?:$product->content),100) }}</p>
                            </div>
                            <div class="acc-card-footer">
                                @if($product->amazon_link)
                                    <a href="{{ $product->url() }}" class="acc-card-read"><i class="fas fa-star"></i> Review →</a>
                                    <a href="{{ route('out.redirect', $product) }}" class="acc-card-buy" target="_blank" rel="nofollow"><i class="fab fa-amazon"></i> Amazon</a>
                                @else
                                    @php $price = data_get($product->specs,'price'); @endphp
                                    @if($price)<span class="acc-card-price">{{ $price }}</span>@endif
                                    <a href="{{ $product->url() }}" class="acc-card-read"><i class="fas fa-star"></i> Review →</a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
                @if($products->hasPages())<nav class="acc-archive-pagination">{{ $products->links() }}</nav>@endif
            @else
                <div class="acc-empty-state">
                    <span class="acc-empty-state-icon">📦</span>
                    <h3>No Accessories Found</h3>
                    <p>Try adjusting your filters or search terms.</p>
                    <a href="?#acc-products" class="acc-browse-btn"><i class="fas fa-redo"></i> Reset All Filters</a>
                </div>
            @endif
        </div>
    </section>
</x-app-layout>
