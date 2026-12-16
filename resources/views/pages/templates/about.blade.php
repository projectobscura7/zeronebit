<x-app-layout>
    @push('styles') <link rel="stylesheet" href="{{ asset('css/pages/about.css') }}"> @endpush
    @push('meta')
        <title>{{ $page->meta_title ?? $page->title }} | ZeroOneBit</title>
        <meta name="description" content="{{ $page->meta_description ?? 'Your trusted guide to professional photography equipment.' }}">
    @endpush

    <div class="about-page">

        <section class="abt-hero">
            <div class="abt-container">
                <h1 class="abt-title">{{ $page->title }}</h1>
                <p class="abt-subtitle">Your trusted guide to the world of professional photography equipment</p>
            </div>
        </section>

        <section class="abt-story">
            <div class="abt-container">
                <div class="abt-story-grid">
                    <div class="abt-story-text">
                        <h2>Our Story</h2>
                        <p>ZeroOneBit was born from a passion for photography and a desire to help fellow photographers make informed decisions about their equipment investments.</p>
                        <p>What started as a personal quest to find the perfect camera has evolved into a comprehensive resource for photographers of all levels. We understand that choosing the right camera equipment can be overwhelming, with countless options, technical specifications, and price points to consider.</p>
                        <p>Our mission is simple: to provide honest, detailed, and practical guidance that helps you find the perfect camera for your unique needs and budget.</p>
                    </div>
                    <div class="abt-story-visual">
                        <div class="camera-icon">📷</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="abt-services">
            <div class="abt-container">
                <div class="abt-section-title">
                    <h2>What We Do</h2>
                    <p>Comprehensive camera reviews, comparisons, and guidance for photographers at every level</p>
                </div>
                <div class="abt-services-grid">
                    <div class="abt-svc-card"><div class="abt-svc-icon">📸</div><h3>In-Depth Reviews</h3><p>We thoroughly test and review cameras across all categories, from compact point-and-shoots to professional mirrorless systems.</p></div>
                    <div class="abt-svc-card"><div class="abt-svc-icon">⚖️</div><h3>Honest Comparisons</h3><p>Our detailed comparisons help you understand real-world differences between cameras, not just specs on paper.</p></div>
                    <div class="abt-svc-card"><div class="abt-svc-icon">💰</div><h3>Value Analysis</h3><p>We evaluate cameras across premium, mid-range, and budget categories to help you find the best value for your investment.</p></div>
                    <div class="abt-svc-card"><div class="abt-svc-icon">🎓</div><h3>Educational Content</h3><p>From buying guides to photography tips, we provide resources that help you grow as a photographer — not just shop for gear.</p></div>
                </div>
            </div>
        </section>

        <section class="abt-approach">
            <div class="abt-container">
                <div class="abt-section-title">
                    <h2>Our Approach</h2>
                    <p>How we evaluate and recommend photography equipment</p>
                </div>
                <div class="abt-steps">
                    <div class="abt-step"><div class="abt-step-num">1</div><h3>Research</h3><p>We analyze specifications and market positioning for every product we review.</p></div>
                    <div class="abt-step"><div class="abt-step-num">2</div><h3>Test</h3><p>Hands-on testing in real-world scenarios to evaluate performance, build quality, and usability.</p></div>
                    <div class="abt-step"><div class="abt-step-num">3</div><h3>Compare</h3><p>Side-by-side analysis against competing products at similar price points.</p></div>
                    <div class="abt-step"><div class="abt-step-num">4</div><h3>Recommend</h3><p>Clear, actionable recommendations based on your specific needs and budget.</p></div>
                </div>
            </div>
        </section>

        <section class="abt-trust">
            <div class="abt-container">
                <div class="abt-section-title">
                    <h2>Why Trust ZeroOneBit</h2>
                    <p>We're committed to transparency, accuracy, and putting photographers first</p>
                </div>
                <div class="abt-trust-grid">
                    <div class="abt-trust-card"><div class="abt-trust-icon">🔬</div><h3>Unbiased Reviews</h3><p>We don't accept payment for reviews. Every product is evaluated fairly and honestly based on real performance, not marketing claims.</p></div>
                    <div class="abt-trust-card"><div class="abt-trust-icon">🔄</div><h3>Regular Updates</h3><p>We keep our content fresh. Reviews are updated as firmware improves and new competitors enter the market.</p></div>
                    <div class="abt-trust-card"><div class="abt-trust-icon">🌍</div><h3>Community Focused</h3><p>Built by photographers, for photographers. Every recommendation comes from real-world experience and community feedback.</p></div>
                    <div class="abt-trust-card"><div class="abt-trust-icon">🛡️</div><h3>Transparent Process</h3><p>We clearly disclose affiliate relationships. Our recommendations are never influenced by commissions or sponsorships.</p></div>
                </div>
            </div>
        </section>

        <section class="abt-contact">
            <div class="abt-container">
                <div class="abt-section-title">
                    <h2>Get In Touch</h2>
                    <p>Have questions, suggestions, or want to collaborate? We'd love to hear from you.</p>
                </div>
                <div class="abt-contact-grid">
                    <div class="abt-contact-card"><div class="abt-contact-icon">📧</div><h3>General Inquiries</h3><p>Questions about reviews, equipment recommendations, or our methodology.</p><a href="mailto:info@zeronebit.com" class="abt-contact-btn">Email Us</a></div>
                    <div class="abt-contact-card"><div class="abt-contact-icon">🤝</div><h3>Partnerships</h3><p>Interested in collaborating or featuring your product on our platform.</p><a href="mailto:partners@zeronebit.com" class="abt-contact-btn">Partner With Us</a></div>
                    <div class="abt-contact-card"><div class="abt-contact-icon">💬</div><h3>Community</h3><p>Join the conversation. Share your photography experiences and connect with fellow enthusiasts.</p><a href="{{ url('/blog') }}" class="abt-contact-btn">Join Community</a></div>
                </div>
            </div>
        </section>

        <section class="abt-disclaimer">
            <div class="abt-container">
                <h3>Transparency & Disclaimers</h3>
                <p>ZeroOneBit is reader-supported. When you buy through links on our site, we may earn an affiliate commission at no extra cost to you. This never influences our reviews or recommendations — we only recommend products we believe in.</p>
            </div>
        </section>

        @if($page->content)
            <div style="max-width:800px;margin:0 auto;padding:40px 24px 60px;color:rgba(255,255,255,0.5);font-size:.85rem;line-height:1.7">{!! \Illuminate\Support\Str::markdown($page->content) !!}</div>
        @endif
    </div>

    @push('scripts') <script src="{{ asset('js/pages/about.js') }}"></script> @endpush
</x-app-layout>
