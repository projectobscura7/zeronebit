<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/filament/content-gap.css') }}">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
        <div>
            <h1 style="font-size:1.5rem;font-weight:800;color:#fff;margin:0">Content Gap Analyzer</h1>
            <p style="font-size:.78rem;color:rgba(255,255,255,0.35);margin:2px 0 0">AI discovers missing topics and creates draft products to fill your content gaps</p>
        </div>
        <button wire:click="analyze" class="gap-btn gap-btn-primary" style="{{ $loading?'opacity:.6':'' }}" {{ $loading?'disabled':'' }}>
            {{ $loading ? 'Analyzing...' : 'Analyze Gaps' }}
        </button>
    </div>

    @if($loading)
        <div class="gap-card" style="text-align:center;padding:32px">
            <span style="display:inline-block;width:24px;height:24px;border:3px solid rgba(102,126,234,0.2);border-top-color:#667eea;border-radius:50%;animation:spin .8s linear infinite;margin-bottom:12px"></span>
            <p style="font-size:.82rem;color:rgba(255,255,255,0.4)">AI is analyzing your site content...</p>
            <p style="font-size:.7rem;color:rgba(255,255,255,0.2);margin-top:4px">This may take 15-30 seconds</p>
        </div>
        <style>@keyframes spin{to{transform:rotate(360deg)}}</style>
    @endif

    {{-- Gap Ideas --}}
    @if(!empty($gapResult['gap_ideas']))
        <div style="margin-bottom:24px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;flex-wrap:wrap;gap:10px">
                <h3 style="font-size:.88rem;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px;margin:0">
                    <span style="width:8px;height:8px;border-radius:50%;background:#667eea"></span> Gap Ideas ({{ count($gapResult['gap_ideas']) }})
                </h3>
                <div style="display:flex;align-items:center;gap:8px">
                    {{-- Type filter --}}
                    <div style="display:flex;gap:4px">
                        @foreach(['camera'=>'📷','lens'=>'🔍','accessory'=>'📦'] as $tv=>$ti)
                            <button wire:click="setGapTypeFilter('{{ $tv }}')" style="padding:4px 10px;border-radius:6px;font-size:.68rem;font-weight:600;border:1px solid {{ $gapTypeFilter===$tv?'rgba(0,255,157,0.3)':'rgba(255,255,255,0.06)' }};cursor:pointer;background:{{ $gapTypeFilter===$tv?'rgba(0,255,157,0.08)':'transparent' }};color:{{ $gapTypeFilter===$tv?'#00ff9d':'rgba(255,255,255,0.4)' }};transition:all .15s">{{ $ti }}</button>
                        @endforeach
                    </div>
                    <button wire:click="generateBriefs" class="gap-btn gap-btn-go" style="font-size:.78rem;padding:8px 18px" {{ $loading?'disabled':'' }}>
                        {{ $loading ? '...' : (empty($selectedGapIndexes) ? 'Generate Briefs' : 'Generate Selected (' . count($selectedGapIndexes) . ')') }}
                    </button>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:12px">
                @foreach($gapResult['gap_ideas'] as $i => $gap)
                    @php
                        $gtype = $gap['type'] ?? '';
                        $hidden = $gapTypeFilter && $gapTypeFilter !== $gtype;
                        $sel = in_array($i, $selectedGapIndexes);
                    @endphp
                    <div class="gap-card" wire:click="toggleGapSelection({{ $i }})" style="padding:16px;cursor:pointer;transition:all .2s;{{ $sel ? 'border-color:rgba(102,126,234,0.4);box-shadow:0 0 0 1px rgba(102,126,234,0.3)' : '' }};{{ $hidden ? 'display:none' : '' }}">
                        <div style="display:flex;align-items:center;gap:6px;margin-bottom:8px">
                            <span class="gap-tag gap-tag-type">{{ $gtype }}</span>
                            <span class="gap-tag {{ ($gap['estimated_search_volume']??'')==='high'?'gap-tag-high':'gap-tag-med' }}">{{ ucfirst($gap['estimated_search_volume'] ?? 'medium') }} volume</span>
                            @if($sel)<span style="font-size:.6rem;color:#667eea;margin-left:auto">✓ Selected</span>@endif
                        </div>
                        <div style="font-size:.88rem;font-weight:700;color:#fff;margin-bottom:4px">{{ $gap['topic'] ?? '' }}</div>
                        <div style="font-size:.72rem;color:rgba(255,255,255,0.4);line-height:1.5">{{ $gap['rationale'] ?? '' }}</div>
                        @if(!empty($gap['suggested_focus_keyword']))
                            <div style="font-size:.68rem;color:rgba(0,255,157,0.5);margin-top:6px">🎯 {{ $gap['suggested_focus_keyword'] }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Strengths / Weaknesses --}}
    @if(!empty($gapResult['site_strengths']))
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:24px">
            <div class="gap-card">
                <h4 style="font-size:.82rem;font-weight:700;color:#10b981;margin:0 0 10px;display:flex;align-items:center;gap:6px"><span style="width:6px;height:6px;border-radius:50%;background:#10b981"></span> Strengths</h4>
                <div style="display:flex;flex-direction:column;gap:6px">
                    @foreach($gapResult['site_strengths'] as $s)
                        <div style="font-size:.78rem;color:rgba(255,255,255,0.55)">+ {{ $s }}</div>
                    @endforeach
                </div>
            </div>
            <div class="gap-card">
                <h4 style="font-size:.82rem;font-weight:700;color:#f59e0b;margin:0 0 10px;display:flex;align-items:center;gap:6px"><span style="width:6px;height:6px;border-radius:50%;background:#f59e0b"></span> Weaknesses</h4>
                <div style="display:flex;flex-direction:column;gap:6px">
                    @foreach($gapResult['site_weaknesses'] as $w)
                        <div style="font-size:.78rem;color:rgba(255,255,255,0.55)">- {{ $w }}</div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Briefs --}}
    @if(!empty($briefs['briefs']))
        <div style="margin-bottom:24px">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;flex-wrap:wrap">
                <h3 style="font-size:.88rem;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px;margin:0">
                    <span style="width:8px;height:8px;border-radius:50%;background:#a78bfa"></span> Content Briefs ({{ count($briefs['briefs']) }})
                </h3>
                <button wire:click="createDrafts" class="gap-btn gap-btn-go" style="font-size:.75rem;padding:7px 16px">Create Draft Products</button>
            </div>
            <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:12px">
                @foreach($briefs['briefs'] as $brief)
                    <div class="gap-card" style="padding:16px">
                        <div style="display:flex;gap:6px;margin-bottom:8px">
                            <span class="gap-tag gap-tag-type">{{ $brief['type'] ?? '' }}</span>
                            <span class="gap-tag gap-tag-type">{{ ($brief['target_word_count']??'800') }} words</span>
                        </div>
                        <div style="font-size:.88rem;font-weight:700;color:#fff;margin-bottom:4px">{{ $brief['title'] ?? '' }}</div>
                        <div style="font-size:.72rem;color:rgba(255,255,255,0.45);line-height:1.5;margin-bottom:6px">{{ $brief['excerpt'] ?? '' }}</div>
                        @if(!empty($brief['focus_keyword']))
                            <div style="font-size:.68rem;color:rgba(0,255,157,0.5);margin-bottom:6px">🎯 {{ $brief['focus_keyword'] }}</div>
                        @endif
                        @if(!empty($brief['h2_outline']))
                            <div style="display:flex;flex-wrap:wrap;gap:4px">
                                @foreach($brief['h2_outline'] as $h2)
                                    <span style="font-size:.65rem;padding:2px 8px;border-radius:4px;background:rgba(255,255,255,0.03);color:rgba(255,255,255,0.35)">{{ $h2 }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Drafts --}}
    @if(!empty($drafts))
        <div class="gap-card" style="border-color:rgba(0,255,157,0.15)">
            <h3 style="font-size:.85rem;font-weight:700;color:#10b981;margin:0 0 12px;display:flex;align-items:center;gap:8px">
                <span style="width:8px;height:8px;border-radius:50%;background:#10b981"></span> Drafts Created ({{ count($drafts) }})
            </h3>
            <div style="display:flex;flex-direction:column;gap:4px">
                @foreach($drafts as $d)
                    <div style="font-size:.78rem;color:rgba(255,255,255,0.6)">#{{ $d['id'] }} — {{ $d['title'] }}</div>
                @endforeach
            </div>
        </div>
    @endif

    @if(!$gapResult && !$briefs && !$drafts && !$loading)
        <div style="text-align:center;padding:60px 20px">
            <div style="font-size:3rem;margin-bottom:12px;opacity:.15">🔍</div>
            <p style="font-size:.85rem;color:rgba(255,255,255,0.35)">Analyze your site for missing topics</p>
            <p style="font-size:.72rem;color:rgba(255,255,255,0.2);margin-top:4px">AI scans your existing content and finds gaps worth covering</p>
        </div>
    @endif
</x-filament-panels::page>
