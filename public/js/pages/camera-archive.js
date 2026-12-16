/* Camera Archive — dependent filter + mobile toggle */
document.addEventListener('DOMContentLoaded', function() {
    var typeSelect = document.getElementById('archiveType');
    var catGroup = document.getElementById('catFilterGroup');
    var catSelect = document.getElementById('archiveCategory');
    var tierGroup = document.getElementById('tierFilterGroup');
    var tierSelect = document.getElementById('archiveTier');
    var brandGroup = document.getElementById('brandFilterGroup');
    var brandSelect = document.getElementById('archiveBrand');
    var filterContent = document.querySelector('.camera-filter-section .filter-content');
    var toggleBtn = document.querySelector('.camera-filter-section .filter-toggle-mobile');

    var data = window.cameraFilterData || { categories: {}, brands: {}, tiers: {} };

    function populate(select, items, placeholder) {
        if (!select) return;
        select.innerHTML = '';
        var o = document.createElement('option');
        o.value = ''; o.textContent = placeholder || 'All';
        select.appendChild(o);
        (items || []).forEach(function(it) {
            var op = document.createElement('option');
            op.value = typeof it === 'string' ? it : it.value;
            op.textContent = typeof it === 'string' ? it : it.label;
            select.appendChild(op);
        });
    }

    function toggle(show) {
        [catGroup, tierGroup, brandGroup].forEach(function(g) {
            if (g) g.classList.toggle('is-passive', !show);
        });
        if (catSelect) catSelect.disabled = !show;
        if (tierSelect) tierSelect.disabled = !show;
        if (brandSelect) brandSelect.disabled = !show;
    }

    function update() {
        if (!typeSelect) return;
        var id = typeSelect.value;
        if (!id) { toggle(false); return; }
        toggle(true);
        // Use type-specific categories if available, otherwise show all categories
        var typed = data.categories[id];
        var all = data.categories['all'] || [];
        populate(catSelect, (typed && typed.length ? typed : all), 'All Categories');
        populate(tierSelect, data.tiers['camera'] || [], 'All Tiers');
        populate(brandSelect, (data.brands['camera'] || []).map(function(b) { return { value: b, label: b }; }), 'All Brands');
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', update);
        if (typeSelect.value) update();
    }

    if (toggleBtn && filterContent) {
        toggleBtn.addEventListener('click', function() { filterContent.classList.toggle('active'); });
    }
});
