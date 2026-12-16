<x-app-layout>
    @push('styles') @vite(['resources/css/product-post.css', 'resources/css/camera-post.css']) @endpush
    @php
        $specs = $product->specs ?? [];
        $rating = (float)($product->rating ?? 0);
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->title,
            'description' => \Illuminate\Support\Str::limit(strip_tags($product->excerpt ?: $product->content), 200),
            'brand' => ['@type' => 'Brand', 'name' => $product->brand],
            'review' => $rating > 0 ? ['@type' => 'Review', 'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $rating, 'bestRating' => '5', 'worstRating' => '1'], 'author' => ['@type' => 'Organization', 'name' => 'ZeroOneBit']] : null,
            'offers' => $product->amazon_link ? ['@type' => 'Offer', 'url' => $product->amazon_link, 'availability' => 'https://schema.org/InStock'] : null,
            'image' => $product->thumbnail_url,
        ];
    @endphp
    @push('meta')
    <script type="application/ld+json">{!! json_encode(array_filter($schema), JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
    @endpush

    <article class="single-camera-article">
        {{-- Hero --}}
        <section class="camera-hero-compact">
            <div class="container-single">
                <div class="hero-grid">
                    <div class="hero-image-wrapper">
                        @if($product->thumbnail_url)
                            <img src="{{ $product->thumbnail_url }}" alt="{{ $product->title }}" class="camera-main-image">
                        @else
                            <div class="camera-main-placeholder"><i class="fas fa-camera"></i></div>
                        @endif
                    </div>
                    <div class="hero-content">
                        <div class="hero-badges">
                            @if($product->brand)<span class="brand-pill">{{ strtoupper($product->brand) }}</span>@endif
                            @if($product->badge)<span class="feature-pill">{{ strtoupper($product->badge) }}</span>@endif
                            @if($product->productType)<span class="feature-pill type-pill" style="background:{{ $product->productType->color }}15;color:{{ $product->productType->color }};border-color:{{ $product->productType->color }}22">{{ $product->productType->icon }} {{ $product->productType->name }}</span>@endif
                        </div>
                        <h1 class="camera-main-title">{{ $product->title }}</h1>
                        @if($product->subtitle)<p class="camera-tagline">{{ $product->subtitle }}</p>@endif
                        @if($rating > 0)
                        <div class="hero-rating">
                            <div class="rating-stars-inline">
                                @for($i=1;$i<=5;$i++)
                                    <span class="star {{ $i<=floor($rating)?'filled':'empty' }}">{{ $i<=floor($rating)?'★':'☆' }}</span>
                                @endfor
                            </div>
                            <span class="rating-value">{{ number_format($rating,1) }}<span class="rating-max">/5</span></span>
                            <span class="rating-label">Expert Rating</span>
                        </div>
                        @endif
                        @if(!empty($specs['price']))
                        <div class="hero-price"><span class="price-label">Starting at</span><span class="price-amount">{{ $specs['price'] }}</span></div>
                        @endif
                        <div class="hero-action-buttons">
                            @if($product->amazon_link)
                                <a href="{{ route('out.redirect', $product) }}" class="btn-action-buy" target="_blank" rel="nofollow noopener"><i class="fab fa-amazon"></i> Check Price</a>
                            @endif
                            <a href="#specifications" class="btn-action-secondary"><i class="fas fa-list"></i> View Specs</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Three Column Content --}}
        <div class="camera-main-content">
            <div class="container-single">
                <div class="content-grid">

                    {{-- Left Sidebar --}}
                    <aside class="specs-sidebar">
                        <div class="sidebar-card">
                            <h3 class="card-title"><i class="fas fa-link"></i> Related Products</h3>
                            @if($related->count() > 0)
                                <ul class="related-cameras-list">
                                    @foreach($related->take(5) as $r)
                                    <li><a href="{{ $r->url() }}" class="related-camera-link">
                                        <div class="related-camera-thumb">
                                            @if($r->thumbnail_url)<img src="{{ $r->thumbnail_url }}" alt="{{ $r->title }}" loading="lazy">
                                            @else<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,0.1);font-size:1.2rem">📷</div>@endif
                                        </div>
                                        <div class="related-camera-info">
                                            @if($r->brand)<span class="related-brand">{{ $r->brand }}</span>@endif
                                            <span class="related-camera-title">{{ $r->title }}</span>
                                            @if($p=data_get($r->specs,'price'))<span class="related-price">{{ $p }}</span>@endif
                                        </div>
                                    </a></li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="no-related">No related products.</p>
                            @endif
                            <a href="{{ route('cameras.index') }}" class="view-all-link">View All →</a>
                        </div>

                        @if($product->amazon_link)
                        <div class="sidebar-card purchase-card">
                            <h3 class="card-title"><i class="fab fa-amazon"></i> Best Deal</h3>
                            <div class="purchase-content">
                                <i class="fas fa-shopping-cart"></i>
                                <h4>Ready to Buy?</h4>
                                <p>Get the best deal on Amazon</p>
                                <a href="{{ route('out.redirect', $product) }}" target="_blank" rel="nofollow noopener" class="buy-now-btn"><i class="fab fa-amazon"></i> Shop Now</a>
                            </div>
                        </div>
                        @endif
                    </aside>

                    {{-- Main Content --}}
                    <main class="content-main" id="specifications">
                        {{-- Interactive AI Review Deck --}}
                        @include('products.partials.ai-command-deck')

                        @if($product->content)
                            <link rel="stylesheet" href="{{ asset('css/post-content.css') }}">
                            <div class="zn-full-review__head">
                                <span class="zn-full-review__kicker">📖 Full Review</span>
                                <h2 class="zn-full-review__title">In-Depth Analysis</h2>
                            </div>
                            <div class="post-content-wrap is-collapsed">
                                <div class="post-content">
                                    {!! \App\Support\ArticleBody::forDisplay($product->content) !!}
                                </div>
                                <button class="read-more-btn" onclick="var w=this.parentElement;w.classList.toggle('is-collapsed');this.textContent=w.classList.contains('is-collapsed')?'Read More ↓':'Show Less ↑'">Read More ↓</button>
                            </div>
                            <script>
                            (function(){
                                var w=document.querySelector('.post-content-wrap');
                                if(!w)return;
                                var c=w.querySelector('.post-content');
                                if(c&&c.scrollHeight>700)w.classList.add('has-overflow');
                            })();
                            // Pros & Cons layout
                            (function(){
                                var pc = document.querySelector('.post-content');
                                if(!pc) return;
                                var all = pc.querySelectorAll('li');
                                var pros = [], cons = [];
                                all.forEach(function(li){
                                    var t = li.textContent || '';
                                    if(t.indexOf('✅')!==-1 || t.indexOf('✔')!==-1 || t.indexOf('✅')!==-1 || t.indexOf('✔')!==-1) pros.push(li);
                                    else if(t.indexOf('❌')!==-1 || t.indexOf('✖')!==-1 || t.indexOf('❌')!==-1 || t.indexOf('✖')!==-1) cons.push(li);
                                });
                                if(!pros.length || !cons.length) return;
                                pros.forEach(function(li){ li.style.display='none'; });
                                cons.forEach(function(li){ li.style.display='none'; });
                                var wrap = document.createElement('div');
                                wrap.className = 'pros-cons-wrap';
                                var pc2 = document.createElement('div'); pc2.className = 'pros-col';
                                pc2.innerHTML = '<div class="pros-col-title">Pros</div>';
                                pros.forEach(function(li){
                                    var d = document.createElement('div'); d.className = 'pros-cons-item';
                                    d.textContent = li.textContent.replace(/^[-–—•\s]*[✅✔]\s*(Pro:?\s*)?/i,'').trim();
                                    pc2.appendChild(d);
                                });
                                var cc = document.createElement('div'); cc.className = 'cons-col';
                                cc.innerHTML = '<div class="cons-col-title">Cons</div>';
                                cons.forEach(function(li){
                                    var d = document.createElement('div'); d.className = 'pros-cons-item';
                                    d.textContent = li.textContent.replace(/^[-–—•\s]*[❌✖]\s*(Con:?\s*)?/i,'').trim();
                                    cc.appendChild(d);
                                });
                                wrap.appendChild(pc2); wrap.appendChild(cc);
                                var anchor = pros[0] || cons[0];
                                anchor.parentNode.insertBefore(wrap, anchor);
                            })();
                            </script>
                        @else
                            <p style="color:rgba(255,255,255,0.4);padding:2rem 0">No content available yet.</p>
                        @endif

                        @if($product->amazon_link)
                        <div class="cta-section content-section">
                            <div class="cta-box">
                                <div class="cta-text">
                                    <h3><i class="fab fa-amazon" style="color:#ff9900;margin-right:8px"></i>Ready to Buy?</h3>
                                    <p>Check current price and availability on Amazon</p>
                                </div>
                                <a href="{{ route('out.redirect', $product) }}" target="_blank" rel="nofollow noopener" class="cta-btn"><i class="fab fa-amazon"></i> View on Amazon</a>
                            </div>
                        </div>
                        @endif

                        {{-- Prev/Next --}}
                        <nav class="zn-post-nav">
                            @if($prevRecord)
                                <a href="{{ $prevRecord->url() }}" class="zn-post-nav-card zn-post-nav-card--prev">
                                    <span class="zn-post-nav-arrow">←</span>
                                    <div><span class="zn-post-nav-label">Previous</span><span class="zn-post-nav-title">{{ $prevRecord->title }}</span></div>
                                </a>
                            @else<span></span>@endif
                            @if($nextRecord)
                                <a href="{{ $nextRecord->url() }}" class="zn-post-nav-card zn-post-nav-card--next">
                                    <span class="zn-post-nav-arrow">→</span>
                                    <div><span class="zn-post-nav-label">Next</span><span class="zn-post-nav-title">{{ $nextRecord->title }}</span></div>
                                </a>
                            @endif
                        </nav>
                    </main>

                    {{-- Right Sidebar --}}
                    <aside class="related-types-sidebar">
                        @if($otherTypes->count() > 0)
                        <div class="sidebar-card">
                            <h3 class="card-title"><i class="fas fa-cubes"></i> Other Types</h3>
                            <ul class="related-cameras-list">
                                @foreach($otherTypes as $typeId => $group)
                                    @php $item = $group->first(); @endphp
                                    <li><a href="{{ $item->url() }}" class="related-camera-link">
                                        <div class="related-camera-thumb">
                                            @if($item->thumbnail_url)<img src="{{ $item->thumbnail_url }}" alt="{{ $item->title }}" loading="lazy">
                                            @else<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,0.1)">📷</div>@endif
                                        </div>
                                        <div class="related-camera-info">
                                            @if($item->productType)<span class="related-brand">{{ $item->productType->name }}</span>@endif
                                            <span class="related-camera-title">{{ $item->title }}</span>
                                        </div>
                                    </a></li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        @if($product->productCategory || $product->productType || $product->productTier)
                        <div class="sidebar-card">
                            <h3 class="card-title"><i class="fas fa-tags"></i> Categories</h3>
                            <div class="tag-items">
                                @if($product->productCategory)<a href="{{ route('cameras.index') }}?category_id={{ $product->productCategory->id }}" class="tag-item" style="background:{{ $product->productCategory->color }}15;color:{{ $product->productCategory->color }};border:1px solid {{ $product->productCategory->color }}22">{{ $product->productCategory->name }}</a>@endif
                                @if($product->productType)<a href="{{ route('cameras.index') }}?type_id={{ $product->productType->id }}" class="tag-item" style="background:{{ $product->productType->color }}15;color:{{ $product->productType->color }};border:1px solid {{ $product->productType->color }}22">{{ $product->productType->name }}</a>@endif
                                @if($product->productTier)<a href="{{ route('cameras.index') }}?tier_id={{ $product->productTier->id }}" class="tag-item" style="background:{{ $product->productTier->color }}15;color:{{ $product->productTier->color }};border:1px solid {{ $product->productTier->color }}22">{{ $product->productTier->name }}</a>@endif
                            </div>
                        </div>
                        @endif
                    </aside>
                </div>
            </div>
        </div>

        {{-- Similar Products --}}
        @if($similar->count() > 0)
        <section class="similar-cameras-section">
            <div class="container-single">
                <div class="similar-header">
                    <h2 class="similar-title">You May Also Like</h2>
                    <p class="similar-subtitle">Discover more cameras in this category</p>
                </div>
                <div class="similar-cameras-grid">
                    @foreach($similar as $s)
                    <article class="similar-camera-card">
                        <a href="{{ $s->url() }}" class="similar-card-link">
                            <div class="similar-card-image" style="background-image:url({{ $s->thumbnail_url }})">
                                @if($s->brand)<span class="similar-brand-badge">{{ $s->brand }}</span>@endif
                            </div>
                            <div class="similar-card-content">
                                <h3 class="similar-card-title">{{ $s->title }}</h3>
                                @if($s->rating)
                                <div class="similar-rating">
                                    <span class="stars-inline">@for($i=1;$i<=5;$i++)<span class="star">{{ $i<=floor($s->rating)?'★':'☆' }}</span>@endfor</span>
                                    <span class="rating-text">{{ number_format((float)$s->rating,1) }}</span>
                                </div>
                                @endif
                                @if($p=data_get($s->specs,'price'))<div class="similar-price">{{ $p }}</div>@endif
                                <span class="similar-view-btn">View Details →</span>
                            </div>
                        </a>
                    </article>
                    @endforeach
                </div>
            </div>
        </section>
        @endif
    </article>

</x-app-layout>
