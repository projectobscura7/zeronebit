@if($topPicks->isNotEmpty())
    <section class="hx-section hx-top" id="deals" aria-labelledby="hx-deals-title">
        <div class="hx-container">
            @include('home-sections.partials.section-heading', [
                'kicker' => 'Trending Now',
                'titleLead' => 'Top Picks with ',
                'titleAccent' => 'Best Prices',
                'subtitle' => 'Highest-rated gear with active Amazon deals — updated daily.',
                'headingId' => 'hx-deals-title',
            ])

            <div class="hx-top__grid">
                @foreach($topPicks as $p)
                    @php
                        $typeGroup = \App\Support\GearGroups::artGroupForType($p->type);
                        $typeColor = $p->productType?->color
                            ?? \App\Support\GearGroups::accentForType($p->type);
                    @endphp

                    <article
                        class="hx-top-card {{ $loop->first ? 'hx-top-card--featured' : '' }}"
                        style="--hx-type: {{ $typeColor }}"
                        data-hx-tilt
                        data-hx-reveal
                    >
                        <div class="hx-top-card__inner">
                            <div class="hx-top-card__media">
                                @if($p->thumbnail_url)
                                    <img
                                        src="{{ $p->thumbnail_url }}"
                                        alt="{{ $p->title }}"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                @else
                                    @include('home-sections.partials.gear-art', [
                                        'group' => $typeGroup,
                                        'variant' => 'generic',
                                        'color' => $typeColor,
                                        'size' => 'md',
                                        'tilt' => false,
                                    ])
                                @endif

                                <span class="hx-top-card__rating">
                                    {{ number_format((float) $p->rating, 1) }}
                                    <span aria-hidden="true">★</span>
                                </span>
                            </div>

                            <div class="hx-top-card__body">
                                @if($p->brand)
                                    <span class="hx-top-card__brand">{{ $p->brand }}</span>
                                @endif

                                <h3 class="hx-top-card__title">
                                    <a class="hx-stretched-link" href="{{ $p->url() }}">{{ $p->title }}</a>
                                </h3>

                                @if($p->amazon_link)
                                    <a
                                        class="hx-top-card__deal"
                                        href="{{ $p->amazon_link }}"
                                        target="_blank"
                                        rel="nofollow sponsored noopener"
                                        aria-label="Check price for {{ $p->title }} on Amazon"
                                    >
                                        <i class="fab fa-amazon" aria-hidden="true"></i>
                                        Check Price
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
