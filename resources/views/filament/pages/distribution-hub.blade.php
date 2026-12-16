<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/filament/distribution-hub.css') }}">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
        <div>
            <h1 style="font-size:1.5rem;font-weight:800;color:#fff;margin:0">Distribution Hub</h1>
            <p style="font-size:.78rem;color:rgba(255,255,255,0.35);margin:2px 0 0">AI-powered social content for YouTube, Instagram, TikTok, Facebook & X</p>
        </div>
    </div>

    {{-- Platform Stats Cards --}}
    @php
        $platformStats = [];
        foreach($upcomingPosts as $p){$pl=$p['platform']??'';if($pl)$platformStats[$pl]['scheduled']=($platformStats[$pl]['scheduled']??0)+1;}
        foreach($publishedPosts as $p){$pl=$p['platform']??'';if($pl)$platformStats[$pl]['published']=($platformStats[$pl]['published']??0)+1;}
        $cards = [
            ['key'=>'youtube','label'=>'YouTube','color'=>'#ef4444','bg'=>'rgba(239,68,68,0.06)','border'=>'rgba(239,68,68,0.15)','icon'=>'▶'],
            ['key'=>'instagram','label'=>'Instagram','color'=>'#ec4899','bg'=>'rgba(236,72,153,0.06)','border'=>'rgba(236,72,153,0.15)','icon'=>'📷'],
            ['key'=>'tiktok','label'=>'TikTok','color'=>'#fff','bg'=>'rgba(255,255,255,0.04)','border'=>'rgba(255,255,255,0.08)','icon'=>'🎵'],
            ['key'=>'facebook','label'=>'Facebook','color'=>'#3b82f6','bg'=>'rgba(59,130,246,0.06)','border'=>'rgba(59,130,246,0.15)','icon'=>'📘'],
            ['key'=>'twitter','label'=>'X','color'=>'#1d9bf0','bg'=>'rgba(29,155,240,0.06)','border'=>'rgba(29,155,240,0.15)','icon'=>'𝕏'],
        ];
    @endphp
    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin-bottom:24px">
        @foreach($cards as $card)
            @php $st = $platformStats[$card['key']] ?? []; $sched = $st['scheduled'] ?? 0; $pub = $st['published'] ?? 0; @endphp
            <div style="background:linear-gradient(145deg,{{ $card['bg'] }},rgba(30,32,55,0.9));border:1px solid {{ $card['border'] }};border-radius:14px;padding:16px;transition:all .2s;cursor:default" onmouseover="this.style.transform='translateY(-2px)';this.style.borderColor='{{ $card['color'] }}'" onmouseout="this.style.transform='none';this.style.borderColor='{{ $card['border'] }}'">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
                    <div style="display:flex;align-items:center;gap:6px">
                        <span style="width:6px;height:6px;border-radius:50%;background:{{ ($this->platformStatus[$card['key']]['configured']??false)?'#10b981':'rgba(255,255,255,0.2)' }};box-shadow:0 0 4px {{ ($this->platformStatus[$card['key']]['configured']??false)?'rgba(16,185,129,0.4)':'none' }}"></span>
                        <span style="font-size:.72rem;font-weight:700;color:{{ $card['color'] }};text-transform:uppercase;letter-spacing:.03em">{{ $card['label'] }}</span>
                    </div>
                    <span style="font-size:1.1rem">{{ $card['icon'] }}</span>
                </div>
                <div style="display:flex;gap:12px">
                    <div>
                        <div style="font-size:1.3rem;font-weight:800;color:#f59e0b">{{ $sched }}</div>
                        <div style="font-size:.6rem;color:rgba(255,255,255,0.25);text-transform:uppercase;letter-spacing:.03em">Scheduled</div>
                    </div>
                    <div>
                        <div style="font-size:1.3rem;font-weight:800;color:#10b981">{{ $pub }}</div>
                        <div style="font-size:.6rem;color:rgba(255,255,255,0.25);text-transform:uppercase;letter-spacing:.03em">Published</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Generator --}}
    <div class="dh-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
            <div style="display:flex;align-items:center;gap:8px">
                <span style="width:8px;height:8px;border-radius:50%;background:#667eea"></span>
                <span style="font-size:.85rem;font-weight:700;color:#fff">Generate Social Content</span>
            </div>
            <div style="display:flex;align-items:center;gap:12px;font-size:.68rem;color:rgba(255,255,255,0.25)">
                <span>↑↓ Navigate</span><span>↵ Select</span><span>Esc Clear</span>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 260px;gap:14px">
            {{-- Left: Search + List --}}
            <div>
                <div style="display:flex;gap:6px;margin-bottom:8px">
                    @foreach(['camera'=>'📷 Cameras','lens'=>'🔍 Lenses','accessory'=>'📦 Accessories'] as $tv=>$tl)
                        <button wire:click="setTypeFilter('{{ $tv }}')" style="padding:5px 14px;border-radius:8px;font-size:.72rem;font-weight:600;border:1px solid {{ $productTypeFilter===$tv?'rgba(0,255,157,0.3)':'rgba(255,255,255,0.06)' }};cursor:pointer;transition:all .15s;background:{{ $productTypeFilter===$tv?'rgba(0,255,157,0.08)':'rgba(255,255,255,0.02)' }};color:{{ $productTypeFilter===$tv?'#00ff9d':'rgba(255,255,255,0.4)' }}">{{ $tl }}</button>
                    @endforeach
                    @if($productTypeFilter)<button wire:click="setTypeFilter('{{ $productTypeFilter }}')" style="padding:5px 10px;border-radius:8px;font-size:.68rem;border:1px solid rgba(255,255,255,0.04);cursor:pointer;background:transparent;color:rgba(255,255,255,0.2)">✕ Clear</button>@endif
                </div>
                <input type="text" wire:model.live="productSearch" wire:keydown.arrow-down="moveCursorDown" wire:keydown.arrow-up="moveCursorUp" wire:keydown.enter="selectCursorProduct" wire:keydown.escape="$set('productSearch','')" class="dh-input" placeholder="Search products... (↑↓ navigate, ↵ select)" style="font-size:.8rem;margin-bottom:8px">
                <div class="dh-listbox" style="max-height:220px;overflow-y:auto;padding:0">
                    @php $products = $this->filteredProducts; @endphp
                    @if(empty($productSearch) && $selectedProductId)
                        <div wire:click="$set('selectedProductId',null)" style="padding:8px 12px;border-bottom:1px solid rgba(255,255,255,0.04);cursor:pointer;color:rgba(255,255,255,0.3);font-size:.78rem;transition:background .15s" onmouseover="this.style.background='rgba(255,255,255,0.03)'" onmouseout="this.style.background='transparent'">— Clear selection —</div>
                    @endif
                    @foreach($products as $i => $p)
                        @php $sel = $selectedProductId == $p['id']; @endphp
                        <div wire:click="$set('selectedProductId',{{ $p['id'] }})" style="padding:9px 12px;border-bottom:1px solid rgba(255,255,255,0.03);cursor:pointer;font-size:.78rem;transition:all .15s;display:flex;align-items:center;gap:8px;{{ $sel ? 'background:rgba(0,255,157,0.08);border-color:rgba(0,255,157,0.1)' : ($i===$cursorIndex ? 'background:rgba(255,255,255,0.03)' : 'background:transparent') }}" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='{{ $sel ? 'rgba(0,255,157,0.08)' : ($i===$cursorIndex ? 'rgba(255,255,255,0.03)' : 'transparent') }}'">
                            <span style="padding:2px 6px;border-radius:4px;font-size:.6rem;font-weight:700;text-transform:uppercase;{{ $p['type']==='camera'?'background:rgba(0,255,157,0.1);color:#00ff9d':($p['type']==='lens'?'background:rgba(102,126,234,0.1);color:#667eea':'background:rgba(168,85,247,0.1);color:#a78bfa') }}">{{ $p['type'] }}</span>
                            <span style="color:#fff;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $p['title'] }}</span>
                            @if($p['brand'])<span style="font-size:.68rem;color:rgba(255,255,255,0.35)">{{ $p['brand'] }}</span>@endif
                            @if($p['rating'])<span style="font-size:.65rem;color:#f59e0b">★{{ number_format((float)$p['rating'],1) }}</span>@endif
                        </div>
                    @endforeach
                    @if(empty($products))
                        <div style="padding:16px;text-align:center;color:rgba(255,255,255,0.25);font-size:.78rem">No products found</div>
                    @endif
                </div>
            </div>
            {{-- Right: Preview + Generate --}}
            <div style="display:flex;flex-direction:column;gap:10px">
                @if($selectedProductPreview)
                    <div style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.05);border-radius:12px;padding:14px">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px">
                            <span style="padding:2px 8px;border-radius:4px;font-size:.6rem;font-weight:700;text-transform:uppercase;{{ $selectedProductPreview['type']==='camera'?'background:rgba(0,255,157,0.1);color:#00ff9d':($selectedProductPreview['type']==='lens'?'background:rgba(102,126,234,0.1);color:#667eea':'background:rgba(168,85,247,0.1);color:#a78bfa') }}">{{ $selectedProductPreview['type'] }}</span>
                            @if($selectedProductPreview['brand'])<span style="font-size:.68rem;color:rgba(255,255,255,0.4)">{{ $selectedProductPreview['brand'] }}</span>@endif
                            @if($selectedProductPreview['rating'])<span style="font-size:.68rem;color:#f59e0b;margin-left:auto">★{{ number_format((float)$selectedProductPreview['rating'],1) }}</span>@endif
                        </div>
                        <div style="font-size:.8rem;font-weight:700;color:#fff;margin-bottom:4px">{{ $selectedProductPreview['title'] }}</div>
                        @if($selectedProductPreview['excerpt'])<div style="font-size:.7rem;color:rgba(255,255,255,0.4);line-height:1.5;margin-bottom:6px">{{ $selectedProductPreview['excerpt'] }}</div>@endif
                        <div style="font-size:.68rem;color:rgba(255,255,255,0.25);line-height:1.5;max-height:100px;overflow:hidden">{{ $selectedProductPreview['preview'] }}</div>
                    </div>
                @else
                    <div style="background:rgba(255,255,255,0.01);border:1px dashed rgba(255,255,255,0.05);border-radius:12px;padding:24px 14px;text-align:center;color:rgba(255,255,255,0.2);font-size:.72rem">Select a product to preview</div>
                @endif
                <button wire:click="generateSocial" class="dh-btn dh-btn-primary" style="width:100%;{{ $loading ? 'opacity:.5' : '' }}" {{ $loading||!$selectedProductId?'disabled':'' }}>
                    {{ $loading ? 'Generating...' : ($selectedProductId ? 'Generate Social Posts' : 'Select a product') }}
                </button>
            </div>
        </div>

        {{-- Platform previews --}}
        @if($socialPreview)
            @php $pc = ['youtube'=>'#ef4444','instagram'=>'#ec4899','tiktok'=>'#fff','facebook'=>'#3b82f6','twitter'=>'#1d9bf0']; $pi = ['youtube'=>'▶','instagram'=>'📷','tiktok'=>'🎵','facebook'=>'📘','twitter'=>'𝕏']; @endphp
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:12px;margin-top:14px">
                @foreach(['youtube','instagram','tiktok','facebook','twitter'] as $platform)
                    <div class="dh-preview">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px">
                            <span style="font-size:1rem">{{ $pi[$platform] }}</span>
                            <span style="font-size:.78rem;font-weight:700;color:{{ $pc[$platform] }};text-transform:uppercase">{{ $platform }}</span>
                            <label style="margin-left:auto;display:flex;align-items:center;gap:4px;font-size:.7rem;color:rgba(255,255,255,0.4);cursor:pointer">
                                <input type="checkbox" wire:model="selectedPlatforms" value="{{ $platform }}" style="accent-color:#00ff9d"> Schedule
                            </label>
                        </div>
                        @if($platform === 'youtube')
                            <textarea rows="1" wire:model.live="socialPreview.youtube.title" placeholder="Title" style="font-weight:700"></textarea>
                            <textarea rows="3" wire:model.live="socialPreview.youtube.description" placeholder="Description" style="margin-top:6px"></textarea>
                            <div style="font-size:.7rem;color:rgba(255,255,255,0.3);margin-top:4px">💡 {{ $socialPreview['youtube']['thumbnail_idea'] ?? 'No thumbnail idea' }}</div>
                        @elseif($platform === 'instagram')
                            <textarea rows="4" wire:model.live="socialPreview.instagram.caption" placeholder="Caption"></textarea>
                            <div style="font-size:.68rem;color:rgba(102,126,234,0.6);margin-top:4px;line-height:1.5">{{ is_array($socialPreview['instagram']['hashtags']??null) ? '#'.implode(' #', $socialPreview['instagram']['hashtags']) : ($socialPreview['instagram']['hashtags'] ?? '') }}</div>
                        @elseif($platform === 'tiktok')
                            <textarea rows="2" wire:model.live="socialPreview.tiktok.hook" placeholder="Hook" style="font-weight:700"></textarea>
                            <textarea rows="3" wire:model.live="socialPreview.tiktok.script" placeholder="Script" style="margin-top:6px"></textarea>
                        @elseif($platform === 'facebook')
                            <textarea rows="3" wire:model.live="socialPreview.facebook.post" placeholder="Post"></textarea>
                        @elseif($platform === 'twitter')
                            @foreach(($socialPreview['twitter']['thread']??[]) as $ti => $tweet)
                                <textarea rows="2" wire:model.live="socialPreview.twitter.thread.{{ $ti }}" placeholder="Tweet {{ $ti+1 }}" style="margin-top:4px;font-size:.75rem">{{ $tweet }}</textarea>
                            @endforeach
                        @endif
                    </div>
                @endforeach
            </div>
            <button wire:click="scheduleProduct" class="dh-btn dh-btn-go" style="margin-top:14px;{{ $loading ? 'opacity:.5' : '' }}" {{ $loading?'disabled':'' }}>
                Schedule for Selected Platforms
            </button>
        @endif
    </div>

    {{-- Scheduled --}}
    <div class="dh-card">
        <h3 style="font-size:.85rem;font-weight:700;color:#fff;margin:0 0 14px;display:flex;align-items:center;gap:8px">
            <span style="width:8px;height:8px;border-radius:50%;background:#f59e0b"></span> Scheduled ({{ count($upcomingPosts) }})
        </h3>
        @if(empty($upcomingPosts))
            <p style="font-size:.78rem;color:rgba(255,255,255,0.3);padding:16px 0;text-align:center">No upcoming posts. Generate and schedule content above.</p>
        @else
            <div style="display:flex;flex-direction:column;gap:8px">
                @foreach($upcomingPosts as $post)
                    <div class="dh-post-row">
                        <span style="font-size:.72rem;font-weight:700;text-transform:uppercase;min-width:60px;color:{{ $pc[$post['platform']] ?? 'rgba(255,255,255,0.5)' }}">{{ $post['platform'] }}</span>
                        <span style="flex:1;font-size:.82rem;color:#fff;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $post['product']['title'] ?? '—' }}</span>
                        <span style="font-size:.72rem;color:rgba(255,255,255,0.35)">{{ \Carbon\Carbon::parse($post['scheduled_at'])->diffForHumans() }}</span>
                        <button wire:click="publishPost({{ $post['id'] }})" class="dh-btn dh-btn-go" style="padding:4px 12px;font-size:.7rem">Publish</button>
                        <button wire:click="deletePost({{ $post['id'] }})" style="background:none;border:none;color:#f87171;cursor:pointer;font-size:.7rem;padding:2px 6px">✕</button>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Published --}}
    <div class="dh-card" style="padding:0;overflow:hidden">
        <div style="padding:20px 20px 14px;display:flex;align-items:center;justify-content:space-between">
            <h3 style="font-size:.85rem;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px">
                <span style="width:8px;height:8px;border-radius:50%;background:#10b981"></span> Published ({{ count($publishedPosts) }})
            </h3>
        </div>
        @if(empty($publishedPosts))
            <p style="font-size:.78rem;color:rgba(255,255,255,0.3);padding:0 20px 20px;text-align:center">No published posts yet.</p>
        @else
            <div style="overflow-x:auto">
                <table class="dh-table">
                    <thead><tr><th>Platform</th><th style="padding:10px 12px">Product</th><th style="padding:10px 12px">Published</th></tr></thead>
                    <tbody>
                        @foreach($publishedPosts as $post)
                            <tr><td><span style="font-weight:700;text-transform:uppercase;font-size:.7rem;color:{{ $pc[$post['platform']] ?? 'rgba(255,255,255,0.5)' }}">{{ $post['platform'] }}</span></td><td style="padding:10px 12px;color:#fff">{{ $post['product']['title'] ?? '—' }}</td><td style="padding:10px 12px;font-size:.7rem;color:rgba(255,255,255,0.3)">{{ \Carbon\Carbon::parse($post['published_at'] ?? $post['created_at'])->diffForHumans() }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
