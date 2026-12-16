@php
    $message = $message ?? 'Nothing here yet — check back soon.';
@endphp

<div class="hx-empty">
    <span class="hx-empty__icon" aria-hidden="true">✦</span>
    <p>{{ $message }}</p>
</div>
