<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/filament/page-section-manager.css') }}">

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white">Page Sections</h1>
            <p class="text-sm text-gray-400 mt-1">AI-generated content for landing pages and category sections</p>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex gap-2 mb-6 overflow-x-auto pb-2">
        @foreach($this->getTabs() as $tab => $label)
            <button wire:click="setTab('{{ $tab }}')" class="lab-tab {{ $activeTab===$tab?'active':'' }}" style="white-space:nowrap">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="grid grid-cols-3 gap-6">
        {{-- Type Selector --}}
        <div class="sec-card">
            <h3 class="text-base font-semibold text-white mb-3">Type</h3>
            <select wire:model.live="selectedTypeSlug" class="cg-input">
                <option value="">Select type...</option>
                @foreach($this->getTypeOptions($activeTab) as $slug => $label)
                    <option value="{{ $slug }}">{{ $label }}</option>
                @endforeach
            </select>

            @if(!empty($registeredTypes))
                <div class="mt-4">
                    <span class="text-xs text-gray-500">Registered Pages</span>
                    <div class="mt-2 space-y-1">
                        @foreach($registeredTypes as $slug => $label)
                            <div class="text-sm text-gray-400 flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-400/50"></span> {{ $label }}
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Section Data --}}
        <div class="sec-card col-span-2">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-semibold text-white">
                    {{ $selectedTypeSlug ?: 'Select a type' }}
                </h3>
                @if($selectedTypeSlug)
                    <div class="flex gap-2">
                        <button wire:click="generate" class="auto-btn auto-btn-primary" {{ $loading?'disabled':'' }}>
                            🤖 Generate
                        </button>
                        <button wire:click="resetSection" class="auto-btn auto-btn-ghost">Reset</button>
                        @if(!isset($registeredTypes[$selectedTypeSlug]))
                            <button wire:click="registerPage" class="auto-btn auto-btn-ghost">Register Page</button>
                        @else
                            <button wire:click="unregisterPage" class="auto-btn auto-btn-ghost">Unregister</button>
                        @endif
                    </div>
                @endif
            </div>

            @if($selectedTypeSlug)
                @if(!empty($formFields))
                    <div class="space-y-3" style="max-height:55vh;overflow-y:auto">
                        @foreach($formFields as $key => $value)
                            <div>
                                <label class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1 block">{{ str_replace('_',' ',$key) }}</label>
                                @if(is_array($value))
                                    <textarea wire:model="formFields.{{ $key }}" rows="{{ max(2, count($value)) }}" class="cg-input" style="font-size:0.8rem">{{ is_array($value) ? implode("\n", $value) : $value }}</textarea>
                                @elseif(is_numeric($value))
                                    <input type="text" wire:model="formFields.{{ $key }}" class="cg-input">
                                @else
                                    <input type="text" wire:model="formFields.{{ $key }}" class="cg-input" value="{{ $value }}">
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="flex gap-2 mt-4">
                        <button wire:click="saveSection" class="auto-btn auto-btn-primary">Save</button>
                    </div>
                @else
                    <p class="text-sm text-gray-500 italic">No data yet. Click "Generate" to create AI content, or "Reset" to load defaults.</p>
                @endif
            @else
                <p class="text-sm text-gray-500 italic">Select a type to get started.</p>
            @endif
        </div>
    </div>
</x-filament-panels::page>
