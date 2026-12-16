<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/filament/ai-studio.css') }}">

    {{-- Header + Live Status --}}
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-2xl font-bold text-white">AI Studio</h1>
            <p class="text-sm text-gray-400 mt-1">Intelligent dashboard for content automation & analytics</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-medium {{ $apiConnected ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' }}">
                <div class="live-dot {{ $apiConnected ? 'bg-green-400' : 'bg-red-400' }}"></div>
                {{ $apiConnected ? 'Gemini Live' : 'API Offline' }}
            </div>
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-medium {{ $agentConnected ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-gray-500/10 text-gray-400 border border-gray-500/20' }}">
                <div class="live-dot {{ $agentConnected ? 'bg-green-400' : 'bg-gray-400' }}"></div>
                {{ $agentConnected ? 'Agents Online' : 'Agents Idle' }}
            </div>
        </div>
    </div>

    {{-- 5 Stat Cards --}}
    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:28px">
        @php
            $tp = $stats['total_products'];
            $pct = $tp > 0 ? round(($stats['with_content'] / $tp) * 100) : 0;
        @endphp
        <div class="ai-stat-card ai-stat--products">
            <span class="ai-stat-label">📦 Products</span>
            <div class="ai-stat-value">{{ number_format($tp) }}</div>
            <span class="ai-stat-sub">{{ $stats['with_content'] }} with content</span>
        </div>
        <div class="ai-stat-card ai-stat--content">
            <span class="ai-stat-label">📝 Coverage</span>
            <div class="ai-stat-value">{{ $pct }}%</div>
            <span class="ai-stat-sub">{{ $stats['with_content'] }} of {{ $tp }} published</span>
        </div>
        <div class="ai-stat-card ai-stat--rating">
            <span class="ai-stat-label">⭐ Rating</span>
            <div class="ai-stat-value">{{ number_format($stats['avg_rating'], 1) }}</div>
            <span class="ai-stat-sub">Out of 5.0</span>
        </div>
        <div class="ai-stat-card ai-stat--gen">
            <span class="ai-stat-label">🤖 Gen Today</span>
            <div class="ai-stat-value">{{ number_format($stats['today_generations']) }}</div>
            <span class="ai-stat-sub">AI generations</span>
        </div>
        <div class="ai-stat-card ai-stat--cost">
            <span class="ai-stat-label">⚡ AI Cost</span>
            <div class="ai-stat-value">${{ $stats['total_cost'] }}</div>
            <span class="ai-stat-sub">Total spending</span>
        </div>
    </div>

    {{-- Media Stats Row --}}
    @if(!empty($mediaStats))
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:28px">
        <div class="ai-stat-card ai-stat--content">
            <span class="ai-stat-label">🖼️ Images</span>
            <div class="ai-stat-value" style="color:#6ee7b7">{{ number_format($mediaStats['images'] ?? 0) }}</div>
            <span class="ai-stat-sub">AI Generated</span>
        </div>
        <div class="ai-stat-card ai-stat--gen">
            <span class="ai-stat-label">🎬 Videos</span>
            <div class="ai-stat-value" style="color:#93c5fd">{{ number_format($mediaStats['videos_ready'] ?? 0) }}</div>
            <span class="ai-stat-sub">Ready</span>
        </div>
        <div class="ai-stat-card ai-stat--rating">
            <span class="ai-stat-label">📅 Scheduled</span>
            <div class="ai-stat-value" style="color:#fde68a">{{ number_format($mediaStats['posts_scheduled'] ?? 0) }}</div>
            <span class="ai-stat-sub">Posts</span>
        </div>
        <div class="ai-stat-card ai-stat--products">
            <span class="ai-stat-label">📢 Published</span>
            <div class="ai-stat-value" style="color:#c7d2fe">{{ number_format($mediaStats['posts_published'] ?? 0) }}</div>
            <span class="ai-stat-sub">Live posts</span>
        </div>
    </div>
    @endif

    {{-- Pipeline + Quick Actions --}}
    <div class="flex flex-nowrap gap-6 mb-8 overflow-x-auto pb-2">
        <div class="gradient-card p-6 flex-shrink-0" style="width:62%;min-width:400px">
            <h3 class="text-base font-semibold text-white mb-5 flex items-center gap-2">
                <span class="w-1.5 h-5 rounded-full bg-gradient-to-b from-green-400 to-blue-500"></span> Pipeline Stages
            </h3>
            @if(empty($pipelineData))
                <p class="text-gray-500 text-sm italic">No products in pipeline yet. Start generating content!</p>
            @else
                @php $colors=['discovered'=>'#64748b','draft_generated'=>'#667eea','seo_optimized'=>'#0ea5e9','ready_review'=>'#f59e0b','published'=>'#10b981']; $mx=max($pipelineData) ?: 1; @endphp
                <div class="space-y-4">
                    @foreach($pipelineData as $stage => $count)
                        <div><div class="flex justify-between mb-1.5"><span class="text-xs font-medium text-gray-300 capitalize">{{ str_replace('_',' ',$stage) }}</span><span class="text-xs font-bold text-gray-400">{{ $count }}</span></div>
                        <div class="progress-bar"><div class="progress-fill" style="width:{{ ($count/$mx)*100 }}%; background:{{ $colors[$stage]??'#667eea' }}"></div></div></div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="gradient-card p-6 flex-shrink-0" style="width:36%;min-width:260px">
            <h3 class="text-base font-semibold text-white mb-5 flex items-center gap-2">
                <span class="w-1.5 h-5 rounded-full bg-gradient-to-b from-purple-400 to-pink-500"></span> Quick Actions
            </h3>
            <div class="space-y-3">
                @php $acts = [
                    ['✍️ Generate','Create AI content','/admin/content-generator','qa-gen'],
                    ['🎯 SEO Center','Scores & optimize','/admin/seo-command-center','qa-seo'],
                    ['⚙️ AI Settings','Keys & providers','/admin/ai-settings','qa-set'],
                    ['📋 Products','Manage catalog','/admin/products','qa-prod'],
                ]; @endphp
                @foreach($acts as $a)
                    <a href="{{ $a[2] }}" class="qa-btn {{ $a[3] }}">
                        <span class="text-2xl">{{ explode(' ',$a[0])[0] }}</span>
                        <div><span class="text-sm font-semibold text-white block">{{ substr($a[0],strpos($a[0],' ')+1) }}</span><span class="text-xs text-gray-500">{{ $a[1] }}</span></div>
                        <svg class="w-4 h-4 ml-auto text-gray-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Revenue Analytics --}}
    @if(!empty($revenueData))
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:28px">
        <div class="ai-stat-card ai-stat--gen">
            <span class="ai-stat-label">💰 Revenue</span>
            <div class="ai-stat-value" style="color:#6ee7b7">${{ number_format($revenueData['estRevenue'] ?? 0, 2) }}</div>
            <span class="ai-stat-sub">This week estimated</span>
        </div>
        <div class="ai-stat-card ai-stat--products">
            <span class="ai-stat-label">🔄 Conversions</span>
            <div class="ai-stat-value" style="color:#c7d2fe">{{ number_format($revenueData['estConversions'] ?? 0) }}</div>
            <span class="ai-stat-sub">At ~5% rate</span>
        </div>
        <div class="ai-stat-card ai-stat--content">
            <span class="ai-stat-label">🔗 Clicks</span>
            <div class="ai-stat-value" style="color:#6ee7b7">{{ number_format($revenueData['clicks'] ?? 0) }}</div>
            <span class="ai-stat-sub">Affiliate links</span>
        </div>
        <div class="ai-stat-card ai-stat--rating">
            <span class="ai-stat-label">👁️ Views</span>
            <div class="ai-stat-value" style="color:#fde68a">{{ number_format($revenueData['views'] ?? 0) }}</div>
            <span class="ai-stat-sub">This week</span>
        </div>
    </div>
    @endif

    {{-- AI Weekly Report --}}
    <div class="mb-8">
        <div class="gradient-card p-6">
            <h3 class="text-base font-semibold text-white mb-3 flex items-center gap-2">
                <span class="w-1.5 h-5 rounded-full bg-gradient-to-b from-amber-400 to-orange-500"></span> AI Weekly Report
            </h3>
            @if($aiReport)
                <p class="text-xs text-gray-500 mb-3">Generated {{ $reportDate ? \Carbon\Carbon::parse($reportDate)->diffForHumans() : '' }}</p>
                <div class="text-sm text-gray-300 whitespace-pre-line leading-relaxed bg-white/[0.02] rounded-xl p-4 border border-white/[0.04]">{{ $aiReport }}</div>
            @else
                <p class="text-sm text-gray-500 italic">Run <code class="bg-white/5 px-1.5 py-0.5 rounded text-xs text-green-400">php artisan ai:weekly-report</code></p>
            @endif
        </div>
    </div>

    {{-- Recent Logs --}}
    <div class="gradient-card p-6">
        <h3 class="text-base font-semibold text-white mb-5 flex items-center gap-2">
            <span class="w-1.5 h-5 rounded-full bg-gradient-to-b from-cyan-400 to-blue-500"></span> Recent AI Generations
        </h3>
        @if(empty($recentLogs))
            <div class="text-center py-8"><span class="text-4xl block mb-3 opacity-30">🤖</span><p class="text-gray-500 text-sm">No AI generations yet.</p></div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="border-b border-white/5 text-gray-400 text-xs uppercase tracking-wider">
                        <th class="text-left py-3 font-medium">Type</th><th class="text-left py-3 font-medium">Model</th><th class="text-left py-3 font-medium">Tokens</th><th class="text-left py-3 font-medium">Cost</th><th class="text-left py-3 font-medium">Status</th><th class="text-left py-3 font-medium">When</th>
                    </tr></thead>
                    <tbody>
                        @foreach($recentLogs as $log)
                            <tr class="log-row border-b border-white/[0.02]">
                                <td class="py-3 text-gray-300 font-medium">{{ $log->type }}</td><td class="py-3 text-gray-400">{{ $log->model }}</td>
                                <td class="py-3 text-gray-400">{{ number_format($log->total_tokens) }}</td><td class="py-3 text-gray-400">${{ $log->estimated_cost }}</td>
                                <td class="py-3"><span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $log->status==='success'?'bg-green-500/15 text-green-400 border border-green-500/20':'bg-red-500/15 text-red-400 border border-red-500/20' }}">{{ $log->status }}</span></td>
                                <td class="py-3 text-gray-500 text-xs">{{ \Carbon\Carbon::parse($log->created_at)->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
