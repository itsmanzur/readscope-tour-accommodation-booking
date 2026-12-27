/**
 * Readscope Booking: live search and filter grid
 * Loaded only on pages that show it (see app/Support/FrontendAssets.php); needs frontend-booking.js first.
 */

(function () {
    const api = window.readscopeFrontend;
    if (!api || api.loaded.filters) {
        return;
    }
    api.loaded.filters = true;
    // The core sets this on DOMContentLoaded, after this file has run, so look it up when it is called.
    const syncWishlistButtonStates = () => api.syncWishlistButtonStates();

    /* =======================================================
       LIVE AJAX SEARCH & FILTER CONTROLLER
       ======================================================= */
    function initLiveFilters() {
        const filterWrappers = document.querySelectorAll('.readscope-live-filter-wrapper');

        filterWrappers.forEach(wrap => {
            const form = wrap.querySelector('.readscope-filter-form');
            if (form) {
                form.addEventListener('submit', e => e.preventDefault());
            }
            const rangeInput = wrap.querySelector('.readscope-filter-range');
            const priceIndicator = wrap.querySelector('.price-val-indicator');
            const resultsGrid = wrap.querySelector('.readscope-live-results');
            const loader = wrap.querySelector('.readscope-filter-loader');
            const counterNum = wrap.querySelector('.counter-num');
            const resetBtn = wrap.querySelector('.readscope-btn-reset-filters');
            const type = wrap.dataset.type || 'tour';
            const count = wrap.dataset.count || 9;
            const cols = wrap.dataset.columns || 3;

            let debounceTimer = null;
            let filterAbortController = null;

            // Update range label live
            if (rangeInput && priceIndicator) {
                rangeInput.addEventListener('input', function () {
                    priceIndicator.textContent = this.value;
                });
            }

            function fetchFilteredResults() {
                if (!window.readscopeData || !window.readscopeData.ajaxUrl) return;

                if (loader) loader.style.display = 'flex';
                if (resultsGrid) resultsGrid.style.opacity = '0.4';

                if (filterAbortController) {
                    filterAbortController.abort();
                }
                filterAbortController = new AbortController();

                const formData = new FormData(form);
                const params = new URLSearchParams(formData);
                // A slider left at its top means "any price"; sending it would drop trips that have no price yet.
                if (rangeInput && Number(rangeInput.value) >= Number(rangeInput.max)) {
                    params.delete('max_price');
                }
                params.set('action', 'readscope_filter_items');
                params.set('type', type);
                params.set('count', count);
                params.set('columns', cols);

                window.readscopeFrontend.withFreshTokens(() => {
                    params.set('nonce', window.readscopeData.frontendNonce || '');
                    return fetch(`${window.readscopeData.ajaxUrl}?${params.toString()}`, { signal: filterAbortController.signal });
                })
                    .then(res => res.json())
                    .then(res => {
                        if (loader) loader.style.display = 'none';
                        if (resultsGrid) {
                            resultsGrid.style.opacity = '1';
                            if (res.success && res.data) {
                                resultsGrid.innerHTML = res.data.html;
                                // Refresh wishlist button active states for newly injected cards
                                syncWishlistButtonStates();
                                // Count items
                                const cardCount = resultsGrid.querySelectorAll('.readscope-card').length;
                                if (counterNum) counterNum.textContent = cardCount;
                            }
                        }
                    })
                    .catch(err => {
                        if (err.name !== 'AbortError') {
                            if (loader) loader.style.display = 'none';
                            if (resultsGrid) resultsGrid.style.opacity = '1';
                        }
                    });
            }

            // Initial counter sync
            if (resultsGrid && counterNum) {
                counterNum.textContent = resultsGrid.querySelectorAll('.readscope-card').length;
            }

            // Listen to inputs
            wrap.querySelectorAll('.readscope-filter-input, .readscope-filter-range').forEach(input => {
                input.addEventListener('input', function () {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(fetchFilteredResults, 350);
                });
            });

            wrap.querySelectorAll('.readscope-filter-select').forEach(select => {
                select.addEventListener('change', fetchFilteredResults);
            });

            // Reset button
            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    form.reset();
                    if (rangeInput && priceIndicator) {
                        rangeInput.value = rangeInput.max;
                        priceIndicator.textContent = rangeInput.max;
                    }
                    fetchFilteredResults();
                });
            }
        });
    }

    function init() {
        initLiveFilters();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
