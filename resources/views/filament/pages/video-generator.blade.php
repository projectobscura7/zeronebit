<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/filament/content-generator.css') }}">

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white">AI Video Generator</h1>
            <p class="text-sm text-gray-400 mt-1">Generate platform-optimized video scripts and produce MP4 videos</p>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-6 mb-6">
        {{-- Product & Platform Selection --}}
        <div class="cg-card">
            <h3 class="text-base font-semibold text-white mb-4">Settings</h3>

            <div class="mb-4">
                <label class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2 block">Product</label>
                <select wire:model="productId" class="cg-select">
                    <option value="">Select a product...</option>
                    @foreach(\App\Models\Product::whereNotNull('content')->select('id','type','title','brand')->orderByDesc('updated_at')->limit(50)->get() as $p)
                        <option value="{{ $p->id }}">[{{ $p->type }}] {{ $p->title }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-4">
                <label class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2 block">Platforms</label>
                <div class="flex flex-wrap gap-2">
                    @foreach($this->getPlatformOptions() as $val => $label)
                        <label class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm cursor-pointer {{ in_array($val, $platforms) ? 'bg-green-500/10 border border-green-500/20 text-green-400' : 'bg-white/5 border border-white/5 text-gray-400' }}"
                               wire:click="$toggle('platforms', '{{ $val }}')">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="space-y-3 mb-4">
                <label class="flex items-center gap-2 text-sm text-gray-300">
                    <input type="checkbox" wire:model="voiceover" class="accent-green-400"> AI Voiceover
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-300">
                    <input type="checkbox" wire:model="captions" class="accent-green-400"> Burned-in Captions
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-300">
                    <input type="checkbox" wire:model="music" class="accent-green-400"> Background Music
                </label>
            </div>

            <div class="flex gap-3">
                <button wire:click="generateScript" class="cg-btn-gen" {{ !$productId || $loading?'disabled':'' }}>
                    Generate Script
                </button>
                <button wire:click="produce" class="cg-btn-gen" style="background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;" {{ !$productId || $loading?'disabled':'' }}>
                    Produce Video
                </button>
            </div>
        </div>

        {{-- Script Preview --}}
        <div class="cg-card">
            <h3 class="text-base font-semibold text-white mb-3">Video Script</h3>
            @if($script)
                <div class="cg-preview-box" style="max-height:400px;">
                    <pre class="text-sm text-gray-300 whitespace-pre-wrap font-mono">{{ $script }}</pre>
                </div>
            @else
                <p class="text-sm text-gray-500 italic">Select a product and click "Generate Script" to create a platform-optimized video script.</p>
            @endif
        </div>
    </div>

    {{-- Production Result --}}
    @if($lastResult)
        <div class="cg-card">
            <h3 class="text-base font-semibold text-white mb-3">Production Result</h3>
            <div class="cg-json-box"><pre>{{ json_encode($lastResult, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) }}</pre></div>
        </div>
    @endif
</x-filament-panels::page>
