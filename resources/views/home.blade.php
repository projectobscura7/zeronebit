<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/home-cinematic.css') }}?v={{ filemtime(public_path('css/home-cinematic.css')) }}">

        {{-- Optional per-group extensions: public/css/home-groups/{slug}.css --}}
        @foreach($gearGroups as $gearGroup)
            @php $groupStylesheet = 'css/home-groups/' . $gearGroup['slug'] . '.css'; @endphp
            @if(file_exists(public_path($groupStylesheet)))
                <link rel="stylesheet" href="{{ asset($groupStylesheet) }}?v={{ filemtime(public_path($groupStylesheet)) }}">
            @endif
        @endforeach
    @endpush

    <div class="hx-home" data-hx-home>
        @include('home-sections.partials.gear-sprite')

        @include('home-sections.hero')

        @include('home-sections.top-picks')

        {{-- Every ProductGroup renders automatically. Presentation comes from
             config/gear_groups.php with deterministic fallbacks. --}}
        @foreach($gearGroups as $gearGroup)
            @include('home-sections.gear-section', $gearGroup)
        @endforeach

        @include('home-sections.budget')

        @include('home-sections.latest')

        @include('home-sections.trust')

        @include('home-sections.newsletter')
    </div>

    @push('scripts')
        @vite('resources/js/home.js')
    @endpush
</x-app-layout>
