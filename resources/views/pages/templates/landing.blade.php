<x-app-layout>
    @if($page->meta_title)
        @push('meta')<meta name="title" content="{{ $page->meta_title }}">@endpush
    @endif
    @if($page->meta_description)
        @push('meta')<meta name="description" content="{{ $page->meta_description }}">@endpush
    @endif

    {{-- Hero --}}
    <section style="background:linear-gradient(135deg,#0a1929,#1a2332);padding:140px 20px 80px;text-align:center">
        @if($page->featured_image)
            <img src="{{ $page->featured_image }}" alt="{{ $page->title }}" style="max-width:200px;margin-bottom:2rem;border-radius:12px">
        @endif
        <h1 style="font-size:3rem;font-weight:900;color:#fff;margin-bottom:1rem">
            {{ $page->meta_title ?: $page->title }}
        </h1>
        @if($page->meta_description)
            <p style="font-size:1.25rem;color:rgba(255,255,255,0.6);max-width:650px;margin:0 auto 2rem">
                {{ $page->meta_description }}
            </p>
        @endif
    </section>

    {{-- Content Sections --}}
    <div style="max-width:900px;margin:0 auto;padding:3rem 1.5rem">
        <div style="color:rgba(255,255,255,0.75);line-height:1.85;font-size:1.05rem">
            {!! $page->content !!}
        </div>
    </div>
</x-app-layout>
