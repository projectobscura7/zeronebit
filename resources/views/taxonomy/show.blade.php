<x-app-layout>
    <link rel="stylesheet" href="{{ asset('css/search-results.css') }}">

    {{-- Hero --}}
    <section style="background:linear-gradient(135deg,#0a1929,#1a2332,#0f3443);padding:140px 20px 60px;text-align:center;position:relative">
        <div style="max-width:900px;margin:0 auto;position:relative;z-index:1">
            <div style="display:inline-block;font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:rgba(0,255,157,0.55);margin-bottom:0.5rem">
                {{ $entity->group?->name ?? '' }} · {{ ucfirst($entityType) }}
            </div>
            <h1 style="font-size:2.8rem;font-weight:900;color:#fff;margin-bottom:1rem">
                {{ $entity->seo_title ?: ($entity->h1_heading ?? $entity->name) }}
            </h1>
            @if($entity->meta_description || $entity->hero_subtitle)
                <p style="font-size:1.2rem;color:rgba(255,255,255,0.7);max-width:650px;margin:0 auto;line-height:1.6">
                    {{ $entity->meta_description ?: $entity->hero_subtitle ?? '' }}
                </p>
            @endif
            <p style="margin-top:1rem;font-size:0.9rem;color:rgba(255,255,255,0.4)">
                {{ $products->total() }} product{{ $products->total() !== 1 ? 's' : '' }}
            </p>
        </div>
    </section>

    <section style="padding:40px 20px 80px;background:#0d1117;min-height:50vh">
        <div style="max-width:1400px;margin:0 auto">

            {{-- AI Content Block --}}
            @if($entity->content)
                <div style="max-width:900px;margin:0 auto 3rem;padding:2.5rem;background:rgba(255,255,255,0.015);border:1px solid rgba(255,255,255,0.06);border-radius:18px">
                    <div class="cg-preview-box">
                        {!! \Illuminate\Support\Str::markdown($entity->content) !!}
                    </div>
                </div>
            @endif

            {{-- Filter Bar --}}
            <div class="filter-sort-section" style="margin-bottom:2rem">
                <form method="get">
                    <div class="filter-group">
                        <label class="filter-label">Search</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search products..." class="filter-select" style="min-width:200px">
                        <label class="filter-label">Brand</label>
                        <select name="brand" class="filter-select">
                            <option value="">All Brands</option>
                            @foreach($brands as $b)
                                <option value="{{ $b }}" {{ request('brand')==$b?'selected':'' }}>{{ $b }}</option>
                            @endforeach
                        </select>
                        <label class="filter-label">Rating</label>
                        <select name="min_rating" class="filter-select">
                            <option value="">Any Rating</option>
                            @foreach($ratingOptions as $val => $label)
                                <option value="{{ $val }}" {{ request('min_rating')==$val?'selected':'' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <label class="filter-label">Sort</label>
                        <select name="sort" class="filter-select">
                            @foreach($sortOptions as $val => $label)
                                <option value="{{ $val }}" {{ request('sort','newest')==$val?'selected':'' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-primary" style="white-space:nowrap">Apply</button>
                    </div>
                </form>
            </div>

            {{-- Product Grid --}}
            @if($products->count() > 0)
                <div class="cameras-grid">
                    @foreach($products as $product)
                        <article class="camera-product-card">
                            <div class="camera-image-container">
                                @if($product->thumbnail_url)
                                    <img src="{{ $product->thumbnail_url }}" alt="{{ $product->title }}" loading="lazy" onerror="this.style.display='none'">
                                @else
                                    <div style="display:flex;align-items:center;justify-content:center;height:100%;color:rgba(255,255,255,0.1);font-size:2rem">No Image</div>
                                @endif
                                @if($product->rating)
                                    <div class="rating-badge">
                                        <span style="color:#ffc832">★</span> {{ number_format((float)$product->rating,1) }}
                                    </div>
                                @endif
                            </div>
                            <div class="camera-info">
                                @if($product->brand)
                                    <div class="camera-brand">{{ $product->brand }}</div>
                                @endif
                                <h3 class="camera-title"><a href="{{ $product->url() }}">{{ $product->title }}</a></h3>
                                <p class="camera-description">
                                    {{ \Illuminate\Support\Str::limit(strip_tags($product->excerpt ?: $product->content), 120) }}
                                </p>
                                <div class="camera-actions">
                                    <a href="{{ $product->url() }}" class="btn-primary">View Details</a>
                                    @if($product->amazon_link)
                                        <a href="{{ route('out.redirect', $product) }}" class="btn-secondary" target="_blank" rel="nofollow">Check Price</a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="pagination-container">{{ $products->links() }}</div>
            @else
                <div style="text-align:center;padding:3rem 1rem;color:rgba(255,255,255,0.3)">
                    <p style="font-size:1.2rem">No products found</p>
                </div>
            @endif
        </div>
    </section>
</x-app-layout>
