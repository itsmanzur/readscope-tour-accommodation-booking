/**
 * Readscope Booking: search bar date calendar and traveler counter
 * Loaded only on pages that show it (see app/Support/FrontendAssets.php); needs frontend-booking.js first.
 */

(function () {
    const api = window.readscopeFrontend;
    if (!api || api.loaded.search) {
        return;
    }
    api.loaded.search = true;

    function initSearchCalendars() {
        const forms = document.querySelectorAll('.readscope-search-form');
        if (!forms.length || !window.readscopeData || !window.readscopeData.restUrl) {
            return;
        }

        const text = window.readscopeData.calendar || {};
        const weekdays = text.weekdays || [];
        const months = text.months || [];
        const banglaDigits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

        function digits(value) {
            const raw = String(value);
            if (!window.readscopeData.money || !window.readscopeData.money.bangla) {
                return raw;
            }
            return raw.replace(/\d/g, function (digit) {
                return banglaDigits[digit];
            });
        }

        forms.forEach(function (form) {
            const field = form.querySelector('.readscope-search-date');
            const button = field && field.querySelector('.readscope-search-date-btn');
            const label = field && field.querySelector('.readscope-search-date-label');
            const input = field && field.querySelector('.readscope-search-native');
            const pop = field && field.querySelector('.readscope-search-cal');
            const grid = field && field.querySelector('.readscope-cal-grid');
            const title = field && field.querySelector('.readscope-cal-title');
            const prev = field && field.querySelector('.readscope-cal-prev');
            const next = field && field.querySelector('.readscope-cal-next');
            const heads = field && field.querySelector('.readscope-cal-weekdays');
            if (!field || !button || !label || !input || !pop || !grid || !title || !prev || !next) {
                return;
            }

            const todayIso = pop.dataset.today || '';
            let view = todayIso ? new Date(todayIso + 'T12:00:00') : new Date();
            if (/^\d{4}-\d{2}-\d{2}$/.test(input.value)) {
                view = new Date(input.value + 'T12:00:00');
            }
            let cache = {};
            let serial = 0;
            let open = false;

            if (heads && weekdays.length) {
                heads.innerHTML = weekdays.map(function (name) {
                    return '<span>' + name + '</span>';
                }).join('');
            }

            function pretty(iso) {
                const parts = iso.split('-');
                return digits(Number(parts[2])) + ' ' + (months[Number(parts[1]) - 1] || '');
            }

            function setLabel() {
                label.textContent = input.value ? pretty(input.value) : (text.anyDay || 'Any day');
            }
            setLabel();

            function guests() {
                const guestInput = form.querySelector('[name="readscope_guests"]');
                const count = guestInput ? parseInt(guestInput.value, 10) : 1;
                return Math.max(1, Math.min(50, Number.isFinite(count) ? count : 1));
            }

            function destination() {
                const select = form.querySelector('[name="readscope_destination"]');
                return select ? select.value : '';
            }

            function cacheKey(year, month) {
                return year + '-' + month + '|' + destination() + '|' + guests();
            }

            function load(year, month) {
                const key = cacheKey(year, month);
                if (cache[key]) {
                    return Promise.resolve(cache[key]);
                }
                const url = new URL(window.readscopeData.restUrl + 'readscope/v1/availability/search');
                url.searchParams.set('year', String(year));
                url.searchParams.set('month', String(month));
                url.searchParams.set('guests', String(guests()));
                if (destination()) {
                    url.searchParams.set('destination', destination());
                }
                return fetch(url.toString()).then(function (res) {
                    if (!res.ok) {
                        throw new Error('search calendar');
                    }
                    return res.json();
                }).then(function (data) {
                    cache[key] = data.calendar || {};
                    return cache[key];
                });
            }

            function paint(days) {
                const year = view.getFullYear();
                const month = view.getMonth();
                title.textContent = (months[month] || '') + ' ' + digits(year);
                const startPad = new Date(year, month, 1).getDay();
                const count = new Date(year, month + 1, 0).getDate();
                const min = todayIso ? new Date(todayIso + 'T12:00:00') : new Date();
                const max = new Date(min.getFullYear(), min.getMonth() + 18, 1);
                prev.disabled = year < min.getFullYear() || (year === min.getFullYear() && month <= min.getMonth());
                next.disabled = new Date(year, month, 1) >= max;

                grid.innerHTML = '';
                for (let pad = 0; pad < startPad; pad++) {
                    const blank = document.createElement('span');
                    blank.className = 'readscope-cal-pad';
                    grid.appendChild(blank);
                }

                for (let day = 1; day <= count; day++) {
                    const iso = year + '-' + String(month + 1).padStart(2, '0') + '-' + String(day).padStart(2, '0');
                    const info = days[iso] || { open: 0, hotels: 0, status: 'sold_out' };
                    const past = todayIso !== '' && iso < todayIso;
                    const tours = Number(info.open) || 0;
                    const hotels = Number(info.hotels) || 0;
                    const closed = past || (tours < 1 && hotels < 1);
                    const dayButton = document.createElement('button');
                    dayButton.type = 'button';
                    dayButton.className = 'readscope-cal-day ' + (closed ? 'is-soldout' : (info.status === 'limited' ? 'is-limited' : 'is-available'));
                    if (input.value === iso) {
                        dayButton.classList.add('is-selected');
                    }
                    dayButton.dataset.date = iso;
                    dayButton.disabled = closed;
                    const tourLabel = (text.toursOpen || '%d tours open').replace('%d', digits(tours));
                    const hotelLabel = (text.hotelsOpen || '%d hotels open').replace('%d', digits(hotels));
                    dayButton.setAttribute('aria-label', digits(day) + ' ' + (months[month] || '') + ', ' + tourLabel + ', ' + hotelLabel);
                    const spots = past ? '' : (closed ? (text.soldOut || '0') : '<span class="readscope-cal-tours">' + digits(tours) + '</span><span class="readscope-cal-hotels">' + digits(hotels) + '</span>');
                    dayButton.innerHTML = '<span class="readscope-cal-num">' + digits(day) + '</span><span class="readscope-cal-spots">' + spots + '</span>';
                    grid.appendChild(dayButton);
                }

                if (input.value && days[input.value] && (Number(days[input.value].open) || 0) < 1 && (Number(days[input.value].hotels) || 0) < 1) {
                    input.value = '';
                    setLabel();
                }
            }

            function showMonth() {
                const mine = ++serial;
                grid.textContent = text.loading || '';
                load(view.getFullYear(), view.getMonth() + 1).then(function (days) {
                    if (mine !== serial) {
                        return;
                    }
                    paint(days);
                }).catch(function () {
                    if (mine !== serial) {
                        return;
                    }
                    field.classList.add('is-native');
                    pop.hidden = true;
                    open = false;
                });
            }

            function toggle(force) {
                const current = field.dataset.open === '1';
                open = typeof force === 'boolean' ? force : !current;
                field.dataset.open = open ? '1' : '0';
                pop.hidden = !open;
                button.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    showMonth();
                }
            }

            button.addEventListener('click', function () {
                toggle();
            });
            prev.addEventListener('click', function () {
                view = new Date(view.getFullYear(), view.getMonth() - 1, 1);
                showMonth();
            });
            next.addEventListener('click', function () {
                view = new Date(view.getFullYear(), view.getMonth() + 1, 1);
                showMonth();
            });
            grid.addEventListener('click', function (event) {
                const day = event.target.closest('.readscope-cal-day');
                if (!day || day.disabled || !day.dataset.date) {
                    return;
                }
                input.value = day.dataset.date;
                setLabel();
                toggle(false);
            });

            function refresh() {
                cache = {};
                if (open) {
                    showMonth();
                    return;
                }
                if (!/^\d{4}-\d{2}-\d{2}$/.test(input.value)) {
                    return;
                }
                const parts = input.value.split('-');
                const selected = input.value;
                load(Number(parts[0]), Number(parts[1])).then(function (days) {
                    const info = days[selected];
                    if (!info || ((Number(info.open) || 0) < 1 && (Number(info.hotels) || 0) < 1)) {
                        input.value = '';
                        setLabel();
                    }
                }).catch(function () {});
            }
            const guestInput = form.querySelector('[name="readscope_guests"]');
            const destInput = form.querySelector('[name="readscope_destination"]');
            const shownGuests = form.querySelector('.readscope-guest-digits');
            if (shownGuests && guestInput) {
                const guestAscii = { '০': '0', '১': '1', '২': '2', '৩': '3', '৪': '4', '৫': '5', '৬': '6', '৭': '7', '৮': '8', '৯': '9' };
                function readGuests(raw) {
                    const ascii = String(raw).replace(/[০-৯]/g, function (digit) {
                        return guestAscii[digit] || '';
                    }).replace(/[^\d]/g, '');
                    if (ascii === '') {
                        return null;
                    }
                    const count = parseInt(ascii, 10);
                    if (!Number.isFinite(count)) {
                        return null;
                    }
                    return Math.max(1, Math.min(50, count));
                }
                function paintGuests(commit) {
                    const parsed = readGuests(shownGuests.value);
                    if (parsed === null) {
                        if (!commit) {
                            return;
                        }
                        const fallback = readGuests(guestInput.value) || 1;
                        guestInput.value = String(fallback);
                        shownGuests.value = digits(fallback);
                        return;
                    }
                    const next = String(parsed);
                    const pretty = digits(parsed);
                    if (guestInput.value !== next) {
                        guestInput.value = next;
                        guestInput.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    if (shownGuests.value !== pretty) {
                        shownGuests.value = pretty;
                    }
                }
                shownGuests.addEventListener('input', function () {
                    paintGuests(false);
                });
                shownGuests.addEventListener('blur', function () {
                    paintGuests(true);
                });
                form.addEventListener('submit', function () {
                    paintGuests(true);
                });
            }
            if (guestInput) {
                guestInput.addEventListener('change', refresh);
            }
            if (destInput) {
                destInput.addEventListener('change', refresh);
            }
            document.addEventListener('click', function (event) {
                if (!field.contains(event.target)) {
                    toggle(false);
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }
            document.querySelectorAll('.readscope-search-date').forEach(function (field) {
                field.dataset.open = '0';
                const pop = field.querySelector('.readscope-search-cal');
                const button = field.querySelector('.readscope-search-date-btn');
                if (pop) {
                    pop.hidden = true;
                }
                if (button) {
                    button.setAttribute('aria-expanded', 'false');
                }
            });
        });
    }

    function initGuestSteppers() {
        const banglaDigits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        const guestAscii = { '০': '0', '১': '1', '২': '2', '৩': '3', '৪': '4', '৫': '5', '৬': '6', '৭': '7', '৮': '8', '৯': '9' };

        function toDigits(value) {
            const raw = String(value);
            if (!window.readscopeData || !window.readscopeData.money || !window.readscopeData.money.bangla) {
                return raw;
            }
            return raw.replace(/\d/g, function (digit) {
                return banglaDigits[digit];
            });
        }

        function readGuests(raw) {
            const ascii = String(raw).replace(/[০-৯]/g, function (digit) {
                return guestAscii[digit] || '';
            }).replace(/[^\d]/g, '');
            if (ascii === '') {
                return null;
            }
            const count = parseInt(ascii, 10);
            if (!Number.isFinite(count)) {
                return null;
            }
            return Math.max(1, Math.min(50, count));
        }

        document.querySelectorAll('.readscope-guest-stepper').forEach(function (stepper) {
            const field = stepper.closest('.guests-field') || stepper;
            const shown = stepper.querySelector('.readscope-guest-digits');
            const named = field.querySelector('[name="readscope_guests"]');
            const minus = stepper.querySelector('.readscope-guest-minus');
            const plus = stepper.querySelector('.readscope-guest-plus');
            if (!named || !minus || !plus) {
                return;
            }

            function current() {
                const fromShown = shown ? readGuests(shown.value) : null;
                return fromShown !== null ? fromShown : (readGuests(named.value) || 1);
            }

            function setCount(next) {
                const count = Math.max(1, Math.min(50, next));
                const value = String(count);
                if (named.value !== value) {
                    named.value = value;
                    named.dispatchEvent(new Event('change', { bubbles: true }));
                }
                if (shown) {
                    shown.value = toDigits(count);
                }
                minus.disabled = count <= 1;
                plus.disabled = count >= 50;
            }

            minus.addEventListener('click', function () {
                setCount(current() - 1);
            });
            plus.addEventListener('click', function () {
                setCount(current() + 1);
            });
            setCount(current());
        });
    }

    function init() {
        initSearchCalendars();
        initGuestSteppers();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
