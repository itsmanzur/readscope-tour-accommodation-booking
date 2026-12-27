/**
 * Readscope Booking Frontend Booking Interactive JavaScript (Zero-jQuery Reactive UI)
 */

function formatMoney(amount, symbol) {
    const money = (window.readscopeData && window.readscopeData.money) || {};
    const decimals = Number.isInteger(money.decimals) ? money.decimals : 2;
    const decimalSep = typeof money.decimal === 'string' ? money.decimal : '.';
    const thousandSep = typeof money.thousand === 'string' ? money.thousand : ',';
    const position = money.position || 'left';
    const glyph = symbol || money.symbol || '$';
    const value = Number(amount);
    const negative = value < 0;
    const fixed = Math.abs(Number.isFinite(value) ? value : 0).toFixed(decimals);
    const parts = fixed.split('.');
    const whole = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousandSep);
    let number = decimals > 0 ? whole + decimalSep + (parts[1] || '') : whole;
    if (negative) {
        number = '-' + number;
    }
    if (money.bangla) {
        const digits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        number = number.replace(/\d/g, function (digit) {
            return digits[digit];
        });
    }
    if (position === 'right') return number + glyph;
    if (position === 'left_space') return glyph + ' ' + number;
    if (position === 'right_space') return number + ' ' + glyph;
    return glyph + number;
}

// Shared with the page modules (readscope-panel.js and the others); loaded records which of them ran.
window.readscopeFrontend = window.readscopeFrontend || { loaded: {} };
window.readscopeFrontend.formatMoney = formatMoney;

// Text from WordPress in the site language; the fallback only shows when the page data is missing.
window.readscopeFrontend.text = function (key, fallback) {
    const texts = (window.readscopeData && window.readscopeData.i18n) || {};
    return texts[key] || fallback;
};

/**
 * Send a request, and once more with new security tokens when the server refuses the old ones (403). A cached
 * page carries tokens that may have expired. send() must read the tokens from readscopeData each time it runs.
 */
window.readscopeFrontend.withFreshTokens = function (send) {
    return send().then(function (response) {
        const data = window.readscopeData;
        if (response.status !== 403 || !data || !data.ajaxUrl) return response;

        return fetch(data.ajaxUrl + '?action=readscope_refresh_tokens', { method: 'POST', credentials: 'same-origin' })
            .then(function (res) { return res.json(); })
            .then(function (fresh) {
                if (!fresh || !fresh.success || !fresh.data) return response;
                window.readscopeFrontend.tokens = fresh.data;
                data.nonce = fresh.data.nonce;
                data.frontendNonce = fresh.data.frontendNonce;
                return send();
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') throw err;
                return response;
            });
    });
};

