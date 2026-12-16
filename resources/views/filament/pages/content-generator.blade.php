<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/filament/content-generator.css') }}?v={{ time() }}">
    <link rel="stylesheet" href="{{ asset('css/filament/automation-dashboard.css') }}">

    {{-- Active AI Indicator --}}
    @php
        $activeProvider = config('gemini.active_provider', 'gemini');
        $providerLabel = $activeProvider === 'deepseek' ? 'DeepSeek' : 'Gemini';
        $providerColor = $activeProvider === 'deepseek' ? '#4facfe' : '#00ff9d';
    @endphp
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
        <div>
            <h1 style="font-size:1.5rem;font-weight:800;color:#fff;margin:0">Content Studio</h1>
            <p style="font-size:.78rem;color:rgba(255,255,255,0.35);margin:2px 0 0">AI-powered content generation</p>
        </div>
        <div style="display:flex;align-items:center;gap:8px;padding:6px 14px;background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.06);border-radius:20px">
            <span style="width:7px;height:7px;border-radius:50%;background:{{ $providerColor }};box-shadow:0 0 6px {{ $providerColor }}"></span>
            <span style="font-size:.7rem;color:rgba(255,255,255,0.4)">Active</span>
            <span style="font-size:.72rem;font-weight:700;color:{{ $providerColor }}">{{ $providerLabel }}</span>
        </div>
    </div>

    {{-- Tabs --}}
    <div style="display:flex;gap:2px;margin-bottom:20px;background:rgba(255,255,255,0.02);border-radius:12px;padding:4px;width:fit-content;flex-wrap:wrap">
        <button wire:click="setTab('single')" style="padding:8px 20px;border-radius:10px;font-size:.8rem;font-weight:600;border:none;cursor:pointer;transition:all .2s;{{ $activeTab==='single'?'background:rgba(0,255,157,0.1);color:#00ff9d':'background:transparent;color:rgba(255,255,255,0.4)' }}">Single</button>
        <button wire:click="setTab('slash')" style="padding:8px 20px;border-radius:10px;font-size:.8rem;font-weight:700;border:none;cursor:pointer;transition:all .2s;{{ $activeTab==='slash'?'background:rgba(56,189,248,0.14);color:#38bdf8':'background:transparent;color:rgba(255,255,255,0.55)' }}">✨ Vision &amp; /Slash Studio</button>
        <button wire:click="setTab('smart')" style="padding:8px 20px;border-radius:10px;font-size:.8rem;font-weight:600;border:none;cursor:pointer;transition:all .2s;{{ $activeTab==='smart'?'background:rgba(168,85,247,0.1);color:#a78bfa':'background:transparent;color:rgba(255,255,255,0.4)' }}">Smart</button>
        <button wire:click="setTab('batch')" style="padding:8px 20px;border-radius:10px;font-size:.8rem;font-weight:600;border:none;cursor:pointer;transition:all .2s;{{ $activeTab==='batch'?'background:rgba(102,126,234,0.1);color:#667eea':'background:transparent;color:rgba(255,255,255,0.4)' }}">Batch</button>
        <button wire:click="setTab('chat')" style="padding:8px 20px;border-radius:10px;font-size:.8rem;font-weight:600;border:none;cursor:pointer;transition:all .2s;{{ $activeTab==='chat'?'background:rgba(245,158,11,0.1);color:#f59e0b':'background:transparent;color:rgba(255,255,255,0.4)' }}">Chat</button>
    </div>

    {{-- ========== TAB: VISION & /SLASH STUDIO ========== --}}
    @if($activeTab === 'slash')
    @php
        $allCommands = \App\Services\Ai\AiSlashModuleService::COMMANDS;
        $recentProducts = \App\Models\Product::select('id', 'title', 'type', 'brand')->orderByDesc('updated_at')->limit(100)->get();
    @endphp
    <div class="cg-card mb-6" style="padding:20px;border:1px solid rgba(56,189,248,0.22)">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:16px">
            <div>
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="width:9px;height:9px;border-radius:50%;background:#38bdf8;box-shadow:0 0 10px #38bdf8"></span>
                    <span style="font-size:.92rem;font-weight:800;color:#fff">Multimodal Vision &amp; /Slash Command Studio</span>
                </div>
                <p style="font-size:.74rem;color:rgba(255,255,255,0.45);margin:3px 0 0">Upload a product image or pick any product, then run <code>/overview</code>, <code>/explore</code>, <code>/BTS</code>, <code>/versus</code>, <code>/faq</code>, or <code>/all</code>.</p>
            </div>
            <button wire:click="upgradeCatalogSlashModules" wire:loading.attr="disabled" style="padding:8px 14px;border-radius:10px;background:rgba(0,255,157,0.12);border:1px solid rgba(0,255,157,0.3);color:#00ff9d;font-size:.75rem;font-weight:700;cursor:pointer">
                🚀 Bulk Enrich 50 Catalog Products (/all)
            </button>
        </div>

        {{-- Slash Command Pills --}}
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
            <button type="button" wire:click="selectSlashCommand('/all')" style="padding:7px 13px;border-radius:9px;font-family:monospace;font-size:.76rem;font-weight:700;cursor:pointer;border:1px solid {{ $slashCommand==='/all'?'#00ff9d':'rgba(255,255,255,0.1)' }};background:{{ $slashCommand==='/all'?'rgba(0,255,157,0.16)':'rgba(255,255,255,0.03)' }};color:{{ $slashCommand==='/all'?'#00ff9d':'#cbd5e1' }}">
                🚀 /all (Full Review + All 5 Sections)
            </button>
            @foreach($allCommands as $cKey => $cMeta)
                <button type="button" wire:click="selectSlashCommand('{{ $cMeta['cmd'] }}')" style="padding:7px 13px;border-radius:9px;font-family:monospace;font-size:.75rem;font-weight:700;cursor:pointer;border:1px solid {{ strcasecmp($slashCommand, $cMeta['cmd'])===0 ? $cMeta['accent'] : 'rgba(255,255,255,0.1)' }};background:{{ strcasecmp($slashCommand, $cMeta['cmd'])===0 ? $cMeta['accent'].'22' : 'rgba(255,255,255,0.03)' }};color:{{ strcasecmp($slashCommand, $cMeta['cmd'])===0 ? $cMeta['accent'] : '#cbd5e1' }}">
                    {{ $cMeta['icon'] }} {{ $cMeta['cmd'] }} — {{ $cMeta['label'] }}
                </button>
            @endforeach
        </div>

        {{-- Inputs Grid --}}
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:14px">
            <div>
                <label class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1 block">1. Upload Product Image (Vision)</label>
                <input type="file" wire:model="visionUpload" accept="image/*" class="cg-input" style="padding:7px 10px;font-size:.76rem">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1 block">Or Image URL</label>
                <input type="text" wire:model="visionImageUrl" class="cg-input" placeholder="https://example.com/camera.jpg" style="padding:9px 10px;font-size:.78rem">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1 block">2. Target Existing Product (Optional)</label>
                <select wire:model="slashTargetProductId" class="cg-select" style="padding:8px 10px;font-size:.78rem;width:100%">
                    <option value="">— Or Create New Product Below —</option>
                    @foreach($recentProducts as $rp)
                        <option value="{{ $rp->id }}">[{{ strtoupper($rp->type) }}] {{ $rp->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1 block">3. Active /Slash Command</label>
                <input type="text" wire:model="slashCommand" class="cg-input" placeholder="/all, /BTS, /explore..." style="padding:9px 10px;font-size:.8rem;font-family:monospace;color:#38bdf8;font-weight:700">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:130px 160px 1fr auto auto;gap:10px;align-items:end">
            <div>
                <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1 block">Gear Type</label>
                <select wire:model="type" class="cg-select" style="padding:8px 10px;font-size:.78rem;width:100%">
                    <option value="camera">Camera</option><option value="lens">Lens</option><option value="accessory">Accessory</option>
                </select>
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1 block">Brand</label>
                <input type="text" wire:model="brand" class="cg-input" placeholder="Auto or e.g. Sony" style="padding:9px 10px;font-size:.78rem">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1 block">Model Name (Leave blank to auto-detect from image)</label>
                <input type="text" wire:model="name" class="cg-input" placeholder="Auto-detected from photo or type e.g. Nikon Z8..." style="padding:9px 10px;font-size:.78rem">
            </div>
            <label style="display:flex;align-items:center;gap:6px;font-size:.76rem;color:#cbd5e1;padding-bottom:10px;cursor:pointer">
                <input type="checkbox" wire:model="slashAutoPublish"> Auto-Publish
            </label>
            <button wire:click="runVisionSlashStudio" wire:loading.attr="disabled" class="cg-btn-gen" style="padding:10px 22px;font-size:.82rem;background:linear-gradient(135deg,#00ff9d,#38bdf8);color:#06101a;font-weight:800">
                <span wire:loading wire:target="runVisionSlashStudio">Running {{ $slashCommand }}...</span>
                <span wire:loading.remove wire:target="runVisionSlashStudio">⚡ Run {{ $slashCommand }}</span>
            </button>
        </div>

        @if($visionDetection)
            <div style="margin-top:14px;padding:12px 14px;background:rgba(56,189,248,0.08);border:1px solid rgba(56,189,248,0.25);border-radius:10px;font-size:.76rem;color:#e0f2fe">
                <strong>👁️ Vision Identified:</strong> {{ strtoupper($visionDetection['type'] ?? '') }} — <strong>{{ $visionDetection['brand'] ?? '' }} {{ $visionDetection['name'] ?? '' }}</strong>
                @if(!empty($visionDetection['visual_observations']))
                    <div style="margin-top:4px;color:rgba(255,255,255,0.65)">{{ $visionDetection['visual_observations'] }}</div>
                @endif
            </div>
        @endif
    </div>
    @endif

    {{-- ========== TAB: SINGLE ========== --}}
    @if($activeTab === 'single')
    <div class="cg-card mb-6">
        <div class="cg-form-row">
            <div class="cg-field-sm">
                <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1 block">Type</label>
                <select wire:model="type" class="cg-select" style="padding:8px 10px;font-size:.8rem">
                    <option value="camera">Camera</option><option value="lens">Lens</option><option value="accessory">Accessory</option>
                </select>
            </div>
            <div class="cg-field-sm">
                <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1 block">Brand</label>
                <input type="text" wire:model="brand" class="cg-input" placeholder="Sony, Canon..." style="padding:9px 10px;font-size:.8rem">
            </div>
            <div class="cg-field">
                <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1 block">Name</label>
                <input type="text" wire:model="name" class="cg-input" placeholder="Sony A7R V..." style="padding:9px 10px;font-size:.8rem">
            </div>
            <div class="cg-field-sm">
                <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1 block">Profile</label>
                <select wire:model="profile" class="cg-select" style="padding:8px 8px;font-size:.78rem">
                    <option value="quick">Quick</option><option value="standard">Standard</option><option value="deep">Deep</option><option value="seo_first">SEO First</option>
                </select>
            </div>
            <div class="cg-field-sm">
                <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1 block">Format</label>
                <select wire:model="format" class="cg-select" style="padding:8px 8px;font-size:.78rem">
                    <option value="auto">Auto</option><option value="article">Article</option><option value="ranked_list">Ranked List</option><option value="comparison">Comparison</option>
                </select>
            </div>
            <div class="cg-field-btn">
                <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1 block">&nbsp;</label>
                <button wire:click="doGenerate" wire:loading.attr="disabled" class="cg-btn-gen" style="padding:10px 20px;font-size:.82rem" {{ $loading?'disabled':'' }}>
                    <span wire:loading wire:target="doGenerate" class="spin"></span>
                    <span wire:loading wire:target="doGenerate">...</span>
                    <span wire:loading.remove wire:target="doGenerate">Generate</span>
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ========== TAB: SMART ========== --}}
    @if($activeTab === 'smart')
    <div class="cg-card mb-6" style="padding:20px">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px">
            <span style="width:8px;height:8px;border-radius:50%;background:#a78bfa"></span>
            <span style="font-size:.82rem;font-weight:700;color:#fff">Smart Request</span>
            <span style="font-size:.68rem;color:rgba(255,255,255,0.3)">Describe what you want — AI auto-detects type, format, and topic</span>
        </div>
        <div style="display:flex;gap:10px;align-items:flex-start">
            <textarea wire:model="smartRequest" class="cg-input" rows="2" placeholder="Top 5 Vlogging Cameras for Travel 2026&#10;Sony A7R V review&#10;Best budget lenses for portrait photography" style="flex:1;font-size:.8rem;resize:vertical"></textarea>
            <button wire:click="smartGenerate" class="auto-btn auto-btn-primary" style="flex-shrink:0;padding:10px 24px;font-size:.82rem;background:linear-gradient(135deg,#a78bfa,#7c3aed);color:#fff;{{ $loading ? 'opacity:.6' : '' }}" {{ $loading ? 'disabled' : '' }}>
                @if($loading)<span style="display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,0.3);border-top-color:#fff;border-radius:50%;animation:spin .6s linear infinite;vertical-align:middle;margin-right:6px"></span>Generating...@else Generate @endif
            </button>
        </div>
        @if($detectedIntent)
            <div style="margin-top:10px;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <span style="font-size:.68rem;color:rgba(255,255,255,0.25)">Detected:</span>
                <span style="padding:3px 10px;border-radius:12px;font-size:.68rem;font-weight:600;background:rgba(0,255,157,0.08);color:#00ff9d">{{ $detectedIntent['type'] }}</span>
                <span style="padding:3px 10px;border-radius:12px;font-size:.68rem;font-weight:600;{{ ($detectedIntent['format']??'')==='ranked_list'?'background:rgba(245,158,11,0.1);color:#f59e0b':(($detectedIntent['format']??'')==='comparison'?'background:rgba(239,68,68,0.1);color:#ef4444':'background:rgba(102,126,234,0.08);color:#667eea') }}">{{ $detectedIntent['format'] }}</span>
                @if(($detectedIntent['count']??0) > 0)<span style="padding:3px 10px;border-radius:12px;font-size:.68rem;font-weight:600;background:rgba(168,85,247,0.1);color:#a78bfa">{{ $detectedIntent['count'] }} items</span>@endif
                @if($detectedIntent['brand'])<span style="padding:3px 10px;border-radius:12px;font-size:.68rem;font-weight:600;background:rgba(255,255,255,0.04);color:rgba(255,255,255,0.5)">{{ $detectedIntent['brand'] }}</span>@endif
                <span style="font-size:.75rem;color:rgba(255,255,255,0.7);margin-left:4px">{{ $detectedIntent['title'] }}</span>
            </div>
        @endif
    </div>
    @endif

    {{-- ========== TAB: BATCH ========== --}}
    @if($activeTab === 'batch')
        {{-- Sub-mode: From Names --}}
        <div class="cg-card mb-6" style="padding:0;overflow:hidden">
            <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 20px;background:rgba(255,255,255,0.02);border-bottom:1px solid rgba(255,255,255,0.05)">
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="width:8px;height:8px;border-radius:50%;background:#f59e0b"></span>
                    <span style="font-size:.85rem;font-weight:700;color:#fff">From Names</span>
                    <span style="font-size:.7rem;color:rgba(255,255,255,0.3)">Paste product names — AI parses type & brand</span>
                </div>
            </div>
            <div style="padding:20px">
                <textarea wire:model="batchInput" class="cg-input" rows="3" placeholder="Sony A7R V&#10;Canon RF 24-70mm f/2.8&#10;Peak Design Travel Tripod" style="font-size:.8rem;resize:vertical;margin-bottom:10px"></textarea>
                <div style="display:flex;align-items:center;gap:12px">
                <button wire:click="parseBatch" class="auto-btn auto-btn-primary" style="{{ $batchLoading ? 'opacity:.5' : '' }}" {{ $batchLoading ? 'disabled' : '' }}>
                    {{ $batchLoading ? 'Parsing...' : 'Parse Names' }}
                </button>
                <label style="display:flex;align-items:center;gap:5px;font-size:.75rem;color:rgba(255,255,255,0.5);cursor:pointer">
                    <input type="checkbox" wire:model="batchReviewFirst" style="accent-color:#a78bfa;width:15px;height:15px"> Review before publishing
                </label>
                </div>

                @if($parsedItems)
                    <div style="margin-top:14px;display:flex;flex-wrap:wrap;gap:6px">
                        @foreach($parsedItems as $i => $item)
                            <div style="display:inline-flex;align-items:center;gap:8px;padding:8px 14px;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.06);border-radius:10px;font-size:.78rem">
                                <span style="padding:2px 8px;border-radius:4px;font-size:.65rem;font-weight:700;text-transform:uppercase;{{ $item['type']==='camera'?'background:rgba(0,255,157,0.1);color:#00ff9d':($item['type']==='lens'?'background:rgba(102,126,234,0.1);color:#667eea':'background:rgba(168,85,247,0.1);color:#a78bfa') }}">{{ $item['type'] }}</span>
                                <span style="color:rgba(255,255,255,0.5)">{{ $item['brand'] }}</span>
                                <span style="color:#fff;font-weight:600">{{ $item['name'] }}</span>
                                <button wire:click="removeParsedItem({{ $i }})" style="background:none;border:none;color:#f87171;cursor:pointer;font-size:.7rem;padding:0 2px">✕</button>
                            </div>
                        @endforeach
                    </div>
                    <button wire:click="generateBatch" class="auto-btn auto-btn-primary" style="margin-top:12px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;{{ $batchLoading ? 'opacity:.6' : '' }}" {{ $batchLoading ? 'disabled' : '' }}>
                        @if($batchLoading)<span style="display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,0.3);border-top-color:#fff;border-radius:50%;animation:spin .6s linear infinite;vertical-align:middle;margin-right:6px"></span>Generating...@else Generate All ({{ count($parsedItems) }})@endif
                    </button>
                @endif

                {{-- Batch inline log — during and after generation --}}
                @if(!empty($log))
                <div style="margin-top:10px;padding:10px 14px;background:rgba(255,255,255,0.015);border:1px solid rgba(255,255,255,0.05);border-radius:10px;max-height:180px;overflow-y:auto">
                    @foreach($log as $entry)
                        @php
                            $msg = is_array($entry) ? ($entry['msg'] ?? '') : $entry;
                            $type = is_array($entry) ? ($entry['type'] ?? 'info') : 'info';
                            $icon = match($type){'success'=>'✓','error'=>'✗','warn'=>'⚠',default=>'›'};
                            $color = match($type){'success'=>'#10b981','error'=>'#ef4444','warn'=>'#f59e0b',default=>'rgba(255,255,255,0.4)'};
                        @endphp
                        <div style="font-family:monospace;font-size:.72rem;line-height:1.6;color:{{ $color }}"><span style="color:rgba(255,255,255,0.2);margin-right:6px">{{ $icon }}</span>{{ $msg }}</div>
                    @endforeach
                </div>
                @endif

                @if($batchResults)
                    <div style="margin-top:16px;padding:0;overflow:hidden;border-radius:12px;border:1px solid rgba(255,255,255,0.06)">
                        <div style="padding:10px 16px;background:rgba(255,255,255,0.015);border-bottom:1px solid rgba(255,255,255,0.04);display:flex;justify-content:space-between">
                            <span style="font-size:.75rem;font-weight:700;color:#fff">Results</span>
                            @php $bn=count(array_filter($batchResults,fn($r)=>$r['status']==='success')); @endphp
                            <span style="font-size:.7rem;color:#10b981">{{ $bn }}/{{ count($batchResults) }}</span>
                        </div>
                        @foreach($batchResults as $r)
                            <div style="padding:10px 16px;display:flex;align-items:center;gap:10px;border-bottom:1px solid rgba(255,255,255,0.02);font-size:.78rem">
                                @php $st = $r['status'] ?? ''; $stDot = $st==='success'?'#10b981':($st==='empty'?'#f59e0b':($st==='published'?'#667eea':'#ef4444')); @endphp
                                <span style="width:5px;height:5px;border-radius:50%;flex-shrink:0;background:{{ $stDot }}"></span>
                                <span style="color:#fff;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $r['title'] ?? ($r['brand'].' '.$r['name']) }}</span>
                                @if($batchReviewFirst && ($r['status']??'')==='success' && empty($r['product_id']))
                                    <button wire:click="publishReviewed({{ $i }})" style="font-size:.65rem;font-weight:600;color:#fff;padding:4px 10px;border-radius:6px;background:linear-gradient(135deg,#667eea,#764ba2);border:none;cursor:pointer">Publish</button>
                                @elseif(!empty($r['product_id']))
                                    <a href="{{ url('/admin/products/' . $r['product_id'] . '/edit') }}" target="_blank" style="font-size:.65rem;color:rgba(255,255,255,0.35);text-decoration:none;padding:3px 8px;border-radius:4px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.06);white-space:nowrap;transition:all .15s" onmouseover="this.style.color='#fff';this.style.borderColor='rgba(255,255,255,0.15)'" onmouseout="this.style.color='rgba(255,255,255,0.35)';this.style.borderColor='rgba(255,255,255,0.06)'">Edit</a>
                                    <a href="{{ $r['url'] ?? '#' }}" target="_blank" style="font-size:.65rem;color:rgba(0,255,157,0.5);text-decoration:none;padding:3px 8px;border-radius:4px;background:rgba(0,255,157,0.04);border:1px solid rgba(0,255,157,0.1);white-space:nowrap;transition:all .15s" onmouseover="this.style.color='#00ff9d';this.style.borderColor='rgba(0,255,157,0.3)'" onmouseout="this.style.color='rgba(0,255,157,0.5)';this.style.borderColor='rgba(0,255,157,0.1)'">View</a>
                                @else
                                    <span style="font-size:.68rem;color:{{ ($r['status']??'')==='success'?'#10b981':(($r['status']??'')==='empty'?'#f59e0b':'#ef4444') }}">{{ ucfirst($r['status'] ?? '') }}</span>
                                @endif
                            </div>
                            @if($batchReviewFirst && !empty($r['preview']))
                            <div style="padding:8px 16px 12px 32px;font-size:.72rem;color:rgba(255,255,255,0.4);line-height:1.5;max-height:80px;overflow:hidden;border-bottom:1px solid rgba(255,255,255,0.02)">
                                {{ \Illuminate\Support\Str::limit(strip_tags(\Illuminate\Support\Str::markdown($r['preview'])), 200) }}
                            </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Sub-mode: From DB --}}
        <div class="cg-card mb-6">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:14px">
                <span style="width:8px;height:8px;border-radius:50%;background:#667eea"></span>
                <span style="font-size:.85rem;font-weight:700;color:#fff">From Database</span>
                <span style="font-size:.7rem;color:rgba(255,255,255,0.3)">Generate content for existing products</span>
            </div>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <select wire:model.live="batchTypeFilter" class="auto-select" style="width:140px">
                    <option value="">All Types</option>
                    <option value="camera">Camera</option><option value="lens">Lens</option><option value="accessory">Accessory</option>
                </select>
                <input type="text" wire:model.live="batchBrandFilter" class="auto-input" placeholder="Brand..." style="width:140px">
                <select wire:model="batchProfile" class="auto-select" style="width:120px">
                    <option value="quick">Quick</option><option value="standard">Standard</option><option value="deep">Deep</option><option value="seo_first">SEO First</option>
                </select>
                <select wire:model="batchFormat" class="auto-select" style="width:120px">
                    <option value="auto">Auto</option><option value="article">Article</option><option value="ranked_list">Ranked</option><option value="comparison">Comparison</option>
                </select>
                <label style="display:flex;align-items:center;gap:5px;font-size:.75rem;color:rgba(255,255,255,0.5);cursor:pointer">
                    <input type="checkbox" wire:model.live="batchSkipExisting" style="accent-color:#00ff9d;width:15px;height:15px"> Skip existing
                </label>
            </div>

            @if($batchEstimate)
                <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:14px">
                    <div style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.05);border-radius:10px;padding:14px;text-align:center">
                        <div style="font-size:1.3rem;font-weight:800;color:#fff">{{ $batchEstimate['total'] }}</div>
                        <div style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;margin-top:2px">Total</div>
                    </div>
                    <div style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.05);border-radius:10px;padding:14px;text-align:center">
                        <div style="font-size:1.3rem;font-weight:800;color:#00ff9d">{{ $batchEstimate['to_generate'] }}</div>
                        <div style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;margin-top:2px">Need Content</div>
                    </div>
                    <div style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.05);border-radius:10px;padding:14px;text-align:center">
                        <div style="font-size:1.3rem;font-weight:800;color:rgba(255,255,255,0.4)">{{ $batchEstimate['to_skip'] }}</div>
                        <div style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;margin-top:2px">Have Content</div>
                    </div>
                    <div style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.05);border-radius:10px;padding:14px;text-align:center">
                        <div style="font-size:1.3rem;font-weight:800;color:#f59e0b">~{{ $batchEstimate['estimated_time_minutes'] }}m</div>
                        <div style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;margin-top:2px">Est. Time</div>
                    </div>
                </div>
                {{-- Filtered product preview --}}
                @if(!empty($batchPreviewProducts))
                    <div style="margin-top:10px;max-height:180px;overflow-y:auto;border:1px solid rgba(255,255,255,0.04);border-radius:10px">
                        @foreach($batchPreviewProducts as $pp)
                            <div style="padding:7px 12px;border-bottom:1px solid rgba(255,255,255,0.02);font-size:.75rem;display:flex;align-items:center;gap:8px">
                                <span style="padding:2px 6px;border-radius:4px;font-size:.6rem;font-weight:700;text-transform:uppercase;{{ ($pp['type']??'')==='camera'?'background:rgba(0,255,157,0.1);color:#00ff9d':(($pp['type']??'')==='lens'?'background:rgba(102,126,234,0.1);color:#667eea':'background:rgba(168,85,247,0.1);color:#a78bfa') }}">{{ $pp['type'] }}</span>
                                <span style="color:#fff;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $pp['title'] }}</span>
                                @if($pp['brand'])<span style="font-size:.68rem;color:rgba(255,255,255,0.35)">{{ $pp['brand'] }}</span>@endif
                                <span style="font-size:.6rem;font-weight:600;{{ empty($pp['content'])?'color:#ef4444':'color:#10b981' }}">{{ empty($pp['content'])?'empty':'has' }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
                <button wire:click="runBatchGenerate" class="auto-btn auto-btn-primary" style="margin-top:12px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;{{ $batchLoading ? 'opacity:.6' : '' }}" {{ $batchLoading ? 'disabled' : '' }}>
                    @if($batchLoading)<span style="display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,0.3);border-top-color:#fff;border-radius:50%;animation:spin .6s linear infinite;vertical-align:middle;margin-right:6px"></span>Generating...@else Generate {{ $batchEstimate['to_generate'] ?? 0 }} Products @endif
                </button>
            @endif

            {{-- DB Batch inline log --}}
            @if(!empty($log))
            <div style="margin-top:10px;padding:10px 14px;background:rgba(255,255,255,0.015);border:1px solid rgba(255,255,255,0.05);border-radius:10px;max-height:180px;overflow-y:auto">
                @foreach($log as $entry)
                    @php
                        $msg = is_array($entry) ? ($entry['msg'] ?? '') : $entry;
                        $type = is_array($entry) ? ($entry['type'] ?? 'info') : 'info';
                        $icon = match($type){'success'=>'✓','error'=>'✗','warn'=>'⚠',default=>'›'};
                        $color = match($type){'success'=>'#10b981','error'=>'#ef4444','warn'=>'#f59e0b',default=>'rgba(255,255,255,0.4)'};
                    @endphp
                    <div style="font-family:monospace;font-size:.72rem;line-height:1.6;color:{{ $color }}"><span style="color:rgba(255,255,255,0.2);margin-right:6px">{{ $icon }}</span>{{ $msg }}</div>
                @endforeach
            </div>
            @endif

            @if($batchGenerateResults)
                <div style="margin-top:14px;padding:0;overflow:hidden;border-radius:12px;border:1px solid rgba(255,255,255,0.06)">
                    <div style="padding:10px 16px;background:rgba(255,255,255,0.015);border-bottom:1px solid rgba(255,255,255,0.04);display:flex;justify-content:space-between">
                        <span style="font-size:.75rem;font-weight:700;color:#fff">Results</span>
                        @php $ds=count(array_filter($batchGenerateResults,fn($r)=>$r['status']==='success')); $dk=count(array_filter($batchGenerateResults,fn($r)=>$r['status']==='skipped')); @endphp
                        <span style="font-size:.7rem;color:#10b981">{{ $ds }} done, {{ $dk }} skipped</span>
                    </div>
                    <div style="max-height:320px;overflow-y:auto">
                    @foreach($batchGenerateResults as $r)
                        <div style="padding:10px 16px;display:flex;align-items:center;gap:10px;border-bottom:1px solid rgba(255,255,255,0.02);font-size:.78rem">
                            <span style="width:5px;height:5px;border-radius:50%;flex-shrink:0;background:{{ ($r['status']??'')==='success'?'#10b981':(($r['status']??'')==='skipped'?'rgba(255,255,255,0.3)':'#ef4444') }}"></span>
                            <span style="color:#fff;flex:1">{{ $r['title'] }}</span>
                            <span style="font-size:.68rem;color:{{ ($r['status']??'')==='success'?'#10b981':(($r['status']??'')==='skipped'?'rgba(255,255,255,0.4)':'#ef4444') }}">{{ ucfirst($r['status'] ?? '') }}</span>
                        </div>
                    @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- ========== TAB: CHAT ========== --}}
    @if($activeTab === 'chat')
    <div class="cg-card mb-6" style="padding:0;overflow:hidden;display:flex;height:500px">
        {{-- Chat area --}}
        <div style="flex:1;display:flex;flex-direction:column;min-width:0">
            {{-- Header --}}
            <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 16px;background:rgba(255,255,255,0.02);border-bottom:1px solid rgba(255,255,255,0.05);gap:8px">
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="width:8px;height:8px;border-radius:50%;background:#f59e0b;animation:pulse 1.5s ease-in-out infinite"></span>
                    <span style="font-size:.82rem;font-weight:700;color:#fff">Content Strategist</span>
                </div>
                <div style="display:flex;gap:4px">
                    @foreach(['journalist'=>'Journalist','seo'=>'SEO','buyer'=>'Buyer','tech'=>'Technical'] as $pv=>$pl)
                        <button wire:click="setChatPersona('{{ $pv }}')" style="padding:3px 10px;border-radius:6px;font-size:.65rem;font-weight:600;border:1px solid {{ $chatPersona===$pv?'rgba(245,158,11,0.3)':'rgba(255,255,255,0.06)' }};cursor:pointer;background:{{ $chatPersona===$pv?'rgba(245,158,11,0.1)':'rgba(255,255,255,0.02)' }};color:{{ $chatPersona===$pv?'#f59e0b':'rgba(255,255,255,0.4)' }};transition:all .15s">{{ $pl }}</button>
                    @endforeach
                    <button wire:click="clearChat" style="padding:3px 8px;border-radius:6px;font-size:.65rem;color:rgba(255,255,255,0.3);background:none;border:1px solid rgba(255,255,255,0.05);cursor:pointer;margin-left:4px">Clear</button>
                </div>
            </div>
            {{-- Messages --}}
            <div id="chat-messages" style="flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:12px">
                @if(empty($chatMessages))
                    <div style="text-align:center;padding:40px 20px">
                        <div style="font-size:2.5rem;margin-bottom:12px;opacity:.2">💬</div>
                        <p style="font-size:.82rem;color:rgba(255,255,255,0.35)">Your AI content strategist</p>
                        <p style="font-size:.72rem;color:rgba(255,255,255,0.2);margin-top:4px">Answer a few questions to build the perfect content brief</p>
                    </div>
                @endif
                @foreach($chatMessages as $i => $msg)
                    <div style="display:flex;flex-direction:column;{{ $msg['role']==='user'?'align-items:flex-end':'align-items:flex-start' }}">
                        <div style="max-width:80%;padding:10px 14px;border-radius:12px;font-size:.82rem;line-height:1.5;{{ $msg['role']==='user'?'background:rgba(245,158,11,0.1);color:rgba(255,255,255,0.85);border:1px solid rgba(245,158,11,0.15);border-bottom-right-radius:4px':'background:rgba(255,255,255,0.03);color:rgba(255,255,255,0.7);border:1px solid rgba(255,255,255,0.05);border-bottom-left-radius:4px' }}">
                            {{ $msg['content'] }}
                        </div>
                        {{-- Quick-reply chips for last AI message --}}
                        @if($msg['role']==='assistant' && $i===count($chatMessages)-1 && !$chatLoading)
                            @php
                                $text = $msg['content'];
                                $chips = [];
                                // Parse comma/or-separated options from question
                                if(str_ends_with(trim($text),'?')){
                                    $parts = preg_split('/\s+or\s+|,\s*/', trim($text,'?.'));
                                    foreach($parts as $p){$p=trim($p);if(strlen($p)>2&&strlen($p)<40&&preg_match('/^[a-zA-Z]/',$p)&&!preg_match('/^(the|and|for|with|from|what|which|who|how|when|where|are|can|do|did|will|have|has|your|you|got|thanks|should|understood|great|that|this|we|i|it|let|now|ready|want|need)$/i',$p))$chips[]=ucfirst($p);}
                                }
                                $chips = array_slice(array_unique($chips), 0, 6);
                            @endphp
                            @if(!empty($chips))
                                <div style="display:flex;flex-wrap:wrap;gap:5px;margin-top:6px;max-width:80%">
                                    @foreach($chips as $chip)
                                        <button wire:click="sendQuickReply('{{ $chip }}')" style="padding:4px 12px;border-radius:14px;font-size:.7rem;font-weight:500;background:rgba(245,158,11,0.08);color:rgba(255,255,255,0.6);border:1px solid rgba(245,158,11,0.15);cursor:pointer;transition:all .15s" onmouseover="this.style.background='rgba(245,158,11,0.15)';this.style.color='#f59e0b'" onmouseout="this.style.background='rgba(245,158,11,0.08)';this.style.color='rgba(255,255,255,0.6)'">{{ $chip }}</button>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>
                @endforeach
                @if($chatLoading)
                    <div style="display:flex;justify-content:flex-start">
                        <div style="padding:10px 14px;border-radius:12px;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.05);border-bottom-left-radius:4px">
                            <span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,0.3);animation:pulse 1s ease-in-out infinite;margin-right:4px"></span>
                            <span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,0.3);animation:pulse 1s ease-in-out .2s infinite;margin-right:4px"></span>
                            <span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,0.3);animation:pulse 1s ease-in-out .4s infinite"></span>
                        </div>
                    </div>
                @endif
            </div>
            {{-- Input --}}
            <div style="padding:12px 16px;border-top:1px solid rgba(255,255,255,0.05);display:flex;gap:8px">
                <input type="text" wire:model="chatInput" wire:keydown.enter="sendChatMessage" class="auto-input" placeholder="Type your message..." style="flex:1" {{ $chatLoading?'disabled':'' }}>
                <button wire:click="sendChatMessage" class="auto-btn auto-btn-primary" style="background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;padding:8px 18px;font-size:.8rem;{{ $chatLoading?'opacity:.5':'' }}" {{ $chatLoading?'disabled':'' }}>Send</button>
            </div>
        </div>
        {{-- Brief sidebar --}}
        <div style="width:220px;border-left:1px solid rgba(255,255,255,0.05);padding:14px;display:flex;flex-direction:column;gap:8px;overflow-y:auto;background:rgba(255,255,255,0.01)">
            <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px">
                <span style="width:6px;height:6px;border-radius:50%;background:#a78bfa"></span>
                <span style="font-size:.72rem;font-weight:700;color:rgba(255,255,255,0.5);text-transform:uppercase;letter-spacing:.05em">Brief</span>
            </div>
            @php $briefFields = ['type'=>'Format','product_type'=>'Product','brands'=>'Brands','models'=>'Models','audience'=>'Audience','angle'=>'Angle','count'=>'Count','tone'=>'Tone']; @endphp
            @foreach($briefFields as $k=>$label)
                <div style="font-size:.7rem;{{ isset($chatBrief[$k])?'color:rgba(255,255,255,0.7)':'color:rgba(255,255,255,0.15)' }}">
                    <span style="display:block;font-weight:600;text-transform:uppercase;font-size:.6rem;margin-bottom:1px">{{ $label }}</span>
                    {{ $chatBrief[$k] ?? '—' }}
                </div>
            @endforeach
            @php $ready = $chatBrief['ready'] ?? null; @endphp
            @if($ready === true || $ready === 'true' || $ready === 1 || $ready === '1')
                <button wire:click="chatGenerate" style="margin-top:8px;padding:8px;background:linear-gradient(135deg,#00ff9d,#00cc7a);color:#0a1929;border:none;border-radius:10px;font-size:.72rem;font-weight:700;cursor:pointer;width:100%">Generate Content</button>
            @endif
        </div>
    </div>
    <style>
        @keyframes pulse{0%,100%{opacity:1}50%{opacity:.3}}
    </style>
    @endif

    {{-- ========== LIVE GENERATION LOG (always visible) ========== --}}
    <div class="cg-card mb-4" style="padding:0;overflow:hidden;border:1px solid rgba(0,255,157,0.1)" id="cg-log-card">
        <div style="display:flex;align-items:center;gap:10px;padding:14px 20px;background:rgba(255,255,255,0.02);border-bottom:1px solid rgba(255,255,255,0.05)">
            @if($loading || $batchLoading)
                <span style="width:16px;height:16px;border:2px solid rgba(0,255,157,0.2);border-top-color:#00ff9d;border-radius:50%;display:inline-block;animation:spin .8s linear infinite"></span>
                <span style="font-size:.82rem;font-weight:700;color:#00ff9d">Generating</span>
                <span style="font-size:.7rem;color:rgba(255,255,255,0.25);margin-left:auto">{{ count($log) }} steps</span>
            @else
                <span style="width:16px;height:16px;border-radius:50%;background:rgba(0,255,157,0.15);display:inline-flex;align-items:center;justify-content:center">
                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#00ff9d" stroke-width="3"><path d="M20 6L9 17l-5-5"/></svg>
                </span>
                <span style="font-size:.82rem;font-weight:700;color:#00ff9d">Generation Log</span>
                <span style="font-size:.7rem;color:rgba(255,255,255,0.25);margin-left:auto">{{ count($log) }} steps</span>
            @endif
        </div>
        <div style="padding:12px 16px;max-height:240px;overflow-y:auto;background:rgba(0,0,0,0.25)" wire:stream="cg-log">
            @if(empty($log) && !$loading && !$batchLoading)
                <div style="color:rgba(255,255,255,0.18);font-size:.78rem;text-align:center;padding:24px 0">
                    Ready — fill in product details above and click <strong style="color:rgba(0,255,157,0.3)">Generate Post</strong>
                </div>
            @else
            @foreach($log as $entry)
                @php
                    $msg = is_array($entry) ? ($entry['msg'] ?? '') : $entry;
                    $type = is_array($entry) ? ($entry['type'] ?? 'info') : 'info';
                    $icon = match($type){'success'=>'<span style="color:#10b981;margin-right:6px">✓</span>','error'=>'<span style="color:#ef4444;margin-right:6px">✗</span>','warn'=>'<span style="color:#f59e0b;margin-right:6px">⚠</span>',default=>'<span style="color:rgba(255,255,255,0.2);margin-right:6px">›</span>'};
                    $color = match($type){'success'=>'color:#10b981','error'=>'color:#ef4444','warn'=>'color:#f59e0b',default=>'color:rgba(255,255,255,0.5)'};
                @endphp
                <div style="{{ $color }};font-family:monospace;font-size:.75rem;line-height:1.7">{!! $icon !!}{{ $msg }}</div>
            @endforeach
            @endif
        </div>
    </div>
    <style>@keyframes spin{to{transform:rotate(360deg)}}</style>

    @if($error)
        <div class="cg-status cg-status-error">{{ $error }}</div>
    @endif

    @if($result && !$loading && $activeTab !== 'batch')
        {{-- Preview Header --}}
        <div class="cg-card mb-4" style="padding:16px 20px">
            <div class="flex items-center gap-3 flex-wrap" style="margin-bottom:14px">
                <h3 class="text-base font-semibold text-white">{{ $result['title'] ?? '' }}</h3>
                @if(!empty($result['brand']))<span class="text-xs px-2 py-0.5 rounded-full bg-white/5 border border-white/10 text-gray-300">{{ $result['brand'] }}</span>@endif
                @if(!empty($result['rating']))<span class="text-xs px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/20 font-bold">{{ $result['rating'] }}/5</span>@endif
                <button wire:click="publish" class="cg-btn-pub" style="margin-left:auto;padding:8px 20px;font-size:.8rem">Publish</button>
            </div>
            @php $groups = \App\Models\ProductGroup::orderBy('name')->get(); @endphp
            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                <span class="cg-tax-label">Taxonomy</span>
                <select wire:model.live="selectedGroupId" class="cg-tax-select"><option value="">— Group —</option>@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select>
                <select wire:model="selectedTypeId" class="cg-tax-select"><option value="">— Type —</option>@foreach($this->filteredTypes as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
                <select wire:model="selectedCategoryId" class="cg-tax-select"><option value="">— Category —</option>@foreach($this->filteredCategories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                <select wire:model="selectedTierId" class="cg-tax-select"><option value="">— Tier —</option>@foreach($this->filteredTiers as $tier)<option value="{{ $tier->id }}">{{ $tier->name }}</option>@endforeach</select>
            </div>
        </div>

        {{-- Preview --}}
        <div class="cg-card" style="padding:0;overflow:hidden">
            <div class="cg-preview-box" style="border:none;max-height:70vh">
                @php $rendered = !empty($result['content']) ? \Illuminate\Support\Str::markdown($result['content']) : $preview; @endphp
                {!! $rendered !!}
            </div>
        </div>
    @endif
</x-filament-panels::page>
