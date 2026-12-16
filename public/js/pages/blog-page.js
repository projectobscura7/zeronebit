document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.querySelector('.filter-toggle-mobile');
    const filterContent = document.querySelector('.filter-content');
    const postTypeSelect = document.getElementById('postTypeFilter');
    const categoryFilterGroup = document.getElementById('categoryFilterGroup');
    const brandFilterGroup = document.getElementById('brandFilterGroup');
    const typeFilterGroup = document.getElementById('typeFilterGroup');
    const categorySelect = document.getElementById('categoryFilter');
    const brandSelect = document.getElementById('brandFilter');
    const typeSelect = document.getElementById('typeFilter');

    const dependentFilterData = window.blogFilterData || { categories: {}, brands: {}, types: {} };

    function populateSelect(select, items, placeholder, preferredValue) {
        if (!select) return;
        select.innerHTML = '';
        var opt = document.createElement('option');
        opt.value = '';
        opt.textContent = placeholder;
        select.appendChild(opt);
        var matched = false;
        items.forEach(function(item) {
            var o = document.createElement('option');
            if (typeof item === 'string') { o.value = item; o.textContent = item; }
            else { o.value = item.value; o.textContent = item.label; }
            if (preferredValue && o.value === preferredValue) matched = true;
            select.appendChild(o);
        });
        select.value = matched ? preferredValue : '';
    }

    function updateDependentFilters() {
        if (!postTypeSelect) return;
        var selectedType = postTypeSelect.value;

        if (selectedType === 'all') {
            [categoryFilterGroup, brandFilterGroup, typeFilterGroup].forEach(function(g) { if (g) g.classList.add('is-passive'); });
            [categorySelect, brandSelect, typeSelect].forEach(function(s) { if (s) { s.disabled = true; s.value = ''; } });
        } else {
            if (typeFilterGroup && typeSelect) {
                typeFilterGroup.classList.remove('is-passive');
                typeSelect.disabled = false;
                populateSelect(typeSelect, dependentFilterData.types[selectedType] || [], 'All Types', typeSelect.dataset.selectedValue || '');
            }
            if (categoryFilterGroup && categorySelect) {
                categoryFilterGroup.classList.remove('is-passive');
                categorySelect.disabled = false;
                populateSelect(categorySelect, dependentFilterData.categories[selectedType] || [], 'All Categories', categorySelect.dataset.selectedValue || '');
            }
            if (brandFilterGroup && brandSelect) {
                brandFilterGroup.classList.remove('is-passive');
                brandSelect.disabled = false;
                populateSelect(brandSelect, dependentFilterData.brands[selectedType] || [], 'All Brands', brandSelect.dataset.selectedValue || '');
            }
        }
    }

    // Mobile toggle
    if (toggleBtn && filterContent) {
        toggleBtn.addEventListener('click', function() {
            filterContent.classList.toggle('active');
        });
    }

    // Update dependent dropdowns when content type changes
    if (postTypeSelect) {
        postTypeSelect.addEventListener('change', function() {
            if (categorySelect) categorySelect.dataset.selectedValue = '';
            if (brandSelect) brandSelect.dataset.selectedValue = '';
            updateDependentFilters();
        });
    }

    // Init on load
    updateDependentFilters();
});