document.addEventListener('DOMContentLoaded', function () {
    /* =======================================================
       TRAVELER WISHLIST CONTROLLER
       ======================================================= */
    const WISHLIST_STORAGE_KEY = 'readscope_traveler_wishlist';

    function getLocalWishlist() {
        try {
            const data = localStorage.getItem(WISHLIST_STORAGE_KEY);
            return data ? JSON.parse(data) : [];
        } catch (e) {
            return [];
        }
    }

    function saveLocalWishlist(ids) {
        try {
            localStorage.setItem(WISHLIST_STORAGE_KEY, JSON.stringify(ids));
        } catch (e) {}

        // Background server sync if available
        if (window.readscopeData && window.readscopeData.ajaxUrl) {
            window.readscopeFrontend.withFreshTokens(function () {
                const fd = new FormData();
                fd.append('action', 'readscope_sync_wishlist');
                fd.append('nonce', window.readscopeData.frontendNonce || '');
                ids.forEach(id => fd.append('ids[]', id));
                return fetch(window.readscopeData.ajaxUrl, { method: 'POST', body: fd });
            }).catch(() => {});
        }
    }

    function toggleWishlistItem(id) {
        let list = getLocalWishlist();
        const numId = parseInt(id, 10);
        const index = list.indexOf(numId);

        if (index > -1) {
            list.splice(index, 1);
        } else {
            list.push(numId);
        }

        saveLocalWishlist(list);
        syncWishlistButtonStates();
        return index === -1; // true if added, false if removed
    }

    function syncWishlistButtonStates() {
        const list = getLocalWishlist();
        document.querySelectorAll('.readscope-wishlist-toggle').forEach(btn => {
            const id = parseInt(btn.dataset.id, 10);
            if (list.includes(id)) {
                btn.classList.add('is-active');
            } else {
                btn.classList.remove('is-active');
            }
        });

        document.querySelectorAll('.readscope-wishlist-toggle-single').forEach(btn => {
            const id = parseInt(btn.dataset.id, 10);
            const label = btn.querySelector('.wishlist-btn-label');
            if (list.includes(id)) {
                btn.classList.add('is-active');
                if (label) label.textContent = window.readscopeFrontend.text('saved', 'Saved');
            } else {
                btn.classList.remove('is-active');
                if (label) label.textContent = window.readscopeFrontend.text('save', 'Save');
            }
        });
    }

    // Global Click Listener for Wishlist Toggle Buttons
    document.addEventListener('click', function (e) {
        const cardBtn = e.target.closest('.readscope-wishlist-toggle');
        if (cardBtn) {
            e.preventDefault();
            e.stopPropagation();
            const id = cardBtn.dataset.id;
            toggleWishlistItem(id);
            return;
        }

        const singleBtn = e.target.closest('.readscope-wishlist-toggle-single');
        if (singleBtn) {
            e.preventDefault();
            const id = singleBtn.dataset.id;
            toggleWishlistItem(id);
            return;
        }
    });

    window.readscopeFrontend.syncWishlistButtonStates = syncWishlistButtonStates;
    syncWishlistButtonStates();

    // Wishlist Shortcode Page Loader
    function initWishlistPage() {
        const wishlistWrap = document.querySelector('.readscope-wishlist-wrap');
        if (!wishlistWrap) return;

        const loader = wishlistWrap.querySelector('#readscope-wishlist-loading');
        const grid = wishlistWrap.querySelector('#readscope-wishlist-grid');
        const emptyState = wishlistWrap.querySelector('#readscope-wishlist-empty');
        const countLabel = wishlistWrap.querySelector('#readscope-wishlist-total-count');

        const savedIds = getLocalWishlist();

        if (countLabel) countLabel.textContent = savedIds.length;

        if (savedIds.length === 0) {
            if (loader) loader.style.display = 'none';
            if (grid) grid.style.display = 'none';
            if (emptyState) emptyState.style.display = 'block';
            return;
        }

        if (!window.readscopeData || !window.readscopeData.ajaxUrl) return;

        window.readscopeFrontend.withFreshTokens(function () {
            const formData = new FormData();
            formData.append('action', 'readscope_get_wishlist_items');
            formData.append('nonce', window.readscopeData.frontendNonce || '');
            savedIds.forEach(id => formData.append('ids[]', id));

            return fetch(window.readscopeData.ajaxUrl, { method: 'POST', body: formData });
        })
            .then(res => res.json())
            .then(res => {
                if (loader) loader.style.display = 'none';

                if (res.success && res.data && res.data.html.trim().length > 0) {
                    if (grid) {
                        grid.innerHTML = res.data.html;
                        grid.style.display = 'grid';
                    }
                    if (emptyState) emptyState.style.display = 'none';
                    syncWishlistButtonStates();
                } else {
                    if (grid) grid.style.display = 'none';
                    if (emptyState) emptyState.style.display = 'block';
                }
            })
            .catch(() => {
                if (loader) loader.style.display = 'none';
            });
    }

    initWishlistPage();

    /* =======================================================
       INTERACTIVE STAR RATING PICKER
       ======================================================= */
    function initStarRatingPicker() {
        const picker = document.querySelector('#readscope-star-picker');
        const ratingInput = document.querySelector('#readscope_rating_input');

        if (!picker || !ratingInput) return;

        const stars = picker.querySelectorAll('.picker-star');

        function setStars(val) {
            stars.forEach(s => {
                const starVal = parseInt(s.dataset.val, 10);
                if (starVal <= val) {
                    s.classList.add('selected');
                } else {
                    s.classList.remove('selected');
                }
            });
        }

        // Default value 5
        setStars(5);

        stars.forEach(s => {
            s.addEventListener('mouseenter', function () {
                const hoverVal = parseInt(this.dataset.val, 10);
                stars.forEach(st => {
                    const stVal = parseInt(st.dataset.val, 10);
                    if (stVal <= hoverVal) {
                        st.classList.add('hover');
                    } else {
                        st.classList.remove('hover');
                    }
                });
            });

            s.addEventListener('mouseleave', function () {
                stars.forEach(st => st.classList.remove('hover'));
            });

            s.addEventListener('click', function () {
                const clickVal = parseInt(this.dataset.val, 10);
                ratingInput.value = clickVal;
                setStars(clickVal);
            });
        });
    }

    initStarRatingPicker();

    /* =======================================================
       MULTI-CURRENCY FRONTEND SWITCHER
       ======================================================= */
    function initCurrencySwitcher() {
        const currencySelect = document.getElementById('readscope-currency-select');
        if (!currencySelect) return;

        let storedCurrency = null;
        try {
            storedCurrency = localStorage.getItem('readscope_active_currency');
        } catch (e) {}

        if (storedCurrency && currencySelect.querySelector(`option[value="${storedCurrency}"]`)) {
            currencySelect.value = storedCurrency;
        }

        // Rates are per US dollar, so an amount in the store currency is first divided by the store's own rate.
        const baseOption = currencySelect.querySelector('option[data-base="1"]');
        const baseRate = (baseOption && parseFloat(baseOption.dataset.rate)) || 1.0;

        // Only the headline price is converted, as a guide. The breakdown and the total stay in the store
        // currency, because that is what the traveler pays.
        const applyCurrency = function () {
            const selectedOpt = currencySelect.options[currencySelect.selectedIndex];
            if (!selectedOpt) return;
            const code = selectedOpt.value;
            const symbol = selectedOpt.dataset.symbol || '$';
            const rate = (parseFloat(selectedOpt.dataset.rate) || 1.0) / baseRate;
            const converted = selectedOpt !== baseOption;

            try {
                localStorage.setItem('readscope_active_currency', code);
            } catch (e) {}

            document.querySelectorAll('.readscope-booking-panel').forEach(panel => {
                const basePrice = parseFloat(panel.dataset.unitPrice) || 0;
                const livePriceAmount = panel.querySelector('#readscope-live-price');
                if (livePriceAmount) {
                    livePriceAmount.textContent = converted
                        ? '≈ ' + formatMoney(basePrice * rate, symbol)
                        : formatMoney(basePrice);
                }
            });
        };

        currencySelect.addEventListener('change', applyCurrency);
        if (currencySelect.options[currencySelect.selectedIndex] !== baseOption) {
            applyCurrency();
        }
    }

    initCurrencySwitcher();

    // Calendar grids: arrows move between days (up/down by a week), Home/End to the month's first/last open day.
    document.addEventListener('keydown', function (e) {
        const current = e.target.closest ? e.target.closest('.readscope-cal-day') : null;
        if (!current) return;
        const steps = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
        const days = Array.from(current.parentNode.querySelectorAll('.readscope-cal-day'));
        const index = days.indexOf(current);
        let target = null;
        if (steps[e.key] !== undefined) {
            const step = steps[e.key];
            for (let i = index + step; i >= 0 && i < days.length; i += (Math.abs(step) === 7 ? step : Math.sign(step))) {
                if (!days[i].disabled) { target = days[i]; break; }
            }
        } else if (e.key === 'Home' || e.key === 'End') {
            const open = days.filter(d => !d.disabled);
            target = e.key === 'Home' ? open[0] : open[open.length - 1];
        } else {
            return;
        }
        e.preventDefault();
        if (target) target.focus();
    });

    // Booking bar on phones and tablets: out of the way while the panel or room list it leads to is on screen.
    document.querySelectorAll('.readscope-book-bar').forEach(function (bar) {
        const target = document.getElementById(bar.dataset.target);
        if (!target) {
            // A theme's own copy of the page template without that part.
            bar.remove();
            return;
        }
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                bar.classList.toggle('is-hidden', entries[entries.length - 1].isIntersecting);
            }, { rootMargin: '0px 0px -80px' }).observe(target);
        }
    });

    // Safety net: markup that arrived without its module (a theme's own copy of a template, a popup builder).
    setTimeout(loadMissingModules, 0);

    function loadMissingModules() {
        const modules = (window.readscopeData && window.readscopeData.modules) || {};
        Object.keys(modules).forEach(function (name) {
            const module = modules[name];
            if (window.readscopeFrontend.loaded[name] || !document.querySelector(module.selector)) {
                return;
            }
            const script = document.createElement('script');
            script.src = module.src;
            document.body.appendChild(script);
        });
    }
});
