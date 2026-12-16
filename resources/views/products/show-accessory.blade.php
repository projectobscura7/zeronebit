<x-app-layout>
    @push('styles') @vite('resources/css/accessories-post.css') @endpush
    @php $specs = $product->specs ?? []; $rating = (float)($product->rating ?? 0); @endphp

    <article class="single-accessories-article">
        {{-- Hero --}}
        <section class="accessory-hero-compact">
            <div class="acc-container">
                <div class="acc-hero-grid">
                    <div class="acc-image-wrapper">
                        @if($product->thumbnail_url)
                            <img src="{{ $product->thumbnail_url }}" alt="{{ $product->title }}" class="acc-main-image">
                        @else
                            <div class="acc-image-placeholder"><i class="fas fa-box-open"></i></div>
                        @endif
                    </div>
                    <div class="acc-hero-content">
                        <div class="acc-hero-badges">
                            @if($product->brand)<span class="acc-brand-pill">{{ strtoupper($product->brand) }}</span>@endif
                            @if($product->badge)<span class="acc-feature-pill">{{ strtoupper($product->badge) }}</span>@endif
                            @if($product->productType)<span class="acc-feature-pill" style="background:{{ $product->productType->color }}15;color:{{ $product->productType->color }};border-color:{{ $product->productType->color }}22">{{ $product->productType->icon }} {{ $product->productType->name }}</span>@endif
                        </div>
                        <h1 class="acc-main-title">{{ $product->title }}</h1>
                        @if($product->subtitle)<p class="acc-tagline">{{ $product->subtitle }}</p>@endif
                        @if($rating > 0)
                        <div class="acc-hero-rating">
                            <div class="acc-rating-stars">
                                @for($i=1;$i<=5;$i++)
                                    <span class="acc-star {{ $i<=floor($rating)?'filled':'empty' }}">{{ $i<=floor($rating)?'★':'☆' }}</span>
                                @endfor
                            </div>
                            <span class="acc-rating-value">{{ number_format($rating,1) }}<span class="acc-rating-max">/5</span></span>
                            <span class="acc-rating-label">Expert Rating</span>
                        </div>
                        @endif
                        @if(!empty($specs['price']))
                        <div class="acc-hero-price"><span class="acc-price-label">Price</span><span class="acc-price-amount">{{ $specs['price'] }}</span></div>
                        @endif
                        <div class="acc-hero-buttons">
                            @if($product->amazon_link)<a href="{{ route('out.redirect', $product) }}" class="acc-btn-buy" target="_blank" rel="nofollow noopener"><i class="fab fa-amazon"></i> Check Price</a>@endif
                            <a href="{{ route('accessories.index') }}" class="acc-btn-type"><i class="fas fa-boxes"></i> All Accessories</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Three Column Content --}}
        <div class="acc-main-content">
            <div class="acc-container">
                <div class="acc-content-grid">

                    {{-- Left Sidebar --}}
                    <aside class="acc-sidebar">
                        <div class="sidebar-card">
                            <h3 class="card-title"><i class="fas fa-link"></i> Related Products</h3>
                            @if($related->count() > 0)
                                <ul class="related-list">
                                    @foreach($related->take(5) as $r)
                                    <li><a href="{{ $r->url() }}" class="related-link">
                                        <div class="related-thumb">@if($r->thumbnail_url)<img src="{{ $r->thumbnail_url }}" alt="{{ $r->title }}" loading="lazy">@else<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,0.1)">📦</div>@endif</div>
                                        <div class="related-info">
                                            @if($r->brand)<span class="related-brand">{{ $r->brand }}</span>@endif
                                            <span class="related-title">{{ $r->title }}</span>
                                            @if($p=data_get($r->specs,'price'))<span class="related-price">{{ $p }}</span>@endif
                                        </div>
                                    </a></li>
                                    @endforeach
                                </ul>
                            @else<p class="no-related">No related products.</p>@endif
                            <a href="{{ route('accessories.index') }}" class="view-all-link">View All →</a>
                        </div>
                        @if($product->amazon_link)
                        <div class="sidebar-card purchase-card">
                            <h3 class="card-title"><i class="fab fa-amazon"></i> Best Deal</h3>
                            <div class="purchase-content"><i class="fas fa-shopping-cart"></i><h4>Ready to Buy?</h4><p>Get the best deal on Amazon</p><a href="{{ route('out.redirect', $product) }}" target="_blank" rel="nofollow noopener" class="buy-now-btn"><i class="fab fa-amazon"></i> Shop Now</a></div>
                        </div>
                        @endif
                    </aside>

                    {{-- Main Content --}}
                    <main class="acc-content-main">
                        {{-- Breadcrumbs --}}
                        <nav style="margin-bottom:16px;font-size:.72rem;color:rgba(255,255,255,0.25);display:flex;gap:6px;align-items:center">
                            <a href="{{ route('home') }}" style="color:rgba(255,255,255,0.3);text-decoration:none">Home</a> <span>›</span>
                            <a href="{{ route('accessories.index') }}" style="color:rgba(255,255,255,0.3);text-decoration:none">Accessories</a> <span>›</span>
                            <span style="color:rgba(255,255,255,0.5)">{{ \Illuminate\Support\Str::limit($product->title, 40) }}</span>
                        </nav>

                        {{-- Interactive AI Review Deck --}}
                        @include('products.partials.ai-command-deck')

                        {{-- Content --}}
                        @if($product->content)
                        <link rel="stylesheet" href="{{ asset('css/post-content.css') }}">
                        <div class="zn-full-review__head">
                            <span class="zn-full-review__kicker">📖 Full Review</span>
                            <h2 class="zn-full-review__title">In-Depth Analysis</h2>
                        </div>
                        <div class="post-content-wrap is-collapsed">
                            <div class="post-content">{!! \App\Support\ArticleBody::forDisplay($product->content) !!}</div>
                            <button class="read-more-btn" onclick="var w=this.parentElement;w.classList.toggle('is-collapsed');this.textContent=w.classList.contains('is-collapsed')?'Read More ↓':'Show Less ↑'">Read More ↓</button>
                        </div>
                        <script>
                        (function(){
                            var w=document.querySelector('.post-content-wrap');if(!w)return;
                            var c=w.querySelector('.post-content');if(c&&c.scrollHeight>700)w.classList.add('has-overflow');
                            // Pros & Cons
                            var pc=document.querySelector('.post-content');if(!pc)return;
                            var all=pc.querySelectorAll('li');var pros=[],cons=[];
                            all.forEach(function(li){var t=li.textContent||'';if(t.indexOf('✅')!==-1||t.indexOf('✔')!==-1)pros.push(li);else if(t.indexOf('❌')!==-1||t.indexOf('✖')!==-1)cons.push(li);});
                            if(!pros.length||!cons.length)return;
                            pros.forEach(function(li){li.style.display='none';});cons.forEach(function(li){li.style.display='none';});
                            var wrap=document.createElement('div');wrap.className='pros-cons-wrap';
                            var pc2=document.createElement('div');pc2.className='pros-col';pc2.innerHTML='<div class="pros-col-title">Pros</div>';
                            pros.forEach(function(li){var d=document.createElement('div');d.className='pros-cons-item';d.textContent=li.textContent.replace(/^[-–—•\s]*[✅✔]\s*(Pro:?\s*)?/i,'').trim();pc2.appendChild(d);});
                            var cc=document.createElement('div');cc.className='cons-col';cc.innerHTML='<div class="cons-col-title">Cons</div>';
                            cons.forEach(function(li){var d=document.createElement('div');d.className='pros-cons-item';d.textContent=li.textContent.replace(/^[-–—•\s]*[❌✖]\s*(Con:?\s*)?/i,'').trim();cc.appendChild(d);});
                            wrap.appendChild(pc2);wrap.appendChild(cc);var anchor=pros[0]||cons[0];anchor.parentNode.insertBefore(wrap,anchor);
                        })();
                        </script>
                        @else<p style="color:rgba(255,255,255,0.4);padding:2rem 0">No content available yet.</p>
                        @endif

                        {{-- Key Features --}}
                        @php $featKeys = ['compatibility','material','dimensions','weight','warranty','waterproof','capacity','battery_life']; $featSpecs = []; foreach($featKeys as $fk){if(!empty($specs[$fk]))$featSpecs[$fk]=$specs[$fk];} @endphp
                        @if(count($featSpecs) > 0)
                        <div class="acc-content-section">
                            <h2 class="acc-section-title">Key Features</h2>
                            <div class="acc-features-grid">
                                @foreach($featSpecs as $k => $v)
                                <div class="acc-feature-box">
                                    <div class="acc-feature-icon"><i class="fas fa-check"></i></div>
                                    <h4>{{ ucwords(str_replace('_',' ',$k)) }}</h4>
                                    <p>{{ $v }}</p>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        {{-- Specs --}}
                        @if($specs)
                        <div class="acc-content-section">
                            <h2 class="acc-section-title">Specifications</h2>
                            <div class="acc-features-grid">
                                @foreach($specs as $k => $v)
                                    @if(!empty($v) && !str_starts_with($k,'spec_') && !str_starts_with($k,'price') && !in_array($k,$featKeys))
                                    <div class="acc-feature-box">
                                        <div class="acc-feature-icon"><i class="fas fa-cog"></i></div>
                                        <h4>{{ ucwords(str_replace('_',' ',$k)) }}</h4>
                                        <p>{{ $v }}</p>
                                    </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                        @endif

                        {{-- CTA --}}
                        @if($product->amazon_link)
                        <div class="acc-cta-section">
                            <div class="acc-cta-box">
                                <div class="acc-cta-text"><h3><i class="fab fa-amazon" style="color:#ff9900;margin-right:8px"></i>Ready to Buy?</h3><p>Check current price and availability on Amazon</p></div>
                                <a href="{{ route('out.redirect', $product) }}" target="_blank" rel="nofollow noopener" class="acc-cta-btn"><i class="fab fa-amazon"></i> View on Amazon</a>
                            </div>
                        </div>
                        @endif

                        {{-- Prev/Next --}}
                        <nav style="display:flex;gap:14px;margin-top:28px">
                            @if($prevRecord)<a href="{{ $prevRecord->url() }}" style="flex:1;padding:14px 18px;background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.05);border-radius:10px;text-decoration:none;color:rgba(255,255,255,0.5);font-size:.8rem">← {{ \Illuminate\Support\Str::limit($prevRecord->title,40) }}</a>@else<span style="flex:1"></span>@endif
                            @if($nextRecord)<a href="{{ $nextRecord->url() }}" style="flex:1;padding:14px 18px;background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.05);border-radius:10px;text-decoration:none;color:rgba(255,255,255,0.5);font-size:.8rem;text-align:right">{{ \Illuminate\Support\Str::limit($nextRecord->title,40) }} →</a>@endif
                        </nav>
                    </main>

                    {{-- Right Sidebar --}}
                    <aside class="acc-sidebar">
                        @if($otherTypes->count() > 0)
                        <div class="sidebar-card">
                            <h3 class="card-title"><i class="fas fa-cubes"></i> Other Types</h3>
                            <ul class="related-list">
                                @foreach($otherTypes as $typeId => $group)
                                    @php $item = $group->first(); @endphp
                                    <li><a href="{{ $item->url() }}" class="related-link">
                                        <div class="related-thumb">@if($item->thumbnail_url)<img src="{{ $item->thumbnail_url }}" alt="{{ $item->title }}" loading="lazy">@else<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,0.1)">📦</div>@endif</div>
                                        <div class="related-info">
                                            @if($item->productType)<span class="related-brand">{{ $item->productType->name }}</span>@endif
                                            <span class="related-title">{{ $item->title }}</span>
                                        </div>
                                    </a></li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        @if($product->productType || $product->productCategory || $product->productTier)
                        <div class="sidebar-card">
                            <h3 class="card-title"><i class="fas fa-tags"></i> Categories</h3>
                            <div class="tag-items">
                                @if($product->productType)<a href="{{ route('accessories.index') }}?type_id={{ $product->productType->id }}" class="tag-item" style="background:{{ $product->productType->color }}15;color:{{ $product->productType->color }};border:1px solid {{ $product->productType->color }}22">{{ $product->productType->name }}</a>@endif
                                @if($product->productCategory)<a href="{{ route('accessories.index') }}?category_id={{ $product->productCategory->id }}" class="tag-item" style="background:{{ $product->productCategory->color }}15;color:{{ $product->productCategory->color }};border:1px solid {{ $product->productCategory->color }}22">{{ $product->productCategory->name }}</a>@endif
                                @if($product->productTier)<a href="{{ route('accessories.index') }}?tier_id={{ $product->productTier->id }}" class="tag-item" style="background:{{ $product->productTier->color }}15;color:{{ $product->productTier->color }};border:1px solid {{ $product->productTier->color }}22">{{ $product->productTier->name }}</a>@endif
                            </div>
                        </div>
                        @endif
                    </aside>
                </div>
            </div>
        </div>

        {{-- Similar Products --}}
        @if($similar->count() > 0)
        <section class="acc-similar-section">
            <div class="acc-container">
                <div class="acc-similar-header"><h2 class="acc-similar-title">You May Also Like</h2><p class="acc-similar-subtitle">Discover more accessories in this category</p></div>
                <div class="acc-similar-grid">
                    @foreach($similar as $s)
                    <a href="{{ $s->url() }}" class="acc-similar-card">
                        <div class="acc-similar-image" style="background-image:url({{ $s->thumbnail_url }})">@if($s->brand)<span class="brand-badge">{{ $s->brand }}</span>@endif</div>
                        <div class="acc-similar-content">
                            <h3 class="acc-similar-card-title">{{ $s->title }}</h3>
                            @if($s->rating)<div class="acc-similar-rating"><span class="acc-similar-stars">@for($i=1;$i<=5;$i++)<span>{{ $i<=floor($s->rating)?'★':'☆' }}</span>@endfor</span><span class="acc-similar-rating-text">{{ number_format((float)$s->rating,1) }}</span></div>@endif
                            @if($p=data_get($s->specs,'price'))<div class="acc-similar-price">{{ $p }}</div>@endif
                            <span class="acc-similar-view">View Details →</span>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
        </section>
        @endif
    </article>
</x-app-layout>
