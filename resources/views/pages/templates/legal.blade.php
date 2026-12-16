<x-app-layout>
    @section('title', $page->meta_title ?? $page->title.' | ZeroOneBit')

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/pages/legal.css') }}?v={{ filemtime(public_path('css/pages/legal.css')) }}">
    @endpush

    @push('meta')
        <meta name="description" content="{{ $page->meta_description ?? 'ZeroOneBit legal information.' }}">
        <meta property="og:title" content="{{ $page->meta_title ?? $page->title.' | ZeroOneBit' }}">
        <meta property="og:description" content="{{ $page->meta_description ?? 'ZeroOneBit legal information.' }}">
        <meta property="og:type" content="article">
    @endpush

    @php
        $rawContent = (string) $page->content;
        $updated = '4 November 2026';

        if (preg_match('/<strong>\s*Last updated:\s*<\/strong>\s*([^<]+)/i', $rawContent, $dateMatch)) {
            $updated = trim(html_entity_decode($dateMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        // The date lives in the hero; keep the article body clean.
        $rawContent = preg_replace('/^\s*<p>\s*<strong>\s*Last updated:\s*<\/strong>.*?<\/p>/is', '', $rawContent, 1);

        $toc = [];
        $usedIds = [];

        $content = preg_replace_callback('/<h2\b([^>]*)>(.*?)<\/h2>/is', function (array $match) use (&$toc, &$usedIds) {
            $text = trim(html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $base = \Illuminate\Support\Str::slug($text) ?: 'section';
            $id = $base;
            $suffix = 2;

            while (in_array($id, $usedIds, true)) {
                $id = $base.'-'.$suffix;
                $suffix++;
            }

            $usedIds[] = $id;
            $toc[] = ['id' => $id, 'text' => $text];

            return '<h2'.$match[1].' id="'.$id.'">'.$match[2].'</h2>';
        }, $rawContent);

        $readingMinutes = max(1, (int) ceil(str_word_count(strip_tags($content)) / 220));

        $documents = [
            ['slug' => 'privacy-policy', 'label' => 'Privacy Policy', 'icon' => 'fa-user-shield'],
            ['slug' => 'terms-of-service', 'label' => 'Terms of Service', 'icon' => 'fa-scale-balanced'],
            ['slug' => 'cookie-policy', 'label' => 'Cookie Policy', 'icon' => 'fa-cookie-bite'],
        ];

        $currentDocument = collect($documents)->firstWhere('slug', $page->slug);
        $heroIcon = $currentDocument['icon'] ?? 'fa-file-shield';

        $subtitle = match ($page->slug) {
            'privacy-policy' => 'How we collect, use, and protect your personal information.',
            'terms-of-service' => 'The rules, responsibilities, and disclosures that apply when you use ZeroOneBit.',
            'cookie-policy' => 'What cookies we use, why they matter, and how you stay in control.',
            default => 'Clear information about how ZeroOneBit operates.',
        };
    @endphp

    <div class="lp-page" id="lp-top">
        <section class="lp-hero">
            <div class="lp-aurora" aria-hidden="true">
                <span class="lp-aurora__orb lp-aurora__orb--green"></span>
                <span class="lp-aurora__orb lp-aurora__orb--cyan"></span>
                <span class="lp-aurora__orb lp-aurora__orb--gold"></span>
            </div>

            <div class="lp-container lp-hero__inner">
                <nav class="lp-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Home</a>
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    <span>Legal</span>
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    <span aria-current="page">{{ $page->title }}</span>
                </nav>

                <div class="lp-hero__grid">
                    <div class="lp-hero__copy">
                        <p class="lp-kicker"><span class="lp-kicker__dot" aria-hidden="true"></span> Legal &amp; transparency</p>
                        <h1 class="lp-title">{{ $page->title }}</h1>
                        <p class="lp-subtitle">{{ $subtitle }}</p>

                        <div class="lp-meta" aria-label="Document details">
                            <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> Updated {{ $updated }}</span>
                            <span><i class="fa-regular fa-clock" aria-hidden="true"></i> {{ $readingMinutes }} min read</span>
                            <span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> ZeroOneBit</span>
                        </div>
                    </div>

                    <div class="lp-hero__badge" aria-hidden="true">
                        <span class="lp-hero__ring lp-hero__ring--one"></span>
                        <span class="lp-hero__ring lp-hero__ring--two"></span>
                        <span class="lp-hero__icon"><i class="fa-solid {{ $heroIcon }}"></i></span>
                    </div>
                </div>
            </div>
        </section>

        <section class="lp-body">
            <div class="lp-container lp-layout">
                <aside class="lp-sidebar">
                    <nav class="lp-card lp-doc-nav" aria-label="Legal documents">
                        <p class="lp-card__eyebrow">Legal documents</p>
                        @foreach ($documents as $document)
                            @php $isCurrent = $page->slug === $document['slug']; @endphp
                            <a href="{{ url($document['slug']) }}"
                               class="lp-doc-link{{ $isCurrent ? ' is-active' : '' }}"
                               @if ($isCurrent) aria-current="page" @endif>
                                <span class="lp-doc-link__icon"><i class="fa-solid {{ $document['icon'] }}" aria-hidden="true"></i></span>
                                <span class="lp-doc-link__label">{{ $document['label'] }}</span>
                                <i class="fa-solid fa-arrow-right lp-doc-link__arrow" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </nav>

                    @if ($toc !== [])
                        <nav class="lp-card lp-toc" aria-label="On this page">
                            <p class="lp-card__eyebrow">On this page</p>
                            <ol class="lp-toc__list">
                                @foreach ($toc as $index => $item)
                                    <li>
                                        <a href="#{{ $item['id'] }}" @class(['is-active' => $loop->first]) @if ($loop->first) aria-current="true" @endif>
                                            <span class="lp-toc__num">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                            <span>{{ $item['text'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ol>
                        </nav>
                    @endif

                    <div class="lp-card lp-help">
                        <span class="lp-help__icon"><i class="fa-regular fa-envelope" aria-hidden="true"></i></span>
                        <p class="lp-help__title">Questions about this policy?</p>
                        <p class="lp-help__text">Email us and we’ll point you to the right place.</p>
                        <a href="mailto:info@zeronebit.com" class="lp-help__link">info@zeronebit.com</a>
                    </div>
                </aside>

                <div class="lp-main">
                    <nav class="lp-mobile-docs" aria-label="Legal documents">
                        @foreach ($documents as $document)
                            @php $isCurrent = $page->slug === $document['slug']; @endphp
                            <a href="{{ url($document['slug']) }}" class="{{ $isCurrent ? 'is-active' : '' }}" @if ($isCurrent) aria-current="page" @endif>
                                <i class="fa-solid {{ $document['icon'] }}" aria-hidden="true"></i>
                                <span>{{ $document['label'] }}</span>
                            </a>
                        @endforeach
                    </nav>

                    @if ($toc !== [])
                        <details class="lp-mobile-toc">
                            <summary>
                                <span>On this page</span>
                                <span class="lp-mobile-toc__count">{{ count($toc) }} sections</span>
                                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                            </summary>
                            <ol>
                                @foreach ($toc as $index => $item)
                                    <li><a href="#{{ $item['id'] }}">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}. {{ $item['text'] }}</a></li>
                                @endforeach
                            </ol>
                        </details>
                    @endif

                    <article class="lp-article">
                        <div class="lp-article__top">
                            <span class="lp-article__label"><i class="fa-solid {{ $heroIcon }}" aria-hidden="true"></i> {{ $page->title }}</span>
                            <span class="lp-article__updated">Last updated {{ $updated }}</span>
                        </div>

                        <div class="lp-content">
                            {!! $content !!}
                        </div>

                        <footer class="lp-article__footer">
                            <p>This document is reviewed periodically. If anything is unclear, contact <a href="mailto:info@zeronebit.com">info@zeronebit.com</a>.</p>
                            <a href="#lp-top" class="lp-backtop">Back to top <i class="fa-solid fa-arrow-up" aria-hidden="true"></i></a>
                        </footer>
                    </article>
                </div>
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            (() => {
                const links = Array.from(document.querySelectorAll('.lp-toc a[href^="#"], .lp-mobile-toc a[href^="#"]'));
                const headings = Array.from(document.querySelectorAll('.lp-content h2[id]'));

                if (!links.length || !headings.length || !('IntersectionObserver' in window)) {
                    return;
                }

                const visible = new Set();
                let currentActive = headings[0]?.id ?? null;

                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            visible.add(entry.target.id);
                        } else {
                            visible.delete(entry.target.id);
                        }
                    });

                    const visibleActive = headings.find((heading) => visible.has(heading.id))?.id;

                    if (visibleActive) {
                        currentActive = visibleActive;
                    }

                    links.forEach((link) => {
                        const isActive = Boolean(currentActive && link.getAttribute('href') === `#${currentActive}`);
                        link.classList.toggle('is-active', isActive);

                        if (isActive) {
                            link.setAttribute('aria-current', 'true');
                        } else {
                            link.removeAttribute('aria-current');
                        }
                    });
                }, { rootMargin: '-20% 0px -65% 0px', threshold: [0, 1] });

                headings.forEach((heading) => observer.observe(heading));
            })();
        </script>
    @endpush
</x-app-layout>
