@php
    $kicker = $kicker ?? null;
    $titleLead = $titleLead ?? '';
    $titleAccent = $titleAccent ?? '';
    $titleTail = $titleTail ?? '';
    $subtitle = $subtitle ?? null;
    $headingId = $headingId ?? null;
    $align = $align ?? 'center';
    $align = in_array($align, ['left', 'center'], true) ? $align : 'center';
@endphp

<header class="hx-heading hx-heading--{{ $align }}" data-hx-reveal-heading>
    @if($kicker)
        <span class="hx-kicker" data-hx-reveal-part>
            <span class="hx-kicker__dot" aria-hidden="true"></span>
            {{ $kicker }}
        </span>
    @endif

    <h2 class="hx-heading__title" @if($headingId) id="{{ $headingId }}" @endif data-hx-reveal-part>
        {{ $titleLead }}@if($titleAccent)<span class="hx-heading__accent">{{ $titleAccent }}</span>@endif{{ $titleTail }}
    </h2>

    @if($subtitle)
        <p class="hx-heading__sub" data-hx-reveal-part>{{ $subtitle }}</p>
    @endif
</header>
