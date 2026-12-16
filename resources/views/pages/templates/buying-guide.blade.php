<x-app-layout>
    @push('styles') <link rel="stylesheet" href="{{ asset('css/pages/buying-guide.css') }}"> @endpush
    @push('meta')<title>{{ $page->meta_title ?? $page->title }} | ZeroOneBit</title><meta name="description" content="{{ $page->meta_description ?? 'Expert buying guide.' }}">@endpush
    <div class="bg-page">
        <section class="bg-hero"><div class="bg-container">
            @php $cameraCount = \App\Models\Product::where('type','camera')->count(); $totalReviews = \App\Models\Product::count(); $avgRating = round(\App\Models\Product::whereNotNull('rating')->avg('rating') ?? 0, 1); @endphp
            <h1>{{ $page->title }}</h1>
            <p class="subt">Discover the perfect camera for your photography journey</p>
            <div class="bg-hero-tags">
                <span class="bg-hero-tag">📸 {{ $cameraCount }}+ Cameras Reviewed</span>
                <span class="bg-hero-tag">⭐ {{ $avgRating }}/5 Avg Rating</span>
                <span class="bg-hero-tag">🆕 Updated {{ now()->format('F Y') }}</span>
            </div>
            <div style="display:flex;gap:8px;justify-content:center;margin-bottom:1.5rem;flex-wrap:wrap">
                <div style="padding:10px 20px;background:rgba(0,255,157,0.05);border:1px solid rgba(0,255,157,0.1);border-radius:12px;text-align:center">
                    <div style="font-size:1.5rem;font-weight:800;color:#00ff9d">{{ number_format($cameraCount) }}</div>
                    <div style="font-size:.62rem;color:rgba(0,255,157,0.5);text-transform:uppercase;letter-spacing:.05em">Camera Reviews</div>
                </div>
                <div style="padding:10px 20px;background:rgba(102,126,234,0.05);border:1px solid rgba(102,126,234,0.1);border-radius:12px;text-align:center">
                    <div style="font-size:1.5rem;font-weight:800;color:#667eea">{{ number_format(\App\Models\Product::where('type','lens')->count()) }}</div>
                    <div style="font-size:.62rem;color:rgba(102,126,234,0.5);text-transform:uppercase;letter-spacing:.05em">Lens Reviews</div>
                </div>
                <div style="padding:10px 20px;background:rgba(168,85,247,0.05);border:1px solid rgba(168,85,247,0.1);border-radius:12px;text-align:center">
                    <div style="font-size:1.5rem;font-weight:800;color:#a78bfa">{{ number_format(\App\Models\Product::where('type','accessory')->count()) }}</div>
                    <div style="font-size:.62rem;color:rgba(168,85,247,0.5);text-transform:uppercase;letter-spacing:.05em">Accessories</div>
                </div>
                <div style="padding:10px 20px;background:rgba(245,158,11,0.05);border:1px solid rgba(245,158,11,0.1);border-radius:12px;text-align:center">
                    <div style="font-size:1.5rem;font-weight:800;color:#f59e0b">{{ number_format($totalReviews) }}</div>
                    <div style="font-size:.62rem;color:rgba(245,158,11,0.5);text-transform:uppercase;letter-spacing:.05em">Total Reviews</div>
                </div>
            </div>
            <div style="display:flex;gap:10px;justify-content:center;align-items:center;flex-wrap:wrap">
                <a href="#camera-types" class="bg-hero-cta">Start Exploring ↓</a>
                <form onsubmit="window.location='/search?q='+encodeURIComponent(this.q.value);return false" style="display:flex;align-items:center;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:30px;overflow:hidden">
                    <input type="text" name="q" placeholder="Quick search..." style="padding:12px 16px;background:transparent;border:none;color:#fff;font-size:.82rem;outline:none;width:200px">
                    <button type="submit" style="padding:10px 16px;background:transparent;border:none;color:rgba(255,255,255,0.4);cursor:pointer;font-size:.9rem">🔍</button>
                </form>
            </div>
        </div></section>
        <nav class="bg-nav" id="nav"><div class="bg-nav-inner">
            <a href="#camera-types" class="active"><span class="nav-icon">📷</span> Camera Types</a>
            <a href="#key-features"><span class="nav-icon">🔧</span> Key Features</a>
            <a href="#budget"><span class="nav-icon">💰</span> Budget Guide</a>
            <a href="#brands"><span class="nav-icon">🏆</span> Brands</a>
            <a href="#lenses"><span class="nav-icon">🔍</span> Lenses</a>
            <a href="#accessories"><span class="nav-icon">🧩</span> Accessories</a>
            <a href="#recommendations"><span class="nav-icon">⭐</span> Recommendations</a>
        </div></nav>
        <section id="camera-types"><div class="bg-container">
            <div class="bg-section-title"><h2>📷 Camera Types</h2><p>Understanding the main camera categories</p></div>
            <div class="bg-grid-2">
                @foreach(\App\Services\Pages\BuyingGuideData::cameraTypes() as $ct)
                    <div class="bg-card ct-card">
                        <div class="ct-head">
                            <div class="ct-icon-wrap">{{ $ct['icon'] }}</div>
                            <div style="flex:1"><h3>{{ $ct['name'] }} Cameras</h3><div class="ct-subtitle">{{ $ct['level'] }} · {{ $ct['price'] }}</div></div>
                            <span class="{{ $ct['badge'] }}" style="font-size:.62rem;align-self:flex-start">{{ $ct['level'] }}</span>
                        </div>
                        <div class="ct-features"><div class="ct-col"><h4>Pros</h4><ul>@foreach($ct['pros'] as $p)<li>{{ $p }}</li>@endforeach</ul></div><div class="ct-col"><h4>Cons</h4><ul>@foreach($ct['cons'] as $c)<li>{{ $c }}</li>@endforeach</ul></div></div>
                        <div class="ct-best4"><span class="best-label">Best For</span><span class="best-value">{{ implode(', ', $ct['bestFor']) }}</span></div>
                        <div class="ct-footer"><span class="ct-price">{{ $ct['price'] }}</span><a href="{{ route('cameras.index') }}?type_id={{ \App\Models\ProductType::where('slug',$ct['slug'])->value('id') }}" class="ct-link">{{ $ct['name'] }} Reviews →</a></div>
                    </div>
                @endforeach
            </div>
            <div class="bg-grid-3" style="margin-top:18px">
                <div class="bg-card ct-card">
                    <span class="bg-badge bg-badge-green">Beginner Friendly</span><h3>📱 Point & Shoot</h3>
                    <div class="ct-features"><div class="ct-col"><h4 style="color:#10b981">✅ Pros</h4><ul><li>Pocket-sized portability</li><li>No lens changing needed</li><li>Simple operation</li><li>Affordable price point</li></ul></div><div class="ct-col"><h4 style="color:#ef4444">❌ Cons</h4><ul><li>Smaller sensors</li><li>Limited manual control</li><li>Fixed lens only</li><li>Low-light challenges</li></ul></div></div>
                    <div class="ct-best4"><span>Best For:</span> Travel, Street, Family, Casual</div><div class="ct-price">$200 - $1,500</div>
                </div>
                @foreach(\App\Services\Pages\BuyingGuideData::specialtyCameras() as $sc)
                    <div class="bg-card ct-card">
                        <div class="ct-head">
                            <div class="ct-icon-wrap" style="background:rgba(168,85,247,0.08);border-color:rgba(168,85,247,0.12)">{{ $sc['icon'] }}</div>
                            <div style="flex:1"><h3 style="font-size:.92rem">{{ $sc['name'] }}</h3><div class="ct-subtitle">{{ $sc['badge'] }} · {{ $sc['price'] }}</div></div>
                            <span class="{{ $sc['badgeClass'] }}" style="font-size:.6rem;align-self:flex-start">{{ $sc['badge'] }}</span>
                        </div>
                        <div style="font-size:.74rem;color:rgba(255,255,255,0.45);line-height:1.5;margin-bottom:14px">{{ $sc['desc'] }}</div>
                        <div class="ct-features">
                            <div class="ct-col"><h4>Pros</h4><ul>@foreach($sc['pros'] as $p)<li>{{ $p }}</li>@endforeach</ul></div>
                            <div class="ct-col"><h4>Cons</h4><ul>@foreach($sc['cons'] as $c)<li>{{ $c }}</li>@endforeach</ul></div>
                        </div>
                        <div class="ct-best4"><span class="best-label">Best For</span><span class="best-value">{{ implode(', ', $sc['bestFor']) }}</span></div>
                        <div class="ct-footer"><span class="ct-price">{{ $sc['price'] }}</span><a href="{{ route('cameras.index') }}" class="ct-link">Browse Cameras →</a></div>
                    </div>
                @endforeach
            </div>
        </div></section>
        <section id="key-features" style="background:rgba(255,255,255,0.01)"><div class="bg-container">
            <div class="bg-section-title"><h2>🔧 Essential Camera Features</h2><p>What to look for when choosing your next camera</p></div>
            <div class="bg-grid-3">
                @php $colors = ['#667eea','#00ff9d','#f59e0b','#a78bfa','#ef4444','#ec4899']; $fi=0; @endphp
                @foreach(\App\Services\Pages\BuyingGuideData::featureModules() as $title=>$items)
                    @php $c = $colors[$fi%6]; $fi++; @endphp
                    <div class="bg-card feat-module open" style="border-left:3px solid {{ $c }}">
                        <div class="feat-header" onclick="this.parentElement.classList.toggle('open')">
                            <h4 style="display:flex;align-items:center;gap:8px"><span style="width:6px;height:6px;border-radius:50%;background:{{ $c }};box-shadow:0 0 8px {{ $c }}"></span>{{ $title }}</h4>
                            <span class="feat-arrow">▼</span>
                        </div>
                        <div class="feat-body"><ul>@foreach(explode(' • ',$items) as $item)<li>{{ $item }}</li>@endforeach</ul></div>
                    </div>
                @endforeach
            </div>
        </div></section>
        <section id="budget"><div class="bg-container">
            <div class="bg-section-title"><h2>💰 Budget Guide</h2><p>Find the right camera for your budget</p></div>
            <div class="bg-budget-grid">
                @php $tierLevels = ['Entry-Level'=>'TIER 1','Mid-Range'=>'TIER 2','Premium'=>'TIER 3']; $rangeColors = ['Entry-Level'=>'range-budget','Mid-Range'=>'range-mid','Premium'=>'range-premium']; @endphp
                @foreach(\App\Services\Pages\BuyingGuideData::budgetTiers() as $bt)
                    @php $tierId = \App\Models\ProductTier::where('slug',$bt['slug'])->value('id'); @endphp
                    <div class="bg-budget-tier expanded">
                        <div class="tier-header" onclick="this.parentElement.classList.toggle('expanded')">
                            <div style="flex:1">
                                <span class="tier-num">{{ $tierLevels[$bt['name']] }} <span style="font-size:1.2rem">{{ $bt['icon'] }}</span></span>
                                <h3>{{ $bt['name'] }}</h3>
                                <span class="range {{ $rangeColors[$bt['name']] }}">{{ $bt['range'] }}</span>
                            </div>
                            <span class="arrow">▼</span>
                        </div>
                        <div class="tier-body"><div class="tier-content">
                            <p style="grid-column:span 2;font-size:.76rem;color:rgba(255,255,255,0.45);line-height:1.6;margin:0 0 4px">{{ $bt['desc'] }}</p>
                            <div style="grid-column:span 2;display:flex;gap:8px;flex-wrap:wrap;margin-bottom:4px">@foreach($bt['examples'] as $ex)<span style="font-size:.65rem;padding:2px 8px;background:rgba(102,126,234,0.06);border:1px solid rgba(102,126,234,0.1);border-radius:4px;color:rgba(255,255,255,0.5)">{{ $ex }}</span>@endforeach</div>
                            <div><h4>What You Get</h4><ul>@foreach($bt['features'] as $f)<li>{{ $f }}</li>@endforeach</ul></div>
                            <div><h4>Best For</h4><ul>@foreach($bt['bestFor'] as $b)<li>{{ $b }}</li>@endforeach</ul></div>
                            <div class="tier-cta"><a href="{{ route('cameras.index') }}?tier_id={{ $tierId }}" class="bg-btn-primary" style="display:inline-block;padding:10px 22px;font-size:.74rem">Browse {{ $bt['name'] }} Cameras →</a></div>
                        </div></div>
                    </div>
                @endforeach
            </div>
            <div class="bg-tips-header"><h3>💡 Smart Money-Saving Tips</h3><p>Get the best value for your photography investment</p></div>
            <div class="bg-tips-grid">
                @foreach(\App\Services\Pages\BuyingGuideData::moneyTips() as $tip)
                    <div class="bg-tip"><div class="tip-icon">{{ $tip['icon'] }}</div><h4>{{ $tip['title'] }}</h4><p>{{ $tip['desc'] }}</p><span class="tip-save">💰 Save {{ ($loop->index+1)*10 }}-{{ ($loop->index+1)*15+20 }}%</span></div>
                @endforeach
            </div>
        </div></section>
        <section id="brands" style="background:rgba(255,255,255,0.01)"><div class="bg-container">
            <div class="bg-section-title"><h2>🏆 Camera Brands Compared</h2><p>Each brand has unique strengths</p></div>
            <div class="bg-grid-3">
                @foreach(\App\Services\Pages\BuyingGuideData::brandData() as $brand=>$info)
                    <a href="{{ route('cameras.index') }}?brand={{ $brand }}" class="bg-brand">
                        <div class="brand-initial">{{ $info['initial'] }}</div>
                        <h4>{{ $brand }}</h4>
                        <div class="brand-tagline">{{ $info['tagline'] }}</div>
                        <ul class="brand-strengths">@foreach($info['strengths'] as $s)<li>{{ $s }}</li>@endforeach</ul>
                        <div class="brand-best">{{ $info['bestFor'] }}</div>
                        <span class="brand-link" style="color:#667eea">View {{ $brand }} Reviews →</span>
                    </a>
                @endforeach
            </div>
        </div></section>
        <section id="lenses"><div class="bg-container">
            <div class="bg-section-title"><h2>🔍 Best Lenses by Type</h2><p>Choose the right glass for your camera</p></div>
            <div class="bg-grid-3">
                @foreach(\App\Services\Pages\BuyingGuideData::lensTypes() as $i=>$t)
                    @php $top = \App\Models\Product::where('product_type_id',$t->id)->whereNotNull('rating')->orderByDesc('rating')->first(); $count = \App\Models\Product::where('product_type_id',$t->id)->count(); $lensColors = ['#667eea','#00ff9d','#f59e0b','#a78bfa','#ef4444','#ec4899']; $lc = $lensColors[$i%6]; @endphp
                    <a href="{{ route('lenses.index') }}?type_id={{ $t->id }}" class="bg-card" style="border-top:3px solid {{ $lc }};padding:24px">
                        <span class="bg-badge" style="background:rgba(255,255,255,0.03);color:rgba(255,255,255,0.4);margin-bottom:10px">{{ $count }} lenses reviewed</span>
                        <h3 style="font-size:.95rem;font-weight:800;color:#fff;margin:0 0 6px">{{ $t->name }}</h3>
                        <p style="font-size:.74rem;color:rgba(255,255,255,0.4);line-height:1.55;margin:0 0 12px">{{ $t->description ? \Illuminate\Support\Str::limit($t->description, 80) : 'Browse our collection of ' . strtolower($t->name) . '.' }}</p>
                        @if($top)
                        <div style="padding:10px 12px;background:rgba(255,255,255,0.015);border:1px solid rgba(255,255,255,0.04);border-radius:10px;margin-bottom:12px">
                            <div style="font-size:.64rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px">Top Rated</div>
                            <div style="font-size:.78rem;color:#fff;font-weight:600">{{ $top->title }}</div>
                            @if($top->rating)<div style="font-size:.7rem;color:#f59e0b;margin-top:2px">★ {{ number_format((float)$top->rating,1) }}</div>@endif
                        </div>
                        @else
                        <div style="padding:10px 12px;background:rgba(255,255,255,0.015);border:1px solid rgba(255,255,255,0.04);border-radius:10px;margin-bottom:12px">
                            <div style="font-size:.7rem;color:rgba(255,255,255,0.35);text-align:center">{{ $count }} {{ strtolower($t->name) }} available</div>
                        </div>
                        @endif
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <span style="font-size:.78rem;font-weight:700;color:{{ $lc }}">{{ $count }} lenses</span>
                            <span style="font-size:.72rem;color:rgba(255,255,255,0.4);font-weight:600">Browse →</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div></section>

        <section id="accessories"><div class="bg-container">
            <div class="bg-section-title"><h2>🧩 Essential Accessories</h2><p>Complete your photography kit</p></div>
            @php $accTypes = \App\Models\ProductType::where('product_group_id',3)->orderBy('sort_order')->get(); $accColors = ['#667eea','#00ff9d','#f59e0b','#a78bfa','#ef4444','#ec4899','#3b82f6','#10b981']; @endphp
            <div class="bg-grid-3">
                @foreach($accTypes as $i=>$at)
                    @php $top = \App\Models\Product::where('product_type_id',$at->id)->whereNotNull('rating')->orderByDesc('rating')->first(); $count = \App\Models\Product::where('product_type_id',$at->id)->count(); $ac = $accColors[$i%8]; @endphp
                    <a href="{{ route('accessories.index') }}?type_id={{ $at->id }}" class="bg-card" style="border-left:3px solid {{ $ac }};padding:24px">
                        <span class="bg-badge" style="background:rgba(255,255,255,0.03);color:rgba(255,255,255,0.4);margin-bottom:10px">{{ $count }} products</span>
                        <h3 style="font-size:.95rem;font-weight:800;color:#fff;margin:0 0 6px">{{ $at->name }}</h3>
                        <p style="font-size:.74rem;color:rgba(255,255,255,0.4);line-height:1.55;margin:0 0 12px">{{ $at->description ? \Illuminate\Support\Str::limit($at->description, 80) : 'Essential ' . strtolower($at->name) . ' for every photographer.' }}</p>
                        @if($top)
                        <div style="padding:10px 12px;background:rgba(255,255,255,0.015);border:1px solid rgba(255,255,255,0.04);border-radius:10px;margin-bottom:12px">
                            <div style="font-size:.64rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px">Top Rated</div>
                            <div style="font-size:.78rem;color:#fff;font-weight:600">{{ $top->title }}</div>
                            @if($top->rating)<div style="font-size:.7rem;color:#f59e0b;margin-top:2px">★ {{ number_format((float)$top->rating,1) }}</div>@endif
                        </div>
                        @endif
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <span style="font-size:.78rem;font-weight:700;color:{{ $ac }}">{{ $count }} products</span>
                            <span style="font-size:.72rem;color:rgba(255,255,255,0.4);font-weight:600">Browse →</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div></section>
        <section id="recommendations" style="background:rgba(255,255,255,0.01)"><div class="bg-container">
            <div class="bg-section-title"><h2>🏆 Our Recommendations</h2><p>Expert-tested picks — dynamically updated from our latest reviews</p></div>
            @php $recBadges = [['Editor\'s Pick','bg-badge-blue'],['Best Value','bg-badge-green'],['Top Rated','bg-badge-amber'],['Popular','bg-badge-purple'],['Trending','bg-badge-red'],['Staff Pick','bg-badge-blue']]; $recIcons = ['🥇','💎','🌟','✈️','🎥','💰']; @endphp
            <div class="rec-grid">
                @foreach(\App\Services\Pages\BuyingGuideData::recommendations() as $i=>$p)
                    @php $rb = $recBadges[$i%6]; @endphp
                    <a href="{{ $p->url() }}" class="rec-card">
                        <div class="rec-top">
                            <span class="rec-badge {{ $rb[1] }}">{{ $rb[0] }}</span>
                            <span class="rec-icon">{{ $recIcons[$i%6] }}</span>
                            <h4>{{ \Illuminate\Support\Str::limit($p->title, 30) }}</h4>
                            <div class="rec-brand">{{ $p->brand }} · {{ ucfirst($p->type) }} · ★ {{ number_format((float)$p->rating,1) }}</div>
                        </div>
                        <div class="rec-body">
                            <p class="rec-excerpt">{{ \Illuminate\Support\Str::limit($p->excerpt ?: 'Read our full in-depth review of the ' . $p->title . ' — featuring hands-on testing, detailed specs comparison, and our expert verdict on whether this ' . $p->type . ' is worth your investment.', 100) }}</p>
                            <div class="rec-specs">
                                @php $hasAny = false; @endphp
                                {{-- Camera specs --}}
                                @if($r=data_get($p->specs,'resolution'))<span class="spec-pill">📐 {{ $r }}</span>@php $hasAny=true @endphp@endif
                                @if($v=data_get($p->specs,'video'))<span class="spec-pill">🎬 {{ $v }}</span>@php $hasAny=true @endphp@endif
                                @if($a=data_get($p->specs,'autofocus'))<span class="spec-pill">🎯 {{ $a }}</span>@php $hasAny=true @endphp@endif
                                @if($s2=data_get($p->specs,'stabilization'))<span class="spec-pill">🎥 {{ $s2 }}</span>@php $hasAny=true @endphp@endif
                                @if($i2=data_get($p->specs,'iso'))<span class="spec-pill">💡 {{ $i2 }}</span>@php $hasAny=true @endphp@endif
                                @if($c2=data_get($p->specs,'connectivity'))<span class="spec-pill">📡 {{ $c2 }}</span>@php $hasAny=true @endphp@endif
                                {{-- Lens specs --}}
                                @if($fl=data_get($p->specs,'focal_length'))<span class="spec-pill">🔍 {{ $fl }}</span>@php $hasAny=true @endphp@endif
                                @if($ap=data_get($p->specs,'aperture'))<span class="spec-pill">⚡ {{ $ap }}</span>@php $hasAny=true @endphp@endif
                                @if($mt=data_get($p->specs,'mount'))<span class="spec-pill">📷 {{ $mt }}</span>@php $hasAny=true @endphp@endif
                                @if($wt=data_get($p->specs,'weight'))<span class="spec-pill">⚖️ {{ $wt }}</span>@php $hasAny=true @endphp@endif
                                {{-- Accessory specs --}}
                                @if($tp=data_get($p->specs,'type'))<span class="spec-pill">📦 {{ $tp }}</span>@php $hasAny=true @endphp@endif
                                @if($comp=data_get($p->specs,'compatibility'))<span class="spec-pill">🔗 {{ $comp }}</span>@php $hasAny=true @endphp@endif
                                @if($mat=data_get($p->specs,'material'))<span class="spec-pill">🛠️ {{ $mat }}</span>@php $hasAny=true @endphp@endif
                                @if(!$hasAny)
                                    <span class="spec-pill">⭐ {{ number_format((float)$p->rating,1) }}/5 Rated</span>
                                    <span class="spec-pill">📋 {{ ucfirst($p->type) }}</span>
                                    @if($p->brand)<span class="spec-pill">🏷️ {{ $p->brand }}</span>@endif
                                @endif
                            </div>
                        </div>
                        <div class="rec-foot">
                            <span class="rec-price">@if($pr=data_get($p->specs,'price')){{ $pr }}@else — @endif</span>
                            <span class="rec-link">Full Review →</span>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="cmp-cta">
                <p>Want to see how these stack up side by side?</p>
                <a href="{{ url('/comparisons') }}" class="cmp-btn">🔍 Launch Comparison Tool →</a>
            </div>
        </div></section>
        <section class="bg-cta"><div class="bg-container">
            <h2>Ready to Find Your Perfect Camera?</h2>
            <p class="cta-desc">Browse all our reviews, compare models side by side, and make an informed decision with confidence.</p>
            <div class="bg-cta-links">
                <a href="{{ route('cameras.index') }}" class="bg-btn-primary">📸 Browse All Cameras</a>
                <a href="{{ url('/comparisons') }}" class="bg-btn-outline">⚖️ Compare Models</a>
                <a href="{{ route('reviews') }}" class="bg-btn-outline">⭐ Latest Reviews</a>
            </div>
        </div></section>
        @if($page->content)<div style="max-width:800px;margin:0 auto;padding:40px 24px 60px;color:rgba(255,255,255,0.45);font-size:.85rem;line-height:1.7">{!! \Illuminate\Support\Str::markdown($page->content) !!}</div>@endif
    </div>
    @push('scripts') <script src="{{ asset('js/pages/buying-guide.js') }}"></script> @endpush
</x-app-layout>
