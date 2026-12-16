<x-app-layout>
    @push('styles') <link rel="stylesheet" href="{{ asset('css/pages/tips.css') }}"> @endpush
    @push('meta')
        <title>{{ $page->meta_title ?? $page->title }} | ZeroOneBit</title>
        <meta name="description" content="{{ $page->meta_description ?? 'Photography tips and techniques.' }}">
    @endpush
    <div class="tips-hero">
        <h1>{{ $page->title }}</h1>
        <p>Improve your photography with practical tips</p>
    </div>
    <div class="tips-grid">
        <div class="tips-card"><h3>📐 Composition</h3><p>Master the rule of thirds, leading lines, and framing.</p><ul><li>Rule of thirds grid</li><li>Leading lines to draw the eye</li><li>Natural framing elements</li><li>Negative space balance</li></ul></div>
        <div class="tips-card"><h3>💡 Lighting</h3><p>Understanding light is the foundation of photography.</p><ul><li>Golden hour timing</li><li>Direction and quality of light</li><li>Off-camera flash basics</li><li>Indoor lighting techniques</li></ul></div>
        <div class="tips-card"><h3>⚙️ Camera Settings</h3><p>Move beyond auto mode with the exposure triangle.</p><ul><li>Aperture for depth of field</li><li>Shutter speed to freeze/blur</li><li>ISO and noise trade-offs</li><li>White balance for accurate color</li></ul></div>
        <div class="tips-card"><h3>🔄 Shooting Routine</h3><p>Pros follow a 4-step process for every shot.</p><ul><li><strong>Scout</strong> — find the angle and light</li><li><strong>Set Exposure</strong> — dial in settings</li><li><strong>Focus</strong> — choose point and mode</li><li><strong>Review</strong> — check histogram and sharpness</li></ul></div>
        <div class="tips-card"><h3>✅ Pre-Shoot Checklist</h3><p>Mental checklist to avoid common mistakes.</p><ul><li>Battery charged? Card inserted?</li><li>Lens clean? Filter attached?</li><li>Shooting in RAW?</li><li>Horizon level? Distractions?</li><li>Focus point on subject?</li></ul></div>
        <div class="tips-card"><h3>📸 Post-Processing</h3><p>Editing is part of the creative process.</p><ul><li>Crop for composition</li><li>Adjust exposure and contrast</li><li>Color correction</li><li>Sharpening and noise reduction</li></ul></div>
    </div>
    <div class="tips-cta">
        <p>Ready to put these tips into practice?</p>
        <div class="tips-cta-links">
            <a href="{{ route('reviews') }}" class="tips-btn-primary">Browse Reviews</a>
            <a href="{{ url('/comparisons') }}" class="tips-btn-ghost">Compare Gear</a>
        </div>
    </div>
    @if($page->content)<div class="tips-footer">{!! \Illuminate\Support\Str::markdown($page->content) !!}</div>@endif
</x-app-layout>
