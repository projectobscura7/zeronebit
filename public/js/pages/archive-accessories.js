/* Accessories Archive — dependent filter + mobile toggle */
document.addEventListener('DOMContentLoaded', function() {
    var typeSelect = document.getElementById('accType');
    var catGroup = document.getElementById('accCatGroup');
    var catSelect = document.getElementById('accCategory');
    var tierGroup = document.getElementById('accTierGroup');
    var tierSelect = document.getElementById('accTier');
    var brandGroup = document.getElementById('accBrandGroup');
    var brandSelect = document.getElementById('accBrand');
    var filterContent = document.querySelector('.acc-filter-section .filter-content');
    var toggleBtn = document.querySelector('.acc-filter-section .filter-toggle-mobile');

    var data = window.accFilterData || { categories: {}, brands: {}, tiers: {} };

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
        populate(tierSelect, data.tiers['accessory'] || [], 'All Tiers');
        populate(brandSelect, (data.brands['accessory'] || []).map(function(b) { return { value: b, label: b }; }), 'All Brands');
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', update);
        if (typeSelect.value) update();
    }
    if (toggleBtn && filterContent) {
        toggleBtn.addEventListener('click', function() { filterContent.classList.toggle('active'); });
    }
});
