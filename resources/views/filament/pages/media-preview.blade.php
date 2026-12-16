<div style="display:grid;grid-template-columns:1.6fr 1fr;gap:20px;padding:4px">
    {{-- Image --}}
    <div style="text-align:center">
        <img src="{{ $media->getUrl() }}" alt="{{ $media->file_name }}" style="max-width:100%;max-height:55vh;border-radius:12px;display:block;margin:0 auto">
    </div>

    {{-- Details --}}
    <div style="display:flex;flex-direction:column;gap:10px">
        <span style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.08em">Details</span>
        <div style="display:flex;flex-direction:column;gap:5px;font-size:.76rem">
            <div><span style="color:rgba(255,255,255,0.35)">File:</span> <span style="color:rgba(255,255,255,0.7)">{{ $media->file_name }}</span></div>
            <div><span style="color:rgba(255,255,255,0.35)">Type:</span> <span style="color:rgba(255,255,255,0.7)">{{ $media->mime_type }}</span></div>
            <div><span style="color:rgba(255,255,255,0.35)">Size:</span> <span style="color:rgba(255,255,255,0.7)">{{ $media->size >= 1048576 ? round($media->size / 1048576, 1).' MB' : round($media->size / 1024).' KB' }}</span></div>
            <div><span style="color:rgba(255,255,255,0.35)">Collection:</span> <span style="color:#667eea">{{ $media->collection_name }}</span></div>
            <div><span style="color:rgba(255,255,255,0.35)">Uploaded:</span> <span style="color:rgba(255,255,255,0.7)">{{ $media->created_at->format('M j, Y H:i') }}</span></div>
            @if($alt = $media->getCustomProperty('alt_text'))
                <div><span style="color:rgba(255,255,255,0.35)">Alt Text:</span> <span style="color:#00ff9d">{{ $alt }}</span></div>
            @endif
            @if($tags = $media->getCustomProperty('ai_tags'))
                <div><span style="color:rgba(255,255,255,0.35)">AI Tags:</span> <span style="color:#f59e0b">{{ implode(', ', (array)$tags) }}</span></div>
            @endif
            @if($match = $media->getCustomProperty('ai_match'))
                <div><span style="color:rgba(255,255,255,0.35)">AI Match:</span> <span style="color:rgba(255,255,255,0.6)">{{ ($match['type']??'') . ' ' . ($match['brand']??'') . ' ' . ($match['model']??'') }}</span></div>
            @endif
        </div>

        {{-- Linked model --}}
        @if($media->model_type && $media->model_id)
            <div style="margin-top:6px;padding-top:10px;border-top:1px solid rgba(255,255,255,0.05)">
                <span style="font-size:.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.08em">Linked To</span>
                @php
                    try {
                        $linked = $media->model;
                        $editUrl = match(class_basename($media->model_type)) {
                            'Product' => url("/admin/products/{$linked->slug}/edit"),
                            'Page' => url("/admin/pages/{$linked->slug}/edit"),
                            default => null,
                        };
                    } catch (\Throwable) { $linked = null; $editUrl = null; }
                @endphp
                @if($linked && $editUrl)
                    <a href="{{ $editUrl }}" target="_blank" style="display:block;font-size:.76rem;color:#667eea;text-decoration:none;margin-top:4px">{{ $linked->title }}</a>
                @else
                    <span style="font-size:.76rem;color:rgba(255,255,255,0.4)">{{ class_basename($media->model_type) }} #{{ $media->model_id }}</span>
                @endif
            </div>
        @endif

        {{-- Quick Copy --}}
        <div style="margin-top:6px;padding-top:10px;border-top:1px solid rgba(255,255,255,0.05)">
            <input type="text" value="{{ $media->getUrl() }}" readonly style="width:100%;padding:7px 10px;background:rgba(0,0,0,0.3);border:1px solid rgba(255,255,255,0.08);border-radius:6px;color:rgba(255,255,255,0.5);font-size:.7rem" onclick="this.select()">
        </div>
    </div>
</div>
