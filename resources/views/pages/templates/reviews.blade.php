<x-app-layout>
    <link rel="stylesheet" href="{{ asset('css/page-reviews.css') }}">

    <div class="reviews-page">

        {{-- HERO --}}
        <section class="reviews-hero">
            <div class="hero-orbs" aria-hidden="true">
                <div class="hero-orb hero-orb--purple"></div>
                <div class="hero-orb hero-orb--blue"></div>
                <div class="hero-orb hero-orb--gold"></div>
            </div>
            <div class="hero-grid-pattern" aria-hidden="true"></div>
            <div class="container">
                <div class="hero-content">
                    <span class="hero-eyebrow">
                        <svg class="eyebrow-icon" viewBox="0 0 24 24" fill="currentColor" style="width:14px;height:14px;color:#fbbf24"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                        Expert Insights
                    </span>
                    <h1 class="hero-title">
                        Professional <span class="hero-title-gradient">Equipment</span> Reviews
                    </h1>
                    <p class="hero-subtitle">
                        In-depth analysis of cameras, lenses, and accessories from industry experts
                    </p>
                    <div class="hero-actions-row">
                        <a href="#reviews-section" class="btn-hero-primary">
                            Explore Reviews
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:18px;height:18px"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                    <div class="hero-stats-row">
                        <div class="hero-stat">
                            <strong class="hero-stat-num">{{ number_format($totalCount) }}+</strong>
                            <span class="hero-stat-label">Reviews</span>
                        </div>
                        <div class="hero-stat-divider"></div>
                        <div class="hero-stat">
                            <strong class="hero-stat-num">3</strong>
                            <span class="hero-stat-label">Categories</span>
                        </div>
                        <div class="hero-stat-divider"></div>
                        <div class="hero-stat">
                            <strong class="hero-stat-num">Expert</strong>
                            <span class="hero-stat-label">Analysis</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- FILTER BAR --}}
        <section class="reviews-filters-section">
            <div class="container">
                <div style="display:flex;align-items:center;flex-wrap:wrap;gap:10px">
                    <span class="filter-title">Category:</span>
                    <div class="filter-tabs">
                        <a href="?type=all#reviews-section" class="filter-tab {{ $type==='all'?'active':'' }}" data-filter="all">All Products</a>
                        <a href="?type=camera#reviews-section" class="filter-tab {{ $type==='camera'?'active':'' }}" data-filter="camera">Cameras</a>
                        <a href="?type=lens#reviews-section" class="filter-tab {{ $type==='lens'?'active':'' }}" data-filter="lens">Lenses</a>
                        <a href="?type=accessories#reviews-section" class="filter-tab {{ $type==='accessories'?'active':'' }}" data-filter="accessories">Accessories</a>
                    </div>
                </div>
            </div>
        </section>

        {{-- MAIN: Grid + Sidebar --}}
        <section class="reviews-main-section" id="reviews-section">
            <div class="container-wide">
                <div class="reviews-layout">

                    {{-- Reviews Grid --}}
                    <div class="reviews-content-area">
                        <div class="section-heading">
                            <div>
                                <h2 class="section-title">Latest Reviews</h2>
                                <p class="section-sub">Updated regularly with expert analysis</p>
                            </div>
                            <div class="reviews-count-badge">
                                <span class="count-num">{{ number_format($products->total()) }}</span>
                                <span class="count-label">Reviews</span>
                            </div>
                        </div>

                        @if($products->count() > 0)
                            <div class="reviews-grid">
                                @foreach($products as $product)
                                    <article class="rv-card rv-card--{{ $product->type }}">
                                        <div class="rv-card-image">
                                            @if($product->thumbnail_url)
                                                <img src="{{ $product->thumbnail_url }}" alt="{{ $product->title }}" loading="lazy" onerror="this.parentElement.innerHTML='<div class=\'rv-card-image-fallback\'><svg viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'currentColor\' stroke-width=\'1.5\'><rect x=\'3\' y=\'3\' width=\'18\' height=\'18\' rx=\'2\'/><circle cx=\'8.5\' cy=\'8.5\' r=\'1.5\'/><path d=\'M21 15l-5-5L5 21\'/></svg></div>'">
                                            @else
                                                <div class="rv-card-image-fallback">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
                                                </div>
                                            @endif
                                            <span class="rv-type-badge rv-type-badge--{{ $product->type }}">{{ ucfirst($product->type) }}</span>
                                            @if($product->rating)
                                                <div class="rv-score rv-score--{{ $product->type }}">{{ number_format((float)$product->rating, 1) }}</div>
                                            @endif
                                        </div>
                                        <div class="rv-card-body">
                                            @if($product->rating)
                                                <div class="rv-stars">
                                                    @for($i=1;$i<=5;$i++)
                                                        <svg class="rv-star {{ $i<=floor($product->rating)?'rv-star--filled':'rv-star--empty' }}" viewBox="0 0 24 24" fill="currentColor"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                                                    @endfor
                                                    <span class="rv-score-label">{{ number_format((float)$product->rating, 1) }}/5</span>
                                                </div>
                                            @endif
                                            <h3 class="rv-card-title"><a href="{{ $product->url() }}">{{ $product->title }}</a></h3>
                                            <p class="rv-card-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($product->excerpt ?: $product->content), 120) }}</p>
                                            <div class="rv-card-footer">
                                                <span class="rv-card-date">{{ $product->created_at?->diffForHumans() ?? '' }}</span>
                                                <a href="{{ $product->url() }}" class="rv-read-btn rv-read-btn--{{ $product->type }}">Read Review</a>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>

                            @if($products->hasPages())
                                <div class="reviews-load-more-wrap">
                                    {{ $products->links() }}
                                </div>
                            @endif
                        @else
                            <div class="reviews-empty-state">
                                <h3>No reviews found</h3>
                                <p>Try a different category filter.</p>
                            </div>
                        @endif
                    </div>

                    {{-- Sidebar --}}
                    <aside class="reviews-sidebar">
                        <div class="sidebar-widget featured-stats">
                            <h3 class="widget-title">
                                <span class="widget-title-icon widget-title-icon--purple">
                                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>
                                </span>
                                Review Stats
                            </h3>
                            <div class="stats-grid">
                                <div class="stat-card"><span class="stat-number">{{ number_format($totalCount) }}</span><span class="stat-label">Total</span></div>
                                <div class="stat-card"><span class="stat-number">{{ number_format($cameraCount) }}</span><span class="stat-label">Cameras</span></div>
                                <div class="stat-card"><span class="stat-number">{{ number_format($lensCount) }}</span><span class="stat-label">Lenses</span></div>
                                <div class="stat-card"><span class="stat-number">{{ number_format($accessoryCount) }}</span><span class="stat-label">Accessories</span></div>
                            </div>
                        </div>

                        @if($editorPick)
                            <div class="sidebar-widget featured-review">
                                <h3 class="widget-title">
                                    <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18" style="color:#fbbf24"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                                    Editor's Pick
                                </h3>
                                <div class="featured-card">
                                    @if($editorPick->thumbnail_url)
                                        <img src="{{ $editorPick->thumbnail_url }}" alt="{{ $editorPick->title }}" loading="lazy">
                                    @endif
                                    <div class="featured-card-info">
                                        <h4>{{ $editorPick->title }}</h4>
                                        <p>{{ \Illuminate\Support\Str::limit(strip_tags($editorPick->excerpt ?: ''), 80) }}</p>
                                        <a href="{{ $editorPick->url() }}" class="rv-read-btn rv-read-btn--{{ $editorPick->type }}" style="display:inline-flex">Read Review</a>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </aside>
                </div>
            </div>
        </section>

        {{-- CTA --}}
        <section class="reviews-cta-section">
            <div class="cta-bg-accents">
                <div class="cta-orb cta-orb--purple"></div>
                <div class="cta-orb cta-orb--gold"></div>
            </div>
            <div class="container">
                <div class="cta-content">
                    <span class="cta-eyebrow">Make the Right Choice</span>
                    <h2>Need Help Choosing the Right Equipment?</h2>
                    <p>Browse our comprehensive buying guides and comparison tools to find the perfect setup.</p>
                    <div class="cta-buttons">
                        <a href="{{ url('/blog') }}" class="btn-cta-primary">View Buying Guide</a>
                        <a href="{{ url('/cameras') }}" class="btn-cta-outline">Compare Products</a>
                    </div>
                </div>
            </div>
        </section>

    </div>
</x-app-layout>
