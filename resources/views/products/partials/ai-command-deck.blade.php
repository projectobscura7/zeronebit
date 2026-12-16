@php
    $reviewSections = $reviewSections ?? \App\Services\Ai\AiSlashModuleService::COMMANDS;
    $aiModules = $aiModules ?? app(\App\Services\Ai\AiSlashModuleService::class)->resolveForProduct($product);
    $deckId = 'zn-ai-deck-' . $product->id;

    // Build FAQPage JSON-LD schema for Google AI Overviews if FAQ items exist
    $faqEntities = [];
    foreach (($aiModules['faq']['questions'] ?? []) as $qa) {
        if (!empty($qa['q']) && !empty($qa['a'])) {
            $faqEntities[] = [
                '@type' => 'Question',
                'name' => $qa['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $qa['a'],
                ],
            ];
        }
    }
@endphp

@if(!empty($faqEntities))
@push('meta')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faqEntities], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush
@endif

<link rel="stylesheet" href="{{ asset('css/ai-command-deck.css') }}">

<section class="zn-ai-deck" id="{{ $deckId }}" aria-label="Gear review sections">
    <div class="zn-ai-deck__top">
        <div class="zn-ai-deck__bar">
            <div class="zn-ai-deck__brand">
                <span class="zn-ai-deck__pulse"></span>
                <div>
                    <div class="zn-ai-deck__kicker">ZeroOneBit AI Review Lab</div>
                    <div class="zn-ai-deck__subtitle">Five deep-dive sections — verdict, internals, field settings, rivals and buyer guidance.</div>
                </div>
            </div>
        </div>

        <div class="zn-ai-deck__tabs" role="tablist" aria-label="Review sections">
            @foreach($reviewSections as $key => $meta)
                <button
                    type="button"
                    role="tab"
                    data-ai-key="{{ $key }}"
                    style="--tab-accent: {{ $meta['accent'] }}"
                    class="zn-ai-tab {{ $loop->first ? 'is-active' : '' }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                    onclick="window.znActivateAiTab('{{ $deckId }}', '{{ $key }}')"
                >
                    <span class="zn-ai-tab__icon">{{ $meta['icon'] }}</span>
                    <span class="zn-ai-tab__label">{{ $meta['label'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <div class="zn-ai-deck__body">
        {{-- 1. Verdict & Scorecard --}}
        @php $ov = $aiModules['overview'] ?? []; @endphp
        <div class="zn-ai-panel is-active" data-ai-panel="overview">
            <div class="zn-ai-panel__header">
                <div>
                    <span class="zn-ai-panel__badge" style="background:#00ff9d18;color:#00ff9d;border:1px solid #00ff9d33">⚡ EXECUTIVE VERDICT &amp; SCORECARD</span>
                    <h2 class="zn-ai-panel__title">{{ $ov['verdict_headline'] ?? ($product->title . ' — Executive Verdict') }}</h2>
                </div>
            </div>
            @if(!empty($ov['tldr']))
                <p class="zn-ai-panel__lead">{{ $ov['tldr'] }}</p>
            @endif

            @if(!empty($ov['scorecard']))
                <div class="zn-scorecard-grid">
                    @foreach($ov['scorecard'] as $sc)
                        @php $scoreVal = (float) ($sc['score'] ?? 9.0); $pct = min(100, max(10, $scoreVal * 10)); @endphp
                        <div class="zn-score-item">
                            <div class="zn-score-item__top">
                                <span class="zn-score-item__label">{{ $sc['label'] ?? 'Performance' }}</span>
                                <span class="zn-score-item__val">{{ number_format($scoreVal, 1) }}/10</span>
                            </div>
                            <div class="zn-score-item__bar">
                                <div class="zn-score-item__fill" style="width: {{ $pct }}%"></div>
                            </div>
                            @if(!empty($sc['note']))
                                <p class="zn-score-item__note">{{ $sc['note'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="zn-buy-skip-grid">
                <div class="zn-verdict-box zn-verdict-box--buy">
                    <h4>✔ Who Should Buy</h4>
                    <ul class="zn-verdict-list">
                        @foreach(($ov['buy_if'] ?? []) as $item)
                            <li><span style="color:#00ff9d">●</span><span>{{ $item }}</span></li>
                        @endforeach
                    </ul>
                </div>
                <div class="zn-verdict-box zn-verdict-box--skip">
                    <h4>✖ Who Should Skip</h4>
                    <ul class="zn-verdict-list">
                        @foreach(($ov['skip_if'] ?? []) as $item)
                            <li><span style="color:#fb7185">●</span><span>{{ $item }}</span></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        {{-- 2. Architecture & X-Ray --}}
        @php $ex = $aiModules['explore'] ?? []; @endphp
        <div class="zn-ai-panel" data-ai-panel="explore">
            <div class="zn-ai-panel__header">
                <div>
                    <span class="zn-ai-panel__badge" style="background:#38bdf818;color:#38bdf8;border:1px solid #38bdf833">🔬 PRODUCT ARCHITECTURE &amp; X-RAY</span>
                    <h2 class="zn-ai-panel__title">{{ $ex['architecture_title'] ?? ($product->title . ' Architecture') }}</h2>
                </div>
            </div>
            @if(!empty($ex['architecture_summary']))
                <p class="zn-ai-panel__lead" style="border-left-color:#38bdf8">{{ $ex['architecture_summary'] }}</p>
            @endif

            <div class="zn-xray-grid">
                @foreach(($ex['layers'] ?? []) as $layer)
                    <div class="zn-xray-card">
                        <div class="zn-xray-card__layer">{{ $layer['layer'] ?? 'HARDWARE LAYER' }}</div>
                        <div class="zn-xray-card__spec">{{ $layer['spec'] ?? '' }}</div>
                        <p class="zn-xray-card__detail">{{ $layer['detail'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>

            @if(!empty($ex['signal_flow']))
                <div class="zn-signal-flow">
                    @foreach($ex['signal_flow'] as $step)
                        <div class="zn-signal-step">{{ $step }}</div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- 3. Behind The Scenes & Pro Settings --}}
        @php $bts = $aiModules['BTS'] ?? []; @endphp
        <div class="zn-ai-panel" data-ai-panel="BTS">
            <div class="zn-ai-panel__header">
                <div>
                    <span class="zn-ai-panel__badge" style="background:#f59e0b18;color:#f59e0b;border:1px solid #f59e0b33">🎬 BEHIND THE SCENES &amp; PRO SETTINGS</span>
                    <h2 class="zn-ai-panel__title">{{ $bts['headline'] ?? 'Behind The Scenes Field Production' }}</h2>
                </div>
            </div>
            @if(!empty($bts['intro']))
                <p class="zn-ai-panel__lead" style="border-left-color:#f59e0b">{{ $bts['intro'] }}</p>
            @endif

            <div class="zn-bts-list">
                @foreach(($bts['scenarios'] ?? []) as $sc)
                    <div class="zn-bts-card">
                        <div class="zn-bts-card__top">
                            <h3 class="zn-bts-card__title">{{ $sc['title'] ?? 'Production Scenario' }}</h3>
                            @if(!empty($sc['environment']))
                                <span class="zn-bts-card__env">{{ $sc['environment'] }}</span>
                            @endif
                        </div>
                        @if(!empty($sc['setup']))
                            <p class="zn-bts-card__setup">{{ $sc['setup'] }}</p>
                        @endif
                        @if(!empty($sc['settings']) && is_array($sc['settings']))
                            <div class="zn-recipe-pills">
                                @foreach($sc['settings'] as $sKey => $sVal)
                                    <span class="zn-recipe-pill"><strong>{{ $sKey }}:</strong> {{ $sVal }}</span>
                                @endforeach
                            </div>
                        @endif
                        @if(!empty($sc['pro_tip']))
                            <p class="zn-bts-card__tip">💡 <strong>Pro Field Tip:</strong> {{ $sc['pro_tip'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            @if(!empty($bts['visual_prompt']))
                <div class="zn-prompt-box">
                    <code>{{ $bts['visual_prompt'] }}</code>
                    <button type="button" class="zn-copy-btn" onclick="navigator.clipboard.writeText(@js($bts['visual_prompt']));this.textContent='Copied ✓';setTimeout(()=>this.textContent='Copy Prompt',1800)">Copy Prompt</button>
                </div>
            @endif
        </div>

        {{-- 4. Versus Rivals --}}
        @php $vs = $aiModules['versus'] ?? []; @endphp
        <div class="zn-ai-panel" data-ai-panel="versus">
            <div class="zn-ai-panel__header">
                <div>
                    <span class="zn-ai-panel__badge" style="background:#60a5fa18;color:#60a5fa;border:1px solid #60a5fa33">⚔️ HEAD-TO-HEAD RIVAL MATRIX</span>
                    <h2 class="zn-ai-panel__title">{{ $vs['headline'] ?? ($product->title . ' vs. Top Competitors') }}</h2>
                </div>
            </div>
            @if(!empty($vs['summary']))
                <p class="zn-ai-panel__lead" style="border-left-color:#60a5fa">{{ $vs['summary'] }}</p>
            @endif

            <div class="zn-rivals-list">
                @foreach(($vs['rivals'] ?? []) as $rival)
                    <div class="zn-rival-card">
                        <div class="zn-rival-card__top">
                            <a href="{{ $rival['url'] ?? '#' }}" class="zn-rival-card__name">
                                {{ $product->title }} <span style="color:#60a5fa">vs.</span> {{ $rival['name'] ?? 'Competitor' }}
                            </a>
                            <span class="zn-rival-card__meta">
                                @if(!empty($rival['rating'])) ★ {{ $rival['rating'] }}/5 • @endif {{ $rival['price'] ?? '' }}
                            </span>
                        </div>
                        <div class="zn-rival-vs-cols">
                            <div class="zn-rival-col">
                                <strong style="color:#93c5fd;display:block;margin-bottom:3px">Where {{ $rival['name'] ?? 'Rival' }} Wins:</strong>
                                {{ $rival['advantage'] ?? '' }}
                            </div>
                            <div class="zn-rival-col">
                                <strong style="color:#00ff9d;display:block;margin-bottom:3px">Why {{ $product->title }} Wins:</strong>
                                {{ $rival['our_edge'] ?? '' }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if(!empty($vs['winning_edge']))
                <div class="zn-used-box" style="border-color:rgba(96,165,250,0.3);background:rgba(96,165,250,0.08)">
                    <h4 style="color:#93c5fd">🏆 Bottom-Line Decision</h4>
                    <p style="margin:0;font-size:0.82rem;color:rgba(255,255,255,0.82)">{{ $vs['winning_edge'] }}</p>
                </div>
            @endif
        </div>

        {{-- 5. Buyer FAQ & Used Inspection --}}
        @php $fq = $aiModules['faq'] ?? []; @endphp
        <div class="zn-ai-panel" data-ai-panel="faq">
            <div class="zn-ai-panel__header">
                <div>
                    <span class="zn-ai-panel__badge" style="background:#facc1518;color:#facc15;border:1px solid #facc1533">🛡️ BUYER FAQ &amp; USED INSPECTION</span>
                    <h2 class="zn-ai-panel__title">Buyer FAQ &amp; Second-Hand Inspection Checklist</h2>
                </div>
            </div>

            <div class="zn-faq-list">
                @foreach(($fq['questions'] ?? []) as $qa)
                    <div class="zn-faq-item">
                        <h3 class="zn-faq-item__q">{{ $qa['q'] ?? '' }}</h3>
                        <p class="zn-faq-item__a">{{ $qa['a'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>

            @if(!empty($fq['used_check']))
                <div class="zn-used-box">
                    <h4>🔍 Buying Second-Hand — Inspection Checklist ({{ $fq['used_check']['fair_used_price'] ?? 'Market Estimate' }})</h4>
                    <ul class="zn-verdict-list">
                        @foreach(($fq['used_check']['inspect_points'] ?? []) as $pt)
                            <li><span style="color:#facc15">✓</span><span>{{ $pt }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</section>

<script>
window.znActivateAiTab = window.znActivateAiTab || function(deckId, key) {
    var deck = document.getElementById(deckId);
    if (!deck) return;
    deck.querySelectorAll('.zn-ai-tab').forEach(function(btn) {
        var isActive = btn.getAttribute('data-ai-key') === key;
        btn.classList.toggle('is-active', isActive);
        btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });
    deck.querySelectorAll('.zn-ai-panel').forEach(function(panel) {
        panel.classList.toggle('is-active', panel.getAttribute('data-ai-panel') === key);
    });
};
</script>
