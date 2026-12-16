<div class="sr-page">
    @php
        $typeLabels = [
            '' => 'All gear',
            'camera' => 'Cameras',
            'lens' => 'Lenses',
            'accessory' => 'Accessories',
        ];

        $groupLabel = $groupId ? $groups->firstWhere('id', $groupId)?->name : null;
        $typeLabel = $typeId ? $types->firstWhere('id', $typeId)?->name : null;
        $categoryLabel = $categoryId ? $categories->firstWhere('id', $categoryId)?->name : null;
        $tierLabel = $tierId ? $tiers->firstWhere('id', $tierId)?->name : null;
        $priceLabel = $priceRange ? ($priceRangeLabels[$priceRange] ?? null) : null;
        $ratingLabel = $minRating !== '' && $minRating !== null ? ($ratingOptions[$minRating] ?? null) : null;
        $hasActiveFilters = $hasActiveFilter ?? false;
    @endphp

    <section class="sr-hero">
        <div class="sr-aurora" aria-hidden="true">
            <span class="sr-aurora__orb sr-aurora__orb--green"></span>
            <span class="sr-aurora__orb sr-aurora__orb--cyan"></span>
            <span class="sr-aurora__orb sr-aurora__orb--gold"></span>
        </div>

        <div class="sr-container sr-hero__inner">
            <nav class="sr-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <span aria-current="page">Search</span>
            </nav>

            <p class="sr-kicker"><span class="sr-kicker__dot" aria-hidden="true"></span> Search the archive</p>
            <h1 class="sr-title">Find your <span>next gear</span></h1>
            <p class="sr-subtitle">Search reviews, compare specifications, and narrow the archive by gear type, brand, price, and rating.</p>

            <div class="sr-search" role="search">
                <i class="fa-solid fa-magnifying-glass sr-search__icon" aria-hidden="true"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="query"
                    placeholder="Search cameras, lenses, brands..."
                    aria-label="Search cameras, lenses, and accessories"
                    autocomplete="off"
                >
                @if($query)
                    <button type="button" class="sr-search__clear" wire:click="$set('query', '')" aria-label="Clear search">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                @endif
                <span class="sr-search__loading" wire:loading.class="is-visible" wire:target="query" aria-hidden="true">
                    <span class="sr-spinner"></span>
                </span>
            </div>

            <div class="sr-hero__meta">
                <span class="sr-hero__stat" aria-live="polite">
                    <strong>{{ number_format($products->total()) }}</strong> {{ $products->total() === 1 ? 'result' : 'results' }}
                </span>
                @if($query)
                    <span class="sr-hero__stat sr-hero__stat--query">for “{{ $query }}”</span>
                @endif
            </div>
        </div>
    </section>

    <section class="sr-body">
        <div class="sr-container">
            <section class="sr-filter-panel" aria-labelledby="sr-filter-title">
                <div class="sr-filter-head">
                    <div>
                        <p class="sr-eyebrow">Refine</p>
                        <h2 id="sr-filter-title">Filters</h2>
                    </div>
                    <div class="sr-filter-head__actions">
                        <span class="sr-result-count" aria-live="polite">{{ number_format($products->total()) }} results</span>
                        @if($hasActiveFilters)
                            <button type="button" wire:click="clearAll" class="sr-clear">Clear all</button>
                        @endif
                    </div>
                </div>

                @if($hasActiveFilters)
                    <div class="sr-active-filters" aria-label="Active filters">
                        @if($query)
                            <button type="button" wire:click="$set('query', '')" class="sr-chip">“{{ $query }}” <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        @endif
                        @if($productType)
                            <button type="button" wire:click="$set('productType', '')" class="sr-chip">{{ $typeLabels[$productType] ?? $productType }} <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        @endif
                        @if($groupLabel)
                            <button type="button" wire:click="clearGroupFilter" class="sr-chip">{{ $groupLabel }} <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        @endif
                        @if($typeLabel)
                            <button type="button" wire:click="clearTypeFilter" class="sr-chip">{{ $typeLabel }} <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        @endif
                        @if($categoryLabel)
                            <button type="button" wire:click="clearCategoryFilter" class="sr-chip">{{ $categoryLabel }} <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        @endif
                        @if($tierLabel)
                            <button type="button" wire:click="clearTierFilter" class="sr-chip">{{ $tierLabel }} <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        @endif
                        @if($brand)
                            <button type="button" wire:click="$set('brand', '')" class="sr-chip">{{ $brand }} <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        @endif
                        @if($priceLabel)
                            <button type="button" wire:click="$set('priceRange', '')" class="sr-chip">{{ $priceLabel }} <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        @endif
                        @if($ratingLabel)
                            <button type="button" wire:click="$set('minRating', '')" class="sr-chip">{{ $ratingLabel }} <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        @endif
                        @if($hasDeal)
                            <button type="button" wire:click="$set('hasDeal', false)" class="sr-chip">Has buy link <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        @endif
                    </div>
                @endif

                <div class="sr-filter-grid">
                    <label class="sr-field">
                        <span class="sr-field__label">Product</span>
                        <select wire:model.live="productType" class="sr-select">
                            <option value="">All gear</option>
                            <option value="camera">Cameras</option>
                            <option value="lens">Lenses</option>
                            <option value="accessory">Accessories</option>
                        </select>
                    </label>

                    <label class="sr-field">
                        <span class="sr-field__label">Gear group</span>
                        <select wire:model.live="groupId" class="sr-select">
                            <option value="">All groups</option>
                            @foreach($groups as $g)
                                <option value="{{ $g->id }}">{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </label>

                    @if($types->count() > 0)
                        <label class="sr-field">
                            <span class="sr-field__label">Type</span>
                            <select wire:model.live="typeId" class="sr-select">
                                <option value="">All types</option>
                                @foreach($types as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif

                    @if($categories->count() > 0)
                        <label class="sr-field">
                            <span class="sr-field__label">Category</span>
                            <select wire:model.live="categoryId" class="sr-select">
                                <option value="">All categories</option>
                                @foreach($categories as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif

                    @if($tiers->count() > 0)
                        <label class="sr-field">
                            <span class="sr-field__label">Tier</span>
                            <select wire:model.live="tierId" class="sr-select">
                                <option value="">All tiers</option>
                                @foreach($tiers as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif

                    <label class="sr-field">
                        <span class="sr-field__label">Brand</span>
                        <select wire:model.live="brand" class="sr-select">
                            <option value="">All brands</option>
                            @foreach($brands as $b)
                                <option value="{{ $b }}">{{ $b }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="sr-field">
                        <span class="sr-field__label">Price</span>
                        <select wire:model.live="priceRange" class="sr-select">
                            <option value="">Any price</option>
                            @foreach($priceRangeLabels as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="sr-field">
                        <span class="sr-field__label">Rating</span>
                        <select wire:model.live="minRating" class="sr-select">
                            <option value="">Any rating</option>
                            @foreach($ratingOptions as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="sr-check">
                        <input type="checkbox" wire:model.live="hasDeal">
                        <span class="sr-check__box"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                        <span class="sr-check__copy">
                            <strong>Has buy link</strong>
                            <small>Only show products with a purchase link</small>
                        </span>
                    </label>
                </div>
            </section>

            <div class="sr-results-head">
                <div>
                    <p class="sr-eyebrow">Results</p>
                    <h2>
                        @if($query)
                            Results for “{{ $query }}”
                        @else
                            All gear
                        @endif
                    </h2>
                </div>
                <div class="sr-results-controls">
                    <label class="sr-inline-control">
                        <span>Sort</span>
                        <select wire:model.live="sort" class="sr-select sr-select--small">
                            @foreach($sortOptions as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sr-inline-control">
                        <span>Show</span>
                        <select wire:model.live="perPage" class="sr-select sr-select--small">
                            <option value="12">12</option>
                            <option value="24">24</option>
                            <option value="48">48</option>
                        </select>
                    </label>
                </div>
            </div>

            @if($products->count() > 0)
                <div class="sr-grid" wire:loading.class="is-loading">
                    @foreach($products as $product)
                        @php
                            $fallbackIcon = match ($product->type) {
                                'camera' => 'fa-camera',
                                'lens' => 'fa-camera-retro',
                                'accessory' => 'fa-box-open',
                                default => 'fa-layer-group',
                            };
                            $typeLabel = $typeLabels[$product->type] ?? \Illuminate\Support\Str::headline($product->type);
                            $artColor = $product->productType?->color
                                ?? $product->productCategory?->color
                                ?? $product->productTier?->color
                                ?? match ($product->type) {
                                    'camera' => '#00ff9d',
                                    'lens' => '#22d3ee',
                                    'accessory' => '#facc15',
                                    default => '#a78bfa',
                                };
                        @endphp
                        <article class="sr-card" wire:key="sr-product-{{ $product->id }}">
                            <div class="sr-card__media" style="--sr-art: {{ $artColor }}">
                                <div class="sr-card__fallback" aria-hidden="true">
                                    <i class="fa-solid {{ $fallbackIcon }}"></i>
                                </div>
                                @if($product->thumbnail_url)
                                    <img
                                        src="{{ $product->thumbnail_url }}"
                                        alt="{{ $product->title }}"
                                        loading="lazy"
                                        onerror="this.remove()"
                                    >
                                @endif
                                <span class="sr-card__type">{{ $typeLabel }}</span>
                            </div>

                            <div class="sr-card__body">
                                <div class="sr-card__kicker">
                                    @if($product->brand)
                                        <span class="sr-card__brand">{{ $product->brand }}</span>
                                    @endif
                                    @if($product->productTier)
                                        <span class="sr-card__tier">{{ $product->productTier->name }}</span>
                                    @endif
                                </div>

                                <h3 class="sr-card__title">
                                    <a href="{{ $product->url() }}" title="{{ $product->title }}">{{ $product->title }}</a>
                                </h3>

                                <p class="sr-card__excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($product->excerpt ?: $product->content), 110) }}</p>

                                <div class="sr-card__meta">
                                    @if($product->rating)
                                        <span class="sr-rating"><i class="fa-solid fa-star" aria-hidden="true"></i> {{ number_format((float) $product->rating, 1) }}</span>
                                    @endif
                                    @if($product->productCategory)
                                        <span class="sr-card__category">{{ $product->productCategory->name }}</span>
                                    @endif
                                </div>

                                <div class="sr-card__actions">
                                    <a href="{{ $product->url() }}" class="sr-card__read">Read review <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                                    @if($product->amazon_link)
                                        <a href="{{ route('out.redirect', $product) }}" target="_blank" rel="nofollow sponsored noopener" class="sr-card__buy">Check price</a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if($products->hasPages())
                    <div class="sr-pagination">
                        {{ $products->links('vendor.pagination.hx') }}
                    </div>
                @endif
            @else
                <div class="sr-empty">
                    <span class="sr-empty__icon"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                    <h2>No matches found</h2>
                    <p>Try a different search or loosen one of the filters.</p>
                    @if($hasActiveFilters)
                        <button type="button" wire:click="clearAll" class="sr-btn sr-btn--primary">Clear filters</button>
                    @endif
                </div>
            @endif
        </div>
    </section>
</div>
