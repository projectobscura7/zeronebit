<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/home-cinematic.css') }}?v={{ filemtime(public_path('css/home-cinematic.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/post-content.css') }}">
        <link rel="stylesheet" href="{{ asset('css/gear-product.css') }}?v={{ filemtime(public_path('css/gear-product.css')) }}">

        {{-- Optional per-group product styles: public/css/gear-products/{slug}.css --}}
        @if($group)
            @php $groupStylesheet = 'css/gear-products/' . $group->slug . '.css'; @endphp
            @if(file_exists(public_path($groupStylesheet)))
                <link rel="stylesheet" href="{{ asset($groupStylesheet) }}?v={{ filemtime(public_path($groupStylesheet)) }}">
            @endif
        @endif
    @endpush

    @push('scripts')
        {{-- Optional per-group product behaviour: public/js/gear-products/{slug}.js --}}
        @if($group)
            @php $groupScript = 'js/gear-products/' . $group->slug . '.js'; @endphp
            @if(file_exists(public_path($groupScript)))
                <script src="{{ asset($groupScript) }}?v={{ filemtime(public_path($groupScript)) }}" defer></script>
            @endif
        @endif
    @endpush

    @php
        $specs = $product->specs ?? [];
        $rating = (float) ($product->rating ?? 0);
        $typeColor = $product->productType?->color ?? $accent;
        $typeName = $product->productType?->name ?? \App\Support\GearGroups::typeLabel($product->type);
        $price = data_get($specs, 'price');
        $metaDescription = \Illuminate\Support\Str::limit(
            strip_tags((string) ($product->excerpt ?: $product->content)),
            155
        );

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->title,
            'description' => \Illuminate\Support\Str::limit(strip_tags((string) ($product->excerpt ?: $product->content)), 200),
            'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand] : null,
            'review' => $rating > 0 ? [
                '@type' => 'Review',
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => $rating,
                    'bestRating' => '10',
                    'worstRating' => '1',
                ],
                'author' => ['@type' => 'Organization', 'name' => 'ZeroOneBit'],
            ] : null,
            'offers' => $product->amazon_link ? [
                '@type' => 'Offer',
                'url' => $product->amazon_link,
                'availability' => 'https://schema.org/InStock',
            ] : null,
            'image' => $product->thumbnail_url,
        ];
    @endphp

    @push('meta')
        <meta name="description" content="{{ $metaDescription }}">
        <meta property="og:type" content="article">
        <meta property="og:title" content="{{ $product->title }}">
        <meta property="og:description" content="{{ $metaDescription }}">
        @if($product->thumbnail_url)
            <meta property="og:image" content="{{ $product->thumbnail_url }}">
        @endif
        <script type="application/ld+json">{!! json_encode(array_filter($schema), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endpush

    <div
        class="hx-home gp-page"
        data-hx-product-group="{{ $group?->slug }}"
        style="--hx-accent: {{ $accent }}; --hx-accent-alt: {{ $accentAlt }}"
    >
        @include('home-sections.partials.gear-sprite', [
            'gearGroups' => [['artGroup' => $artGroup]],
        ])

        <article class="gp-article">
            <section class="gp-hero" aria-labelledby="gp-title">
                <div class="gp-hero__bg" aria-hidden="true">
                    <span class="gp-hero__orb gp-hero__orb--a"></span>
                    <span class="gp-hero__orb gp-hero__orb--b"></span>
                </div>

                <div class="hx-container gp-hero__inner">
                    <div class="gp-hero__media">
                        @if($product->thumbnail_url)
                            <img
                                src="{{ $product->thumbnail_url }}"
                                alt="{{ $product->title }}"
                                fetchpriority="high"
                                decoding="async"
                            >
                        @else
                            @include('home-sections.partials.gear-art', [
                                'group' => $artGroup,
                                'variant' => 'generic',
                                'color' => $typeColor,
                                'size' => 'lg',
                                'tilt' => false,
                            ])
                        @endif
                    </div>

                    <div class="gp-hero__info">
                        @if($group)
                            <a href="{{ $groupUrl }}" class="gp-back">
                                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                                {{ $group->name }} Archive
                            </a>
                        @endif

                        <div class="gp-badges">
                            @if($product->brand)
                                <span class="gp-badge gp-badge--brand">{{ strtoupper($product->brand) }}</span>
                            @endif

                            <span
                                class="gp-badge"
                                style="background:{{ $typeColor }}15;color:{{ $typeColor }};border-color:{{ $typeColor }}22"
                            >
                                {{ $typeName }}
                            </span>

                            @if($product->productCategory)
                                <span
                                    class="gp-badge"
                                    style="background:{{ $product->productCategory->color }}15;color:{{ $product->productCategory->color }};border-color:{{ $product->productCategory->color }}22"
                                >
                                    {{ $product->productCategory->name }}
                                </span>
                            @endif

                            @if($product->productTier)
                                <span
                                    class="gp-badge"
                                    style="background:{{ $product->productTier->color }}15;color:{{ $product->productTier->color }};border-color:{{ $product->productTier->color }}22"
                                >
                                    {{ $product->productTier->name }}
                                </span>
                            @endif
                        </div>

                        <h1 class="gp-hero__title" id="gp-title">{{ $product->title }}</h1>

                        @if($product->subtitle)
                            <p class="gp-hero__subtitle">{{ $product->subtitle }}</p>
                        @endif

                        @if($rating > 0)
                            <div class="gp-rating">
                                <span class="gp-rating__star" aria-hidden="true">★</span>
                                <strong>{{ number_format($rating, 1) }}</strong>
                                <span>/ 10 Expert Rating</span>
                            </div>
                        @endif

                        @if($price)
                            <div class="gp-price">
                                <span>Starting at</span>
                                <strong>{{ $price }}</strong>
                            </div>
                        @endif

                        <div class="gp-actions">
                            @if($product->amazon_link)
                                <a
                                    href="{{ route('out.redirect', $product) }}"
                                    class="hx-btn hx-btn--primary hx-btn--lg gp-buy"
                                    target="_blank"
                                    rel="nofollow sponsored noopener"
                                >
                                    <i class="fab fa-amazon" aria-hidden="true"></i>
                                    Check Price
                                </a>
                            @endif

                            @if(! empty($specs))
                                <a href="#specifications" class="hx-btn hx-btn--ghost hx-btn--lg">
                                    View Specs
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <div class="hx-container gp-layout">
                <main class="gp-main">
                    @if($product->content)
                        <section class="gp-section">
                            <h2 class="gp-section__title">In-Depth Review</h2>
                            <div class="post-content gp-prose">
                                {!! \App\Support\ArticleBody::forDisplay($product->content) !!}
                            </div>
                        </section>
                    @endif

                    @if(! empty($specs))
                        <section class="gp-section" id="specifications">
                            <h2 class="gp-section__title">Specifications</h2>
                            <dl class="gp-specs">
                                @foreach($specs as $key => $value)
                                    @if(is_scalar($value) && (string) $value !== '')
                                        <div class="gp-spec">
                                            <dt>{{ \Illuminate\Support\Str::headline($key) }}</dt>
                                            <dd>{{ $value }}</dd>
                                        </div>
                                    @endif
                                @endforeach
                            </dl>
                        </section>
                    @endif

                    @if($product->amazon_link)
                        <div class="gp-cta">
                            <div>
                                <span class="gp-cta__kicker">Best Deal</span>
                                <h2>Ready to buy?</h2>
                                <p>Check current price and availability on Amazon.</p>
                            </div>
                            <a
                                href="{{ route('out.redirect', $product) }}"
                                class="hx-btn hx-btn--primary hx-btn--lg gp-buy"
                                target="_blank"
                                rel="nofollow sponsored noopener"
                            >
                                <i class="fab fa-amazon" aria-hidden="true"></i>
                                View on Amazon
                            </a>
                        </div>
                    @endif

                    @if($prevRecord || $nextRecord)
                        <nav class="gp-prevnext" aria-label="More {{ $group?->name ?? 'gear' }}">
                            @if($prevRecord)
                                <a href="{{ $prevRecord->url() }}" class="gp-prevnext__item">
                                    <span>Previous</span>
                                    <strong>{{ $prevRecord->title }}</strong>
                                </a>
                            @else
                                <span></span>
                            @endif

                            @if($nextRecord)
                                <a href="{{ $nextRecord->url() }}" class="gp-prevnext__item gp-prevnext__item--next">
                                    <span>Next</span>
                                    <strong>{{ $nextRecord->title }}</strong>
                                </a>
                            @endif
                        </nav>
                    @endif
                </main>

                <aside class="gp-sidebar">
                    @if($related->count() > 0)
                        <div class="gp-card">
                            <h2 class="gp-card__title">Related Gear</h2>
                            <div class="gp-related">
                                @foreach($related->take(5) as $relatedProduct)
                                    @php
                                        $relatedColor = $relatedProduct->productType?->color ?? $accent;
                                        $relatedArtGroup = \App\Support\GearGroups::artGroupForType($relatedProduct->type);
                                        $relatedPrice = data_get($relatedProduct->specs, 'price');
                                    @endphp

                                    <a href="{{ $relatedProduct->url() }}" class="gp-related__item">
                                        <span class="gp-related__thumb">
                                            @if($relatedProduct->thumbnail_url)
                                                <img src="{{ $relatedProduct->thumbnail_url }}" alt="" loading="lazy" decoding="async">
                                            @else
                                                @include('home-sections.partials.gear-art', [
                                                    'group' => $relatedArtGroup,
                                                    'variant' => 'generic',
                                                    'color' => $relatedColor,
                                                    'size' => 'xs',
                                                    'tilt' => false,
                                                ])
                                            @endif
                                        </span>
                                        <span class="gp-related__info">
                                            @if($relatedProduct->brand)
                                                <span class="gp-related__brand">{{ $relatedProduct->brand }}</span>
                                            @endif
                                            <span class="gp-related__name">{{ $relatedProduct->title }}</span>
                                            @if($relatedPrice)
                                                <span class="gp-related__price">{{ $relatedPrice }}</span>
                                            @endif
                                        </span>
                                    </a>
                                @endforeach
                            </div>

                            @if($group)
                                <a href="{{ $groupUrl }}" class="gp-card__all">View all {{ $group->name }} →</a>
                            @endif
                        </div>
                    @endif

                    @if($product->productCategory || $product->productType || $product->productTier)
                        <div class="gp-card">
                            <h2 class="gp-card__title">Filed Under</h2>
                            <div class="gp-tags">
                                @if($product->productCategory)
                                    <a
                                        href="{{ $groupUrl }}?category_id={{ $product->productCategory->id }}"
                                        class="gp-tag"
                                        style="background:{{ $product->productCategory->color }}15;color:{{ $product->productCategory->color }};border-color:{{ $product->productCategory->color }}22"
                                    >
                                        {{ $product->productCategory->name }}
                                    </a>
                                @endif

                                @if($product->productType)
                                    <a
                                        href="{{ $groupUrl }}?type_id={{ $product->productType->id }}"
                                        class="gp-tag"
                                        style="background:{{ $product->productType->color }}15;color:{{ $product->productType->color }};border-color:{{ $product->productType->color }}22"
                                    >
                                        {{ $product->productType->name }}
                                    </a>
                                @endif

                                @if($product->productTier)
                                    <a
                                        href="{{ $groupUrl }}?tier_id={{ $product->productTier->id }}"
                                        class="gp-tag"
                                        style="background:{{ $product->productTier->color }}15;color:{{ $product->productTier->color }};border-color:{{ $product->productTier->color }}22"
                                    >
                                        {{ $product->productTier->name }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if($product->amazon_link)
                        <div class="gp-card gp-card--buy">
                            <h2 class="gp-card__title">Best Deal</h2>
                            <p>Get the current price and availability on Amazon.</p>
                            <a
                                href="{{ route('out.redirect', $product) }}"
                                class="hx-btn hx-btn--primary gp-buy"
                                target="_blank"
                                rel="nofollow sponsored noopener"
                            >
                                <i class="fab fa-amazon" aria-hidden="true"></i>
                                Shop Now
                            </a>
                        </div>
                    @endif

                    @if($group)
                        <div class="gp-card">
                            <h2 class="gp-card__title">{{ $group->name }}</h2>
                            <p>
                                Browse every {{ strtolower(\Illuminate\Support\Str::singular($group->name)) }} review,
                                filtered by type, brand, and budget.
                            </p>
                            <a href="{{ $groupUrl }}" class="hx-btn hx-btn--ghost">Browse {{ $group->name }}</a>
                        </div>
                    @endif
                </aside>
            </div>

            @if($similar->count() > 0)
                <section class="gp-similar">
                    <div class="hx-container">
                        <div class="gp-similar__head">
                            <h2>You May Also Like</h2>
                            @if($group)
                                <a href="{{ $groupUrl }}">View all {{ $group->name }} →</a>
                            @endif
                        </div>

                        <div class="hx-latest__grid">
                            @foreach($similar as $similarProduct)
                                @php
                                    $similarColor = $similarProduct->productType?->color ?? $accent;
                                    $similarArtGroup = \App\Support\GearGroups::artGroupForType($similarProduct->type);
                                    $similarType = $similarProduct->productType?->name
                                        ?? \App\Support\GearGroups::typeLabel($similarProduct->type);
                                @endphp

                                <article class="hx-latest-card" style="--hx-type: {{ $similarColor }}">
                                    <div class="hx-latest-card__media">
                                        @if($similarProduct->thumbnail_url)
                                            <img
                                                src="{{ $similarProduct->thumbnail_url }}"
                                                alt="{{ $similarProduct->title }}"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                        @else
                                            @include('home-sections.partials.gear-art', [
                                                'group' => $similarArtGroup,
                                                'variant' => 'generic',
                                                'color' => $similarColor,
                                                'size' => 'md',
                                                'tilt' => false,
                                            ])
                                        @endif
                                    </div>

                                    <div class="hx-latest-card__body">
                                        <span class="hx-type-chip">{{ $similarType }}</span>
                                        <h3 class="hx-latest-card__title">
                                            <a href="{{ $similarProduct->url() }}">{{ $similarProduct->title }}</a>
                                        </h3>
                                        @if($similarProduct->rating)
                                            <div class="hx-latest-card__meta">
                                                <span class="hx-latest-card__rating">
                                                    <span aria-hidden="true">★</span>
                                                    {{ number_format((float) $similarProduct->rating, 1) }}/10
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
        </article>
    </div>
</x-app-layout>
