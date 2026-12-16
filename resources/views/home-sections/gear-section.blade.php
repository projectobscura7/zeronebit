@php
    $types = $types ?? [];
    $categories = $categories ?? [];
    $tiers = $tiers ?? [];
    $archiveBase = $archiveBase ?? url('/');

    $slug = $slug ?? 'gear';
    $groupName = $groupName ?? \Illuminate\Support\Str::headline($slug);
    $artGroup = $artGroup ?? 'generic';
    $icon = $icon ?? 'fa-cube';

    $count = count($types);
    $accent = $accent ?? '#00ff9d';
    $accentAlt = $accentAlt ?? '#22d3ee';
    $artSide = $artSide ?? 'left';
    $sectionId = $sectionId ?? ($slug . '-categories');

    $kicker = $kicker ?? ($groupName . ' Finder');
    $titleLead = $titleLead ?? 'Find Your Perfect ';
    $titleAccent = $titleAccent ?? \Illuminate\Support\Str::singular($groupName);
    $subtitle = $subtitle ?? null;
    $ctaText = $ctaText ?? ('Open the full ' . strtolower($groupName) . ' archive with all filters.');
    $ctaLabel = $ctaLabel ?? ('Browse All ' . $groupName);

    $categoriesForType = [];
    foreach (array_keys($types) as $key) {
        $categoriesForType[$key] = [];
    }

    $typeIdToKey = [];
    foreach ($types as $key => $type) {
        $typeIdToKey[$type['id']] = $key;
    }

    foreach ($categories as $category) {
        if (! empty($category['product_type_id']) && isset($typeIdToKey[$category['product_type_id']])) {
            $categoriesForType[$typeIdToKey[$category['product_type_id']]][] = $category;
        } else {
            foreach (array_keys($types) as $key) {
                $categoriesForType[$key][] = $category;
            }
        }
    }

    $slides = $count > 1 ? array_merge($types, $types) : $types;
@endphp

<section
    class="hx-section hx-gear-section hx-gear-section--{{ $slug }}"
    id="{{ $sectionId }}"
    aria-labelledby="{{ $sectionId }}-title"
    data-hx-group="{{ $slug }}"
    style="--hx-accent: {{ $accent }}; --hx-accent-alt: {{ $accentAlt }}"
