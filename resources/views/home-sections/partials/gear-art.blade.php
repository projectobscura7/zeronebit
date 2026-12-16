@php
    $gearGroup = $group ?? 'camera';
    $knownGroups = ['camera', 'lens', 'accessory', 'generic'];
    $isKnown = in_array($gearGroup, $knownGroups, true);
    $hasCustomSprite = ! $isKnown
        && \Illuminate\Support\Facades\View::exists("home-sections.partials.gear-sprite-{$gearGroup}");

    if (! $isKnown && ! $hasCustomSprite) {
        $gearGroup = 'generic';
        $isKnown = true;
    }

    $gearVariants = [
        'camera' => ['dslr', 'mirrorless', 'compact', 'bridge', 'action', 'medium-format', 'cinema', 'instant', 'generic'],
        'lens' => ['prime', 'zoom', 'macro', 'telephoto', 'wide-angle', 'standard', 'specialty', 'portrait', 'generic'],
        'accessory' => ['bags', 'tripods', 'filters', 'memory-cards', 'lighting', 'audio', 'monitors', 'gimbals', 'batteries', 'cleaning', 'generic'],
        'generic' => ['generic'],
    ];

    $gearVariant = \Illuminate\Support\Str::slug((string) ($variant ?? 'generic')) ?: 'generic';

    if ($gearGroup === 'generic') {
        $gearVariant = 'generic';
    } elseif (isset($gearVariants[$gearGroup]) && ! in_array($gearVariant, $gearVariants[$gearGroup], true)) {
        $gearVariant = 'generic';
    }

    $gearColor = $color ?? '#00ff9d';
    $gearSize = $size ?? 'md';
    $gearSize = in_array($gearSize, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $gearSize : 'md';
    $gearTilt = $tilt ?? true;
@endphp

<div
    class="hx-gear hx-gear--{{ $gearGroup }} hx-gear--{{ $gearSize }}"
    style="--hx-gear-a: {{ $gearColor }}"
    aria-hidden="true"
    @if($gearTilt) data-hx-tilt @endif
>
    <div class="hx-gear__stage">
        <span class="hx-gear__ghost"></span>
        <svg class="hx-gear__svg" viewBox="0 0 320 240" focusable="false" aria-hidden="true">
            <use href="#hx-gear-{{ $gearGroup }}-{{ $gearVariant }}"></use>
        </svg>
        <span class="hx-gear__sheen"></span>
    </div>
</div>
