<x-filament-panels::page>
    <style>
        .seo-card{background:linear-gradient(145deg,rgba(22,24,40,0.9),rgba(30,32,55,0.9));border:1px solid rgba(255,255,255,0.06);border-radius:16px;padding:20px;margin-bottom:20px}
        .seo-input{width:100%;padding:9px 12px;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;font-size:.82rem;outline:none}
        .seo-input:focus{border-color:rgba(0,255,157,0.4)}
        select.seo-input{-webkit-appearance:none;appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='rgba(255,255,255,0.3)'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;padding-right:32px;cursor:pointer}
        select.seo-input option{background:#1a1b2e;color:#fff}
        .seo-stat{background:rgba(255,255,255,0.015);border:1px solid rgba(255,255,255,0.05);border-radius:12px;padding:16px;text-align:center}
        .seo-stat-val{font-size:1.5rem;font-weight:800;line-height:1.2}
        .seo-stat-label{font-size:.65rem;color:rgba(255,255,255,0.35);text-transform:uppercase;letter-spacing:.05em;margin-top:4px}
        .seo-btn{padding:10px 24px;border-radius:10px;font-size:.85rem;font-weight:700;border:none;cursor:pointer;transition:all .2s}
        .seo-btn-primary{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff}
        .seo-btn-primary:hover:not(:disabled){transform:translateY(-1px);box-shadow:0 8px 24px rgba(102,126,234,0.35)}
        .seo-btn-go{background:linear-gradient(135deg,#00ff9d,#00cc7a);color:#0a1929}
        .seo-btn-go:hover:not(:disabled){transform:translateY(-1px);box-shadow:0 8px 24px rgba(0,255,157,0.25)}
        .seo-audit-item{padding:10px 14px;border-bottom:1px solid rgba(255,255,255,0.03);display:flex;align-items:center;gap:10px;font-size:.78rem}
        .seo-bar{height:6px;border-radius:3px;background:rgba(255,255,255,0.05);overflow:hidden}
        .seo-bar-fill{height:100%;border-radius:3px;transition:width .3s}
    </style>

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
        <div>
            <h1 style="font-size:1.5rem;font-weight:800;color:#fff;margin:0">SEO Studio</h1>
            <p style="font-size:.78rem;color:rgba(255,255,255,0.35);margin:2px 0 0">Audit, generate, and optimize SEO meta for all products</p>
        </div>
    </div>

    {{-- Tabs --}}
    <div style="display:flex;gap:2px;margin-bottom:20px;background:rgba(255,255,255,0.02);border-radius:12px;padding:4px;width:fit-content">
        @foreach(['audit'=>'Audit','bulk'=>'Bulk Generate','scores'=>'Score Dashboard'] as $tv=>$tl)
            <button wire:click="setTab('{{ $tv }}')" style="padding:8px 20px;border-radius:10px;font-size:.8rem;font-weight:600;border:none;cursor:pointer;transition:all .2s;{{ $activeTab===$tv?'background:rgba(0,255,157,0.1);color:#00ff9d':'background:transparent;color:rgba(255,255,255,0.4)' }}">{{ $tl }}</button>
        @endforeach
    </div>

    {{-- ===== AUDIT TAB ===== --}}
    @if($activeTab === 'audit')
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        {{-- Product list --}}
        <div class="seo-card" style="padding:0;overflow:hidden">
            <div style="padding:12px 14px;border-bottom:1px solid rgba(255,255,255,0.04);display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <div style="display:flex;gap:4px;flex:1;min-width:0">
                    @foreach(['camera'=>'📷','lens'=>'🔍','accessory'=>'📦'] as $tv=>$ti)
                        <button wire:click="setAuditTypeFilter('{{ $tv }}')" style="padding:4px 10px;border-radius:6px;font-size:.68rem;font-weight:600;border:1px solid {{ $auditTypeFilter===$tv?'rgba(0,255,157,0.3)':'rgba(255,255,255,0.06)' }};cursor:pointer;background:{{ $auditTypeFilter===$tv?'rgba(0,255,157,0.08)':'transparent' }};color:{{ $auditTypeFilter===$tv?'#00ff9d':'rgba(255,255,255,0.4)' }};transition:all .15s;white-space:nowrap">{{ $ti }}</button>
                    @endforeach
                </div>
                <button wire:click="toggleBatchAuditMode" style="padding:4px 10px;border-radius:6px;font-size:.68rem;font-weight:600;border:1px solid {{ $batchAuditMode?'rgba(102,126,234,0.3)':'rgba(255,255,255,0.06)' }};cursor:pointer;background:{{ $batchAuditMode?'rgba(102,126,234,0.1)':'transparent' }};color:{{ $batchAuditMode?'#667eea':'rgba(255,255,255,0.4)' }};transition:all .15s;white-space:nowrap">{{ $batchAuditMode ? '✓ Multi (' . count($selectedAuditIds) . ')' : '☐ Multi' }}</button>
            </div>
            <div style="padding:8px 14px;border-bottom:1px solid rgba(255,255,255,0.04)">
                <input type="text" wire:model.live="auditSearch" class="seo-input" placeholder="Search products..." style="font-size:.78rem;padding:7px 10px">
            </div>
            @if($batchAuditMode && !empty($selectedAuditIds))
                <div style="padding:10px 14px;background:rgba(102,126,234,0.06);border-bottom:1px solid rgba(102,126,234,0.1);display:flex;align-items:center;gap:10px">
                    <span style="font-size:.72rem;color:#667eea;font-weight:600">{{ count($selectedAuditIds) }} selected</span>
                    <button wire:click="generateBatchAuditSeo" class="seo-btn seo-btn-primary" style="font-size:.7rem;padding:5px 14px;margin-left:auto" {{ $loading?'disabled':'' }}>{{ $loading?'Working...':'Generate SEO for Selected' }}</button>
                </div>
            @endif
            <div style="max-height:360px;overflow-y:auto">
                @foreach($this->auditProducts as $p)
                    @php $seoScore = $p['seo']['seo_score'] ?? null; @endphp
                    <div class="seo-audit-item" wire:click="{{ $batchAuditMode ? 'toggleAuditSelection('.$p['id'].')' : 'selectProduct('.$p['id'].')' }}" style="cursor:pointer;{{ $selectedProductId==$p['id']?'background:rgba(0,255,157,0.06)':(in_array($p['id'], $selectedAuditIds)?'background:rgba(102,126,234,0.06)':'') }}">
                        @if($batchAuditMode)
                            <input type="checkbox" style="accent-color:#667eea;width:15px;height:15px;flex-shrink:0" @checked(in_array($p['id'], $selectedAuditIds)) onclick="event.stopPropagation()">
                        @endif
                        <span style="padding:2px 6px;border-radius:4px;font-size:.6rem;font-weight:700;text-transform:uppercase;{{ $p['type']==='camera'?'background:rgba(0,255,157,0.1);color:#00ff9d':($p['type']==='lens'?'background:rgba(102,126,234,0.1);color:#667eea':'background:rgba(168,85,247,0.1);color:#a78bfa') }}">{{ $p['type'] }}</span>
                        <span style="color:#fff;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $p['title'] }}</span>
                        @if($seoScore !== null)
                            <span style="font-size:.65rem;font-weight:700;padding:1px 6px;border-radius:3px;{{ $seoScore>=80?'background:rgba(16,185,129,0.1);color:#10b981':($seoScore>=50?'background:rgba(245,158,11,0.1);color:#f59e0b':'background:rgba(239,68,68,0.1);color:#ef4444') }}">{{ $seoScore }}</span>
                        @endif
                        @if($p['brand'])<span style="font-size:.68rem;color:rgba(255,255,255,0.35)">{{ $p['brand'] }}</span>@endif
                        <span onclick="event.stopPropagation()" wire:click="openEditModal({{ $p['id'] }})" style="font-size:.6rem;color:rgba(255,255,255,0.2);cursor:pointer;padding:2px 6px;border-radius:3px;border:1px solid rgba(255,255,255,0.06)" onmouseover="this.style.color='#fff';this.style.borderColor='rgba(255,255,255,0.2)'" onmouseout="this.style.color='rgba(255,255,255,0.2)';this.style.borderColor='rgba(255,255,255,0.06)'">✎</span>
                    </div>
                @endforeach
            </div>
        </div>
        {{-- Audit result --}}
        <div class="seo-card">
            @if($auditData)
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px">
                    <div style="font-size:2rem;font-weight:800;color:{{ ($auditData['seo_score']??0)>=80?'#10b981':(($auditData['seo_score']??0)>=50?'#f59e0b':'#ef4444') }}">{{ $auditData['seo_score'] ?? '—' }}</div>
                    <div>
                        <div style="font-size:.72rem;color:rgba(255,255,255,0.5);text-transform:uppercase">SEO Score / 100</div>
                        <div class="seo-bar" style="width:120px;margin-top:4px"><div class="seo-bar-fill" style="width:{{ $auditData['seo_score']??0 }}%;background:{{ ($auditData['seo_score']??0)>=80?'#10b981':(($auditData['seo_score']??0)>=50?'#f59e0b':'#ef4444') }}"></div></div>
                    </div>
                </div>
                {{-- Editable SEO fields --}}
                <div style="margin-bottom:14px;display:flex;flex-direction:column;gap:8px">
                    <div>
                        <label style="font-size:.65rem;color:rgba(255,255,255,0.35);text-transform:uppercase;letter-spacing:.05em;margin-bottom:3px;display:block">Focus Keyword</label>
                        <input type="text" wire:model="editKeyword" class="seo-input" style="font-size:.75rem;padding:7px 10px" placeholder="e.g. best mirrorless camera 2026">
                    </div>
                    <div>
                        <label style="font-size:.65rem;color:rgba(255,255,255,0.35);text-transform:uppercase;letter-spacing:.05em;margin-bottom:3px;display:block">Meta Title</label>
                        <input type="text" wire:model="editTitle" class="seo-input" style="font-size:.75rem;padding:7px 10px" placeholder="SEO title (50-60 chars)">
                    </div>
                    <div>
                        <label style="font-size:.65rem;color:rgba(255,255,255,0.35);text-transform:uppercase;letter-spacing:.05em;margin-bottom:3px;display:block">Meta Description</label>
                        <textarea wire:model="editDescription" class="seo-input" rows="2" style="font-size:.75rem;padding:7px 10px;resize:vertical" placeholder="145-155 character description"></textarea>
                    </div>
                    <button wire:click="saveManualSeo" class="seo-btn seo-btn-go" style="font-size:.7rem;padding:6px 14px;align-self:flex-start">Save SEO Data</button>
                </div>

                @if(!empty($auditData['checks']))
                    <div style="margin-bottom:12px;display:flex;flex-direction:column;gap:4px">
                        @foreach($auditData['checks'] as $check)
                            <div style="font-size:.7rem;color:{{ ($check['pass']??false)?'#10b981':'#ef4444' }}">{{ ($check['pass']??false)?'✓':'✗' }} {{ $check['label'] ?? '' }}</div>
                        @endforeach
                    </div>
                @endif
                <div style="display:flex;gap:8px">
                    <button wire:click="generateMeta" class="seo-btn seo-btn-primary" style="font-size:.75rem;padding:8px 16px" {{ $loading?'disabled':'' }}>{{ $loading?'...':'Generate Meta' }}</button>
                    @if($metaResult)<button wire:click="applyMeta" class="seo-btn seo-btn-go" style="font-size:.75rem;padding:8px 16px">Apply Meta</button>@endif
                    <button wire:click="generateOverview" class="seo-btn seo-btn-primary" style="font-size:.75rem;padding:8px 16px;background:linear-gradient(135deg,#a78bfa,#7c3aed)" {{ $loading?'disabled':'' }}>AI Overview</button>
                    @if($overviewResult)<button wire:click="applyOverview" class="seo-btn seo-btn-go" style="font-size:.75rem;padding:8px 16px">Apply Overview</button>@endif
                    <button wire:click="optimizeContent" class="seo-btn seo-btn-primary" style="font-size:.75rem;padding:8px 16px;background:linear-gradient(135deg,#f59e0b,#d97706);{{ $loading?'opacity:.6':'' }}" {{ $loading?'disabled':'' }}>
                        @if($loading)<span style="display:inline-block;width:12px;height:12px;border:2px solid rgba(255,255,255,0.3);border-top-color:#fff;border-radius:50%;animation:spin .6s linear infinite;vertical-align:middle;margin-right:5px"></span>Working...@else AI Optimize Content @endif
                    </button>
                </div>
                @if($optimizedContent)
                    <div style="margin-top:12px;padding:12px;background:rgba(245,158,11,0.06);border:1px solid rgba(245,158,11,0.15);border-radius:10px;font-size:.72rem;color:rgba(255,255,255,0.5);line-height:1.5">
                        <div style="font-weight:700;color:#f59e0b;margin-bottom:6px">Optimized Content — Review Changes</div>
                        @if(!empty($optimizedContent['changes_made']))
                            @foreach($optimizedContent['changes_made'] as $change)
                                <div style="color:rgba(255,255,255,0.45);margin-bottom:2px">• {{ $change }}</div>
                            @endforeach
                        @endif
                        <div style="margin-top:6px;font-size:.7rem;color:rgba(255,255,255,0.35)">New excerpt: {{ \Illuminate\Support\Str::limit($optimizedContent['excerpt'] ?? '', 120) }}</div>
                        <button wire:click="applyOptimizedContent" class="seo-btn seo-btn-go" style="font-size:.68rem;padding:5px 14px;margin-top:8px">Apply Optimization</button>
                    </div>
                @endif
                @if($metaResult)
                    <div style="margin-top:12px;padding:12px;background:rgba(0,255,157,0.04);border:1px solid rgba(0,255,157,0.1);border-radius:10px;font-size:.72rem;color:rgba(255,255,255,0.5);line-height:1.5">
                        <div style="font-weight:700;color:#00ff9d;margin-bottom:4px">Generated Meta</div>
                        <div>Title: {{ $metaResult['title'] ?? '' }}</div>
                        <div>Keyword: {{ $metaResult['focus_keyword'] ?? '' }}</div>
                        <div>Description: {{ \Illuminate\Support\Str::limit($metaResult['description'] ?? '', 120) }}</div>
                    </div>
                @endif
            @else
                <div style="text-align:center;padding:40px;color:rgba(255,255,255,0.2);font-size:.78rem">Select a product to run SEO audit</div>
            @endif
        </div>
    </div>
    @endif

    {{-- ===== BULK TAB ===== --}}
    @if($activeTab === 'bulk')
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:20px">
        @foreach([
            ['key'=>'total','label'=>'Total Products','color'=>'#fff','filter'=>null],
            ['key'=>'with_seo','label'=>'Have SEO','color'=>'#667eea','filter'=>null],
            ['key'=>'missing_all','label'=>'Missing SEO','color'=>'#ef4444','filter'=>'missing'],
            ['key'=>'avg_score','label'=>'Avg Score','color'=>'#10b981','filter'=>null]
        ] as $stat)
            <div class="seo-stat" @if($stat['filter']) wire:click="setBulkScoreFilter('{{ $stat['filter'] }}')" style="cursor:pointer;{{ $bulkScoreFilter===$stat['filter']?'border-color:'.$stat['color'].';box-shadow:0 0 0 1px '.$stat['color']:'' }}" @endif>
                <div class="seo-stat-val" style="color:{{ $stat['color'] }}">{{ $seoStats[$stat['key']] ?? 0 }}{{ $stat['key']==='avg_score'?'%':'' }}</div>
                <div class="seo-stat-label">{{ $stat['label'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Score tiers --}}
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:20px">
        @php
            $tiers = [
                ['Excellent (80+)',$seoStats['score_80_plus']??0,'#10b981','excellent'],
                ['Needs Work (40-79)',($seoStats['with_seo']??0)-($seoStats['score_80_plus']??0)-($seoStats['score_0_40']??0),'#f59e0b','needs_work'],
                ['Critical (<40)',$seoStats['score_0_40']??0,'#ef4444','critical']
            ];
        @endphp
        @foreach($tiers as [$label,$count,$color,$filter])
            <div wire:click="setBulkScoreFilter('{{ $filter }}')" style="cursor:pointer;background:rgba(255,255,255,0.015);border:1px solid {{ $bulkScoreFilter===$filter?$color:'rgba(255,255,255,0.04)' }};border-radius:12px;padding:14px;text-align:center;transition:all .15s;{{ $bulkScoreFilter===$filter?'box-shadow:0 0 0 1px '.$color:'' }}" onmouseover="this.style.borderColor='{{ $color }}'" onmouseout="this.style.borderColor='{{ $bulkScoreFilter===$filter?$color:'rgba(255,255,255,0.04)' }}'">
                <div style="font-size:1.3rem;font-weight:800;color:{{ $color }}">{{ $count }}</div>
                <div style="font-size:.65rem;color:rgba(255,255,255,0.35);text-transform:uppercase;margin-top:2px">{{ $label }}</div>
            </div>
        @endforeach
    </div>

    <div class="seo-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
            <h3 style="font-size:.85rem;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px">
                <span style="width:8px;height:8px;border-radius:50%;background:#f59e0b"></span> Products Needing SEO ({{ $productsNeedingSeo->count() }})
            </h3>
            <span style="font-size:.7rem;color:rgba(255,255,255,0.25)">Focus keyword missing or score &lt;50</span>
        </div>
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;flex-wrap:wrap">
            <div style="display:flex;gap:4px">
                @foreach(['camera'=>'📷','lens'=>'🔍','accessory'=>'📦'] as $tv=>$ti)
                    <button wire:click="setBulkTypeFilter('{{ $tv }}')" style="padding:4px 10px;border-radius:6px;font-size:.68rem;font-weight:600;border:1px solid {{ $bulkTypeFilter===$tv?'rgba(0,255,157,0.3)':'rgba(255,255,255,0.06)' }};cursor:pointer;background:{{ $bulkTypeFilter===$tv?'rgba(0,255,157,0.08)':'transparent' }};color:{{ $bulkTypeFilter===$tv?'#00ff9d':'rgba(255,255,255,0.4)' }};transition:all .15s">{{ $ti }}</button>
                @endforeach
            </div>
            {{-- Sort --}}
            <div style="display:flex;gap:3px">
                <button wire:click="setBulkSort('score_asc')" style="padding:4px 8px;border-radius:6px;font-size:.65rem;font-weight:600;border:1px solid {{ $bulkSort==='score_asc'?'rgba(239,68,68,0.3)':'rgba(255,255,255,0.06)' }};cursor:pointer;background:{{ $bulkSort==='score_asc'?'rgba(239,68,68,0.08)':'transparent' }};color:{{ $bulkSort==='score_asc'?'#ef4444':'rgba(255,255,255,0.4)' }};transition:all .15s">↑ Low first</button>
                <button wire:click="setBulkSort('score_desc')" style="padding:4px 8px;border-radius:6px;font-size:.65rem;font-weight:600;border:1px solid {{ $bulkSort==='score_desc'?'rgba(16,185,129,0.3)':'rgba(255,255,255,0.06)' }};cursor:pointer;background:{{ $bulkSort==='score_desc'?'rgba(16,185,129,0.08)':'transparent' }};color:{{ $bulkSort==='score_desc'?'#10b981':'rgba(255,255,255,0.4)' }};transition:all .15s">↓ High first</button>
            </div>
            {{-- Select controls --}}
            <button wire:click="selectAllBulk" style="padding:4px 8px;border-radius:6px;font-size:.65rem;font-weight:600;border:1px solid rgba(255,255,255,0.06);cursor:pointer;background:transparent;color:rgba(255,255,255,0.4);transition:all .15s">Select all</button>
            @if(!empty($bulkSelectedIds))<button wire:click="clearBulkSelection" style="padding:4px 8px;border-radius:6px;font-size:.65rem;font-weight:600;border:1px solid rgba(255,255,255,0.06);cursor:pointer;background:transparent;color:rgba(255,255,255,0.4)">Clear</button>@endif
            <button wire:click="generateBulkSeo" class="seo-btn seo-btn-go" style="font-size:.75rem;padding:8px 16px" {{ $bulkProgress?'disabled':'' }}>
                {{ $bulkProgress ? "{$bulkDone}/{$bulkTotal}" : (empty($bulkSelectedIds) ? 'Generate SEO' : 'SEO (' . count($bulkSelectedIds) . ')') }}
            </button>
            <button wire:click="bulkOptimizeContent" class="seo-btn seo-btn-primary" style="font-size:.75rem;padding:8px 16px;background:linear-gradient(135deg,#f59e0b,#d97706);{{ $loading?'opacity:.6':'' }}" {{ $loading?'disabled':'' }}>
                @if($loading)<span style="display:inline-block;width:12px;height:12px;border:2px solid rgba(255,255,255,0.3);border-top-color:#fff;border-radius:50%;animation:spin .6s linear infinite;vertical-align:middle;margin-right:5px"></span>Working...@else {{ empty($bulkSelectedIds) ? 'Optimize All Content' : 'Optimize (' . count($bulkSelectedIds) . ')' }} @endif
            </button>
            <button wire:click="recalculateAll" class="seo-btn seo-btn-primary" style="font-size:.75rem;padding:8px 16px">Recalculate Scores</button>
        </div>
        @if($bulkProgress)
            <div class="seo-bar" style="margin-bottom:12px"><div class="seo-bar-fill" style="width:{{ $bulkTotal>0?round($bulkDone/$bulkTotal*100):0 }}%;background:#667eea"></div></div>
        @endif
        <div style="max-height:300px;overflow-y:auto">
            @foreach($productsNeedingSeo as $p)
                @php $ss = $p->seo->seo_score ?? 0; @endphp
                <div class="seo-audit-item" wire:click="toggleBulkSelect({{ $p->id }})" style="cursor:pointer;{{ in_array($p->id, $bulkSelectedIds)?'background:rgba(102,126,234,0.08)':'' }}">
                    <input type="checkbox" style="accent-color:#667eea;width:14px;height:14px;flex-shrink:0" @checked(in_array($p->id, $bulkSelectedIds)) onclick="event.stopPropagation()">
                    <span style="padding:2px 6px;border-radius:4px;font-size:.6rem;font-weight:700;text-transform:uppercase;{{ $p->type==='camera'?'background:rgba(0,255,157,0.1);color:#00ff9d':($p->type==='lens'?'background:rgba(102,126,234,0.1);color:#667eea':'background:rgba(168,85,247,0.1);color:#a78bfa') }}">{{ $p->type }}</span>
                    <span style="color:#fff;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $p->title }}</span>
                    <span style="font-size:.65rem;font-weight:700;padding:1px 6px;border-radius:3px;{{ $ss>=80?'background:rgba(16,185,129,0.1);color:#10b981':($ss>=50?'background:rgba(245,158,11,0.1);color:#f59e0b':'background:rgba(239,68,68,0.1);color:#ef4444') }}">{{ $ss ?: '—' }}</span>
                    <span onclick="event.stopPropagation()" wire:click="openEditModal({{ $p->id }})" style="font-size:.6rem;color:rgba(255,255,255,0.2);cursor:pointer;padding:2px 6px;border-radius:3px;border:1px solid rgba(255,255,255,0.06)" onmouseover="this.style.color='#fff';this.style.borderColor='rgba(255,255,255,0.2)'" onmouseout="this.style.color='rgba(255,255,255,0.2)';this.style.borderColor='rgba(255,255,255,0.06)'">✎</span>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ===== SCORES TAB ===== --}}
    @if($activeTab === 'scores')
    {{-- Summary --}}
    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin-bottom:20px">
        @foreach([
            ['Products','total','#fff'],['With SEO','with_seo','#667eea'],['Avg Score','avg_score','#10b981'],['≥80','score_80_plus','#10b981'],['<40','score_0_40','#ef4444']
        ] as [$label,$key,$color])
            <div class="seo-stat">
                <div class="seo-stat-val" style="color:{{ $color }}">{{ $seoStats[$key] ?? 0 }}{{ $key==='avg_score'?'%':'' }}</div>
                <div class="seo-stat-label">{{ $label }}</div>
            </div>
        @endforeach
    </div>

    {{-- Type filter --}}
    <div style="display:flex;gap:4px;margin-bottom:16px">
        @foreach(['camera'=>'📷','lens'=>'🔍','accessory'=>'📦'] as $tv=>$ti)
            <button wire:click="setScoresTypeFilter('{{ $tv }}')" style="padding:5px 12px;border-radius:6px;font-size:.7rem;font-weight:600;border:1px solid {{ $scoresTypeFilter===$tv?'rgba(0,255,157,0.3)':'rgba(255,255,255,0.06)' }};cursor:pointer;background:{{ $scoresTypeFilter===$tv?'rgba(0,255,157,0.08)':'transparent' }};color:{{ $scoresTypeFilter===$tv?'#00ff9d':'rgba(255,255,255,0.4)' }};transition:all .15s">{{ $ti }}</button>
        @endforeach
    </div>

    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:16px;margin-bottom:20px">
        {{-- Score Distribution --}}
        <div class="seo-card">
            <h3 style="font-size:.85rem;font-weight:700;color:#fff;margin-bottom:16px;display:flex;align-items:center;gap:8px"><span style="width:8px;height:8px;border-radius:50%;background:#667eea"></span> Score Distribution</h3>
            @foreach($scoreDistribution as $range => $count)
                @php $pct = ($seoStats['with_seo']??0)>0?round($count/($seoStats['with_seo']??1)*100):0; $isActive = $scoresBandFilter===$range; $colors = str_starts_with($range,'80')?['#10b981','rgba(16,185,129,0.08)']:(str_starts_with($range,'60')?['#667eea','rgba(102,126,234,0.08)']:(str_starts_with($range,'40')?['#f59e0b','rgba(245,158,11,0.08)']:['#ef4444','rgba(239,68,68,0.08)'])); @endphp
                <div wire:click="setScoresBandFilter('{{ $range }}')" style="margin-bottom:8px;cursor:pointer;padding:10px 14px;border-radius:10px;transition:all .15s;background:{{ $isActive?$colors[1]:'transparent' }};border:1px solid {{ $isActive?$colors[0]:'transparent' }}" onmouseover="this.style.background='{{ $colors[1] }}'" onmouseout="this.style.background='{{ $isActive?$colors[1]:'transparent' }}'">
                    <div style="display:flex;justify-content:space-between;align-items:center;font-size:.75rem;margin-bottom:5px">
                        <span style="font-weight:600;color:{{ $isActive?$colors[0]:'rgba(255,255,255,0.6)' }}">Score {{ $range }}</span>
                        <span style="padding:2px 10px;border-radius:20px;font-size:.68rem;font-weight:700;background:{{ $colors[1] }};color:{{ $colors[0] }}">{{ $count }} <span style="font-weight:400;opacity:.7">({{ $pct }}%)</span></span>
                    </div>
                    <div class="seo-bar"><div class="seo-bar-fill" style="width:{{ $pct }}%;background:{{ $colors[0] }}"></div></div>
                </div>
            @endforeach
        </div>

        {{-- Quick Wins --}}
        <div class="seo-card" style="display:flex;flex-direction:column">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
                <h3 style="font-size:.85rem;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px;margin:0"><span style="width:8px;height:8px;border-radius:50%;background:#00ff9d"></span> Quick Wins</h3>
                <span style="font-size:.65rem;color:rgba(255,255,255,0.25)">Highest impact fixes</span>
            </div>
            @if(empty($quickWins))
                <div style="text-align:center;padding:24px;color:rgba(255,255,255,0.2)">No quick wins found — your SEO is in great shape!</div>
            @else
                <div style="flex:1;display:flex;flex-direction:column;gap:0">
                @foreach($quickWins as $i => $qw)
                    @php $p = $qw['product']; $colors2 = ['#667eea','#a78bfa','#00ff9d','#f59e0b','#ef4444']; $c2 = $colors2[$i%5]; @endphp
                    <div style="padding:12px 14px;background:rgba(255,255,255,0.015);border:1px solid rgba(255,255,255,0.04);border-radius:10px;margin-bottom:8px;border-left:3px solid {{ $c2 }};transition:all .15s" onmouseover="this.style.borderColor='rgba(255,255,255,0.1)';this.style.background='rgba(255,255,255,0.025)'" onmouseout="this.style.borderColor='rgba(255,255,255,0.04)';this.style.background='rgba(255,255,255,0.015)'">
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:.78rem;margin-bottom:6px">
                            <span style="color:#fff;font-weight:600">{{ $p->title }}</span>
                            <span style="font-size:.68rem;font-weight:700;color:{{ $c2 }};padding:2px 8px;background:rgba(255,255,255,0.03);border-radius:12px">+{{ $qw['gain'] }} pts</span>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:3px">
                        @foreach(array_slice($qw['suggestions']??[],0,3) as $s)
                            <div style="font-size:.68rem;color:rgba(255,255,255,0.45);padding-left:6px;display:flex;align-items:center;gap:4px"><span style="color:{{ $c2 }}">•</span> {{ $s['label'] ?? $s['message'] ?? '' }}</div>
                        @endforeach
                        </div>
                    </div>
                @endforeach
                </div>
            @endif
            <button wire:click="recalculateAll" class="seo-btn seo-btn-primary" style="margin-top:auto;font-size:.75rem;padding:8px 16px;align-self:flex-end">Recalculate All Scores</button>
        </div>
    </div>

    {{-- Filtered products --}}
    @if($scoresBandFilter || $scoresTypeFilter)
        @php $fp = $this->filteredScoreProducts; @endphp
        <div class="seo-card" style="padding:0;overflow:hidden">
            <div style="padding:14px 20px;border-bottom:1px solid rgba(255,255,255,0.04);display:flex;align-items:center;gap:10px">
                <span style="width:8px;height:8px;border-radius:50%;background:#667eea"></span>
                <span style="font-size:.82rem;font-weight:700;color:#fff">{{ count($fp) }} Products</span>
                @if($scoresBandFilter)<span style="font-size:.68rem;color:rgba(255,255,255,0.35)">Score: {{ $scoresBandFilter }}</span>@endif
                @if($scoresTypeFilter)<span style="font-size:.68rem;color:rgba(255,255,255,0.35)">Type: {{ $scoresTypeFilter }}</span>@endif
            </div>
            @if(empty($fp))
                <p style="font-size:.78rem;color:rgba(255,255,255,0.3);padding:20px;text-align:center">No products match this filter</p>
            @else
                <div style="max-height:300px;overflow-y:auto">
                    @foreach($fp as $p)
                        @php $ss = $p['seo']['seo_score'] ?? 0; @endphp
                        <div class="seo-audit-item">
                            <span style="padding:2px 6px;border-radius:4px;font-size:.6rem;font-weight:700;text-transform:uppercase;{{ ($p['type']??'')==='camera'?'background:rgba(0,255,157,0.1);color:#00ff9d':(($p['type']??'')==='lens'?'background:rgba(102,126,234,0.1);color:#667eea':'background:rgba(168,85,247,0.1);color:#a78bfa') }}">{{ $p['type'] }}</span>
                            <span style="color:#fff;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $p['title'] }}</span>
                            <span style="font-size:.65rem;font-weight:700;padding:1px 6px;border-radius:3px;{{ $ss>=80?'background:rgba(16,185,129,0.1);color:#10b981':($ss>=50?'background:rgba(245,158,11,0.1);color:#f59e0b':'background:rgba(239,68,68,0.1);color:#ef4444') }}">{{ $ss }}</span>
                            <span onclick="event.stopPropagation()" wire:click="openEditModal({{ $p['id'] }})" style="font-size:.6rem;color:rgba(255,255,255,0.2);cursor:pointer;padding:2px 6px;border-radius:3px;border:1px solid rgba(255,255,255,0.06)" onmouseover="this.style.color='#fff';this.style.borderColor='rgba(255,255,255,0.2)'" onmouseout="this.style.color='rgba(255,255,255,0.2)';this.style.borderColor='rgba(255,255,255,0.06)'">✎</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
    @endif
    {{-- Edit Modal --}}
    @if($showEditModal)
        <div x-data x-on:keydown.escape.window="$wire.closeEditModal()" @click="$wire.closeEditModal()" style="position:fixed;inset:0;z-index:999;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.6);backdrop-filter:blur(4px)">
            <div style="background:linear-gradient(145deg,rgba(22,24,40,0.98),rgba(30,32,55,0.98));border:1px solid rgba(255,255,255,0.1);border-radius:18px;width:720px;max-height:85vh;overflow-y:auto;padding:24px;box-shadow:0 20px 60px rgba(0,0,0,0.5)" onclick="event.stopPropagation()">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
                    <h3 style="font-size:1rem;font-weight:700;color:#fff">Edit Product</h3>
                    <button wire:click="closeEditModal" style="background:none;border:none;color:rgba(255,255,255,0.4);cursor:pointer;font-size:1.2rem">✕</button>
                </div>
                <div style="display:flex;flex-direction:column;gap:12px">
                    {{-- Basic --}}
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Title *</label>
                            <input type="text" wire:model="editingTitle" class="seo-input" style="font-size:.78rem">
                        </div>
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Brand</label>
                            <input type="text" wire:model="editingBrand" class="seo-input" style="font-size:.78rem">
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px">
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Type</label>
                            <select wire:model="editingType" class="seo-input" style="font-size:.78rem;padding:8px 10px">
                                <option value="">—</option><option value="camera">Camera</option><option value="lens">Lens</option><option value="accessory">Accessory</option>
                            </select>
                        </div>
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Rating</label>
                            <input type="number" wire:model="editingRating" min="1" max="5" step="0.1" class="seo-input" style="font-size:.78rem">
                        </div>
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Badge</label>
                            <input type="text" wire:model="editingBadge" class="seo-input" style="font-size:.78rem" placeholder="e.g. BESTSELLER">
                        </div>
                    </div>
                    <div>
                        <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Subtitle</label>
                        <input type="text" wire:model="editingSubtitle" class="seo-input" style="font-size:.78rem">
                    </div>
                    <div>
                        <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Excerpt</label>
                        <textarea wire:model="editingExcerpt" class="seo-input" rows="2" style="font-size:.78rem;resize:vertical"></textarea>
                    </div>
                    {{-- SEO --}}
                    <div style="border-top:1px solid rgba(255,255,255,0.05);padding-top:10px">
                        <span style="font-size:.65rem;color:rgba(0,255,157,0.5);text-transform:uppercase;letter-spacing:.05em">SEO Meta</span>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Focus Keyword</label>
                            <input type="text" wire:model="editingSeoKeyword" class="seo-input" style="font-size:.78rem">
                        </div>
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">SEO Title</label>
                            <input type="text" wire:model="editingSeoTitle" class="seo-input" style="font-size:.78rem">
                        </div>
                    </div>
                    <div>
                        <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Meta Description</label>
                        <textarea wire:model="editingSeoDescription" class="seo-input" rows="2" style="font-size:.78rem;resize:vertical"></textarea>
                    </div>
                    {{-- Taxonomy --}}
                    <div style="border-top:1px solid rgba(255,255,255,0.05);padding-top:10px">
                        <span style="font-size:.65rem;color:rgba(102,126,234,0.5);text-transform:uppercase;letter-spacing:.05em">Taxonomy</span>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Group</label>
                            <select wire:model.live="editingGroupId" class="seo-input" style="font-size:.78rem;padding:8px 10px">
                                <option value="">—</option>@foreach(\App\Models\ProductGroup::orderBy('name')->get() as $g)<option value="{{$g->id}}">{{$g->name}}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Type</label>
                            <select wire:model="editingTypeId" class="seo-input" style="font-size:.78rem;padding:8px 10px">
                                <option value="">—</option>@foreach($this->editTypeOptions as $t)<option value="{{$t['id']}}">{{$t['name']}}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Category</label>
                            <select wire:model="editingCategoryId" class="seo-input" style="font-size:.78rem;padding:8px 10px">
                                <option value="">—</option>@foreach($this->editCategoryOptions as $c)<option value="{{$c['id']}}">{{$c['name']}}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Tier</label>
                            <select wire:model="editingTierId" class="seo-input" style="font-size:.78rem;padding:8px 10px">
                                <option value="">—</option>@foreach($this->editTierOptions as $tier)<option value="{{$tier['id']}}">{{$tier['name']}}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    {{-- Content --}}
                    <div style="border-top:1px solid rgba(255,255,255,0.05);padding-top:10px">
                        <span style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em">Content</span>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Amazon Link</label>
                            <input type="text" wire:model="editingAmazonLink" class="seo-input" style="font-size:.78rem">
                        </div>
                        <div>
                            <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Specs (JSON)</label>
                            <input type="text" wire:model="editingSpecs" class="seo-input" style="font-size:.75rem;font-family:monospace">
                        </div>
                    </div>
                    <div>
                        <label style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px">Content (Markdown)</label>
                        <textarea wire:model="editingContent" class="seo-input" rows="12" style="font-size:.75rem;resize:vertical;font-family:monospace"></textarea>
                    </div>
                    <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:8px">
                        <button wire:click="closeEditModal" class="seo-btn seo-btn-primary" style="background:rgba(255,255,255,0.06);color:rgba(255,255,255,0.6);border:1px solid rgba(255,255,255,0.1)">Cancel</button>
                        <button wire:click="saveEditedProduct" class="seo-btn seo-btn-go">Save Changes</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
