<x-app-layout>
    @push('styles') @vite('resources/css/archive.css') @endpush
    <div class="container">
        {{-- Category Header --}}
        <header class="category-page-header">
            <h1 class="category-page-title">{{ $category->name }}</h1>
            <p class="category-page-description">{{ $category->description }}</p>
            <div class="zn-stat-cards">
                <div class="zn-stat-card">
                    <div class="zn-stat-card-number">{{ $category->products_count ?? $products->total() }}</div>
                    <div class="zn-stat-card-label">Products</div>
                </div>
                @php $avgRating = $products->avg('rating') ?? 0; @endphp
                <div class="zn-stat-card">
                    <div class="zn-stat-card-number">{{ number_format($avgRating, 1) }}</div>
                    <div class="zn-stat-card-label">Avg Rating</div>
                </div>
                <div class="zn-stat-card">
                    <div class="zn-stat-card-number">
                        @php
                            $prices = $products->map(fn($p) => data_get($p->specs, 'price'))->filter();
                            echo $prices->count() > 0 ? '$' . explode(' - ', $prices->sort()->first())[0] . '+'
                                : 'Varies';
                        @endphp
                    </div>
                    <div class="zn-stat-card-label">Price Range</div>
                </div>
            </div>
        </header>

        {{-- Filter & Sort --}}
        <section class="filter-sort-section zn-filter-glass">
            <div class="filter-group">
                @if($types->count() > 0)
                <label class="filter-label">Type:</label>
                <select class="filter-select" onchange="window.location.href = updateQuery('type', this.value)">
                    <option value="">All Types</option>
                    @foreach($types as $t)
                        <option value="{{ $t->id }}" {{ request('type') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                    @endforeach
                </select>
                @endif

                @if($tiers->count() > 0)
                <label class="filter-label">Tier:</label>
                <select class="filter-select" onchange="window.location.href = updateQuery('tier', this.value)">
                    <option value="">All Tiers</option>
                    @foreach($tiers as $t)
                        <option value="{{ $t->id }}" {{ request('tier') == $t->id ? 'selected' : '' }}>{{ $t->icon }} {{ $t->name }}</option>
                    @endforeach
                </select>
                @endif

                <label class="filter-label">Brand:</label>
                <select class="filter-select" onchange="window.location.href = updateQuery('brand', this.value)">
                    <option value="">All Brands</option>
                    @foreach($brands as $b)
                        <option value="{{ $b }}" {{ request('brand') === $b ? 'selected' : '' }}>{{ $b }}</option>
                    @endforeach
                </select>

                <label class="filter-label">Rating:</label>
                <select class="filter-select" onchange="window.location.href = updateQuery('min_rating', this.value)">
                    <option value="">All Ratings</option>
                    @foreach([4, 3, 2, 1] as $r)
                        <option value="{{ $r }}" {{ request('min_rating') == $r ? 'selected' : '' }}>{{ $r }}+ Stars</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-group">
                <span class="results-count">{{ $products->total() }} products found</span>
                @if(request()->anyFilled(['brand', 'min_rating', 'type', 'tier', 'category']))
                    <a href="{{ route('categories.show', $category) }}" class="btn-secondary" style="font-size:0.8rem; padding:0.3rem 0.7rem;">Clear All</a>
                @endif
            </div>
        </section>

        {{-- Product Grid --}}
        @if($products->count() > 0)
            <section class="zn-product-grid">
                @foreach($products as $product)
                    <article class="zn-product-card">
                        <div class="zn-product-card-image">
                            @if($product->thumbnail_url)
                                <img src="{{ $product->thumbnail_url }}" alt="{{ $product->title }}" loading="lazy" onerror="this.parentElement.innerHTML='<div class=\'zn-product-card-placeholder\'><i class=\'fas fa-camera\'></i></div>'">
                            @else
                                <div class="zn-product-card-placeholder"><i class="fas fa-camera"></i></div>
                            @endif
                            @if($product->brand)
                                <span class="zn-product-card-badge">{{ $product->brand }}</span>
                            @endif
                            @if($product->productTier)
                                <span class="zn-product-card-tier">{{ $product->productTier->icon }} {{ $product->productTier->name }}</span>
                            @endif
                            <div class="zn-product-card-overlay">
                                <a href="{{ $product->url() }}" class="zn-product-card-view">View Details <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                        <div class="zn-product-card-body">
                            @if($product->productType)
                                <div class="zn-product-card-cats">
                                    <span class="zn-product-card-cat">{{ $product->productType->name }}</span>
                                </div>
                            @endif
                            <h2 class="zn-product-card-title">
                                <a href="{{ $product->url() }}">{{ $product->title }}</a>
                            </h2>
                            @if(($pr = (float)($product->rating ?? 0)) > 0)
                                <div class="zn-product-card-rating">
                                    <span class="zn-product-card-stars">
                                        @for($i = 1; $i <= 5; $i++)
                                            {{ $i <= floor($pr) ? '★' : '☆' }}
                                        @endfor
                                    </span>
                                    <span class="zn-product-card-rating-val">{{ number_format($pr, 1) }}/5</span>
                                </div>
                            @endif
                            <p class="zn-product-card-excerpt">
                                {{ \Illuminate\Support\Str::limit(strip_tags($product->excerpt ?: $product->content), 100) }}
                            </p>
                        </div>
                        <div class="zn-product-card-footer">
                            <a href="{{ $product->url() }}" class="zn-product-card-read">Full Review →</a>
                            @if($product->amazon_link)
                                <a href="{{ route('out.redirect', $product) }}" class="zn-product-card-buy" target="_blank" rel="nofollow noopener"><i class="fas fa-shopping-cart"></i> Buy</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </section>

            <div class="pagination-container">
                {{ $products->links() }}
            </div>
        @else
            <div class="zn-empty-state">
                <span class="zn-empty-state-icon">🔍</span>
                <h3>No Products Found</h3>
                <p>Try adjusting your filters to see more results.</p>
                <a href="{{ route('categories.show', $category) }}" class="lens-browse-btn">Clear All Filters</a>
            </div>
        @endif
    </div>

    <script>
    function updateQuery(key, value) {
        var url = new URL(window.location.href);
        if (value) {
            url.searchParams.set(key, value);
        } else {
            url.searchParams.delete(key);
        }
        url.searchParams.delete('page');
        return url.toString();
    }
    </script>
</x-app-layout>
