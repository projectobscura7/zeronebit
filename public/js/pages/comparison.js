(function(){'use strict';

var ComparisonTool = {
    storageKeyUseCase: 'cmp_last_use_case',
    storageKeyPromptDismissed: 'cmp_last_use_case_prompt_dismissed',
    storageKeyChipLegendSeen: 'cmp_chip_legend_seen',
    livePanelPulseTimer: null,
    controlsToastTimer: null,
    dragItemId: null,

    selectedItems: [],
    comparedItemIds: [],
    maxItems: 6,
    lastRenderedItems: [],

    preferences: {
        differencesOnly: false,
        secondaryExpanded: false,
        interestProfile: 'balanced',
        useCase: 'none',
        cardFilterType: 'all',
        priceSegment: 'all',
        searchTerm: '',
        buyLinkOnly: false,
        expertMode: false
    },

    filterFallback: {
        active: false,
        message: '',
        relaxedSearch: false,
        relaxedBuy: false,
        relaxedUseCase: false
    },

    init: function() {
        this.loadPreferences();
        this.bindEvents();
        this.updateSlots();
        this.updateCompareButton();
        this.applyCardFilters();
        this.openOnboardingModal();
        this.initChipLegend();
        this.initStickyControls();
    },

    loadPreferences: function() {
        try {
            var uc = localStorage.getItem(this.storageKeyUseCase);
            if (uc) this.preferences.useCase = uc;
        } catch(e) {}
        try {
            if (localStorage.getItem('cmp_expert_mode') === '1') this.preferences.expertMode = true;
            if (localStorage.getItem('cmp_buy_link_only') === '1') this.preferences.buyLinkOnly = true;
            var ip = localStorage.getItem('cmp_interest_profile');
            if (ip) this.preferences.interestProfile = ip;
            if (localStorage.getItem('cmp_diff_only') === '1') this.preferences.differencesOnly = true;
            if (localStorage.getItem('cmp_show_all_specs') === '1') this.preferences.secondaryExpanded = true;
        } catch(e) {}

        var ecb = document.getElementById('cmp-expert-mode');
        if (ecb) ecb.checked = this.preferences.expertMode;
        var blcb = document.getElementById('cmp-buy-link-only');
        if (blcb) blcb.checked = this.preferences.buyLinkOnly;
        var docb = document.getElementById('cmp-diff-only');
        if (docb) docb.checked = this.preferences.differencesOnly;
        var ips = document.getElementById('cmp-interest-profile');
        if (ips) ips.value = this.preferences.interestProfile;
        var stb = document.getElementById('cmp-toggle-secondary');
        if (stb && this.preferences.secondaryExpanded) stb.textContent = 'Show important only';
    },

    savePreferences: function() {
        try {
            localStorage.setItem(this.storageKeyUseCase, this.preferences.useCase);
            localStorage.setItem('cmp_expert_mode', this.preferences.expertMode ? '1' : '0');
            localStorage.setItem('cmp_buy_link_only', this.preferences.buyLinkOnly ? '1' : '0');
            localStorage.setItem('cmp_interest_profile', this.preferences.interestProfile);
            localStorage.setItem('cmp_diff_only', this.preferences.differencesOnly ? '1' : '0');
            localStorage.setItem('cmp_show_all_specs', this.preferences.secondaryExpanded ? '1' : '0');
        } catch(e) {}
    },

    bindEvents: function() {
        var self = this;

        document.addEventListener('click', function(e) {
            var t = e.target;

            // Add to compare
            var addBtn = t.closest('.btn-add-to-compare');
            if (addBtn) { self.handleAddToCompare(addBtn, e); return; }

            // Remove from slot
            var rmBtn = t.closest('.btn-remove-slot');
            if (rmBtn) { self.handleRemoveFromSlot(rmBtn, e); return; }

            // Slot toggle (shortlisted vs in-compare)
            var tgBtn = t.closest('.btn-toggle-compare-slot');
            if (tgBtn) { self.handleToggleCompareSlot(tgBtn, e); return; }

            // Filter buttons
            var fb = t.closest('.filter-btn');
            if (fb) { self.handleFilter(fb); return; }

            // Category/tier buttons
            var cb = t.closest('.cmp-category-btn');
            if (cb) { self.handleCategoryFilter(cb); return; }

            // Use case switch
            var ucb = t.closest('.cmp-usecase-btn');
            if (ucb) { self.handleUseCaseChange(ucb); return; }

            // Surprise me
            if (t.closest('#cmp-surprise-me')) { self.handleSurpriseMe(e); return; }

            // Expert mode toggle — handled via change event below

            // Reset
            if (t.closest('#btn-reset-comparison')) { self.resetComparison(e); return; }

            // Compare button
            if (t.closest('#btn-start-comparison')) { self.startComparison(e); return; }

            // Differences only toggle — handled via change event below

            // Show all specs toggle
            if (t.closest('#cmp-toggle-secondary')) { self.handleSecondaryToggle(e); return; }

            // Interest profile change
            if (t.closest('#cmp-interest-profile')) { self.handleInterestProfileChange(e); return; }

            // Onboarding: use case
            var ouc = t.closest('.cmp-onboard-usecase');
            if (ouc) { self.handleOnboardUseCase(ouc, e); return; }

            // Onboarding: tier
            var otb = t.closest('.cmp-onboard-tier-btn');
            if (otb) { self.handleOnboardTierFilter(otb); return; }

            // Onboarding: close / skip
            if (t.closest('#cmp-onboard-close') || t.closest('#cmp-onboard-skip') || t.hasAttribute('data-close-onboard')) {
                self.closeOnboardingModal(); return;
            }

            // Restore use case
            if (t.closest('#cmp-restore-usecase')) { self.handleRestoreUseCase(e); return; }

            // Dismiss restore prompt
            if (t.closest('#cmp-dismiss-restore')) { self.handleDismissRestorePrompt(e); return; }

            // Guide: use case
            var guc = t.closest('.cmp-guide-usecase');
            if (guc) { self.handleGuideUseCase(guc, e); return; }

            // Guide: tier
            var gti = t.closest('.cmp-guide-tier');
            if (gti) { self.handleGuideTier(gti, e); return; }

            // Guide: buy only
            var gbo = t.closest('.cmp-guide-buyonly');
            if (gbo) { self.handleGuideBuyOnly(gbo, e); return; }

            // Guide: jump
            var gju = t.closest('.cmp-guide-jump');
            if (gju) { self.handleGuideJump(gju, e); return; }

            // Guide: surprise
            if (t.closest('.cmp-guide-surprise')) { self.handleGuideSurprise(e); return; }

            // Controls toggle (hide/show filters)
            if (t.closest('#cmp-toggle-controls') || t.closest('#cmp-toggle-controls-inline')) {
                self.handleToggleControlsPanel(e); return;
            }
        });

        // Search input
        var si = document.getElementById('comparison-search');
        if (si) si.addEventListener('input', function() { self.handleSearch(); });

        // Buy link only — change event (works with label click)
        var blcb = document.getElementById('cmp-buy-link-only');
        if (blcb) blcb.addEventListener('change', function() { self.handleBuyLinkToggle(); });

        // Expert mode — change event
        var ecb = document.getElementById('cmp-expert-mode');
        if (ecb) ecb.addEventListener('change', function() { self.handleExpertModeToggle(); });

        // Diff only — change event
        var docb = document.getElementById('cmp-diff-only');
        if (docb) docb.addEventListener('change', function() { self.handleDifferencesToggle(); });

        // Compare button — robust direct handler
        var cmpBtn = document.getElementById('btn-start-comparison');
        if (cmpBtn) {
            cmpBtn.addEventListener('click', function(e) {
                e.preventDefault();
                var items = self.getComparisonItems();
                if (items.length < 2) {
                    alert('Select at least 2 items to compare. Currently: ' + self.selectedItems.length + ' shortlisted, ' + items.length + ' in compare.');
                    return;
                }
                var res = document.getElementById('comparison-results');
                if (res) res.style.display = '';
                self.buildComparisonTable({ items: items });
                if (res) window.scrollTo({top: Math.max(0, res.offsetTop - 100), behavior: 'smooth'});
                self.setControlsCollapsed(true);
                self.showControlsToast('Filters hidden. Tap Show Filters anytime.');
            });
        }

        // Drag and drop
        document.addEventListener('dragstart', function(e) {
            var slot = e.target.closest('.comparison-slot');
            if (!slot || !slot.classList.contains('filled')) return;
            self.dragItemId = slot.getAttribute('data-item-id');
            slot.classList.add('is-dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', self.dragItemId);
        });

        document.addEventListener('dragend', function() {
            document.querySelectorAll('.cmp-slot.is-dragging').forEach(function(s) { s.classList.remove('is-dragging'); });
            document.querySelectorAll('.cmp-slot.is-drag-over').forEach(function(s) { s.classList.remove('is-drag-over'); });
            self.dragItemId = null;
        });

        document.addEventListener('dragover', function(e) {
            if (!self.dragItemId) return;
            e.preventDefault();
            var slot = e.target.closest('.comparison-slot');
            if (slot && slot.classList.contains('filled')) slot.classList.add('is-drag-over');
        });

        document.addEventListener('dragleave', function(e) {
            var slot = e.target.closest('.comparison-slot');
            if (slot) slot.classList.remove('is-drag-over');
        });

        document.addEventListener('drop', function(e) {
            e.preventDefault();
            var targetSlot = e.target.closest('.comparison-slot');
            document.querySelectorAll('.cmp-slot.is-drag-over').forEach(function(s) { s.classList.remove('is-drag-over'); });
            if (!self.dragItemId || !targetSlot || !targetSlot.classList.contains('filled')) return;
            var targetId = targetSlot.getAttribute('data-item-id');
            if (!targetId || String(targetId) === String(self.dragItemId)) return;
            var fromIdx = -1, toIdx = -1;
            self.selectedItems.forEach(function(item, i) {
                if (String(item.id) === String(self.dragItemId)) fromIdx = i;
                if (String(item.id) === String(targetId)) toIdx = i;
            });
            if (fromIdx < 0 || toIdx < 0 || fromIdx === toIdx) return;
            var moved = self.selectedItems.splice(fromIdx, 1)[0];
            self.selectedItems.splice(toIdx, 0, moved);
            self.updateSlots();
            self.updateCompareButton();
            self.pulseLivePanel();
        });

        // Scroll listener for sticky controls
        window.addEventListener('scroll', function() { self.updateStickyState(); }, {passive: true});
    },

    // ── Onboarding Modal ──

    openOnboardingModal: function() {
        var self = this;
        setTimeout(function() {
            var modal = document.getElementById('cmp-onboard-modal');
            if (!modal) return;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('cmp-onboard-open');
            // Also hydrate remember prompt if modal is showing
            self.hydrateRememberedUseCasePrompt();
        }, 180);
    },

    closeOnboardingModal: function() {
        var modal = document.getElementById('cmp-onboard-modal');
        if (modal) {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
        }
        var remember = document.getElementById('cmp-onboard-remember');
        if (remember) { remember.style.display = 'none'; remember.innerHTML = ''; }
        document.body.classList.remove('cmp-onboard-open');
    },

    hydrateRememberedUseCasePrompt: function() {
        var box = document.getElementById('cmp-onboard-remember');
        if (!box) return;
        var remembered = this.getRememberedUseCase();
        var dismissed = false;
        try { dismissed = localStorage.getItem(this.storageKeyPromptDismissed) === '1'; } catch(e) {}
        if (!remembered || remembered === 'none' || dismissed) return;

        var label = this.useCaseLabel(remembered);
        box.style.display = 'block';
        box.innerHTML = '<div class="cmp-remember-card">' +
            '<strong>Use last time\'s profile?</strong>' +
            '<p>' + this.escHtml(label) + ' was your previous use case.</p>' +
            '<div class="cmp-remember-actions">' +
            '<button id="cmp-restore-usecase" data-use-case="' + this.escHtml(remembered) + '">Use ' + this.escHtml(label) + '</button>' +
            '<button id="cmp-dismiss-restore">Choose new</button>' +
            '</div></div>';
    },

    handleRestoreUseCase: function(e) {
        var useCase = e.target.closest('#cmp-restore-usecase').getAttribute('data-use-case') || 'none';
        this.applyUseCase(useCase);
        this.closeOnboardingModal();
    },

    handleDismissRestorePrompt: function() {
        try { localStorage.setItem(this.storageKeyPromptDismissed, '1'); } catch(e) {}
        var box = document.getElementById('cmp-onboard-remember');
        if (box) { box.style.display = 'none'; box.innerHTML = ''; }
    },

    handleOnboardUseCase: function(btn) {
        var useCase = btn.getAttribute('data-use-case') || 'none';
        var suggestStarter = btn.getAttribute('data-suggest-starter') === '1';
        this.applyUseCase(useCase);
        if (suggestStarter) this.surprisePick(3);
        this.closeOnboardingModal();
        var grid = document.getElementById('cmp-grid');
        if (grid) window.scrollTo({top: Math.max(0, grid.offsetTop - 120), behavior: 'smooth'});
    },

    handleOnboardTierFilter: function(btn) {
        var segment = btn.getAttribute('data-price-segment') || 'all';
        this.setPriceSegment(segment);
        this.applyCardFilters();
        this.pulseLivePanel();
    },

    // ── Slot Management ──

    handleAddToCompare: function(btn, e) {
        e.preventDefault();
        var card = btn.closest('.comparison-item-card');
        if (!card) return;
        var itemId = card.getAttribute('data-id');
        if (card.classList.contains('selected')) {
            this.removeItem(itemId, card);
        } else {
            this.addItem(itemId, card);
        }
    },

    addItem: function(itemId, card) {
        if (this.selectedItems.length >= this.maxItems) {
            alert('You can shortlist up to ' + this.maxItems + ' items at once.');
            return;
        }
        if (this.selectedItems.some(function(it) { return it.id === itemId; })) return;

        var itemData = {
            id: itemId,
            slug: card.getAttribute('data-id'),
            title: card.getAttribute('data-title'),
            type: card.getAttribute('data-type'),
            brand: card.getAttribute('data-brand') || '',
            image: card.querySelector('.item-image img') ? card.querySelector('.item-image img').src : null,
            description: card.getAttribute('data-description') || card.getAttribute('data-title') || '',
            url: card.getAttribute('data-url') || '#',
            amazon_url: card.getAttribute('data-amazon-url') || '',
            rating: card.getAttribute('data-rating') || '0',
            specs: {}
        };
        try { itemData.specs = JSON.parse(card.getAttribute('data-specs') || '{}'); } catch(e) {}

        this.selectedItems.push(itemData);

        if (this.preferences.expertMode || this.comparedItemIds.length < 3) {
            this.addToCompared(itemId);
        }

        card.classList.add('selected');
        var addBtn = card.querySelector('.btn-add-to-compare');
        if (addBtn) { addBtn.innerHTML = '<span class="add-icon">✓</span> Added'; }

        this.updateSlots();
        this.updateCompareButton();
        this.updateUrlSlots();
        this.pulseLivePanel();
    },

    removeItem: function(itemId, card) {
        this.selectedItems = this.selectedItems.filter(function(item) { return item.id != itemId; });
        this.comparedItemIds = this.comparedItemIds.filter(function(id) { return id != itemId; });
        if (card) {
            card.classList.remove('selected');
            var addBtn = card.querySelector('.btn-add-to-compare');
            if (addBtn) { addBtn.innerHTML = '<span class="add-icon">+</span> Compare'; }
        }
        this.updateSlots();
        this.updateCompareButton();
        this.updateUrlSlots();
        this.renderWinnerSummary(this.lastRenderedItems);
    },

    handleRemoveFromSlot: function(btn, e) {
        e.preventDefault();
        var slot = btn.closest('.comparison-slot');
        if (!slot) return;
        var slug = slot.getAttribute('data-id');
        if (!slug) return;
        var item = this.selectedItems.find(function(it) { return it.slug === slug; });
        var card = document.querySelector('.comparison-item-card[data-id="' + slug + '"]');
        if (item) this.removeItem(item.id, card);
    },

    handleToggleCompareSlot: function(btn, e) {
        e.preventDefault();
        if (this.preferences.expertMode) return;
        var slug = btn.getAttribute('data-id');
        var item = this.selectedItems.find(function(it) { return it.slug === slug; });
        if (!item) return;
        var itemId = item.id;
        var isIncluded = this.comparedItemIds.some(function(id) { return id == itemId; });
        if (isIncluded) {
            this.comparedItemIds = this.comparedItemIds.filter(function(id) { return id != itemId; });
        } else {
            if (this.comparedItemIds.length >= 3) {
                alert('Standard mode compares exactly 3 items. Toggle one off first.');
                return;
            }
            this.addToCompared(itemId);
        }
        this.updateSlots();
        this.updateCompareButton();
    },

    addToCompared: function(itemId) {
        if (!this.comparedItemIds.some(function(id) { return id == itemId; })) {
            this.comparedItemIds.push(itemId);
        }
    },

    normalizeStandardComparisonSelection: function() {
        var self = this;
        var existingIds = this.selectedItems.map(function(it) { return it.id; });
        this.comparedItemIds = this.comparedItemIds.filter(function(id) {
            return existingIds.some(function(eid) { return eid == id; });
        });
        for (var i = 0; i < existingIds.length && this.comparedItemIds.length < 3; i++) {
            this.addToCompared(existingIds[i]);
        }
    },

    updateSlots: function() {
        var self = this;
        var slots = document.querySelectorAll('.comparison-slot');
        slots.forEach(function(slot, index) {
            var item = self.selectedItems[index];
            if (item) {
                var isCompared = self.preferences.expertMode || self.comparedItemIds.some(function(id) { return id == item.id; });
                var safeTitle = self.escHtml(item.title || '');
                var safeId = self.escHtml(String(item.id));
                var imageHtml = item.image
                    ? '<img src="' + self.escHtml(item.image) + '" alt="' + safeTitle + '" class="slot-image">'
                    : '<div class="slot-image slot-image--fallback" aria-hidden="true">📷</div>';
                var toggleHtml = '';
                if (!self.preferences.expertMode) {
                    toggleHtml = '<button class="btn-toggle-compare-slot' + (isCompared ? ' is-active' : '') + '" data-item-id="' + safeId + '">' + (isCompared ? 'In Compare' : 'Shortlisted') + '</button>';
                }
                var niceType = self.escHtml(self.niceType(item.type));
                slot.classList.add('filled', 'is-draggable');
                slot.setAttribute('data-item-id', item.id);
                slot.setAttribute('data-slug', item.slug);
                slot.setAttribute('draggable', 'true');
                slot.innerHTML = '<button class="btn-remove-slot">✕</button>' +
                    toggleHtml +
                    '<div class="slot-content">' + imageHtml +
                    '<h3 class="slot-title">' + safeTitle + '</h3>' +
                    '<span class="slot-type">' + niceType + '</span></div>';
            } else {
                var label = self.getSlotLabel(index + 1);
                slot.classList.remove('filled', 'is-draggable', 'is-dragging', 'is-drag-over');
                slot.removeAttribute('data-item-id');
                slot.setAttribute('data-slug', '');
                slot.setAttribute('draggable', 'false');
                slot.innerHTML = '<div class="slot-placeholder"><div class="placeholder-icon">+</div><p>Click to select ' + label + ' item</p></div>';
            }
        });
        this.updateUiState();
    },

    getSlotLabel: function(pos) {
        var labels = ['first', 'second', 'third', 'fourth', 'fifth', 'sixth'];
        return labels[pos - 1] || (pos + 'th');
    },

    getComparisonLimit: function() {
        return this.preferences.expertMode ? 6 : 3;
    },

    getComparisonItems: function() {
        if (this.preferences.expertMode) return this.selectedItems.slice(0, 6);
        var self = this;
        return this.selectedItems.filter(function(item) {
            return self.comparedItemIds.some(function(id) { return id == item.id; });
        }).slice(0, 3);
    },

    updateCompareButton: function() {
        var btn = document.getElementById('btn-start-comparison');
        if (!btn) return;
        var compareItems = this.getComparisonItems();
        btn.disabled = compareItems.length < 2;
        if (compareItems.length >= 2) {
            btn.classList.add('is-ready');
        } else {
            btn.classList.remove('is-ready');
        }
        this.updateUiState();
    },

    updateUiState: function() {
        var count = this.selectedItems.length;
        var compareCount = this.getComparisonItems().length;
        var page = document.querySelector('.comparison-page');
        if (page) {
            page.classList.toggle('has-selection', count > 0);
            page.classList.toggle('expert-mode', this.preferences.expertMode);
        }

        var progress = document.getElementById('compare-progress');
        if (progress) {
            if (count === 0) {
                progress.textContent = 'Select up to 6 items to start your comparison.';
            } else if (count === 1) {
                progress.textContent = 'Great start. Add one more item to enable comparison.';
            } else if (!this.preferences.expertMode && compareCount < 2) {
                progress.textContent = count + ' shortlisted. Toggle at least 2 to "In Compare" to start.';
            } else {
                progress.textContent = count + ' shortlisted, ' + compareCount + ' in compare. Ready.';
            }
        }

        var hint = document.getElementById('cmp-compare-hint');
        if (hint) {
            if (this.preferences.expertMode) {
                hint.textContent = 'Expert mode: all ' + count + ' shortlisted items compared side-by-side. Drag slots to reorder.';
            } else {
                hint.textContent = 'Standard mode: shortlist up to 6, toggle exactly 3 to "In Compare". Drag slots to reorder.';
            }
        }
    },

    updateUrlSlots: function() {
        var slugs = this.selectedItems.map(function(it) { return it.slug; }).join(',');
        var url = new URL(window.location);
        if (slugs) url.searchParams.set('slots', slugs);
        else url.searchParams.delete('slots');
        window.history.replaceState({}, '', url);
    },

    updateCompareBtn: function() {
        // Called by old code paths — delegates to updateCompareButton
        this.updateCompareButton();
    },

    // ── Filter System ──

    handleFilter: function(btn) {
        document.querySelectorAll('.filter-btn').forEach(function(b) { b.classList.remove('active'); });
        btn.classList.add('active');
        this.preferences.cardFilterType = btn.getAttribute('data-filter') || 'all';
        this.applyCardFilters();
        this.pulseLivePanel();
    },

    handleCategoryFilter: function(btn) {
        var segment = btn.getAttribute('data-price-segment') || 'all';
        this.setPriceSegment(segment);
        this.applyCardFilters();
        this.pulseLivePanel();
    },

    handleSearch: function() {
        var input = document.getElementById('comparison-search');
        this.preferences.searchTerm = (input ? input.value : '').toLowerCase();
        this.applyCardFilters();
        this.pulseLivePanel();
    },

    handleBuyLinkToggle: function() {
        this.preferences.buyLinkOnly = !!document.getElementById('cmp-buy-link-only').checked;
        this.savePreferences();
        if (this.preferences.buyLinkOnly) {
            var self = this;
            var toRemove = this.selectedItems.filter(function(item) {
                var card = document.querySelector('.comparison-item-card[data-id="' + item.slug + '"]');
                return !card || card.getAttribute('data-has-buy-link') !== '1';
            });
            toRemove.forEach(function(item) {
                var card = document.querySelector('.comparison-item-card[data-id="' + item.slug + '"]');
                self.removeItem(item.id, card);
            });
        }
        this.applyCardFilters();
        this.pulseLivePanel();
    },

    handleExpertModeToggle: function() {
        this.preferences.expertMode = !!document.getElementById('cmp-expert-mode').checked;
        this.savePreferences();
        document.querySelector('.comparison-page').classList.toggle('expert-mode', this.preferences.expertMode);
        if (!this.preferences.expertMode) {
            this.normalizeStandardComparisonSelection();
        }
        this.updateSlots();
        this.updateCompareButton();
        this.pulseLivePanel();
    },

    handleUseCaseChange: function(btn) {
        var useCase = btn.getAttribute('data-use-case') || 'none';
        this.applyUseCase(useCase);
        this.pulseLivePanel();
    },

    handleDifferencesToggle: function() {
        this.preferences.differencesOnly = !!document.getElementById('cmp-diff-only').checked;
        this.savePreferences();
        this.applyTableViewOptions();
    },

    handleSecondaryToggle: function(e) {
        this.preferences.secondaryExpanded = !this.preferences.secondaryExpanded;
        var btn = document.getElementById('cmp-toggle-secondary');
        if (btn) btn.textContent = this.preferences.secondaryExpanded ? 'Show important only' : 'Show all specs';
        this.savePreferences();
        this.applyTableViewOptions();
    },

    handleInterestProfileChange: function(e) {
        this.preferences.interestProfile = document.getElementById('cmp-interest-profile').value;
        this.savePreferences();
        this.renderWinnerSummary(this.lastRenderedItems);
    },

    handleSurpriseMe: function(e) {
        e.preventDefault();
        this.surprisePick(3);
        this.pulseLivePanel();
    },

    applyUseCase: function(useCase) {
        this.preferences.useCase = useCase;
        this.filterFallback = { active: false, message: '', relaxedSearch: false, relaxedBuy: false, relaxedUseCase: false };

        // Sync use case switch buttons
        document.querySelectorAll('.cmp-usecase-btn').forEach(function(b) {
            b.classList.toggle('active', (b.getAttribute('data-use-case') || 'none') === useCase);
        });

        // Map use case to interest profile
        var map = { none: 'balanced', vlogging: 'video', travel: 'travel', wildlife: 'image', studio: 'image' };
        var mappedProfile = map[useCase] || 'balanced';
        this.preferences.interestProfile = mappedProfile;
        var ips = document.getElementById('cmp-interest-profile');
        if (ips) ips.value = mappedProfile;
        this.rememberUseCase(useCase);
        this.savePreferences();

        // Remove items that don't match the new use case
        if (useCase !== 'none') {
            var self = this;
            var toRemove = this.selectedItems.filter(function(item) {
                var card = document.querySelector('.comparison-item-card[data-id="' + item.slug + '"]');
                return !card || !self.matchesUseCase(card, useCase);
            });
            toRemove.forEach(function(item) {
                var card = document.querySelector('.comparison-item-card[data-id="' + item.slug + '"]');
                self.removeItem(item.id, card);
            });
        }

        this.applyCardFilters();
        this.applyTableViewOptions();
        this.renderWinnerSummary(this.lastRenderedItems);
        this.updateUiState();
    },

    setPriceSegment: function(segment) {
        this.preferences.priceSegment = segment || 'all';
        // Sync all tier buttons
        document.querySelectorAll('.cmp-onboard-tier-btn, #filter-tier-pills .cmp-filter-pill').forEach(function(b) {
            b.classList.toggle('active', (b.getAttribute('data-price-segment') || b.getAttribute('data-tier') || 'all') === segment);
        });
    },

    applyCardFilters: function() {
        var self = this;
        var strictOptions = { relaxSearch: false, relaxBuy: false, relaxUseCase: false };
        var visibleCount = this.countCardsByFilter(strictOptions);
        var activeOptions = strictOptions;
        this.filterFallback = { active: false, message: '', relaxedSearch: false, relaxedBuy: false, relaxedUseCase: false };

        if (this.preferences.useCase !== 'none' && visibleCount < 3) {
            var fallbackOptions = {
                relaxSearch: !!this.preferences.searchTerm,
                relaxBuy: !this.preferences.searchTerm && !!this.preferences.buyLinkOnly,
                relaxUseCase: !this.preferences.searchTerm && !this.preferences.buyLinkOnly
            };
            var broadenedCount = this.countCardsByFilter(fallbackOptions);
            if (broadenedCount > visibleCount) {
                visibleCount = broadenedCount;
                activeOptions = fallbackOptions;
                this.filterFallback.active = true;
                this.filterFallback.relaxedSearch = fallbackOptions.relaxSearch;
                this.filterFallback.relaxedBuy = fallbackOptions.relaxBuy;
                this.filterFallback.relaxedUseCase = fallbackOptions.relaxUseCase;
                if (fallbackOptions.relaxSearch) {
                    this.filterFallback.message = 'Too few matches for this use case. Search term was relaxed to show related options.';
                } else if (fallbackOptions.relaxBuy) {
                    this.filterFallback.message = 'Too few matches for this use case. Buy-link-only filter was relaxed.';
                } else {
                    this.filterFallback.message = 'Too few exact matches. Showing closely related options.';
                }
            }
        }

        this.applyCardVisibility(activeOptions);
        this.updateDiscoveryUi(visibleCount);
    },

    cardPassesFilters: function(card, options) {
        var type = (card.getAttribute('data-type') || '').toLowerCase();
        var cardSegment = (card.getAttribute('data-price-segment') || 'all').toLowerCase();
        var title = (card.getAttribute('data-title') || '').toLowerCase();
        var excerpt = (card.getAttribute('data-title') || '').toLowerCase();
        var hasBuyLink = card.getAttribute('data-has-buy-link') === '1';

        if (this.preferences.cardFilterType !== 'all' && type !== this.preferences.cardFilterType) return false;
        if (this.preferences.priceSegment !== 'all' && cardSegment !== this.preferences.priceSegment) return false;
        if (!options.relaxSearch && this.preferences.searchTerm &&
            title.indexOf(this.preferences.searchTerm) === -1 && excerpt.indexOf(this.preferences.searchTerm) === -1) return false;
        if (!options.relaxBuy && this.preferences.buyLinkOnly && !hasBuyLink) return false;
        if (!options.relaxUseCase && !this.matchesUseCase(card, this.preferences.useCase)) return false;
        return true;
    },

    countCardsByFilter: function(options) {
        var self = this;
        var count = 0;
        document.querySelectorAll('.comparison-item-card').forEach(function(card) {
            if (self.cardPassesFilters(card, options)) count++;
        });
        return count;
    },

    applyCardVisibility: function(options) {
        var self = this;
        document.querySelectorAll('.comparison-item-card').forEach(function(card) {
            card.style.display = self.cardPassesFilters(card, options) ? '' : 'none';
        });
    },

    matchesUseCase: function(card, useCase) {
        if (!useCase || useCase === 'none') return true;
        var discovery = (card.getAttribute('data-discovery') || '').toLowerCase();
        var type = (card.getAttribute('data-type') || '').toLowerCase();
        var title = (card.getAttribute('data-title') || '').toLowerCase();
        var haystack = discovery + ' ' + type + ' ' + title;
        var matchers = {
            vlogging: ['video', 'vlog', 'mirrorless', 'compact', 'wide', 'stabil'],
            travel: ['travel', 'compact', 'light', 'lightweight', 'mirrorless', 'zoom', 'budget'],
            wildlife: ['wildlife', 'telephoto', 'zoom', 'super-tele', 'bird', 'sport'],
            studio: ['studio', 'portrait', 'prime', 'full-frame', 'macro', 'high-res']
        };
        var keywords = matchers[useCase] || [];
        return keywords.some(function(kw) { return haystack.indexOf(kw) !== -1; });
    },

    updateDiscoveryUi: function(visibleCount) {
        var total = document.querySelectorAll('.comparison-item-card').length;
        var countEl = document.getElementById('cmp-result-count');
        if (countEl) countEl.textContent = visibleCount + ' results';

        var chipsEl = document.getElementById('cmp-why-chips');
        if (!chipsEl) return;
        chipsEl.style.display = 'none';
    },

    // ── Guide Buttons ──

    handleGuideUseCase: function(btn, e) {
        e.preventDefault();
        var useCase = btn.getAttribute('data-use-case') || 'none';
        this.applyUseCase(useCase);
        this.scrollToControls();
    },

    handleGuideTier: function(btn, e) {
        e.preventDefault();
        var segment = btn.getAttribute('data-tier') || 'all';
        this.setPriceSegment(segment);
        this.applyCardFilters();
        this.scrollToControls();
    },

    handleGuideBuyOnly: function(btn, e) {
        e.preventDefault();
        var enabled = btn.getAttribute('data-enabled') === '1';
        this.preferences.buyLinkOnly = enabled;
        var cb = document.getElementById('cmp-buy-link-only');
        if (cb) cb.checked = enabled;
        this.savePreferences();
        this.applyCardFilters();
        this.scrollToControls();
    },

    handleGuideJump: function(btn, e) {
        e.preventDefault();
        var target = btn.getAttribute('data-jump-target') || '#comparison-controls';
        this.scrollToTarget(target);
    },

    handleGuideSurprise: function(e) {
        e.preventDefault();
        this.surprisePick(3);
        this.scrollToControls();
    },

    scrollToControls: function() {
        this.scrollToTarget('#comparison-controls');
    },

    scrollToTarget: function(selector) {
        var target = document.querySelector(selector);
        if (!target) return;
        window.scrollTo({top: Math.max(0, target.offsetTop - 90), behavior: 'smooth'});
    },

    // ── Surprise Pick ──

    surprisePick: function(targetCount) {
        var self = this;
        var visibleCards = Array.from(document.querySelectorAll('.comparison-item-card')).filter(function(c) {
            return c.style.display !== 'none';
        });
        if (!visibleCards.length) return;

        var count = Math.min(Math.max(2, targetCount || 3), this.maxItems, visibleCards.length);
        var ranked = visibleCards.map(function(card) {
            return { card: card, score: self.scoreCardForUseCase(card, self.preferences.useCase) };
        }).sort(function(a, b) { return b.score - a.score; });

        // Remove current selection
        this.selectedItems.slice().forEach(function(item) {
            var card = document.querySelector('.comparison-item-card[data-id="' + item.slug + '"]');
            self.removeItem(item.id, card);
        });

        // Add top picks
        ranked.slice(0, count).forEach(function(entry) {
            var card = entry.card;
            var itemId = card.getAttribute('data-id');
            self.addItem(itemId, card);
            card.classList.add('cmp-suggested');
            setTimeout(function() { card.classList.remove('cmp-suggested'); }, 1400);
        });

        this.updateUiState();
    },

    scoreCardForUseCase: function(card, useCase) {
        var discovery = (card.getAttribute('data-discovery') || '').toLowerCase();
        var hasBuyLink = card.getAttribute('data-has-buy-link') === '1';
        var ratingRaw = card.getAttribute('data-rating') || '';
        var ratingNum = parseFloat(ratingRaw.replace(/[^0-9.]/g, ''));
        var score = 1;
        if (hasBuyLink) score += 1.3;
        if (!isNaN(ratingNum)) score += Math.min(1.2, ratingNum / 10);
        var keywordGroups = {
            vlogging: ['video', 'vlog', 'stabil', 'compact'],
            travel: ['travel', 'compact', 'light', 'zoom', 'budget'],
            wildlife: ['wildlife', 'telephoto', 'zoom', 'bird', 'sport'],
            studio: ['studio', 'portrait', 'prime', 'full-frame', 'high-res']
        };
        var keywords = keywordGroups[useCase] || [];
        keywords.forEach(function(kw) { if (discovery.indexOf(kw) !== -1) score += 0.45; });
        return score + Math.random() * 0.08;
    },

    // ── Use Case Helpers ──

    rememberUseCase: function(useCase) {
        try {
            localStorage.setItem(this.storageKeyUseCase, useCase || 'none');
            localStorage.removeItem(this.storageKeyPromptDismissed);
        } catch(e) {}
    },

    getRememberedUseCase: function() {
        try { return localStorage.getItem(this.storageKeyUseCase) || ''; } catch(e) { return ''; }
    },

    useCaseLabel: function(uc) {
        var labels = { none: 'General', vlogging: 'Vlogging', travel: 'Travel', wildlife: 'Wildlife', studio: 'Studio' };
        return labels[uc] || 'General';
    },

    priceSegmentLabel: function(seg) {
        var labels = { all: 'All Tiers', budget: 'Budget', mid: 'Mid-Range', premium: 'Premium' };
        return labels[seg] || 'All Tiers';
    },

    getUseCaseTopKeys: function(useCase) {
        var map = { vlogging: ['video', 'stabilization'], travel: ['weight', 'price'], wildlife: ['megapixels', 'stabilization'], studio: ['megapixels', 'sensor'] };
        return map[useCase] || [];
    },

    // ── Controls Toggle ──

    handleToggleControlsPanel: function(e) {
        e.preventDefault();
        var page = document.querySelector('.comparison-page');
        if (!page) return;
        var willCollapse = !page.classList.contains('controls-collapsed');
        this.setControlsCollapsed(willCollapse);
        if (willCollapse) {
            this.showControlsToast('Filters hidden. Tap Show Filters anytime.');
        } else {
            this.hideControlsToast();
        }
    },

    setControlsCollapsed: function(shouldCollapse) {
        var page = document.querySelector('.comparison-page');
        if (!page) return;
        page.classList.toggle('controls-collapsed', !!shouldCollapse);
        this.syncControlsToggleButton();
    },

    syncControlsToggleButton: function() {
        var page = document.querySelector('.comparison-page');
        var fab = document.getElementById('cmp-toggle-controls');
        var inlineToggle = document.getElementById('cmp-toggle-controls-inline');
        if (!page) return;

        var isCollapsed = page.classList.contains('controls-collapsed');

        if (fab) {
            if (isCollapsed) {
                fab.style.display = 'inline-flex';
                requestAnimationFrame(function() { fab.classList.add('is-visible'); });
            } else {
                fab.classList.remove('is-visible');
                setTimeout(function() { fab.style.display = 'none'; }, 250);
            }
            fab.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
            fab.textContent = isCollapsed ? 'Show Filters' : 'Hide Filters';
        }

        if (inlineToggle) {
            inlineToggle.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
            inlineToggle.textContent = isCollapsed ? 'Show Filters' : 'Hide Filters';
        }
    },

    showControlsToast: function(message) {
        var toast = document.getElementById('cmp-controls-toast');
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('is-visible');
        var self = this;
        if (this.controlsToastTimer) clearTimeout(this.controlsToastTimer);
        this.controlsToastTimer = setTimeout(function() { toast.classList.remove('is-visible'); }, 2800);
    },

    hideControlsToast: function() {
        var toast = document.getElementById('cmp-controls-toast');
        if (!toast) return;
        if (this.controlsToastTimer) { clearTimeout(this.controlsToastTimer); this.controlsToastTimer = null; }
        toast.classList.remove('is-visible');
    },

    // ── Sticky Controls ──

    initStickyControls: function() {
        document.documentElement.style.setProperty('--cmp-sticky-top', '10px');
        this.updateStickyState();
    },

    updateStickyState: function() {
        var ctrl = document.querySelector('.cmp-controls');
        if (!ctrl) return;
        var rect = ctrl.getBoundingClientRect();
        var panelTop = rect.top + window.scrollY;
        var viewportTop = window.scrollY + 10;
        ctrl.classList.toggle('is-stuck', viewportTop >= panelTop - 2);
    },

    pulseLivePanel: function() {
        var panel = document.querySelector('.cmp-controls');
        if (!panel) return;
        panel.classList.add('is-live');
        var self = this;
        if (this.livePanelPulseTimer) clearTimeout(this.livePanelPulseTimer);
        this.livePanelPulseTimer = setTimeout(function() { panel.classList.remove('is-live'); }, 460);
    },

    // ── Chip Legend ──

    initChipLegend: function() {
        var legend = document.getElementById('cmp-chip-legend');
        if (!legend) return;
        var seen = false;
        try { seen = localStorage.getItem(this.storageKeyChipLegendSeen) === '1'; } catch(e) {}
        if (seen) { legend.style.display = 'none'; legend.classList.remove('is-visible'); }
        else { legend.style.display = ''; legend.classList.add('is-visible'); }
    },

    // ── Comparison Engine ──

    startComparison: function(e) {
        if (e) e.preventDefault();
        var comparisonItems = this.getComparisonItems();
        if (comparisonItems.length < 2) return;

        this.setControlsCollapsed(true);
        this.showControlsToast('Filters hidden to focus on results. Tap Show Filters anytime.');

        var res = document.getElementById('comparison-results');
        if (res) res.style.display = '';

        this.buildComparisonTable({ items: comparisonItems });
        if (res) window.scrollTo({top: Math.max(0, res.offsetTop - 100), behavior: 'smooth'});
        this.updateUiState();
    },

    buildComparisonTable: function(data) {
        var items = data && Array.isArray(data.items) && data.items.length ? data.items : this.getComparisonItems();
        this.lastRenderedItems = items;
        var self = this;

        var table = document.getElementById('comparison-table');
        if (!table) return;
        if (!items.length) { table.innerHTML = ''; this.renderWinnerSummary([]); return; }

        var specs = [
            { label: 'Price', key: 'price', numeric: true, direction: 'lower', primary: true },
            { label: 'Megapixels', key: 'megapixels', numeric: true, direction: 'higher', primary: true },
            { label: 'Video Resolution', key: 'video', numeric: false, primary: true },
            { label: 'Stabilization', key: 'stabilization', numeric: false, primary: true },
            { label: 'Sensor / Mount', key: 'sensor', numeric: false, primary: false },
            { label: 'ISO Range', key: 'iso', numeric: false, primary: false },
            { label: 'FPS', key: 'fps', numeric: true, direction: 'higher', primary: false },
            { label: 'Weight', key: 'weight', numeric: true, direction: 'lower', primary: false },
            { label: 'Battery Life', key: 'battery', numeric: false, primary: false }
        ];

        var meaningfulSpecs = specs.filter(function(spec) {
            return items.some(function(item) { return self.isMeaningful(self.getSpecValue(item, spec.key)); });
        });

        var html = '<thead><tr><th class="feature-column">Feature</th>';
        items.forEach(function(item) {
            var niceType = self.niceType(item.type);
            var amazonBtn = item.amazon_url ? '<a href="' + self.escHtml(item.amazon_url) + '" class="amazon-buy-link" target="_blank" rel="nofollow">Amazon</a>' : '';
            html += '<th class="product-column"><div class="product-header">' +
                (item.image ? '<img src="' + self.escHtml(item.image) + '" alt="" class="product-thumb">' : '<div class="no-thumb">📷</div>') +
                '<div class="product-name">' + self.escHtml(item.title || '') + '</div>' +
                '<span class="product-type-badge">' + niceType + '</span>' +
                amazonBtn +
                '<a href="' + self.escHtml(item.url || '#') + '" class="view-details-link" target="_blank">View Full Details →</a>' +
                '</div></th>';
        });
        html += '</tr></thead><tbody>';

        // Simple rows
        html += this.renderSimpleRow('Type', items.map(function(it) { return self.niceType(it.type); }), true, true);
        html += this.renderSimpleRow('Description', items.map(function(it) { return self.normalizeText(it.description || ''); }), true, true);

        meaningfulSpecs.forEach(function(spec) {
            var values = items.map(function(item) { return self.getSpecValue(item, spec.key); });
            var isDifferent = self.isDifferentRow(values);
            var bestIndex = spec.numeric ? self.getBestIndex(values, spec.direction, spec.key) : -1;
            var numericValues = spec.numeric ? values.map(function(v) { return self.parseComparableNumber(v, spec.key); }) : [];
            var specMeta = self.getSpecMeta(spec.key, spec.label);

            html += '<tr class="spec-row ' + (spec.primary ? 'primary-spec' : 'secondary-spec') + '" data-spec-key="' + spec.key + '" data-spec-group="' + specMeta.group + '" data-different="' + (isDifferent ? '1' : '0') + '">';
            html += '<td class="feature-label"><strong><span class="spec-label-icon">' + specMeta.icon + '</span>' + spec.label + '</strong><span class="spec-label-hint">' + specMeta.hint + '</span></td>';

            values.forEach(function(val, idx) {
                var cellData = self.renderSpecCell(val, spec, idx, bestIndex, numericValues);
                var cellClass = 'spec-value';
                if (cellData.isNA) cellClass += ' na-value';
                if (bestIndex === idx && !cellData.isNA) cellClass += ' best-value';
                html += '<td class="' + cellClass + '">' + cellData.html + '</td>';
            });
            html += '</tr>';
        });

        // Buy row
        html += '<tr><td class="feature-label"><strong><span class="spec-label-icon">BUY</span>Buy</strong><span class="spec-label-hint">Purchase</span></td>';
        items.forEach(function(item) {
            html += '<td>' + (item.amazon_url ? '<a href="' + self.escHtml(item.amazon_url) + '" target="_blank" rel="nofollow" class="buy-link">Check Price →</a>' : '—') + '</td>';
        });
        html += '</tr></tbody>';

        table.innerHTML = html;
        this.applyTableViewOptions();
        this.renderWinnerSummary(items);
    },

    renderSimpleRow: function(label, values, primary, alwaysVisible) {
        var isDifferent = this.isDifferentRow(values);
        var specMeta = this.getSpecMeta(label.toLowerCase(), label);
        var self = this;
        return '<tr class="spec-row ' + (primary ? 'primary-spec' : 'secondary-spec') + ' ' + (alwaysVisible ? 'always-visible' : '') + '" data-spec-group="' + specMeta.group + '" data-different="' + (isDifferent ? '1' : '0') + '">' +
            '<td class="feature-label"><strong><span class="spec-label-icon">' + specMeta.icon + '</span>' + label + '</strong><span class="spec-label-hint">' + specMeta.hint + '</span></td>' +
            values.map(function(v) { return '<td class="spec-value"><div class="spec-cell"><span class="spec-main">' + self.escHtml(self.normalizeText(v)) + '</span></div></td>'; }).join('') +
            '</tr>';
    },

    renderSpecCell: function(value, spec, idx, bestIndex, numericValues) {
        var valueText = this.normalizeText(value);
        var isNA = !this.isMeaningful(valueText);
        var safeMain = this.escHtml(valueText);
        var esc = this.escHtml.bind(this);

        if (isNA) return { isNA: true, html: '<div class="spec-cell"><span class="spec-main">N/A</span></div>' };

        var tokens = this.extractSpecTokens(valueText, spec.key);
        var meter = spec.numeric ? this.getSpecMeter(value, spec, numericValues) : null;
        var bestBadge = bestIndex === idx ? '<span class="spec-best-badge">Top</span>' : '';

        return {
            isNA: false,
            html: '<div class="spec-cell"><span class="spec-main">' + safeMain + '</span>' +
                (tokens.length ? '<div class="spec-tags">' + tokens.map(function(t) { return '<span class="spec-tag">' + esc(t) + '</span>'; }).join('') + '</div>' : '') +
                (meter ? '<div class="spec-meter"><span class="spec-meter-fill" style="width:' + meter.width + '%"></span></div>' : '') +
                bestBadge + '</div>'
        };
    },

    getSpecMeter: function(value, spec, numericValues) {
        var current = this.parseComparableNumber(value, spec.key);
        if (isNaN(current)) return null;
        var clean = numericValues.filter(function(n) { return !isNaN(n); });
        if (!clean.length) return null;
        var min = Math.min.apply(null, clean);
        var max = Math.max.apply(null, clean);
        if (max === min) return { width: 65 };
        var ratio = (current - min) / (max - min);
        if (spec.direction === 'lower') ratio = 1 - ratio;
        ratio = Math.max(0.08, Math.min(1, ratio));
        return { width: Math.round(ratio * 100) };
    },

    extractSpecTokens: function(valueText, specKey) {
        var raw = String(valueText || '').toLowerCase();
        var out = [];
        if (!raw || raw === 'n/a') return out;
        var pushUnique = function(token) { if (token && out.indexOf(token) === -1) out.push(token); };

        if (specKey === 'video') {
            var resMatch = raw.match(/(8k|6k|5\.7k|5k|4k|2\.7k|1080p?)/);
            if (resMatch) pushUnique(resMatch[1].toUpperCase());
            var fpsMatch = raw.match(/([0-9]{2,3})\s*fps/);
            if (fpsMatch) pushUnique(fpsMatch[1] + 'fps');
        }
        if (specKey === 'stabilization') {
            if (raw.indexOf('yes') !== -1 || raw.indexOf('ibis') !== -1 || raw.indexOf('stabil') !== -1) pushUnique('Stabilized');
            else if (raw.indexOf('no') !== -1 || raw.indexOf('none') !== -1) pushUnique('No stabilization');
        }
        if (specKey === 'sensor') {
            if (raw.indexOf('full-frame') !== -1) pushUnique('Full Frame');
            if (raw.indexOf('aps-c') !== -1) pushUnique('APS-C');
            if (raw.indexOf('micro four thirds') !== -1 || raw.indexOf('mft') !== -1) pushUnique('MFT');
        }
        if (specKey === 'price') {
            if (raw.indexOf('$') !== -1) pushUnique('USD');
        }
        if (specKey === 'weight') {
            if (raw.indexOf('kg') !== -1) pushUnique('kg class');
            if (raw.indexOf('g') !== -1) pushUnique('grams');
        }
        if (specKey === 'megapixels') {
            var mpMatch = raw.match(/([0-9]+(?:\.[0-9]+)?)\s*mp/);
            if (mpMatch) pushUnique(mpMatch[1] + 'MP');
        }
        if (!out.length) {
            var chunks = String(valueText).split(/[|,/]/).map(function(p) { return p.trim(); }).filter(function(p) { return p.length > 2; }).slice(0, 2);
            chunks.forEach(function(chunk) { pushUnique(chunk); });
        }
        return out.slice(0, 2);
    },

    getSpecMeta: function(specKey, fallbackLabel) {
        var map = {
            type: { icon: 'CT', hint: 'Category', group: 'identity' },
            description: { icon: 'DS', hint: 'Quick read', group: 'identity' },
            price: { icon: '$', hint: 'Lower is better', group: 'value' },
            megapixels: { icon: 'MP', hint: 'Detail potential', group: 'imaging' },
            video: { icon: 'VD', hint: 'Resolution and fps', group: 'video' },
            stabilization: { icon: 'ST', hint: 'Steady capture', group: 'handling' },
            sensor: { icon: 'SN', hint: 'Sensor class', group: 'imaging' },
            iso: { icon: 'IS', hint: 'Low-light headroom', group: 'imaging' },
            fps: { icon: 'FP', hint: 'Burst speed', group: 'handling' },
            weight: { icon: 'WT', hint: 'Carry comfort', group: 'handling' },
            battery: { icon: 'BT', hint: 'Endurance', group: 'handling' }
        };
        return map[specKey] || { icon: 'SP', hint: fallbackLabel || 'Specification', group: 'identity' };
    },

    applyTableViewOptions: function() {
        var self = this;
        var rows = document.querySelectorAll('#comparison-table tbody tr.spec-row, #comparison-table tbody tr[data-spec-key]');
        var useCaseTopKeys = this.getUseCaseTopKeys(this.preferences.useCase);
        rows.forEach(function(row) {
            row.classList.remove('usecase-top-row');
            var isSecondary = row.classList.contains('secondary-spec');
            var isAlways = row.classList.contains('always-visible');
            var isDifferent = row.getAttribute('data-different') === '1';
            var key = row.getAttribute('data-spec-key') || '';
            var visible = true;
            if (isSecondary && !self.preferences.secondaryExpanded) visible = false;
            if (self.preferences.differencesOnly && !isDifferent && !isAlways) visible = false;
            if (useCaseTopKeys.indexOf(key) !== -1) row.classList.add('usecase-top-row');
            row.style.display = visible ? '' : 'none';
        });
    },

    renderWinnerSummary: function(items) {
        var summary = document.getElementById('winner-summary');
        if (!summary) return;
        if (!items || items.length < 2) { summary.innerHTML = ''; this.renderBuyerFitGuidance([], null, this.preferences.interestProfile); return; }

        var profile = this.preferences.interestProfile;
        var overall = this.getOverallWinner(items, profile);
        var bestPrice = this.getBestByNumeric(items, 'price', 'lower');
        var bestVideo = this.getBestByVideo(items);
        var bestPortability = this.getBestByNumeric(items, 'weight', 'lower');

        var cards = [];
        if (overall) cards.push(this.summaryCard('Top Pick', overall.title, this.winnerVerdict(overall, items, profile), 'summary-card--overall'));
        if (bestPrice) cards.push(this.summaryCard('Best Value', bestPrice.title, this.normalizeText(this.getSpecValue(bestPrice, 'price')), 'summary-card--value'));
        if (bestVideo) cards.push(this.summaryCard('Best Video', bestVideo.title, this.normalizeText(this.getSpecValue(bestVideo, 'video')), 'summary-card--video'));
        if (bestPortability) cards.push(this.summaryCard('Most Portable', bestPortability.title, this.normalizeText(this.getSpecValue(bestPortability, 'weight')), 'summary-card--portable'));

        summary.innerHTML = cards.join('');
        this.renderBuyerFitGuidance(items, overall, profile);
    },

    summaryCard: function(label, title, note, extraClass) {
        return '<article class="summary-card ' + extraClass + '">' +
            '<div class="summary-label">' + this.escHtml(label) + '</div>' +
            '<h3>' + this.escHtml(title) + '</h3>' +
            '<p>' + this.escHtml(note) + '</p></article>';
    },

    renderBuyerFitGuidance: function(items, topPick, profile) {
        var panel = document.getElementById('cmp-buyer-fit-guidance');
        if (!panel) return;
        if (!items || items.length < 2 || !topPick) { panel.innerHTML = ''; return; }

        var esc = this.escHtml.bind(this);
        var useCase = this.preferences.useCase || 'none';
        var audienceLevel = this.getBuyerAudienceLevel(useCase, profile);
        var insight = this.buildBuyerFitInsight(topPick, items, useCase, profile);
        if (!insight) { panel.innerHTML = ''; return; }

        panel.innerHTML = '<article class="buyer-fit-panel">' +
            '<header class="buyer-fit-header">' +
            '<span class="buyer-fit-kicker">Decision Fit</span>' +
            '<h3>Who ' + esc(topPick.title || 'Top pick') + ' Is For (And Not For)</h3>' +
            '<p>Profile: <strong>' + esc(this.profileLabel(profile)) + '</strong> | Use case: <strong>' + esc(this.useCaseLabel(useCase)) + '</strong> | <strong>' + esc(audienceLevel) + ' Track</strong></p>' +
            '</header>' +
            '<div class="buyer-fit-verdict"><p><strong>Choose This If:</strong> ' + esc(insight.chooseIf) + '</p><p><strong>Skip If:</strong> ' + esc(insight.skipIf) + '</p></div>' +
            '<div class="buyer-fit-columns">' +
            '<section class="buyer-fit-col buyer-fit-col--for"><h4>Best For</h4><ul>' + insight.forList.map(function(l) { return '<li>' + esc(l) + '</li>'; }).join('') + '</ul></section>' +
            '<section class="buyer-fit-col buyer-fit-col--not"><h4>Not Ideal For</h4><ul>' + insight.againstList.map(function(l) { return '<li>' + esc(l) + '</li>'; }).join('') + '</ul></section>' +
            '</div></article>';
    },

    buildBuyerFitInsight: function(item, items, useCase, profile) {
        if (!item || !items || items.length < 2) return null;
        var self = this;
        var forList = [], againstList = [];
        var pushUnique = function(bucket, value) { if (value && bucket.indexOf(value) === -1) bucket.push(value); };

        var itemPrice = this.parseComparableNumber(this.getSpecValue(item, 'price'), 'price');
        var itemWeight = this.parseComparableNumber(this.getSpecValue(item, 'weight'), 'weight');
        var itemVideo = this.videoScore(this.getSpecValue(item, 'video'));
        var itemStab = this.stabilizationScore(this.getSpecValue(item, 'stabilization'));

        var priceValues = items.map(function(it) { return self.parseComparableNumber(self.getSpecValue(it, 'price'), 'price'); }).filter(function(n) { return !isNaN(n); });
        var weightValues = items.map(function(it) { return self.parseComparableNumber(self.getSpecValue(it, 'weight'), 'weight'); }).filter(function(n) { return !isNaN(n); });
        var medianPrice = this.medianNumber(priceValues);
        var medianWeight = this.medianNumber(weightValues);

        var bestPriceItem = this.getBestByNumeric(items, 'price', 'lower');
        var bestWeightItem = this.getBestByNumeric(items, 'weight', 'lower');
        var bestVideoItem = this.getBestByVideo(items);

        if (useCase && useCase !== 'none') pushUnique(forList, 'Buyers focused on ' + this.useCaseLabel(useCase).toLowerCase() + ' priorities.');
        if (bestPriceItem && bestPriceItem.id == item.id) pushUnique(forList, 'Value-focused buyers who want the strongest price advantage.');
        if (bestWeightItem && bestWeightItem.id == item.id) pushUnique(forList, 'Travel and daily-carry users who prioritize portability.');
        if (bestVideoItem && bestVideoItem.id == item.id) pushUnique(forList, 'Creators who need the strongest video-oriented output.');
        if (!isNaN(itemStab) && itemStab >= 0.85) pushUnique(forList, 'Handheld shooters who need stronger stabilization support.');
        if (!isNaN(itemPrice) && !isNaN(medianPrice) && itemPrice > medianPrice * 1.2) pushUnique(againstList, 'Strict budget buyers who need the lowest possible entry price.');
        if (!isNaN(itemWeight) && !isNaN(medianWeight) && itemWeight > medianWeight * 1.18) pushUnique(againstList, 'Lightweight-first travel setups where every gram matters.');
        if (itemVideo < 0.6) pushUnique(againstList, 'Video-first creators expecting top-tier resolution or frame-rate flexibility.');
        if (!isNaN(itemStab) && itemStab < 0.55) pushUnique(againstList, 'Heavy handheld shooting without additional stabilization support.');

        if (!forList.length) { pushUnique(forList, 'Buyers seeking a ' + this.profileLabel(profile).toLowerCase() + ' option.'); pushUnique(forList, 'People comparing practical all-round performance.'); }
        if (!againstList.length) { pushUnique(againstList, 'Niche users chasing one specific extreme metric over balanced performance.'); }

        return {
            forList: forList.slice(0, 3),
            againstList: againstList.slice(0, 3),
            chooseIf: forList[0] || 'you want a practical, all-round performer.',
            skipIf: againstList[0] || 'your workflow depends on a single extreme specification.'
        };
    },

    getBuyerAudienceLevel: function(useCase, profile) {
        if (this.preferences.expertMode) return 'Enthusiast';
        var advancedUseCases = ['wildlife', 'studio'];
        var advancedProfiles = ['image', 'video'];
        if (advancedUseCases.indexOf(useCase) !== -1 || advancedProfiles.indexOf(profile) !== -1) return 'Enthusiast';
        return 'Beginner-Friendly';
    },

    getOverallWinner: function(items, profile) {
        var weights = this.profileWeights(profile);
        var self = this;
        var scores = items.map(function(item) { return self.scoreItem(item, items, weights); });
        var bestIndex = -1, bestScore = -1;
        scores.forEach(function(score, idx) { if (score > bestScore) { bestScore = score; bestIndex = idx; } });
        return bestIndex >= 0 ? items[bestIndex] : null;
    },

    getBestByNumeric: function(items, key, direction) {
        var self = this;
        var values = items.map(function(item) { return self.parseComparableNumber(self.getSpecValue(item, key), key); });
        var idx = this.bestIndexFromNumbers(values, direction);
        return idx >= 0 ? items[idx] : null;
    },

    getBestByVideo: function(items) {
        var self = this;
        var values = items.map(function(item) { return self.videoScore(self.getSpecValue(item, 'video')); });
        var idx = this.bestIndexFromNumbers(values, 'higher');
        return idx >= 0 ? items[idx] : null;
    },

    scoreItem: function(item, items, weights) {
        var self = this;
        var itemPrice = this.parseComparableNumber(this.getSpecValue(item, 'price'), 'price');
        var itemMp = this.parseComparableNumber(this.getSpecValue(item, 'resolution') || this.getSpecValue(item, 'megapixels'), 'resolution');
        var itemWeight = this.parseComparableNumber(this.getSpecValue(item, 'weight'), 'weight');
        var allPrices = items.map(function(it) { return self.parseComparableNumber(self.getSpecValue(it, 'price'), 'price'); });
        var allMps = items.map(function(it) { return self.parseComparableNumber(self.getSpecValue(it, 'resolution') || self.getSpecValue(it, 'megapixels'), 'resolution'); });
        var allWeights = items.map(function(it) { return self.parseComparableNumber(self.getSpecValue(it, 'weight'), 'weight'); });
        var priceScore = this.normalizeNumber(itemPrice, allPrices, 'lower');
        var imageScore = this.normalizeNumber(itemMp, allMps, 'higher');
        var portabilityScore = this.normalizeNumber(itemWeight, allWeights, 'lower');
        var videoScore = this.videoScore(this.getSpecValue(item, 'video'));
        var stabilizationScore = this.stabilizationScore(this.getSpecValue(item, 'stabilization'));
        return weights.price * priceScore + weights.image * imageScore + weights.portability * portabilityScore +
            weights.video * videoScore + weights.stabilization * stabilizationScore;
    },

    profileWeights: function(profile) {
        var map = {
            balanced: { price: 0.25, image: 0.2, portability: 0.2, video: 0.25, stabilization: 0.1 },
            value: { price: 0.45, image: 0.15, portability: 0.2, video: 0.1, stabilization: 0.1 },
            video: { price: 0.1, image: 0.15, portability: 0.05, video: 0.55, stabilization: 0.15 },
            travel: { price: 0.2, image: 0.1, portability: 0.45, video: 0.1, stabilization: 0.15 },
            image: { price: 0.15, image: 0.5, portability: 0.1, video: 0.15, stabilization: 0.1 }
        };
        return map[profile] || map.balanced;
    },

    profileLabel: function(profile) {
        var labels = { balanced: 'Balanced Choice', value: 'Best Value', video: 'Video Priority', travel: 'Travel / Lightweight', image: 'Image Quality First' };
        return labels[profile] || 'Balanced Choice';
    },

    winnerVerdict: function(item, allItems, profile) {
        var key = profile === 'video' ? 'video' : profile === 'travel' ? 'weight' : profile === 'image' ? 'megapixels' : profile === 'value' ? 'price' : 'video';
        var direction = (key === 'price' || key === 'weight') ? 'lower' : 'higher';
        var bestItem = this.getBestByNumeric(allItems, key === 'megapixels' ? 'resolution' : key, direction);
        if (bestItem && bestItem.id == item.id) return 'Leads for ' + this.profileLabel(profile).toLowerCase() + '.';
        return 'Most balanced performer for ' + this.profileLabel(profile).toLowerCase() + '.';
    },

    getBestIndex: function(values, direction, key) {
        var self = this;
        var nums = values.map(function(v) { return self.parseComparableNumber(v, key || 'generic'); });
        return this.bestIndexFromNumbers(nums, direction || 'higher');
    },

    bestIndexFromNumbers: function(values, direction) {
        var bestIndex = -1;
        var bestValue = direction === 'lower' ? Infinity : -Infinity;
        values.forEach(function(value, idx) {
            if (isNaN(value)) return;
            if (direction === 'lower' ? value < bestValue : value > bestValue) { bestValue = value; bestIndex = idx; }
        });
        return bestIndex;
    },

    normalizeNumber: function(value, allValues, direction) {
        if (isNaN(value)) return 0.4;
        var clean = allValues.filter(function(v) { return !isNaN(v); });
        if (!clean.length) return 0.5;
        var min = Math.min.apply(null, clean), max = Math.max.apply(null, clean);
        if (max === min) return 0.6;
        var normalized = (value - min) / (max - min);
        if (direction === 'lower') normalized = 1 - normalized;
        return Math.max(0, Math.min(1, normalized));
    },

    parseComparableNumber: function(rawValue, key) {
        if (rawValue === null || typeof rawValue === 'undefined') return NaN;
        var value = String(rawValue).toLowerCase().trim();
        if (!value || value === 'n/a') return NaN;
        if (key === 'price') { var num = parseFloat(value.replace(/[^0-9.]/g, '')); return isNaN(num) ? NaN : num; }
        if (key === 'weight') { var num = parseFloat(value.replace(/[^0-9.]/g, '')); if (isNaN(num)) return NaN; if (value.indexOf('kg') !== -1) return num * 1000; return num; }
        var match = value.match(/([0-9]+(?:\.[0-9]+)?)/);
        return match ? parseFloat(match[1]) : NaN;
    },

    videoScore: function(rawValue) {
        var value = String(rawValue || '').toLowerCase();
        if (!value || value === 'n/a') return 0.3;
        var score = 0.35;
        if (value.indexOf('8k') !== -1) score = 1;
        else if (value.indexOf('6k') !== -1) score = 0.9;
        else if (value.indexOf('5.7k') !== -1 || value.indexOf('5k') !== -1) score = 0.84;
        else if (value.indexOf('4k') !== -1) score = 0.75;
        else if (value.indexOf('2.7k') !== -1) score = 0.62;
        else if (value.indexOf('1080') !== -1) score = 0.5;
        var fpsMatch = value.match(/([0-9]{2,3})\s*fps/);
        if (fpsMatch) score += Math.min(0.2, Math.max(0, (parseFloat(fpsMatch[1]) - 24) / 240));
        return Math.min(1, score);
    },

    stabilizationScore: function(rawValue) {
        var value = String(rawValue || '').toLowerCase();
        if (!value || value === 'n/a') return 0.4;
        if (/5.?axis|ibis|in-body|yes|stabil/i.test(value)) return 0.95;
        if (/no|none/i.test(value)) return 0.2;
        return 0.55;
    },

    medianNumber: function(values) {
        var clean = (values || []).filter(function(n) { return !isNaN(n); }).sort(function(a, b) { return a - b; });
        if (!clean.length) return NaN;
        var mid = Math.floor(clean.length / 2);
        return clean.length % 2 === 0 ? (clean[mid - 1] + clean[mid]) / 2 : clean[mid];
    },

    getSpecValue: function(item, key) {
        if (!item) return '';
        if (item.specs && item.specs[key]) return item.specs[key];
        // Try direct properties
        if (item[key] !== undefined && typeof item[key] !== 'object') return item[key];
        // Fallbacks
        if (key === 'megapixels' && item.specs && item.specs['resolution']) return item.specs['resolution'];
        if (key === 'battery' && item.specs && item.specs['battery_life']) return item.specs['battery_life'];
        return '';
    },

    normalizeText: function(value) {
        var text = String(value || '').trim();
        return (!text || text.toUpperCase() === 'N/A') ? 'N/A' : text;
    },

    isMeaningful: function(value) { return this.normalizeText(value) !== 'N/A'; },

    isDifferentRow: function(values) {
        var normalized = values.map(function(v) { return this.normalizeText(v); }, this);
        return new Set(normalized).size > 1;
    },

    niceType: function(type) {
        var text = String(type || '').trim();
        return text ? text.charAt(0).toUpperCase() + text.slice(1) : 'Item';
    },

    // ── Reset ──

    resetComparison: function(e) {
        if (e) e.preventDefault();
        this.selectedItems = [];
        this.comparedItemIds = [];
        this.lastRenderedItems = [];

        this.preferences.differencesOnly = false;
        this.preferences.secondaryExpanded = false;
        this.preferences.interestProfile = 'balanced';
        this.preferences.useCase = 'none';
        this.preferences.cardFilterType = 'all';
        this.preferences.priceSegment = 'all';
        this.preferences.searchTerm = '';
        this.preferences.buyLinkOnly = false;
        this.preferences.expertMode = false;
        this.filterFallback = { active: false, message: '', relaxedSearch: false, relaxedBuy: false, relaxedUseCase: false };

        document.querySelectorAll('.comparison-item-card').forEach(function(c) { c.classList.remove('selected'); });
        document.querySelectorAll('.btn-add-to-compare').forEach(function(b) { b.innerHTML = '<span class="add-icon">+</span> Compare'; });

        var docb = document.getElementById('cmp-diff-only'); if (docb) docb.checked = false;
        var ips = document.getElementById('cmp-interest-profile'); if (ips) ips.value = 'balanced';
        var stb = document.getElementById('cmp-toggle-secondary'); if (stb) stb.textContent = 'Show all specs';
        var blcb = document.getElementById('cmp-buy-link-only'); if (blcb) blcb.checked = false;
        var ecb = document.getElementById('cmp-expert-mode'); if (ecb) ecb.checked = false;
        var page = document.querySelector('.comparison-page'); if (page) page.classList.remove('expert-mode');
        var si = document.getElementById('comparison-search'); if (si) si.value = '';
        document.querySelectorAll('.cmp-usecase-btn').forEach(function(b) { b.classList.remove('active'); });
        document.querySelectorAll('.filter-btn').forEach(function(b) { b.classList.toggle('active', (b.getAttribute('data-filter') || '') === ''); });
        this.setPriceSegment('all');

        var ws = document.getElementById('winner-summary'); if (ws) ws.innerHTML = '';
        var bf = document.getElementById('cmp-buyer-fit-guidance'); if (bf) bf.innerHTML = '';

        // Clear localStorage
        try {
            [this.storageKeyUseCase, this.storageKeyPromptDismissed, this.storageKeyChipLegendSeen,
             'cmp_expert_mode', 'cmp_buy_link_only', 'cmp_interest_profile', 'cmp_diff_only', 'cmp_show_all_specs'
            ].forEach(function(k) { localStorage.removeItem(k); });
        } catch(e) {}

        this.updateSlots();
        this.updateCompareButton();
        this.applyCardFilters();
        this.updateUrlSlots();
        this.closeResults();
        this.setControlsCollapsed(false);
        this.updateUiState();
    },

    closeResults: function() {
        var res = document.getElementById('comparison-results');
        if (res) res.style.display = 'none';
        var ws = document.getElementById('winner-summary');
        if (ws) ws.innerHTML = '';
        var bf = document.getElementById('cmp-buyer-fit-guidance');
        if (bf) bf.innerHTML = '';
    },

    // ── Helpers ──

    escHtml: function(value) {
        return String(value || '')
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
};

// Init on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() { ComparisonTool.init(); });
} else {
    ComparisonTool.init();
}

})();
