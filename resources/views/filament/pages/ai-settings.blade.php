<x-filament-panels::page>
    <style>
        .ais-card { background:linear-gradient(145deg,rgba(22,24,40,0.95),rgba(30,32,55,0.9)); border:1px solid rgba(255,255,255,0.06); border-radius:18px; padding:24px; position:relative;overflow:hidden; }
        .ais-card::after { content:'';position:absolute;inset:0;border-radius:18px;padding:1px;background:linear-gradient(135deg,rgba(0,255,157,0.12),rgba(102,126,234,0.12));mask:linear-gradient(#fff 0 0) content-box,linear-gradient(#fff 0 0);mask-composite:exclude;pointer-events:none; }
        .ais-provider-btn { display:inline-flex;align-items:center;gap:8px;padding:10px 24px;border-radius:12px;font-weight:600;font-size:.85rem;transition:all .25s;cursor:pointer;border:1px solid transparent; }
        .ais-provider-btn.active { background:rgba(0,255,157,0.1);border-color:rgba(0,255,157,0.3);color:#00ff9d;box-shadow:0 0 20px rgba(0,255,157,0.06); }
        .ais-provider-btn:not(.active) { color:rgba(255,255,255,0.4);background:rgba(255,255,255,0.02); }
        .ais-provider-btn:not(.active):hover { color:#fff;background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.08); }
        .ais-input { width:100%;padding:12px 16px;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;font-size:.9rem;outline:none;transition:border-color .2s;font-family:monospace; }
        .ais-input:focus { border-color:rgba(0,255,157,0.4);box-shadow:0 0 0 3px rgba(0,255,157,0.05); }
        .ais-input::placeholder { color:rgba(255,255,255,0.2); }
        .ais-btn-save { padding:8px 18px;background:rgba(255,255,255,0.05);color:#fff;border:1px solid rgba(255,255,255,0.1);border-radius:10px;font-weight:600;font-size:.8rem;cursor:pointer;transition:all .2s; }
        .ais-btn-save:hover { background:rgba(255,255,255,0.1); }
        .ais-btn-test { padding:8px 18px;background:linear-gradient(135deg,#00ff9d,#00cc7a);color:#0a1929;border:none;border-radius:10px;font-weight:700;font-size:.8rem;cursor:pointer;transition:all .2s; }
        .ais-btn-test:hover { transform:translateY(-1px);box-shadow:0 6px 20px rgba(0,255,157,0.25); }
        .ais-status { display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;font-size:.75rem;font-weight:600; }
        .ais-status-ok { background:rgba(16,185,129,0.1);color:#10b981;border:1px solid rgba(16,185,129,0.2); }
        .ais-status-fail { background:rgba(239,68,68,0.1);color:#ef4444;border:1px solid rgba(239,68,68,0.2); }
        .ais-status-dot { width:7px;height:7px;border-radius:50%; }
        .ais-status-dot-ok { background:#10b981;box-shadow:0 0 6px rgba(16,185,129,0.5); }
        .ais-status-dot-fail { background:#ef4444;box-shadow:0 0 6px rgba(239,68,68,0.5); }
        .ais-actions-btn { display:inline-flex;align-items:center;gap:8px;padding:10px 24px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border:none;border-radius:12px;font-weight:700;font-size:.85rem;cursor:pointer;transition:all .2s; }
        .ais-actions-btn:hover { transform:translateY(-1px);box-shadow:0 6px 20px rgba(102,126,234,0.4); }
    </style>

    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-2xl font-bold text-white">AI Settings</h1>
            <p class="text-sm text-gray-400 mt-1">Provider selection and connection tests. AI keys are read from environment variables.</p>
        </div>
    </div>

    {{-- Active Provider --}}
    <div class="ais-card mb-6">
        <h2 class="text-base font-semibold text-white mb-4">Active Provider</h2>
        <div class="flex gap-3 mb-3">
            <button wire:click="setActive('gemini')" class="ais-provider-btn {{ $activeProvider==='gemini'?'active':'' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 100 20 10 10 0 000-20zm0 18a8 8 0 110-16 8 8 0 010 16zm-1-13h2v6h-2zm0 8h2v2h-2z"/></svg>
                Gemini
            </button>
            <button wire:click="setActive('deepseek')" class="ais-provider-btn {{ $activeProvider==='deepseek'?'active':'' }}">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                DeepSeek
            </button>
        </div>
        <p class="text-xs text-gray-500">Provider selection is stored in the settings table. API keys are supplied by the environment through <code>GEMINI_API_KEY</code> / <code>GEMINI_API_KEYS</code> and <code>DEEPSEEK_API_KEY</code>.</p>
    </div>

    <div class="grid grid-cols-2 gap-6 mb-6">
        {{-- Gemini --}}
        <div class="ais-card">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background:rgba(0,255,157,0.1)">
                    <svg class="w-5 h-5 text-green-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 100 20 10 10 0 000-20zm0 18a8 8 0 110-16 8 8 0 010 16zm-1-13h2v6h-2zm0 8h2v2h-2z"/></svg>
                </div>
                <div>
                    <h3 class="font-semibold text-white text-sm">Google Gemini</h3>
                    <span class="text-xs text-gray-500">2.5 Flash — free 1,500 req/day per key</span>
                </div>
                <span class="text-xs px-2 py-0.5 rounded-full" style="background:rgba(0,255,157,0.08);color:#00ff9d;margin-left:auto">
                    {{ $this->geminiKeyCount ?? 0 }} key(s)
                </span>
            </div>

            <p class="text-xs text-gray-500 mb-4">Environment-managed. Add or rotate keys in <code>.env</code> or your secret manager, then clear the config cache.</p>

            <div class="flex items-center gap-2 mb-4">
                <button wire:click="testGemini" class="ais-btn-test">Test Primary</button>
                <button wire:click="testAllGeminiKeys" class="ais-btn-save" style="background:rgba(0,255,157,0.08);border-color:rgba(0,255,157,0.2);color:#00ff9d">Test All Keys</button>
                @if($geminiStatus === true)
                    <span class="ais-status ais-status-ok"><span class="ais-status-dot ais-status-dot-ok"></span> Connected</span>
                @elseif($geminiStatus === false)
                    <span class="ais-status ais-status-fail"><span class="ais-status-dot ais-status-dot-fail"></span> Failed</span>
                @endif
            </div>

            @if(!empty($geminiKeyStatuses))
            <div style="margin-top:12px;padding:12px;background:rgba(255,255,255,0.02);border-radius:10px;border:1px solid rgba(255,255,255,0.04)">
                <div style="display:flex;flex-wrap:wrap;gap:6px">
                @foreach($geminiKeyStatuses as $label => $info)
                    <div style="display:inline-flex;align-items:center;gap:5px;padding:5px 10px;border-radius:6px;font-size:.72rem;font-weight:600;{{ $info['status'] === 'ok' ? 'background:rgba(16,185,129,0.08);color:#10b981;border:1px solid rgba(16,185,129,0.15)' : 'background:rgba(239,68,68,0.08);color:#ef4444;border:1px solid rgba(239,68,68,0.15)' }}">
                        <span style="width:5px;height:5px;border-radius:50%;background:{{ $info['status'] === 'ok' ? '#10b981' : '#ef4444' }};box-shadow:0 0 4px {{ $info['status'] === 'ok' ? '#10b981' : '#ef4444' }}"></span>
                        {{ $label }} — {{ $info['status'] === 'ok' ? 'Connected' : 'Failed' }}
                    </div>
                @endforeach
                </div>
            </div>
            @endif

            <p class="text-xs text-gray-500 mt-3">Free tier at <a href="https://aistudio.google.com/apikey" target="_blank" class="text-green-400 underline">Google AI Studio</a>. Each configured key has its own provider quota.</p>
        </div>

        {{-- DeepSeek --}}
        <div class="ais-card">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background:rgba(102,126,234,0.1)">
                    <svg class="w-5 h-5 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                </div>
                <div>
                    <h3 class="font-semibold text-white text-sm">DeepSeek</h3>
                    <span class="text-xs text-gray-500">1M context + OpenAI compatible</span>
                </div>
            </div>
            <p class="text-xs text-gray-500 mb-4">Environment-managed from <code>DEEPSEEK_API_KEY</code>.</p>
            <div class="flex items-center gap-2">
                <button wire:click="testDeepseek" class="ais-btn-test">Test Connection</button>
                @if($deepseekStatus === true)
                    <span class="ais-status ais-status-ok"><span class="ais-status-dot ais-status-dot-ok"></span> Connected</span>
                @elseif($deepseekStatus === false)
                    <span class="ais-status ais-status-fail"><span class="ais-status-dot ais-status-dot-fail"></span> Failed</span>
                @endif
            </div>
            <p class="text-xs text-gray-500 mt-3">OpenAI-compatible API. <a href="https://platform.deepseek.com/api_keys" target="_blank" class="text-indigo-400 underline">Get key</a>.</p>
        </div>
    </div>

    {{-- Platform Credentials --}}
    <div class="ais-card mb-6">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:16px">
            <span style="width:8px;height:8px;border-radius:50%;background:#667eea"></span>
            <h2 class="text-base font-semibold text-white">Platform API Credentials</h2>
            <span class="text-xs text-gray-500">For auto-publishing — add keys per platform, then enable in Distribution Hub</span>
        </div>
        <p class="text-xs text-gray-500 mb-3">These platform credentials are still stored in the settings table for local administration. Move them to environment/secrets before production.</p>

        {{-- Twitter --}}
        <details open style="margin-bottom:12px">
            <summary style="cursor:pointer;font-size:.85rem;font-weight:700;color:#1d9bf0;padding:8px 0;display:flex;align-items:center;gap:10px">𝕏 / Twitter <button wire:click="testPlatform('twitter')" class="ais-btn-test" style="font-size:.65rem;padding:3px 10px;margin-left:auto;background:rgba(29,155,240,0.15);color:#1d9bf0;border:1px solid rgba(29,155,240,0.2)">Test</button></summary>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px">
                <input type="password" wire:model="twitterApiKey" class="ais-input" placeholder="API Key" style="padding:8px 12px;font-size:.78rem">
                <input type="password" wire:model="twitterApiSecret" class="ais-input" placeholder="API Secret" style="padding:8px 12px;font-size:.78rem">
                <input type="password" wire:model="twitterAccessToken" class="ais-input" placeholder="Access Token" style="padding:8px 12px;font-size:.78rem">
                <input type="password" wire:model="twitterAccessSecret" class="ais-input" placeholder="Access Secret" style="padding:8px 12px;font-size:.78rem">
            </div>
        </details>

        {{-- Facebook --}}
        <details style="margin-bottom:12px">
            <summary style="cursor:pointer;font-size:.85rem;font-weight:700;color:#3b82f6;padding:8px 0;display:flex;align-items:center;gap:10px">📘 Facebook <button wire:click="testPlatform('facebook')" class="ais-btn-test" style="font-size:.65rem;padding:3px 10px;margin-left:auto;background:rgba(59,130,246,0.15);color:#3b82f6;border:1px solid rgba(59,130,246,0.2)">Test</button></summary>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px">
                <input type="password" wire:model="facebookPageId" class="ais-input" placeholder="Page ID" style="padding:8px 12px;font-size:.78rem">
                <input type="password" wire:model="facebookAccessToken" class="ais-input" placeholder="Access Token" style="padding:8px 12px;font-size:.78rem">
            </div>
        </details>

        {{-- Instagram --}}
        <details style="margin-bottom:12px">
            <summary style="cursor:pointer;font-size:.85rem;font-weight:700;color:#ec4899;padding:8px 0;display:flex;align-items:center;gap:10px">📷 Instagram <button wire:click="testPlatform('instagram')" class="ais-btn-test" style="font-size:.65rem;padding:3px 10px;margin-left:auto;background:rgba(236,72,153,0.15);color:#ec4899;border:1px solid rgba(236,72,153,0.2)">Test</button></summary>
            <div style="margin-top:8px">
                <input type="password" wire:model="instagramBusinessId" class="ais-input" placeholder="Business/Creator Account ID" style="padding:8px 12px;font-size:.78rem">
            </div>
        </details>

        {{-- YouTube --}}
        <details style="margin-bottom:12px">
            <summary style="cursor:pointer;font-size:.85rem;font-weight:700;color:#ef4444;padding:8px 0;display:flex;align-items:center;gap:10px">▶ YouTube <button wire:click="testPlatform('youtube')" class="ais-btn-test" style="font-size:.65rem;padding:3px 10px;margin-left:auto;background:rgba(239,68,68,0.15);color:#ef4444;border:1px solid rgba(239,68,68,0.2)">Test</button></summary>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px">
                <input type="password" wire:model="youtubeClientId" class="ais-input" placeholder="Client ID" style="padding:8px 12px;font-size:.78rem">
                <input type="password" wire:model="youtubeClientSecret" class="ais-input" placeholder="Client Secret" style="padding:8px 12px;font-size:.78rem">
                <input type="password" wire:model="youtubeRefreshToken" class="ais-input" placeholder="Refresh Token" style="padding:8px 12px;font-size:.78rem;grid-column:span 2">
            </div>
        </details>

        {{-- TikTok --}}
        <details style="margin-bottom:12px">
            <summary style="cursor:pointer;font-size:.85rem;font-weight:700;color:#fff;padding:8px 0;display:flex;align-items:center;gap:10px">🎵 TikTok <button wire:click="testPlatform('tiktok')" class="ais-btn-test" style="font-size:.65rem;padding:3px 10px;margin-left:auto;background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.6);border:1px solid rgba(255,255,255,0.1)">Test</button></summary>
            <div style="margin-top:8px">
                <input type="password" wire:model="tiktokAccessToken" class="ais-input" placeholder="Access Token" style="padding:8px 12px;font-size:.78rem">
            </div>
        </details>

        <button wire:click="savePlatformCredentials" class="ais-btn-save" style="background:rgba(102,126,234,0.1);border-color:rgba(102,126,234,0.2);color:#667eea;margin-top:8px">Save Platform Credentials</button>
    </div>

    {{-- Quick Actions --}}
    <div class="ais-card">
        <h3 class="text-base font-semibold text-white mb-3">Quick Actions</h3>
        <div class="flex items-center gap-3">
            <button wire:click="testAll" class="ais-actions-btn">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                Test Both Connections
            </button>
            @if($activeProvider === 'gemini' && $geminiStatus === true)
                <span class="text-xs text-gray-500">Gemini is active and connected</span>
            @elseif($activeProvider === 'deepseek' && $deepseekStatus === true)
                <span class="text-xs text-gray-500">DeepSeek is active and connected</span>
            @endif
        </div>
    </div>
</x-filament-panels::page>
