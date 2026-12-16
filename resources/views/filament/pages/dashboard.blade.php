<x-filament-panels::page>
    <style>
        .dash-stat{background:linear-gradient(145deg,rgba(22,24,40,0.95),rgba(30,32,55,0.92));border:1px solid rgba(255,255,255,0.06);border-radius:18px;padding:20px 22px 22px;transition:all .25s;position:relative;overflow:hidden;display:flex;flex-direction:column}
        .dash-stat::before{content:'';position:absolute;top:0;left:12px;right:12px;height:3px;border-radius:0 0 3px 3px;opacity:.6}
        .dash-stat:hover{border-color:rgba(255,255,255,0.12);transform:translateY(-2px);box-shadow:0 12px 32px rgba(0,0,0,0.3)}
        .dash-stat--products::before{background:linear-gradient(90deg,#667eea,#764ba2)}
        .dash-stat--content::before{background:linear-gradient(90deg,#10b981,#059669)}
        .dash-stat--ai::before{background:linear-gradient(90deg,#667eea,#3b82f6)}
        .dash-stat--views::before{background:linear-gradient(90deg,#00ff9d,#00cc7a)}
        .dash-stat--rating::before{background:linear-gradient(90deg,#f59e0b,#d97706)}
        .dash-stat__icon{font-size:1rem;margin-right:4px;display:inline}
        .dash-stat__value{font-size:1.5rem;font-weight:800;line-height:1.1;margin:8px 0 4px}
        .dash-stat__label{font-size:.66rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.06em;display:flex;align-items:center;padding-top:2px}
        .dash-stat__sub{font-size:.64rem;color:rgba(255,255,255,0.22);line-height:1.4;margin-top:auto;padding-top:4px}
        .dash-action{display:flex;align-items:center;gap:12px;padding:16px 20px;background:linear-gradient(145deg,rgba(22,24,40,0.9),rgba(30,32,55,0.9));border:1px solid rgba(255,255,255,0.06);border-radius:14px;text-decoration:none;transition:all .2s;cursor:pointer}
        .dash-action:hover{transform:translateY(-2px);border-color:rgba(255,255,255,0.15)}
        .log-row:hover{background:rgba(255,255,255,0.015)}
    </style>

    @php $s = $this->getStats(); @endphp

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:28px">
        <div>
            <h1 style="font-size:1.5rem;font-weight:800;color:#fff;margin:0">Welcome back 👋</h1>
            <p style="font-size:.78rem;color:rgba(255,255,255,0.35);margin:4px 0 0">{{ now()->format('l, F j, Y') }} — ZeroOneBit Admin</p>
        </div>
    </div>

    {{-- Top Stats Row — 5 Cards --}}
    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:28px">
        <div class="dash-stat dash-stat--products">
            <span class="dash-stat__label"><span class="dash-stat__icon">📦</span>Products</span>
            <div class="dash-stat__value" style="color:#c7d2fe">{{ number_format($s['products']) }}</div>
            <div class="dash-stat__sub">{{ $s['cameras'] }} 📷 {{ $s['lenses'] }} 🔍 {{ $s['accessories'] }} 📦</div>
        </div>
        <div class="dash-stat dash-stat--content">
            <span class="dash-stat__label"><span class="dash-stat__icon">📝</span>Published</span>
            <div class="dash-stat__value" style="color:#6ee7b7">{{ number_format($s['with_content']) }}</div>
            <div class="dash-stat__sub">{{ $s['seo_missing'] }} missing SEO • {{ round(($s['with_content'] / max($s['products'],1)) * 100) }}% coverage</div>
        </div>
        <div class="dash-stat dash-stat--ai">
            <span class="dash-stat__label"><span class="dash-stat__icon">🤖</span>AI Activity</span>
            <div class="dash-stat__value" style="color:#93c5fd">{{ $s['ai_generations'] }}</div>
            <div class="dash-stat__sub">${{ number_format($s['ai_cost_today'], 3) }} today · ${{ number_format($s['ai_cost_week'], 2) }} wk</div>
        </div>
        <div class="dash-stat dash-stat--views">
            <span class="dash-stat__label"><span class="dash-stat__icon">👁️</span>Page Views</span>
            <div class="dash-stat__value" style="color:#6ee7b7">{{ number_format($s['views_today']) }}</div>
            <div class="dash-stat__sub">{{ number_format($s['views_week']) }} this week</div>
        </div>
        <div class="dash-stat dash-stat--rating">
            <span class="dash-stat__label"><span class="dash-stat__icon">⭐</span>Avg Rating</span>
            <div class="dash-stat__value" style="color:#fde68a">{{ number_format($s['avg_rating'], 1) }}</div>
            <div class="dash-stat__sub">/ 5 · {{ $s['products_today'] }} new today</div>
        </div>
    </div>

    {{-- Quick Actions --}}
    <div style="display:grid;grid-template-columns:repeat(6,1fr);gap:10px;margin-bottom:24px">
        @foreach($this->getQuickActions() as $a)
            <a href="{{ $a['url'] }}" class="dash-action" style="flex-direction:column;text-align:center">
                <span style="font-size:1.4rem">{{ $a['icon'] }}</span>
                <span style="font-size:.75rem;font-weight:600;color:{{ $a['color'] }}">{{ $a['label'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- 2 Column: Views Chart + Pipeline --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px">
        <div class="dash-stat">
            <h3 style="font-size:.82rem;font-weight:700;color:#fff;margin:0 0 16px">📈 Page Views — Last 30 Days</h3>
            @php
                $views = DB::table('page_views')->selectRaw('DATE(created_at) as d, count(*) as c')
                    ->where('created_at','>=',now()->subDays(30))->groupBy('d')->orderBy('d')->pluck('c','d');
                $maxView = $views->max() ?: 1;
            @endphp
            <div style="display:flex;align-items:flex-end;gap:2px;height:130px">
                @foreach($views as $d => $c)
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%">
                        <div style="width:100%;max-width:20px;background:#667eea;border-radius:3px 3px 0 0;min-height:2px;height:{{ max(2,round($c/$maxView*100)) }}%;opacity:.7" title="{{ $d }}: {{ $c }}"></div>
                    </div>
                @endforeach
            </div>
            <div style="display:flex;justify-content:space-between;font-size:.62rem;color:rgba(255,255,255,0.2);margin-top:6px">
                <span>30 days ago</span><span>Today</span>
            </div>
        </div>
        <div class="dash-stat">
            <h3 style="font-size:.82rem;font-weight:700;color:#fff;margin:0 0 16px">📊 Content Pipeline</h3>
            @php
                $pipeline = [
                    ['stage'=>'Need SEO','count'=>\App\Models\Product::whereDoesntHave('seo')->count(),'color'=>'#ef4444'],
                    ['stage'=>'No Content','count'=>\App\Models\Product::where(function($q){$q->whereNull('content')->orWhere('content','');})->count(),'color'=>'#f59e0b'],
                    ['stage'=>'With SEO','count'=>\App\Models\Product::whereHas('seo')->count(),'color'=>'#667eea'],
                    ['stage'=>'Published','count'=>\App\Models\Product::whereNotNull('content')->where('content','!=','')->count(),'color'=>'#10b981'],
                ];
                $max = max(array_column($pipeline,'count')) ?: 1;
            @endphp
            @foreach($pipeline as $pl)
                <div style="margin-bottom:10px">
                    <div style="display:flex;justify-content:space-between;font-size:.72rem;margin-bottom:3px"><span style="color:rgba(255,255,255,0.5)">{{ $pl['stage'] }}</span><span style="color:rgba(255,255,255,0.35);font-weight:600">{{ $pl['count'] }}</span></div>
                    <div style="height:5px;border-radius:3px;background:rgba(255,255,255,0.05);overflow:hidden"><div style="height:100%;border-radius:3px;background:{{ $pl['color'] }};width:{{ round($pl['count']/$max*100) }}%"></div></div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Recent Products + AI Logs --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="dash-stat">
            <h3 style="font-size:.82rem;font-weight:700;color:#fff;margin:0 0 12px">🆕 Recent Products</h3>
            @php $rp = $this->getRecentProducts(); @endphp
            @foreach($rp as $p)
                <div class="log-row" style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(255,255,255,0.03)">
                    <div style="flex:1;min-width:0">
                        <a href="/admin/products/{{ $p['slug'] }}/edit" style="font-size:.76rem;color:rgba(255,255,255,0.65);text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block">{{ $p['title'] }}</a>
                        <span style="font-size:.62rem;color:rgba(255,255,255,0.2)">{{ $p['type'] }} · {{ $p['brand'] ?? 'No brand' }}</span>
                    </div>
                    <span style="font-size:.68rem;font-weight:700;color:#f59e0b;flex-shrink:0;margin-left:12px">{{ number_format($p['rating'] ?? 0, 1) }}★</span>
                </div>
            @endforeach
        </div>
        <div class="dash-stat">
            <h3 style="font-size:.82rem;font-weight:700;color:#fff;margin:0 0 12px">🤖 Recent AI Generations</h3>
            @php $logs = $this->getRecentAiLogs(); @endphp
            @if(count($logs))
                @foreach($logs as $l)
                    <div class="log-row" style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(255,255,255,0.03);font-size:.72rem">
                        <span style="color:rgba(255,255,255,0.55)">{{ $l->type ?? 'generate' }}</span>
                        <span style="color:rgba(255,255,255,0.25)">{{ $l->model ?? '' }}</span>
                        <span style="color:#667eea">${{ number_format($l->estimated_cost ?? 0, 4) }}</span>
                        <span style="color:{{ ($l->status ?? '') === 'success' ? '#10b981' : '#ef4444' }};font-size:.62rem">{{ $l->status ?? '' }}</span>
                    </div>
                @endforeach
            @else
                <p style="color:rgba(255,255,255,0.15);font-size:.75rem;text-align:center;padding:20px">No AI generations yet</p>
            @endif
        </div>
    </div>
</x-filament-panels::page>
