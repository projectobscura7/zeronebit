<x-app-layout>
    <x-slot:header>
        <h1 class="text-3xl font-bold">{{ $page->title }}</h1>
    </x-slot:header>

    <div class="max-w-3xl mx-auto px-4 py-8">
        <div class="prose prose-lg max-w-none">
            {!! $page->content !!}
        </div>
    </div>
</x-app-layout>
