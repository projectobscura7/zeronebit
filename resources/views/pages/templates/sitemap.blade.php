<x-app-layout>
    @section('title', $page->meta_title ?? $page->title.' | ZeroOneBit')

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/pages/sitemap.css') }}?v={{ filemtime(public_path('css/pages/sitemap.css')) }}">
    @endpush

    @push('meta')
        <meta name="description" content="{{ $page->meta_description ?? 'A complete index of ZeroOneBit reviews, buying guides, and site pages.' }}">
        <meta property="og:title" content="{{ $page->meta_title ?? $page->title.' | ZeroOneBit' }}">
        <meta property="og:description" content="{{ $page->meta_description ?? 'A complete index of ZeroOneBit reviews, buying guides, and site pages.' }}">
        <meta property="og:type" content="website">
    @endpush

    @php
        $groups = \App\Models\ProductGroup::withCount('products')
            ->with(['types' => fn ($query) => $query->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $totalProducts = \App\Models\Product::count();
        $totalTypes = \App\Models\ProductType::count();
        $totalCategories = \App\Models\ProductCategory::count();
        $totalPages = \App\Models\Page::where('status', 'published')->count();

        $groupAccents = [
            'cameras' => '#00ff9d',
            'lenses' => '#22d3ee',
            'accessories' => '#facc15',
        ];

        $groupIcons = [
            'cameras' => 'fa-camera',
            'lenses' => 'fa-camera-retro',
            'accessories' => 'fa-box-open',
        ];

        $groupDescriptions = [
            'cameras' => 'Bodies, sensors, and systems for every kind of photographer.',
            'lenses' => 'Primes, zooms, macro, and specialty glass.',
            'accessories' => 'Support, storage, lighting, audio, and more.',
        ];

        $panels = [
            [
                'eyebrow' => 'Learn',
                'title' => 'Resources',
                'icon' => 'fa-book-open',
                'color' => '#00ff9d',
                'links' => [
                    ['label' => 'About ZeroOneBit', 'url' => url('/about')],
                    ['label' => 'Buying Guide', 'url' => url('/buying-guide')],
                    ['label' => 'Comparisons', 'url' => url('/comparisons')],
                    ['label' => 'Photography Tips', 'url' => url('/photography-tips')],
                    ['label' => 'Gear Reviews', 'url' => url('/gear-reviews')],
                ],
            ],
            [
                'eyebrow' => 'Trust',
                'title' => 'Legal',
                'icon' => 'fa-shield-halved',
                'color' => '#22d3ee',
                'links' => [
                    ['label' => 'Terms of Service', 'url' => url('/terms-of-service')],
                    ['label' => 'Privacy Policy', 'url' => url('/privacy-policy')],
                    ['label' => 'Cookie Policy', 'url' => url('/cookie-policy')],
                ],
            ],
            [
                'eyebrow' => 'Discover',
                'title' => 'Blog & reviews',
                'icon' => 'fa-newspaper',
                'color' => '#facc15',
                'links' => [
                    ['label' => 'Photography Blog', 'url' => url('/blog')],
                    ['label' => 'Latest Reviews', 'url' => route('reviews')],
                    ['label' => 'Camera Reviews', 'url' => url('/cameras')],
                    ['label' => 'Lens Reviews', 'url' => url('/lenses')],
                    ['label' => 'Accessory Reviews', 'url' => url('/accessories')],
                ],
            ],
        ];
    @endphp

    <div class="sitemap-page" id="sitemap-top">
        <section class="sitemap-hero">
            <div class="sitemap-aurora" aria-hidden="true">
                <span class="sitemap-aurora__orb sitemap-aurora__orb--green"></span>
                <span class="sitemap-aurora__orb sitemap-aurora__orb--cyan"></span>
                <span class="sitemap-aurora__orb sitemap-aurora__orb--gold"></span>
            </div>

            <div class="sitemap-container sitemap-hero__inner">
                <nav class="sitemap-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Home</a>
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    <span aria-current="page">Sitemap</span>
                </nav>

                <p class="sitemap-kicker"><span class="sitemap-kicker__dot" aria-hidden="true"></span> Site index</p>
                <h1 class="sitemap-title">Sitemap</h1>
                <p class="sitemap-subtitle">Every review, guide, and page on ZeroOneBit, arranged so you can find the right place to start.</p>

                <div class="sitemap-stats" aria-label="Site statistics">
                    <span><strong>{{ number_format($totalProducts) }}</strong> reviews</span>
                    <span><strong>{{ $groups->count() }}</strong> gear groups</span>
                    <span><strong>{{ $totalTypes }}</strong> types</span>
                    <span><strong>{{ $totalPages }}</strong> pages</span>
                </div>
            </div>
        </section>

        <section class="sitemap-body">
            <div class="sitemap-container">
                <div class="sitemap-section-heading">
                    <p class="sitemap-eyebrow">Browse gear</p>
                    <h2>Start with a gear group</h2>
                    <p>Jump into a gear archive, or narrow it down by type.</p>
                </div>

                <div class="sitemap-groups">
                    @foreach ($groups as $group)
                        @php
                            $accent = $groupAccents[$group->slug] ?? '#a78bfa';
                            $icon = $groupIcons[$group->slug] ?? 'fa-layer-group';
                            $description = $group->description ?: ($groupDescriptions[$group->slug] ?? 'Explore the full '.strtolower($group->name).' archive.');
                        @endphp
                        <article class="sitemap-group" style="--sg-accent: {{ $accent }}">
                            <div class="sitemap-group__top">
                                <span class="sitemap-group__icon"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span>
                                <span class="sitemap-group__count">{{ number_format($group->products_count) }} reviews</span>
                            </div>
                            <h3>{{ $group->name }}</h3>
                            <p>{{ $description }}</p>

                            @if ($group->types->isNotEmpty())
                                <div class="sitemap-types" aria-label="{{ $group->name }} types">
                                    @foreach ($group->types as $type)
                                        <a href="{{ $group->archiveUrl() }}?type_id={{ $type->id }}">{{ $type->name }}</a>
                                    @endforeach
                                </div>
                            @endif

                            <a href="{{ $group->archiveUrl() }}" class="sitemap-group__all">
                                All {{ strtolower($group->name) }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        </article>
                    @endforeach
                </div>

                <div class="sitemap-panels">
                    @foreach ($panels as $panel)
                        <section class="sitemap-panel" style="--sp-accent: {{ $panel['color'] }}">
                            <div class="sitemap-panel__head">
                                <span class="sitemap-panel__icon"><i class="fa-solid {{ $panel['icon'] }}" aria-hidden="true"></i></span>
                                <div>
                                    <p class="sitemap-eyebrow">{{ $panel['eyebrow'] }}</p>
                                    <h2>{{ $panel['title'] }}</h2>
                                </div>
                            </div>
                            <ul>
                                @foreach ($panel['links'] as $link)
                                    <li>
                                        <a href="{{ $link['url'] }}">
                                            <span>{{ $link['label'] }}</span>
                                            <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>

                <section class="sitemap-xml">
                    <div class="sitemap-xml__copy">
                        <span class="sitemap-xml__icon"><i class="fa-solid fa-code" aria-hidden="true"></i></span>
                        <div>
                            <p class="sitemap-eyebrow">For search engines &amp; power users</p>
                            <h2>Need every URL?</h2>
                            <p>The machine-readable XML sitemap lists every product, category, gear archive, and page. Use it for crawlers, audits, or a complete link inventory.</p>
                        </div>
                    </div>
                    <div class="sitemap-xml__actions">
                        <a href="{{ route('search') }}" class="sitemap-btn sitemap-btn--ghost">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Search reviews
                        </a>
                        <a href="{{ url('/sitemap.xml') }}" class="sitemap-btn sitemap-btn--primary" target="_blank" rel="noopener">
                            <i class="fa-solid fa-code" aria-hidden="true"></i> XML sitemap
                        </a>
                    </div>
                </section>

                @if ($page->content)
                    <div class="sitemap-extra">
                        {!! \Illuminate\Support\Str::markdown($page->content) !!}
                    </div>
                @endif

                <div class="sitemap-foot">
                    <span>{{ number_format($totalCategories) }} product categories · {{ number_format($totalTypes) }} gear types</span>
                    <a href="#sitemap-top">Back to top <i class="fa-solid fa-arrow-up" aria-hidden="true"></i></a>
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
