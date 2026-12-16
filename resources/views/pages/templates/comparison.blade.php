@php
    $slugs = array_filter(explode(',', request()->get('slots', '')));
    $profile = request()->get('profile','balanced');
    $compareProducts = count($slugs)>=2 ? \App\Models\Product::whereIn('slug', $slugs)->with('seo')->get() : collect();
@endphp

<x-app-layout>
    @push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/comparison.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/archive-camera.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/lens-archive.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/archive-accessories.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/comparison-cards.css') }}">
    @endpush
    @push('meta')<title>{{ $page->meta_title ?? $page->title }} | ZeroOneBit</title><meta name="description" content="{{ $page->meta_description ?? 'Compare cameras, lenses, and accessories side by side.' }}">@endpush

    <div class="comparison-page">

        {{-- Onboarding Modal — exact copy of old WP theme --}}
        <div class="cmp-onboard-modal" id="cmp-onboard-modal" aria-hidden="true">
            <div class="cmp-onboard-backdrop" data-close-onboard="1"></div>
            <div class="cmp-onboard-panel" role="dialog" aria-modal="true" aria-labelledby="cmp-onboard-title">
                <button type="button" class="cmp-onboard-close" id="cmp-onboard-close" aria-label="Close use case picker">&times;</button>
                <p class="cmp-onboard-kicker">Smart Start</p>
                <h2 id="cmp-onboard-title">Pick Your Use Case</h2>
                <p class="cmp-onboard-copy">Choose what you shoot most. We will auto-focus your profile, highlight the top 2 spec rows, and show the most relevant products first.</p>
                <div class="cmp-onboard-remember" id="cmp-onboard-remember" style="display:none;"></div>
                <div class="cmp-onboard-tier" id="cmp-onboard-tier">
                    <span class="cmp-onboard-tier__label">Budget Tier</span>
                    <div class="cmp-onboard-tier__buttons">
                        <button type="button" class="cmp-onboard-tier-btn active" data-price-segment="all">All Tiers</button>
                        <button type="button" class="cmp-onboard-tier-btn" data-price-segment="budget">Budget</button>
                        <button type="button" class="cmp-onboard-tier-btn" data-price-segment="mid">Mid-Range</button>
                        <button type="button" class="cmp-onboard-tier-btn" data-price-segment="premium">Premium</button>
                    </div>
                    <p class="cmp-onboard-tier__hint">Tip: choose Budget to surface strongest value picks first.</p>
                </div>
                <div class="cmp-onboard-grid">
                    <button type="button" class="cmp-onboard-usecase" data-use-case="vlogging"><span class="cmp-onboard-usecase__title">Vlogging</span><span class="cmp-onboard-usecase__desc">Prioritizes video and stabilization</span></button>
                    <button type="button" class="cmp-onboard-usecase" data-use-case="travel"><span class="cmp-onboard-usecase__title">Travel</span><span class="cmp-onboard-usecase__desc">Prioritizes lightweight and value</span></button>
                    <button type="button" class="cmp-onboard-usecase" data-use-case="wildlife"><span class="cmp-onboard-usecase__title">Wildlife</span><span class="cmp-onboard-usecase__desc">Prioritizes reach and stabilization</span></button>
                    <button type="button" class="cmp-onboard-usecase" data-use-case="studio"><span class="cmp-onboard-usecase__title">Studio</span><span class="cmp-onboard-usecase__desc">Prioritizes detail and sensor quality</span></button>
                    <button type="button" class="cmp-onboard-usecase cmp-onboard-usecase--unsure" data-use-case="none" data-suggest-starter="1"><span class="cmp-onboard-usecase__title">I'm Not Sure</span><span class="cmp-onboard-usecase__desc">Keeps General mode and preselects 3 strong starter picks</span></button>
                </div>
                <div class="cmp-onboard-actions">
                    <button type="button" class="cmp-onboard-skip" id="cmp-onboard-skip">Browse All Products</button>
                </div>
            </div>
        </div>

        {{-- Hero --}}
        <section class="comparison-hero-section">
            <div class="hero-content">
                <p class="comparison-hero-kicker">Smart Buying Workspace</p>
                <h1 class="comparison-title">Gear Comparison Hub</h1>
                <p class="comparison-subtitle">Compare cameras, lenses, and accessories side-by-side to make confident buying decisions.</p>
                <div class="comparison-hero-metrics" aria-label="Comparison highlights">
                    <span class="hero-metric">3 Gear Types</span>
                    <span class="hero-metric">6-Slot Expert Mode</span>
                    <span class="hero-metric">Live Filtered Picks</span>
                </div>
                <div class="comparison-hero-actions">
                    <a href="#comparison-controls" class="hero-btn hero-btn-primary">Start Comparing</a>
                    <a href="#comparison-items-grid" class="hero-btn hero-btn-secondary">Browse Gear</a>
                </div>
            </div>
        </section>

        {{-- Roadmap --}}
        <section class="comparison-buyer-roadmap" aria-labelledby="comparison-roadmap-title">
            <div class="comparison-roadmap-shell">
                <header class="comparison-roadmap-header">
                    <p class="roadmap-kicker">Buyer Blueprint</p>
                    <h2 id="comparison-roadmap-title">How To Choose The Right Gear In 4 Steps</h2>
                    <p>Use this practical flow to narrow options quickly, compare what matters, and choose with confidence.</p>
                </header>
                <div class="comparison-roadmap-grid">
                    <article class="roadmap-step-card">
                        <span class="step-index">1</span>
                        <h3>Define Your Purpose</h3>
                        <p>Start with your real-world use case so the page prioritizes relevant specs and products first.</p>
                        <div class="step-actions" role="group" aria-label="Use case quick actions">
                            <button type="button" class="cmp-guide-usecase" data-use-case="vlogging">Vlogging</button>
                            <button type="button" class="cmp-guide-usecase" data-use-case="travel">Travel</button>
                            <button type="button" class="cmp-guide-usecase" data-use-case="wildlife">Wildlife</button>
                            <button type="button" class="cmp-guide-usecase" data-use-case="studio">Studio</button>
                        </div>
                    </article>
                    <article class="roadmap-step-card">
                        <span class="step-index">2</span>
                        <h3>Set Your Budget Tier</h3>
                        <p>Filter by budget first to avoid unrealistic options and focus on gear you can actually buy now.</p>
                        <div class="step-actions" role="group" aria-label="Budget quick actions">
                            <button type="button" class="cmp-guide-tier" data-price-segment="budget">Budget</button>
                            <button type="button" class="cmp-guide-tier" data-price-segment="mid">Mid-Range</button>
                            <button type="button" class="cmp-guide-tier" data-price-segment="premium">Premium</button>
                        </div>
                    </article>
                    <article class="roadmap-step-card">
                        <span class="step-index">3</span>
                        <h3>Shortlist The Best Candidates</h3>
                        <p>Add 2 to 6 items to your shortlist. Keep only contenders that match your use case and budget.</p>
                        <div class="step-actions">
                            <button type="button" class="cmp-guide-jump" data-jump-target="#comparison-items-grid">Go To Gear Grid</button>
                            <button type="button" class="cmp-guide-buyonly" data-enabled="1">Show Buy-Link Items</button>
                        </div>
                    </article>
                    <article class="roadmap-step-card">
                        <span class="step-index">4</span>
                        <h3>Compare And Decide</h3>
                        <p>Run side-by-side comparison, review winning specs, and choose the gear that best fits your purpose.</p>
                        <div class="step-actions">
                            <button type="button" class="cmp-guide-jump" data-jump-target="#comparison-controls">Open Comparison Controls</button>
                            <button type="button" class="cmp-guide-surprise">Auto Pick Starters</button>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <div class="comparison-content">

            {{-- Controls Bar --}}
            <div class="comparison-controls" id="comparison-controls">
                <div class="search-wrapper">
                    <input type="text" id="comparison-search" class="comparison-search" placeholder="Search cameras, lenses, or accessories...">
                </div>
                <div class="filter-buttons">
                    <button class="filter-btn active" data-filter="all">All Gear</button>
                    <button class="filter-btn" data-filter="camera">Cameras</button>
                    <button class="filter-btn" data-filter="lens">Lenses</button>
                    <button class="filter-btn" data-filter="accessories">Accessories</button>
                </div>
                <div class="cmp-category-switch" id="cmp-category-switch-top" aria-label="Budget tier filter">
                    <button type="button" class="cmp-category-btn active" data-price-segment="all">All Tiers</button>
                    <button type="button" class="cmp-category-btn" data-price-segment="budget">Budget</button>
                    <button type="button" class="cmp-category-btn" data-price-segment="mid">Mid-Range</button>
                    <button type="button" class="cmp-category-btn" data-price-segment="premium">Premium</button>
                </div>
                <div class="cmp-precompare-usecase">
                    <span class="cmp-precompare-usecase__label">Use Case Quick Switch:</span>
                    <div class="usecase-switch" id="cmp-usecase-switch-top">
                        <button type="button" class="cmp-usecase-btn active" data-use-case="none">General</button>
                        <button type="button" class="cmp-usecase-btn" data-use-case="vlogging">Vlogging</button>
                        <button type="button" class="cmp-usecase-btn" data-use-case="travel">Travel</button>
                        <button type="button" class="cmp-usecase-btn" data-use-case="wildlife">Wildlife</button>
                        <button type="button" class="cmp-usecase-btn" data-use-case="studio">Studio</button>
                    </div>
                    <div class="cmp-usecase-meta">
                        <span class="cmp-result-count" id="cmp-result-count"></span>
                        <button type="button" class="cmp-surprise-btn" id="cmp-surprise-me">Surprise Me</button>
                    </div>
                </div>
                <label class="buy-link-filter" for="cmp-buy-link-only">
                    <input type="checkbox" id="cmp-buy-link-only">
                    <span>Only show products with buy link</span>
                </label>
                <p class="cmp-filter-notice" id="cmp-filter-notice" aria-live="polite"></p>
                <div class="cmp-controls-actions">
                    <button type="button" id="cmp-toggle-controls-inline" class="cmp-controls-inline-toggle" aria-expanded="true">Hide Filters</button>
                </div>
            </div>

            {{-- Workbench (slots + results) --}}
            <div class="comparison-workbench">
                <div class="comparison-slots">
                    @php $slotLabels = ['first','second','third','fourth','fifth','sixth']; @endphp
                    @for($i=1;$i<=6;$i++)
                        <div class="comparison-slot" data-slot="{{ $i }}">
                            <div class="slot-placeholder">
                                <div class="placeholder-icon">+</div>
                                <p>Click to select {{ $slotLabels[$i-1] }} item</p>
                            </div>
                        </div>
                    @endfor
                </div>

                <div class="compare-action">
                    <button type="button" class="btn-compare" id="btn-start-comparison">Compare Selected Items</button>
                    <button class="btn-reset" id="btn-reset-comparison">Reset Selection</button>
                    <label class="cmp-expert-toggle" for="cmp-expert-mode">
                        <input type="checkbox" id="cmp-expert-mode">
                        <span>Enable 6-column expert mode</span>
                    </label>
                </div>

                <p class="compare-progress" id="compare-progress" aria-live="polite"></p>
                <p class="compare-hint" id="cmp-compare-hint" aria-live="polite"></p>

                {{-- Results (hidden until compare is clicked) --}}
                <div class="comparison-results" id="comparison-results" style="display: none;">
                    <div class="results-header">
                        <h2>Comparison Results</h2>
                        <button class="btn-close-results">Close</button>
                    </div>
                    <div class="comparison-decision-tools">
                        <div class="decision-tool decision-tool--usecase">
                            <label>Use Case Quick Switch</label>
                            <div class="usecase-switch" id="cmp-usecase-switch">
                                <button type="button" class="cmp-usecase-btn active" data-use-case="none">General</button>
                                <button type="button" class="cmp-usecase-btn" data-use-case="vlogging">Vlogging</button>
                                <button type="button" class="cmp-usecase-btn" data-use-case="travel">Travel</button>
                                <button type="button" class="cmp-usecase-btn" data-use-case="wildlife">Wildlife</button>
                                <button type="button" class="cmp-usecase-btn" data-use-case="studio">Studio</button>
                            </div>
                        </div>
                        <div class="decision-tool">
                            <label for="cmp-interest-profile">What matters most?</label>
                            <select id="cmp-interest-profile" class="cmp-select">
                                <option value="balanced">Balanced Choice</option>
                                <option value="value">Best Value (Budget)</option>
                                <option value="video">Video Priority</option>
                                <option value="travel">Travel / Lightweight</option>
                                <option value="image">Image Quality First</option>
                            </select>
                        </div>
                        <div class="decision-toggles">
                            <label class="cmp-toggle">
                                <input type="checkbox" id="cmp-diff-only">
                                <span>Differences only</span>
                            </label>
                            <button type="button" class="cmp-toggle-btn" id="cmp-toggle-secondary" data-expanded="0">Show all specs</button>
                        </div>
                    </div>
                    <div class="winner-summary" id="winner-summary"></div>
                    <div class="buyer-fit-guidance" id="cmp-buyer-fit-guidance"></div>
                    <div class="comparison-table-wrapper">
                        <table class="comparison-table" id="comparison-table"></table>
                    </div>
                </div>
            </div>

            {{-- Grid Header --}}
            <div class="comparison-grid-header">
                <h2 class="comparison-grid-title">Select Items to Compare</h2>
                <p class="comparison-grid-copy">Pick at least two gear items, then run a side-by-side comparison.</p>
                <p class="cmp-chip-legend" id="cmp-chip-legend" style="display:none;">Tip: each short badge explains why items are shown. Hover chips for details.</p>
                <div class="cmp-why-chips" id="cmp-why-chips"></div>
            </div>

            {{-- Items Grid — unified card structure from old theme --}}
            <div class="comparison-items-grid" id="comparison-items-grid">
                @php
                    $products = \App\Models\Product::with('productType','productCategory','productTier')
                        ->latest()->take(30)->get();
                @endphp

                @foreach($products as $p)
                    @php
                        $rating = (float)($p->rating ?? 0);
                        $post_type = $p->type;
                        $thumbnail = $p->thumbnail_url;
                        $brand = $p->brand ?? '';
                        $price = data_get($p->specs, 'price', '');
                        $excerpt = strip_tags($p->excerpt ?? $p->subtitle ?? '');
                        $pitch = data_get($p->specs, 'pitch', '');

                        // Price segment
                        $tier = $p->productTier;
                        $priceSegment = 'all';
                        if($tier){
                            $ts = strtolower($tier->name);
                            if(str_contains($ts,'budget')||str_contains($ts,'entry')) $priceSegment='budget';
                            elseif(str_contains($ts,'mid')) $priceSegment='mid';
                            elseif(str_contains($ts,'premium')||str_contains($ts,'pro')) $priceSegment='premium';
                        }

                        // Discovery tokens
                        $discoveryTokens = array_filter([$post_type, $brand, $p->title, $p->productType?->name, $p->productCategory?->name, $p->productTier?->name]);
                        $discoveryBlob = implode(' ', array_map('strtolower', $discoveryTokens));

                        $hasBuy = !empty($p->amazon_link);
                        $itemActionsClass = $hasBuy ? 'item-actions has-amazon' : 'item-actions no-amazon';

                        // Card class per type
                        $cardClass = match($post_type){
                            'lens' => 'lens-archive-card',
                            'accessory' => 'acc-archive-card',
                            default => 'camera-archive-card'
                        };

                        // Card specs JSON for JS
                        $cardSpecs = [
                            'price' => $price,
                            'megapixels' => data_get($p->specs,'megapixels','')?:data_get($p->specs,'resolution',''),
                            'video' => data_get($p->specs,'video',''),
                            'stabilization' => data_get($p->specs,'stabilization',''),
                            'weight' => data_get($p->specs,'weight',''),
                            'sensor' => data_get($p->specs,'sensor',''),
                            'iso' => data_get($p->specs,'iso',''),
                            'fps' => data_get($p->specs,'fps',''),
                            'battery' => data_get($p->specs,'battery_life','')?:data_get($p->specs,'battery',''),
                            'brand' => $brand,
                            'type' => $post_type,
                        ];
                    @endphp

                    <article class="comparison-item-card {{ $cardClass }}"
                        data-id="{{ $p->slug }}"
                        data-type="{{ $post_type }}"
                        data-title="{{ $p->title }}"
                        data-brand="{{ $brand }}"
                        data-description="{{ $excerpt }}"
                        data-rating="{{ $rating }}"
                        data-discovery="{{ $discoveryBlob }}"
                        data-price-segment="{{ $priceSegment }}"
                        data-has-buy-link="{{ $hasBuy?'1':'0' }}"
                        data-url="{{ $p->url() }}"
                        data-specs="{{ json_encode($cardSpecs, JSON_HEX_APOS|JSON_HEX_QUOT) }}"
                        data-amazon-url="{{ $p->amazon_link }}">

                        <div class="item-image">
                            @if($thumbnail)
                                <a href="{{ $p->url() }}"><img class="card-thumbnail" src="{{ $thumbnail }}" alt="{{ $p->title }}" loading="lazy"></a>
                            @else
                                <a href="{{ $p->url() }}"><div class="card-placeholder no-image" aria-hidden="true">&#128247;</div></a>
                            @endif
                            @if($brand)<span class="card-brand-badge">{{ $brand }}</span>@endif
                            <div class="card-overlay">
                                <a href="{{ $p->url() }}" class="card-view-btn">View Review <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>

                        <div class="item-details">
                            @php $terms = array_filter([$p->productCategory, $p->productType]); @endphp
                            @if(!empty($terms))
                                <div class="card-categories">
                                    @foreach($terms as $ct)
                                        <span class="card-category-badge">{{ $ct->name }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <h3 class="card-title item-title"><a href="{{ $p->url() }}">{{ $p->title }}</a></h3>

                            @if($rating>0)
                                <div class="card-rating item-rating">
                                    <div class="rating-stars">
                                        @php $fullStars=floor($rating/2);$halfStar=(($rating/2)-$fullStars)>=0.5; @endphp
                                        @for($i=0;$i<5;$i++)
                                            <span class="star {{ $i<$fullStars?'filled':($i===$fullStars&&$halfStar?'half':'empty') }}">{{ $i<$fullStars?'★':($i===$fullStars&&$halfStar?'★':'☆') }}</span>
                                        @endfor
                                    </div>
                                    <span class="rating-value">{{ number_format($rating,1) }}/10</span>
                                </div>
                            @endif

                            <div class="card-excerpt item-excerpt">
                                @if($pitch)<em>"{{ $pitch }}"</em>@else{{ \Illuminate\Support\Str::limit($excerpt, 90) }}@endif
                            </div>

                            <div class="card-footer">
                                @if($price)<span class="card-price"><i class="fas fa-tag"></i>{{ $price }}</span>@endif
                                <a href="{{ $p->url() }}" class="card-read-more">Full Review <i class="fas fa-arrow-right"></i></a>
                            </div>

                            <div class="{{ $itemActionsClass }}">
                                @if($hasBuy)
                                    <a class="btn-amazon-card" href="{{ $p->amazon_link }}" target="_blank" rel="nofollow sponsored">
                                        <i class="fab fa-amazon" aria-hidden="true"></i><span>Amazon</span>
                                    </a>
                                @endif
                                <button type="button" class="btn-add-to-compare" data-post-id="{{ $p->slug }}">
                                    <span class="add-icon">+</span> Compare
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        {{-- FAB + Toast --}}
        <button type="button" id="cmp-toggle-controls" class="cmp-controls-fab" aria-expanded="true">Show Filters</button>
        <div id="cmp-controls-toast" class="cmp-controls-toast" role="status" aria-live="polite"></div>
    </div>

    @push('scripts') <script src="{{ asset('js/pages/comparison.js') }}"></script> @endpush
</x-app-layout>
