/* Lens Archive — dependent filter + mobile toggle */
document.addEventListener('DOMContentLoaded', function() {
    var typeSelect = document.getElementById('lensTypeFilter');
    var catGroup = document.getElementById('lensCatGroup');
    var catSelect = document.getElementById('lensCategoryFilter');
    var tierGroup = document.getElementById('lensTierGroup');
    var tierSelect = document.getElementById('lensTierFilter');
    var brandGroup = document.getElementById('lensBrandGroup');
    var brandSelect = document.getElementById('lensBrandFilter');
    var filterContent = document.querySelector('.lens-filter-section .filter-content');
    var toggleBtn = document.querySelector('.lens-filter-section .filter-toggle-mobile');

    var data = window.lensFilterData || { categories: {}, brands: {}, tiers: {} };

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
        catSelect.disabled = !show;
        tierSelect.disabled = !show;
        brandSelect.disabled = !show;
    }

    function update() {
        if (!typeSelect) return;
        var id = typeSelect.value;
        if (!id) { toggle(false); return; }
        toggle(true);
        var typed = data.categories[id];
        var all = data.categories['all'] || [];
        populate(catSelect, typed && typed.length ? typed : all, 'All Categories');
        populate(tierSelect, data.tiers['lens'] || [], 'All Tiers');
        populate(brandSelect, (data.brands['lens'] || []).map(function(b) { return { value: b, label: b }; }), 'All Brands');
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', update);
        if (typeSelect.value) update();
    }
    if (toggleBtn && filterContent) {
        toggleBtn.addEventListener('click', function() { filterContent.classList.toggle('active'); });
    }
});
