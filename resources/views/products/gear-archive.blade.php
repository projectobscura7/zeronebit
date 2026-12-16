<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/home-cinematic.css') }}?v={{ filemtime(public_path('css/home-cinematic.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/gear-archive.css') }}?v={{ filemtime(public_path('css/gear-archive.css')) }}">

        {{-- Optional per-group archive styles: public/css/gear-archives/{slug}.css --}}
        @php $groupStylesheet = 'css/gear-archives/' . $group->slug . '.css'; @endphp
        @if(file_exists(public_path($groupStylesheet)))
            <link rel="stylesheet" href="{{ asset($groupStylesheet) }}?v={{ filemtime(public_path($groupStylesheet)) }}">
        @endif
    @endpush

    @push('scripts')
        {{-- Optional per-group archive behaviour: public/js/gear-archives/{slug}.js --}}
        @php $groupScript = 'js/gear-archives/' . $group->slug . '.js'; @endphp
        @if(file_exists(public_path($groupScript)))
            <script src="{{ asset($groupScript) }}?v={{ filemtime(public_path($groupScript)) }}" defer></script>
        @endif
    @endpush

    <div
        class="hx-home ga-page"
        data-hx-archive-group="{{ $group->slug }}"
        style="--hx-accent: {{ $accent }}; --hx-accent-alt: {{ $accentAlt }}"
    >
        @include('home-sections.partials.gear-sprite', [
            'gearGroups' => [['artGroup' => $artGroup]],
        ])

        <section class="ga-hero" aria-labelledby="ga-title">
            <div class="ga-hero__bg" aria-hidden="true">
                <span class="ga-hero__orb ga-hero__orb--a"></span>
                <span class="ga-hero__orb ga-hero__orb--b"></span>
            </div>

            <div class="hx-container ga-hero__inner">
                <div class="ga-hero__copy">
                    <span class="hx-kicker">
                        <span class="hx-kicker__dot" aria-hidden="true"></span>
                        {{ $group->name }} Archive
                    </span>

                    <h1 class="ga-hero__title" id="ga-title">
                        Find Your Perfect <span>{{ \Illuminate\Support\Str::singular($group->name) }}</span>
                    </h1>

                    <p class="ga-hero__desc">
                        {{ $group->description ?: 'Explore every ' . strtolower($group->name) . ' review — filter by type, category, brand, price, and rating.' }}
                    </p>

                    <div class="ga-hero__stats">
                        <div class="ga-hero__stat">
                            <strong>{{ number_format($products->total()) }}</strong>
                            <span>Reviews</span>
                        </div>
                        <div class="ga-hero__stat">
                            <strong>{{ $types->count() }}</strong>
                            <span>Types</span>
                        </div>
                        <div class="ga-hero__stat">
                            <strong>{{ $brands->count() }}</strong>
                            <span>Brands</span>
                        </div>
                    </div>
                </div>

                <div class="ga-hero__art" aria-hidden="true">
                    @include('home-sections.partials.gear-art', [
                        'group' => $artGroup,
                        'variant' => 'generic',
                        'color' => $accent,
                        'size' => 'lg',
                        'tilt' => false,
                    ])
                </div>
            </div>
        </section>

        <section class="ga-filters" id="hx-archive" aria-labelledby="ga-filter-title">
            <div class="hx-container">
                <form method="get" action="#hx-archive" class="ga-filter">
                    <div class="ga-filter__head">
                        <h2 id="ga-filter-title">Filter {{ $group->name }}</h2>
                        @if($hasFilter)
                            <a href="{{ request()->url() }}#hx-archive" class="ga-reset">Clear all</a>
                        @endif
                    </div>

                    <div class="ga-filter__grid">
                        <label class="ga-field ga-field--search">
                            <span>Search</span>
                            <input
                                type="search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Search {{ strtolower($group->name) }}..."
                                autocomplete="off"
                            >
                        </label>

                        <label class="ga-field">
                            <span>Type</span>
                            <select name="type_id">
                                <option value="">All types</option>
                                @foreach($types as $type)
                                    <option value="{{ $type->id }}" @selected((string) request('type_id') === (string) $type->id)>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="ga-field">
                            <span>Category</span>
                            <select name="category_id">
                                <option value="">All categories</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="ga-field">
                            <span>Tier</span>
                            <select name="tier_id">
                                <option value="">All tiers</option>
                                @foreach($tiers as $tier)
                                    <option value="{{ $tier->id }}" @selected((string) request('tier_id') === (string) $tier->id)>{{ $tier->name }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="ga-field">
                            <span>Brand</span>
                            <select name="brand">
                                <option value="">All brands</option>
                                @foreach($brands as $brand)
                                    <option value="{{ $brand }}" @selected(request('brand') === $brand)>{{ $brand }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="ga-field">
                            <span>Price</span>
                            <select name="price">
                                <option value="">Any price</option>
                                @foreach($priceRangeLabels as $value => $label)
                                    <option value="{{ $value }}" @selected(request('price') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="ga-field">
                            <span>Rating</span>
                            <select name="min_rating">
                                <option value="">Any rating</option>
                                @foreach($ratingOptions as $value => $label)
                                    <option value="{{ $value }}" @selected((string) request('min_rating') === (string) $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="ga-field">
                            <span>Sort</span>
                            <select name="sort">
                                @foreach($sortOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(request('sort', 'newest') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="ga-check">
                            <input type="checkbox" name="has_deal" value="1" @checked(request('has_deal'))>
                            <span>Has buy link</span>
                        </label>
                    </div>

                    <div class="ga-filter__actions">
                        <button type="submit" class="hx-btn hx-btn--primary ga-apply">
                            Apply Filters
                            <span aria-hidden="true">→</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section class="ga-results" aria-labelledby="ga-results-title">
            <div class="hx-container">
                <h2 class="hx-visually-hidden" id="ga-results-title">{{ $group->name }} results</h2>

                <div class="ga-results__head">
                    <p>
                        @if($products->total() > 0)
                            Showing <strong>{{ $products->firstItem() }}</strong>–<strong>{{ $products->lastItem() }}</strong>
                            of <strong>{{ number_format($products->total()) }}</strong>
                        @else
                            No results
                        @endif
                    </p>
                    <span class="ga-results__count">
                        {{ number_format($products->total()) }} {{ \Illuminate\Support\Str::plural('result', $products->total()) }}
                    </span>
                </div>

                @if($products->count() > 0)
                    <div class="zn-product-grid">
                        @foreach($products as $product)
                            @php
                                $productType = $product->productType;
                                $productCategory = $product->productCategory;
                                $productTier = $product->productTier;
                                $typeColor = $productType?->color ?? $accent;
                                $typeName = $productType?->name ?? \App\Support\GearGroups::typeLabel($product->type);
                                $productArtGroup = \App\Support\GearGroups::artGroupForType($product->type);
                                $excerpt = $product->subtitle ?: $product->excerpt ?: $product->content;
                            @endphp

                            <article class="zn-product-card">
                                <div class="zn-product-card-image">
                                    <a href="{{ $product->url() }}" class="ga-card-media">
                                        @if($product->thumbnail_url)
                                            <img
                                                src="{{ $product->thumbnail_url }}"
                                                alt="{{ $product->title }}"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                        @else
                                            @include('home-sections.partials.gear-art', [
                                                'group' => $productArtGroup,
                                                'variant' => 'generic',
                                                'color' => $typeColor,
                                                'size' => 'md',
                                                'tilt' => false,
                                            ])
                                        @endif
                                    </a>

                                    @if($product->brand)
                                        <span class="zn-product-card-badge">{{ $product->brand }}</span>
                                    @endif

                                    @if($productTier)
                                        <span
                                            class="zn-product-card-tier"
                                            style="background:{{ $productTier->color }}20;color:{{ $productTier->color }}"
                                        >
                                            {{ $productTier->name }}
                                        </span>
                                    @endif

                                    <div class="zn-product-card-overlay">
                                        <a href="{{ $product->url() }}" class="zn-product-card-view">
                                            View Review
                                            <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </div>

                                <div class="zn-product-card-body">
                                    <div class="zn-product-card-cats">
                                        <span class="zn-product-card-cat" style="background:{{ $typeColor }}15;color:{{ $typeColor }}">
                                            {{ $typeName }}
                                        </span>
                                        @if($productCategory)
                                            <span
                                                class="zn-product-card-cat"
                                                style="background:{{ $productCategory->color }}15;color:{{ $productCategory->color }}"
                                            >
                                                {{ $productCategory->name }}
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="zn-product-card-title">
                                        <a href="{{ $product->url() }}">{{ $product->title }}</a>
                                    </h3>

                                    @if($product->rating)
                                        <div class="zn-product-card-rating">
                                            <span class="zn-product-card-stars" aria-hidden="true">★</span>
                                            <span class="zn-product-card-rating-val">{{ number_format((float) $product->rating, 1) }}/10</span>
                                        </div>
                                    @endif

                                    <p class="zn-product-card-excerpt">
                                        {{ \Illuminate\Support\Str::limit(strip_tags((string) $excerpt), 110) }}
                                    </p>
                                </div>

                                <div class="zn-product-card-footer">
                                    @if($product->amazon_link)
                                        <a href="{{ $product->url() }}" class="zn-product-card-read">Full Review →</a>
                                        <a
                                            href="{{ route('out.redirect', $product) }}"
                                            class="zn-product-card-buy"
                                            target="_blank"
                                            rel="nofollow sponsored noopener"
                                        >
                                            <i class="fab fa-amazon" aria-hidden="true"></i>
                                            Amazon
                                        </a>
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

                    @if($products->hasPages())
                        <div class="ga-pagination">
                            {{ $products->links('pagination::hx') }}
                        </div>
                    @endif
                @else
                    <div class="hx-empty">
                        <span class="hx-empty__icon" aria-hidden="true">✦</span>
                        <p>No {{ strtolower($group->name) }} match these filters.</p>
                        <a href="{{ request()->url() }}#hx-archive" class="hx-btn hx-btn--ghost ga-empty__action">
                            Reset filters
                        </a>
                    </div>
                @endif
            </div>
        </section>
    </div>
</x-app-layout>
