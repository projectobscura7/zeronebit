<section class="hx-section hx-budget" aria-labelledby="hx-budget-title">
    <div class="hx-container">
        @include('home-sections.partials.section-heading', [
            'kicker' => 'By Budget',
            'titleLead' => 'Find Gear for ',
            'titleAccent' => 'Your Budget',
            'subtitle' => 'Top-rated products with active deals in every price range.',
            'headingId' => 'hx-budget-title',
        ])

        <div class="hx-budget__grid">
            @foreach(['budget' => 'Under $500', 'mid' => '$500 – $1,500', 'premium' => '$1,500+'] as $key => $label)
                @php
                    $columnPicks = collect($budgetPicks[$key] ?? [])->take(4);
                @endphp

                <div class="hx-budget__lane">
                    <header class="hx-budget__lane-head">
                        <h3>{{ $label }}</h3>
                        <span>{{ $columnPicks->count() }} picks</span>
                    </header>

                    <div class="hx-budget__list">
                        @forelse($columnPicks as $bp)
                            @php
                                $rowColor = $bp->productType?->color
                                    ?? \App\Support\GearGroups::accentForType($bp->type);
                                $rowType = \App\Support\GearGroups::typeLabel($bp->type);
                            @endphp

                            <div class="hx-budget-row" data-hx-reveal style="--hx-type: {{ $rowColor }}">
                                <span class="hx-budget-row__dot" aria-hidden="true"></span>

                                <div class="hx-budget-row__main">
                                    <span class="hx-budget-row__type">{{ $rowType }}</span>
                                    <h4 class="hx-budget-row__title">
                                        <a href="{{ $bp->url() }}">{{ $bp->title }}</a>
                                    </h4>
                                </div>

                                <span class="hx-budget-row__rating">
                                    {{ number_format((float) $bp->rating, 1) }}
                                    <span aria-hidden="true">★</span>
                                </span>

                                @if($bp->amazon_link)
                                    <a
                                        class="hx-budget-row__deal"
                                        href="{{ $bp->amazon_link }}"
                                        target="_blank"
                                        rel="nofollow sponsored noopener"
                                        aria-label="Check price for {{ $bp->title }} on Amazon"
                                    >
                                        <i class="fab fa-amazon" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </div>
                        @empty
                            @include('home-sections.partials.empty-state', [
                                'message' => 'No picks in this range yet.',
                            ])
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
