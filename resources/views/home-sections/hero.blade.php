@php
    $heroGroup = $gearGroups[0] ?? ['artGroup' => 'camera', 'accent' => '#00ff9d'];
    $heroArtGroup = $heroGroup['artGroup'] ?? 'camera';
    $heroAccent = $heroGroup['accent'] ?? '#00ff9d';
@endphp

<section class="hx-hero" data-hx-hero aria-labelledby="hx-hero-title">
    <div class="hx-hero__mesh" aria-hidden="true">
        <span class="hx-mesh hx-mesh--green" data-hx-mesh></span>
        <span class="hx-mesh hx-mesh--cyan" data-hx-mesh></span>
        <span class="hx-mesh hx-mesh--violet" data-hx-mesh></span>
        <span class="hx-mesh hx-mesh--gold" data-hx-mesh></span>
        <span class="hx-hero__grid"></span>
    </div>

    <canvas class="hx-hero__canvas" data-hx-ambient aria-hidden="true"></canvas>

    <div class="hx-container hx-hero__inner">
        <div class="hx-hero__copy">
            <span class="hx-hero__badge" data-hx-hero-item>
                <span class="hx-hero__badge-dot" aria-hidden="true"></span>
                Trusted Gear Reviews Since 2025
            </span>

            <h1 class="hx-hero__title" id="hx-hero-title">
                Find Your<br>
                <span class="hx-hero__accent">Perfect Gear</span>
            </h1>

            <p class="hx-hero__desc" data-hx-hero-item>
                Expert reviews of {{ number_format($totalProducts) }}+ {{ $gearLabel }}.
                We help you choose the right gear — and find the best price.
            </p>

            <form class="hx-search" action="{{ route('search') }}" method="GET" role="search" data-hx-hero-item>
                <label class="hx-visually-hidden" for="hx-hero-search">Search cameras, lenses and accessories</label>
                <div class="hx-search__field">
                    <svg class="hx-search__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="M21 21l-4.35-4.35"></path>
                    </svg>
                    <input
                        id="hx-hero-search"
                        type="text"
                        name="q"
                        placeholder="Search cameras, lenses, accessories..."
                        autocomplete="off"
                    >
                </div>
                <button type="submit" class="hx-btn hx-btn--primary">Search</button>
            </form>

            <div class="hx-hero__actions" data-hx-hero-item>
                <a href="{{ route('cameras.index') }}" class="hx-btn hx-btn--primary hx-btn--lg">
                    Browse Reviews <span aria-hidden="true">→</span>
                </a>
                <a href="#deals" class="hx-btn hx-btn--gold hx-btn--lg">
                    Today's Best Deals
                </a>
            </div>

            <div class="hx-hero__stats" data-hx-hero-item>
                <div class="hx-hero__stat">
                    <strong data-count="{{ $totalProducts }}">{{ number_format($totalProducts) }}</strong>
                    <span>Reviews</span>
                </div>

                @foreach($gearGroups as $gearGroup)
                    <div class="hx-hero__stat">
                        <strong data-count="{{ $gearGroup['reviewed'] }}">{{ number_format($gearGroup['reviewed']) }}</strong>
                        <span>{{ $gearGroup['groupName'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="hx-hero__stage" data-hx-hero-stage aria-hidden="true">
            <span class="hx-hero__ring hx-hero__ring--a"></span>
            <span class="hx-hero__ring hx-hero__ring--b"></span>
            <span class="hx-hero__ring hx-hero__ring--c"></span>

            <div class="hx-hero__gear">
                @include('home-sections.partials.gear-art', [
                    'group' => $heroArtGroup,
                    'variant' => 'generic',
                    'color' => $heroAccent,
                    'size' => 'xl',
                    'tilt' => false,
                ])
            </div>

            <div class="hx-hero__float hx-hero__float--a" data-hx-hero-float>
                @include('home-sections.partials.gear-art', [
                    'group' => 'lens',
                    'variant' => 'prime',
                    'color' => '#22d3ee',
                    'size' => 'sm',
                    'tilt' => false,
                ])
            </div>

            <div class="hx-hero__float hx-hero__float--b" data-hx-hero-float>
                @include('home-sections.partials.gear-art', [
                    'group' => 'accessory',
                    'variant' => 'filters',
                    'color' => '#a78bfa',
                    'size' => 'sm',
                    'tilt' => false,
                ])
            </div>

            <div class="hx-hero__float hx-hero__float--c" data-hx-hero-float>
                @include('home-sections.partials.gear-art', [
                    'group' => 'accessory',
                    'variant' => 'memory-cards',
                    'color' => '#facc15',
                    'size' => 'xs',
                    'tilt' => false,
                ])
            </div>
        </div>
    </div>

    <a class="hx-hero__scroll" href="#deals" aria-label="Skip to today's best deals">
        <span aria-hidden="true"></span>
    </a>
</section>
