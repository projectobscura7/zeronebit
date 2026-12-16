<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title') @yield('title') @elseif(request()->routeIs('search')) Search | {{ config('app.name') }} @else {{ config('app.name', 'ZeroOneBit') }} @endif</title>
    @if(request()->routeIs('search'))
        <meta name="description" content="Search ZeroOneBit camera, lens, and accessory reviews by type, brand, price, rating, and buy link.">
    @endif

    {{-- FOUC Prevention --}}
    <style id="critical-nav-css">
        .main-navigation ul { opacity: 0; visibility: hidden; }
        .nav-loaded .main-navigation ul { opacity: 1; visibility: visible; }
        .main-navigation ul li { display: inline-block; }
    </style>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

    @stack('meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/search-overlay.css') }}">
    <link rel="stylesheet" href="{{ asset('css/search-results.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/search-page.css') }}?v={{ filemtime(public_path('css/pages/search-page.css')) }}">
    @stack('styles')
    {{-- Header CSS loaded last to override any conflicts --}}
    <link rel="stylesheet" href="{{ asset('css/header.css') }}?v={{ time() }}">
    <script src="{{ asset('js/header.js') }}?v={{ time() }}" defer></script>
</head>
<body class="nav-loaded" x-data="{ navOpen: false, searchOpen: false }"
    @nav-close.window="navOpen = false"
    @keydown.window.cmd.k.prevent="searchOpen = true; $nextTick(() => document.querySelector('.search-modal-input')?.focus())"
    @keydown.window.ctrl.k.prevent="searchOpen = true; $nextTick(() => document.querySelector('.search-modal-input')?.focus())"
    @keydown.window.escape="searchOpen = false">

    {{-- Scroll Progress Bar --}}
    <div class="scroll-progress-bar" id="scrollProgressBar" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" aria-label="Reading progress"></div>

    {{-- Glassmorphism Header --}}
    <header class="header-navigation zn-site-header" role="banner">

        <div class="nav-container">
            {{-- Logo --}}
            <div class="header-left-group">
                <div class="site-branding">
                    <a href="{{ route('home') }}" class="logo site-logo" rel="home" aria-label="ZeroOneBit">
                        ZeroOneBit
                    </a>
                </div>
            </div>

            {{-- Desktop Navigation --}}
            <nav class="main-navigation" role="navigation" aria-label="Primary Navigation">
                <ul class="primary-menu">
                    {{-- Dynamic CMS Pages with auto-detected hierarchy --}}
                    @foreach($navPages as $navPage)
                        @php
                            $hasChildren = $navPage->children->isNotEmpty() || $navPage->slug === 'blog';
                            $isHomePage = in_array(strtolower(trim($navPage->slug, '/')), ['home', ''], true);
                            $pageGroup = $navGroups->firstWhere('slug', $navPage->slug);
                            $pageUrl = $isHomePage
                                ? route('home')
                                : ($pageGroup?->archiveUrl()
                                    ?? ($navPage->slug === 'blog' ? url('/blog') : $navPage->url()));
                            $isActive = $isHomePage
                                ? request()->routeIs('home')
                                : (request()->is(trim($navPage->slug, '/')) || request()->is(trim($navPage->slug, '/') . '/*'));

                            if (!$isActive && $pageGroup) {
                                $isActive = request()->fullUrlIs($pageUrl . '*');
                            }

                            // Highlight Blog when on any gear archive or blog page
                            if (!$isActive && $navPage->slug === 'blog') {
                                $isActive = request()->is('blog*')
                                    || request()->routeIs('gear.index')
                                    || request()->routeIs('products.show')
                                    || $navGroups->contains(fn ($group) => request()->is($group->slug . '*')
                                        || request()->fullUrlIs($group->archiveUrl() . '*'));
                            }
                        @endphp
                        <li class="{{ $hasChildren ? 'menu-item-has-children' : '' }} {{ $isActive ? 'current-menu-item' : '' }}">
                            <a href="{{ $pageUrl }}">
                                {{ $navPage->navigation_label ?? $navPage->title }}
                                @if($hasChildren)
                                    <svg class="submenu-arrow" viewBox="0 0 12 12"><polyline points="2,4 6,8 10,4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
                                @endif
                            </a>
                            @if($hasChildren && $navPage->slug === 'blog')
                            {{-- Blog Mega Menu --}}
                            <div class="mega-menu">
                                <div class="mega-row">
                                    @foreach($navGroups as $group)
                                        @php $grpRoute = $group->archiveUrl(); @endphp
                                        <div class="mega-col">
                                            <a href="{{ $grpRoute }}" class="mega-heading">{{ $group->name }}</a>
                                            @foreach($group->types->take(6) as $type)
                                                <a href="{{ $grpRoute }}?type_id={{ $type->id }}" class="mega-link">{{ $type->name }}</a>
                                            @endforeach
                                            <a href="{{ $grpRoute }}" class="mega-view-all">View All →</a>
                                        </div>
                                    @endforeach
                                    {{-- Quick Links --}}
                                    <div class="mega-col">
                                        <span class="mega-heading">Quick Links</span>
                                        @foreach($navGroups as $group)
                                            <a href="{{ $group->archiveUrl() }}" class="mega-link">{{ $group->name }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            @elseif($hasChildren)
                            <ul class="sub-menu">
                                @foreach($navPage->children as $child)
                                    @php
                                        $childGroup = $navGroups->firstWhere('slug', $child->slug);
                                        $childUrl = $childGroup?->archiveUrl() ?? $child->url();
                                        $childActive = request()->url() === $childUrl;
                                    @endphp
                                    <li class="{{ $childActive ? 'current-menu-item' : '' }}">
                                        <a href="{{ $childUrl }}">{{ $child->navigation_label ?? $child->title }}</a>
                                    </li>
                                @endforeach
                            </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>

            {{-- Desktop Search Button --}}
            <div class="header-right-group">
                <button class="header-search-btn" id="znHeaderSearchBtn"
                    aria-label="Open search"
                    @click="searchOpen = true; $nextTick(() => document.querySelector('.search-modal-input')?.focus())"
                >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                    </svg>
                    <span class="search-btn-label">Search…</span>
                    <kbd class="search-btn-kbd">⌘K</kbd>
                </button>
            </div>

            {{-- Mobile Controls --}}
            <div class="mobile-controls-group">
                <button class="mobile-search-toggle" aria-label="Open search"
                    @click="searchOpen = true; $nextTick(() => document.querySelector('.search-modal-input')?.focus())">
                    <i class="fas fa-search"></i>
                </button>
                <button class="mobile-menu-toggle" aria-label="Toggle navigation"
                    aria-expanded="false" aria-controls="mobile-menu"
                    @click="navOpen = !navOpen; $el.setAttribute('aria-expanded', navOpen)">
                    <span class="hamburger-icon" :class="{ 'is-active': navOpen }">
                        <span></span><span></span><span></span>
                    </span>
                </button>
            </div>
        </div>
    </header>

    {{-- Mobile Menu Overlay --}}
    <div class="mobile-menu-overlay" x-cloak x-show="navOpen" @click="navOpen = false" x-transition></div>

    {{-- Mobile Menu Panel --}}
    <div id="mobile-menu" class="mobile-menu-panel" x-cloak x-show="navOpen">
        <div class="mobile-menu-header">
            <span class="mobile-menu-title">Menu</span>
            <button class="mobile-menu-close" @click="navOpen = false" aria-label="Close menu">✕</button>
        </div>
        <nav class="mobile-nav-list" @click="navOpen = false">
            <a href="{{ route('home') }}" class="mobile-nav-item">Home</a>
            @foreach($navPages as $navPage)
                @php
                    $mobHome = in_array(strtolower(trim($navPage->slug, '/')), ['home', ''], true);
                    $mobGroup = $navGroups->firstWhere('slug', $navPage->slug);
                    $mobUrl = $mobHome
                        ? route('home')
                        : ($mobGroup?->archiveUrl()
                            ?? ($navPage->slug === 'blog' ? url('/blog') : $navPage->url()));
                @endphp
                <a href="{{ $mobUrl }}" class="mobile-nav-item">{{ $navPage->navigation_label ?? $navPage->title }}</a>
                @if($navPage->slug === 'blog')
                    @foreach($navGroups as $group)
                        <a href="{{ $group->archiveUrl() }}" class="mobile-nav-item mobile-nav-sub">{{ $group->name }}</a>
                    @endforeach
                @else
                    @foreach($navPage->children as $child)
                        @php
                            $mobChildGroup = $navGroups->firstWhere('slug', $child->slug);
                            $mobChildUrl = $mobChildGroup?->archiveUrl() ?? $child->url();
                        @endphp
                        <a href="{{ $mobChildUrl }}" class="mobile-nav-item mobile-nav-sub">{{ $child->navigation_label ?? $child->title }}</a>
                    @endforeach
                @endif
            @endforeach
        </nav>
    </div>

    {{-- Back to Top Button --}}
    <button class="back-to-top" id="backToTop" aria-label="Back to top" hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <polyline points="18 15 12 9 6 15"/>
        </svg>
    </button>

    {{-- Main Content --}}
    <main class="site-main">
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="site-footer" role="contentinfo">
        <div class="footer-aurora" aria-hidden="true">
            <span class="footer-aurora__orb footer-aurora__orb--green"></span>
            <span class="footer-aurora__orb footer-aurora__orb--cyan"></span>
            <span class="footer-aurora__orb footer-aurora__orb--gold"></span>
        </div>

        <div class="footer-inner">
            <div class="footer-brand">
                <a href="{{ route('home') }}" class="footer-logo" aria-label="ZeroOneBit">
                    ZeroOneBit
                </a>
                <p class="footer-brand__text">
                    Expert gear reviews, buying guides, and photography tips.
                    Helping creators find the perfect gear since 2025.
                </p>
                <a href="mailto:info@zeronebit.com" class="footer-mail">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                    info@zeronebit.com
                </a>
            </div>

            <div class="footer-columns">
                {{-- Every ProductGroup appears here automatically. --}}
                <div class="footer-section footer-section--gear">
                    <h3>Browse Gear</h3>
                    @foreach($navGroups as $group)
                        <a href="{{ $group->archiveUrl() }}">{{ $group->name }}</a>
                    @endforeach
                </div>

                @foreach($footerPages as $fp)
                    @php
                        $footerParentGroup = $navGroups->firstWhere('slug', $fp->slug);
                        $footerParentUrl = $footerParentGroup?->archiveUrl() ?? $fp->url();
                    @endphp
                    <div class="footer-section">
                        <h3>
                            <a href="{{ $footerParentUrl }}">{{ $fp->navigation_label ?? $fp->title }}</a>
                        </h3>
                        @foreach($fp->children as $child)
                            @php
                                $footerGroup = $navGroups->firstWhere('slug', $child->slug);
                                $ftUrl = $footerGroup?->archiveUrl() ?? $child->url();
                            @endphp
                            <a href="{{ $ftUrl }}">{{ $child->navigation_label ?? $child->title }}</a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; {{ date('Y') }} ZeroOneBit. All rights reserved. We may earn a commission from affiliate links.</p>
            <div class="footer-bottom__links">
                <a href="{{ route('home') }}">Home</a>
                <a href="/sitemap">Sitemap</a>
            </div>
        </div>
    </footer>

    {{-- Search Overlay --}}
    <div class="search-overlay" x-show="searchOpen" x-transition.opacity.duration.200ms
        @click.self="searchOpen = false"
        @search-close.window="searchOpen = false"
        x-effect="$el.style.pointerEvents = searchOpen ? 'auto' : 'none'"
    >
        @livewire('search-overlay')
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
