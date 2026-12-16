<div class="search-modal" @click.outside="$wire.clear()">
    <div class="search-modal-header">
        <div class="search-input-wrapper">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
            </svg>
            <input
                type="text"
                x-ref="searchInput"
                class="search-modal-input"
                placeholder="Search cameras, lenses, brands..."
                wire:model.live.debounce.200ms="query"
            >
        </div>
        <button class="search-modal-close" wire:click="clear" aria-label="Close search">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>

    <div class="search-modal-body">
        @if(strlen(trim($query)) < 2)
            <p class="search-modal-hint">Type to search products...</p>
        @elseif($hasResults)
            <p class="search-results-summary">{{ $totalCount }} result{{ $totalCount !== 1 ? 's' : '' }} for <strong>"{{ $query }}"</strong></p>
            <div class="camera-archive-grid search-results-grid">
                @foreach($products as $product)
                    <article class="camera-archive-card">
                        <div class="card-image">
                            @if($product->thumbnail_url)
                                <a href="{{ $product->url() }}">
                                    <img src="{{ $product->thumbnail_url }}" alt="{{ $product->title }}" class="card-thumbnail" loading="lazy" onerror="this.parentElement.innerHTML='<div class=\'card-placeholder\'><i class=\'fas fa-camera\'></i></div>'">
                                </a>
                            @else
                                <a href="{{ $product->url() }}">
                                    <div class="card-placeholder"><i class="fas fa-camera"></i></div>
                                </a>
                            @endif
                            @if($product->brand)
                                <span class="card-brand-badge">{{ $product->brand }}</span>
                            @endif
                            <div class="card-overlay">
                                <a href="{{ $product->url() }}" class="card-view-btn">
                                    View Review <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                        <div class="card-content">
                            @if($product->productCategory || $product->productType)
                                <div class="card-categories">
                                    @if($product->productCategory)
                                        <span class="card-category-badge">{{ $product->productCategory->icon }} {{ $product->productCategory->name }}</span>
                                    @endif
                                    @if($product->productType)
                                        <span class="card-category-badge">{{ $product->productType->icon }} {{ $product->productType->name }}</span>
                                    @endif
                                </div>
                            @endif
                            <h2 class="card-title">
                                <a href="{{ $product->url() }}">{{ $product->title }}</a>
                            </h2>
                            @if($product->rating)
                                <div class="card-rating">
                                    <div class="rating-stars">
                                        @for($i = 1; $i <= 5; $i++)
                                            <span class="star {{ $i <= floor($product->rating) ? 'filled' : 'empty' }}">{{ $i <= floor($product->rating) ? '★' : '☆' }}</span>
                                        @endfor
                                    </div>
                                    <span class="rating-value">{{ number_format((float)$product->rating, 1) }}/5</span>
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            @if($totalCount > 9)
                <a href="{{ route('search') }}?q={{ urlencode($query) }}" class="search-view-all">View all {{ $totalCount }} results →</a>
            @endif
        @else
            <div class="search-empty">
                <span class="search-empty-icon">🔍</span>
                <p>No products found for <strong>"{{ $query }}"</strong></p>
            </div>
        @endif
    </div>
</div>
