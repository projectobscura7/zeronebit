<div class="ask-ai-widget" x-data="{ open: false }">
    {{-- Floating Button --}}
    <button @click="open = !open" class="ask-ai-btn" aria-label="Ask AI about this product">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20z"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <span>Ask AI</span>
    </button>

    {{-- Chat Panel --}}
    <div class="ask-ai-panel" x-show="open" x-transition>
        <div class="ask-ai-header">
            <span>🤖 Ask AI about {{ $productTitle }}</span>
            <button @click="open = false" class="ask-ai-close">✕</button>
        </div>
        <div class="ask-ai-body">
            @foreach($history as $item)
                <div class="ask-ai-msg ask-ai-user"><strong>You:</strong> {{ $item['q'] }}</div>
                <div class="ask-ai-msg ask-ai-bot"><strong>AI:</strong> {{ $item['a'] }}</div>
            @endforeach
            @if($loading)
                <div class="ask-ai-msg ask-ai-bot"><em>Thinking...</em></div>
            @endif
        </div>
        <div class="ask-ai-footer">
            <input type="text" wire:model="question" wire:keydown.enter="ask" placeholder="Ask about this product..." class="ask-ai-input">
            <button wire:click="ask" wire:loading.attr="disabled" class="ask-ai-send">Send</button>
        </div>
    </div>

    <link rel="stylesheet" href="{{ asset('css/livewire/ask-ai-widget.css') }}">
</div>
