<x-filament-panels::page>
    <style>
        .rf-card{background:linear-gradient(145deg,rgba(22,24,40,0.9),rgba(30,32,55,0.9));border:1px solid rgba(255,255,255,0.06);border-radius:16px;padding:20px;margin-bottom:20px}
        .rf-input{width:100%;padding:9px 12px;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;font-size:.82rem;outline:none}
        .rf-input:focus{border-color:rgba(0,255,157,0.4)}
        .rf-btn{padding:10px 24px;border-radius:10px;font-size:.85rem;font-weight:700;border:none;cursor:pointer;transition:all .2s}
        .rf-btn-primary{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff}
        .rf-btn-primary:hover:not(:disabled){transform:translateY(-1px);box-shadow:0 8px 24px rgba(102,126,234,0.35)}
        .rf-btn-go{background:linear-gradient(135deg,#00ff9d,#00cc7a);color:#0a1929}
        .rf-btn-go:hover:not(:disabled){transform:translateY(-1px);box-shadow:0 8px 24px rgba(0,255,157,0.25)}
        .rf-row{display:flex;align-items:center;gap:12px;padding:12px 16px;background:rgba(255,255,255,0.015);border:1px solid rgba(255,255,255,0.04);border-radius:10px;transition:all .15s}
        .rf-row:hover{border-color:rgba(255,255,255,0.08)}
        .rf-tag{display:inline-flex;padding:3px 10px;border-radius:6px;font-size:.68rem;font-weight:600}
    </style>

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
        <div>
            <h1 style="font-size:1.5rem;font-weight:800;color:#fff;margin:0">Content Refresh</h1>
            <p style="font-size:.78rem;color:rgba(255,255,255,0.35);margin:2px 0 0">Detect stale content and generate AI-powered refresh briefs</p>
        </div>
    </div>

    {{-- Filter bar --}}
    <div class="rf-card" style="display:flex;align-items:center;gap:14px;padding:16px 20px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:10px">
            <span style="font-size:.78rem;color:rgba(255,255,255,0.5)">Stale threshold</span>
            <input type="number" wire:model.live="monthsThreshold" min="1" max="24" class="rf-input" style="width:70px;padding:7px 10px;font-size:.78rem;text-align:center">
            <span style="font-size:.78rem;color:rgba(255,255,255,0.5)">months</span>
        </div>
        <div style="display:flex;gap:4px">
            @foreach(['camera'=>'📷','lens'=>'🔍','accessory'=>'📦'] as $tv=>$ti)
                <button wire:click="setRefreshTypeFilter('{{ $tv }}')" style="padding:4px 10px;border-radius:6px;font-size:.68rem;font-weight:600;border:1px solid {{ $refreshTypeFilter===$tv?'rgba(0,255,157,0.3)':'rgba(255,255,255,0.06)' }};cursor:pointer;background:{{ $refreshTypeFilter===$tv?'rgba(0,255,157,0.08)':'transparent' }};color:{{ $refreshTypeFilter===$tv?'#00ff9d':'rgba(255,255,255,0.4)' }};transition:all .15s">{{ $ti }}</button>
            @endforeach
        </div>
        <div style="display:flex;align-items:center;gap:8px;margin-left:auto">
            <span style="font-size:.72rem;font-weight:600;color:#f59e0b;padding:4px 12px;border-radius:20px;background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.15)">{{ count($candidates) }} stale</span>
        </div>
    </div>

    {{-- Candidates --}}
    @if(!empty($candidates))
        <div class="rf-card" style="padding:0;overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid rgba(255,255,255,0.04);display:flex;align-items:center;justify-content:space-between">
                <h3 style="font-size:.85rem;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px">
                    <span style="width:8px;height:8px;border-radius:50%;background:#f59e0b"></span> Stale Products
                </h3>
            </div>
            <div style="max-height:420px;overflow-y:auto">
                @foreach($this->filteredCandidates as $c)
                    @php $isHidden = $refreshTypeFilter && ($c['type']??'') !== $refreshTypeFilter; @endphp
                    <div class="rf-row" style="border-radius:0;border-left:0;border-right:0;{{ $isHidden?'display:none':'' }};{{ $selectedProductId===$c['id']?'background:rgba(102,126,234,0.06)':'' }}">
                        <span style="color:#fff;flex:1;font-size:.82rem;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $c['title'] }}</span>
                        <span style="padding:2px 8px;border-radius:4px;font-size:.65rem;font-weight:700;text-transform:uppercase;{{ ($c['type']??'')==='camera'?'background:rgba(0,255,157,0.1);color:#00ff9d':(($c['type']??'')==='lens'?'background:rgba(102,126,234,0.1);color:#667eea':'background:rgba(168,85,247,0.1);color:#a78bfa') }}">{{ $c['type'] }}</span>
                        <span style="font-size:.72rem;color:rgba(255,255,255,0.35);min-width:80px;text-align:right">{{ $c['age_months'] }} mo</span>
                        <span style="font-size:.7rem;min-width:20px;text-align:center;color:{{ ($c['has_seo']??false)?'#10b981':'rgba(255,255,255,0.25)' }}">{{ ($c['has_seo']??false)?'✓':'—' }}</span>
                        <button wire:click="generateBrief({{ $c['id'] }})" class="rf-btn rf-btn-primary" style="font-size:.7rem;padding:5px 14px" {{ $loading?'disabled':'' }}>
                            {{ $loading && $selectedProductId===$c['id'] ? '...' : 'Brief' }}
                        </button>
                        <span onclick="event.stopPropagation();window.open('/admin/products/{{ $c['slug'] }}/edit','_blank')" style="font-size:.6rem;color:rgba(255,255,255,0.2);cursor:pointer;padding:2px 6px;border-radius:3px;border:1px solid rgba(255,255,255,0.06)" onmouseover="this.style.color='#fff';this.style.borderColor='rgba(255,255,255,0.2)'" onmouseout="this.style.color='rgba(255,255,255,0.2)';this.style.borderColor='rgba(255,255,255,0.06)'">✎</span>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <div style="text-align:center;padding:60px 20px">
            <div style="font-size:3rem;margin-bottom:12px;opacity:.15">🔄</div>
            <p style="font-size:.85rem;color:rgba(255,255,255,0.35)">No stale content found</p>
            <p style="font-size:.72rem;color:rgba(255,255,255,0.2);margin-top:4px">Try increasing the threshold or your content is up to date</p>
        </div>
    @endif

    {{-- Brief Preview --}}
    @if($selectedBrief && $selectedProductId)
        <div class="rf-card" style="border-color:rgba(102,126,234,0.15)">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
                <h3 style="font-size:.85rem;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px">
                    <span style="width:8px;height:8px;border-radius:50%;background:#667eea"></span> Refresh Brief
                </h3>
                <button wire:click="queueBrief({{ $selectedProductId }})" class="rf-btn rf-btn-go" style="font-size:.75rem;padding:7px 18px">Queue Refresh</button>
            </div>
            @if(!empty($selectedBrief['priority']))
                <span class="rf-tag" style="margin-bottom:12px;{{ $selectedBrief['priority']==='high'?'background:rgba(239,68,68,0.08);color:#ef4444;border:1px solid rgba(239,68,68,0.15)':'background:rgba(245,158,11,0.08);color:#f59e0b;border:1px solid rgba(245,158,11,0.15)' }}">Priority: {{ ucfirst($selectedBrief['priority']) }}</span>
            @endif
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                @if(!empty($selectedBrief['suggested_title_update']))
                    <div style="grid-column:span 2">
                        <span style="font-size:.68rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em">Suggested Title</span>
                        <p style="font-size:.82rem;color:#fff;margin:4px 0 0">{{ $selectedBrief['suggested_title_update'] }}</p>
                    </div>
                @endif
                @if(!empty($selectedBrief['outdated_info']))
                    <div>
                        <span style="font-size:.68rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em">Outdated</span>
                        <div style="margin-top:6px;display:flex;flex-direction:column;gap:4px">
                            @foreach($selectedBrief['outdated_info'] as $oi)
                                <div style="font-size:.75rem;color:rgba(239,68,68,0.7)">• {{ $oi }}</div>
                            @endforeach
                        </div>
                    </div>
                @endif
                @if(!empty($selectedBrief['new_info_to_add']))
                    <div>
                        <span style="font-size:.68rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em">Add</span>
                        <div style="margin-top:6px;display:flex;flex-direction:column;gap:4px">
                            @foreach($selectedBrief['new_info_to_add'] as $ni)
                                <div style="font-size:.75rem;color:rgba(16,185,129,0.7)">+ {{ $ni }}</div>
                            @endforeach
                        </div>
                    </div>
                @endif
                @if(!empty($selectedBrief['seo_improvements']))
                    <div style="grid-column:span 2">
                        <span style="font-size:.68rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em">SEO Improvements</span>
                        <div style="margin-top:6px;display:flex;gap:10px;flex-wrap:wrap">
                            @foreach($selectedBrief['seo_improvements'] as $si)
                                <div style="font-size:.75rem;color:rgba(102,126,234,0.7);background:rgba(102,126,234,0.06);padding:4px 10px;border-radius:6px">• {{ $si }}</div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</x-filament-panels::page>
