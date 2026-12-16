@if($latestReviews->isNotEmpty())
    <section class="hx-section hx-latest" aria-labelledby="hx-latest-title">
        <div class="hx-container">
            @include('home-sections.partials.section-heading', [
                'kicker' => 'Fresh Reviews',
                'titleLead' => 'Latest ',
                'titleAccent' => 'Reviews',
                'headingId' => 'hx-latest-title',
            ])

            <div class="hx-latest__grid">
                @foreach($latestReviews as $p)
                    @php
                        $typeGroup = \App\Support\GearGroups::artGroupForType($p->type);
                        $typeColor = $p->productType?->color
                            ?? \App\Support\GearGroups::accentForType($p->type);
                        $typeName = $p->productType?->name
                            ?? \App\Support\GearGroups::typeLabel($p->type);
                    @endphp

                    <article class="hx-latest-card" style="--hx-type: {{ $typeColor }}" data-hx-reveal>
                        <div class="hx-latest-card__media">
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
                        </div>

                        <div class="hx-latest-card__body">
                            <span class="hx-type-chip">{{ $typeName }}</span>

                            <h3 class="hx-latest-card__title">
                                <a href="{{ $p->url() }}">{{ $p->title }}</a>
                            </h3>

                            <div class="hx-latest-card__meta">
                                <span class="hx-latest-card__rating">
                                    <span aria-hidden="true">★</span>
                                    {{ number_format((float) $p->rating, 1) }}
                                </span>

                                @if($p->amazon_link)
                                    <a
                                        class="hx-latest-card__deal"
                                        href="{{ $p->amazon_link }}"
                                        target="_blank"
                                        rel="nofollow sponsored noopener"
                                        aria-label="View deal for {{ $p->title }} on Amazon"
                                    >
                                        <i class="fab fa-amazon" aria-hidden="true"></i>
                                        View Deal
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