>
    <div class="hx-gear-section__bg" aria-hidden="true">
        <span class="hx-gear-section__orb hx-gear-section__orb--a"></span>
        <span class="hx-gear-section__orb hx-gear-section__orb--b"></span>
    </div>

    <div class="hx-container">
        @include('home-sections.partials.section-heading', [
            'kicker' => $kicker,
            'titleLead' => $titleLead,
            'titleAccent' => $titleAccent,
            'subtitle' => $subtitle,
            'headingId' => $sectionId . '-title',
        ])

        <div class="hx-stats" role="list">
            <div class="hx-stats__item" role="listitem">
                <strong>{{ count($types) }}</strong>
                <span>Types</span>
            </div>
            <span class="hx-stats__divider" aria-hidden="true"></span>
            <div class="hx-stats__item" role="listitem">
                <strong>{{ count($categories) }}</strong>
                <span>Categories</span>
            </div>
            <span class="hx-stats__divider" aria-hidden="true"></span>
            <div class="hx-stats__item" role="listitem">
                <strong>{{ count($tiers) }}</strong>
                <span>Tiers</span>
            </div>
            <span class="hx-stats__divider" aria-hidden="true"></span>
            <div class="hx-stats__item" role="listitem">
                <strong data-count="{{ $reviewed }}">{{ number_format($reviewed) }}</strong>
                <span>Reviewed</span>
            </div>
        </div>

        @if($count === 0)
            @include('home-sections.partials.empty-state', [
                'message' => 'We are still building the ' . strtolower(\Illuminate\Support\Str::singular($groupName)) . ' collection — check back soon.',
            ])
        @else
            <div class="hx-carousel" data-hx-carousel data-hx-count="{{ $count }}">
                @if($count > 1)
                    <div class="hx-carousel__controls">
                        <button type="button" class="hx-icon-btn" data-hx-prev aria-label="Previous {{ strtolower(\Illuminate\Support\Str::singular($groupName)) }} type">
                            <span aria-hidden="true">‹</span>
                        </button>
                        <button type="button" class="hx-icon-btn" data-hx-next aria-label="Next {{ strtolower(\Illuminate\Support\Str::singular($groupName)) }} type">
                            <span aria-hidden="true">›</span>
                        </button>
                        <button type="button" class="hx-pause-btn" data-hx-pause aria-pressed="false" aria-label="Pause slideshow">
                            <span data-hx-pause-label>Pause</span>
                        </button>
                    </div>

                    <div class="hx-carousel__indicators" role="group" aria-label="{{ $groupName }} types">
                        @foreach($types as $index => $type)
                            <button
                                type="button"
                                class="hx-chip"
                                data-hx-goto="{{ $index }}"
                                style="--hx-chip-a: {{ $type['color'] ?? $accent }}"
                            >
                                {{ $type['label'] }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="hx-carousel__viewport" data-hx-viewport>
                    <div class="hx-carousel__track" data-hx-track>
                        @foreach($slides as $index => $type)
                            @php
                                $isClone = $index >= $count;
                                $realKey = $count > 0 ? $index % $count : 0;
                                $typeColor = $type['color'] ?? $accent;
                                $typeCategories = $categoriesForType[$realKey] ?? [];
                            @endphp

                            <div class="hx-slide {{ $artSide === 'right' ? 'hx-slide--flip' : '' }}" @if($isClone) aria-hidden="true" @endif>
                                <article class="hx-gear-card" style="--hx-type: {{ $typeColor }}">
                                    <div class="hx-gear-card__art">
                                        <span class="hx-gear-card__halo" aria-hidden="true"></span>
                                        @include('home-sections.partials.gear-art', [
                                            'group' => $artGroup,
                                            'variant' => $type['cssKey'] ?? 'generic',
                                            'color' => $typeColor,
                                            'size' => 'lg',
                                        ])
                                    </div>

                                    <div class="hx-gear-card__body">
                                        <span class="hx-gear-card__index" aria-hidden="true">
                                            {{ str_pad((string) ($realKey + 1), 2, '0', STR_PAD_LEFT) }}
                                        </span>

                                        <h3 class="hx-gear-card__title">{{ $type['label'] }}</h3>

                                        @if(! empty($type['desc']))
                                            <p class="hx-gear-card__desc">{{ $type['desc'] }}</p>
                                        @endif

                                        @if(! empty($typeCategories))
                                            <div class="hx-gear-card__tags">
                                                @foreach(array_slice($typeCategories, 0, 4) as $category)
                                                    <a
                                                        href="{{ $archiveBase }}?type_id={{ $type['id'] }}&category_id={{ $category['id'] }}"
                                                        class="hx-tag"
                                                        style="--hx-tag: {{ $category['color'] }}"
                                                        @if($isClone) tabindex="-1" @endif
                                                    >
                                                        {{ $category['label'] }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif

                                        @if(! empty($tiers))
                                            <div class="hx-gear-card__tiers">
                                                <span class="hx-gear-card__label">Budget tiers</span>
                                                <div class="hx-gear-card__tier-row">
                                                    @foreach($tiers as $tier)
                                                        <a
                                                            href="{{ $archiveBase }}?tier_id={{ $tier['id'] }}"
                                                            class="hx-tier"
                                                            style="--hx-tag: {{ $tier['color'] }}"
                                                            @if($isClone) tabindex="-1" @endif
                                                        >
                                                            {{ $tier['label'] }}
                                                        </a>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif

                                        <a
                                            href="{{ $archiveBase }}?type_id={{ $type['id'] }}"
                                            class="hx-btn hx-btn--ghost hx-gear-card__cta"
                                            @if($isClone) tabindex="-1" @endif
                                        >
                                            View All {{ $type['label'] }}
                                            <span aria-hidden="true">→</span>
                                        </a>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>
                </div>

                <p class="hx-visually-hidden" aria-live="polite" data-hx-live></p>
            </div>
        @endif

        <div class="hx-cta-strip" data-hx-reveal>
            <span class="hx-cta-strip__icon" aria-hidden="true">
                <i class="fas {{ $icon }}"></i>
            </span>
            <div class="hx-cta-strip__text">
                <h3>Want to browse everything?</h3>
                <p>{{ $ctaText }}</p>
            </div>
            <a href="{{ $archiveBase }}" class="hx-btn hx-btn--primary">
                {{ $ctaLabel }}
                <span aria-hidden="true">→</span>
            </a>
        </div>
    </div>
</section>
