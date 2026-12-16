<x-app-layout>
    @if($page->meta_title)
        @push('meta')<meta name="title" content="{{ $page->meta_title }}">@endpush
    @endif
    @if($page->meta_description)
        @push('meta')<meta name="description" content="{{ $page->meta_description }}">@endpush
    @endif

    @if($page->featured_image)
        <div style="max-height:400px;overflow:hidden;margin-bottom:2rem">
            <img src="{{ $page->featured_image }}" alt="{{ $page->title }}" style="width:100%;object-fit:cover;max-height:400px">
        </div>
    @endif

    <div class="max-w-3xl mx-auto px-4 py-8">
        <h1 style="font-size:2.5rem;font-weight:800;color:#fff;margin-bottom:1.5rem">{{ $page->title }}</h1>
        <div style="color:rgba(255,255,255,0.7);line-height:1.8;font-size:1.05rem">
            {!! $page->content !!}
        </div>
    </div>
</x-app-layout>
