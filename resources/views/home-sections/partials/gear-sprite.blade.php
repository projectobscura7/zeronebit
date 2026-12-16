@once
<svg class="hx-sprite" width="0" height="0" aria-hidden="true" focusable="false">
    @include('home-sections.partials.gear-sprite-camera')
    @include('home-sections.partials.gear-sprite-lens')
    @include('home-sections.partials.gear-sprite-accessory')
    @include('home-sections.partials.gear-sprite-generic')

    @php $includedArtGroups = ['camera', 'lens', 'accessory', 'generic']; @endphp

    {{-- Drop-in art families: add gear-sprite-{art_group}.blade.php and
         set art_group in config/gear_groups.php (or name it after the slug). --}}
    @foreach(($gearGroups ?? []) as $gearGroup)
        @php $customArtGroup = $gearGroup['artGroup'] ?? null; @endphp
        @if(
            $customArtGroup
            && ! in_array($customArtGroup, $includedArtGroups, true)
            && \Illuminate\Support\Facades\View::exists("home-sections.partials.gear-sprite-{$customArtGroup}")
        )
            @include("home-sections.partials.gear-sprite-{$customArtGroup}")
            @php $includedArtGroups[] = $customArtGroup; @endphp
        @endif
    @endforeach
</svg>
@endonce
