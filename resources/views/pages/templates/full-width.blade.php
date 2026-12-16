<x-app-layout>
    @if($page->meta_title)
        @push('meta')<meta name="title" content="{{ $page->meta_title }}">@endpush
    @endif
    @if($page->meta_description)
        @push('meta')<meta name="description" content="{{ $page->meta_description }}">@endpush
    @endif

    @if($page->featured_image)
        <div style="width:100%;max-height:500px;overflow:hidden">
            <img src="{{ $page->featured_image }}" alt="{{ $page->title }}" style="width:100%;height:100%;object-fit:cover;max-height:500px">
        </div>
    @endif

    <div style="max-width:1200px;margin:0 auto;padding:3rem 1.5rem">
        <h1 style="font-size:2.8rem;font-weight:900;color:#fff;margin-bottom:1rem;text-align:center">{{ $page->title }}</h1>
        @if($page->meta_description)
            <p style="text-align:center;color:rgba(255,255,255,0.5);font-size:1.1rem;max-width:700px;margin:0 auto 2.5rem">{{ $page->meta_description }}</p>
        @endif
        <div style="color:rgba(255,255,255,0.75);line-height:1.85;font-size:1.05rem;max-width:900px;margin:0 auto">
            {!! $page->content !!}
        </div>
    </div>
</x-app-layout>
