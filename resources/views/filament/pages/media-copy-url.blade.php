<div style="text-align:center;padding:8px">
    <input type="text" id="media-url-{{ md5($url) }}" value="{{ $url }}" readonly
        style="width:100%;padding:10px 14px;background:rgba(0,0,0,0.3);border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;font-size:.8rem;margin-bottom:10px"
        onclick="this.select()">
    <button onclick="var i=document.getElementById('media-url-{{ md5($url) }}');i.select();navigator.clipboard.writeText(i.value);this.textContent='✓ Copied!';setTimeout(()=>this.textContent='Copy to Clipboard',1500)"
        style="padding:8px 18px;border-radius:8px;border:1px solid rgba(0,255,157,0.2);background:rgba(0,255,157,0.06);color:#00ff9d;font-size:.78rem;font-weight:600;cursor:pointer">
        Copy to Clipboard
    </button>
</div>
