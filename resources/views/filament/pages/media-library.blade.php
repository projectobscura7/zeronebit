<x-filament-panels::page>
    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;padding:12px 16px;border-radius:12px;background:rgba(255,255,255,0.015);border:1px solid rgba(255,255,255,0.04)">
        <span style="font-size:.78rem;font-weight:700;color:rgba(255,255,255,0.4)">📷 {{ \Spatie\MediaLibrary\MediaCollections\Models\Media::count() }} files</span>
        <span style="font-size:.68rem;color:rgba(255,255,255,0.2)">Upload via Product/Page forms or here</span>
    </div>
    {{ $this->table }}
</x-filament-panels::page>
