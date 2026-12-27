/**
 * Readscope Booking: booking panel (calendar, travelers, price, booking and inquiry)
 * Loaded only on pages that show it (see app/Support/FrontendAssets.php); needs frontend-booking.js first.
 */

(function () {
    const api = window.readscopeFrontend;
    if (!api || api.loaded.panel) {
        return;
    }
    api.loaded.panel = true;
    const formatMoney = api.formatMoney;
    const text = api.text;
    const fill = (template, ...values) => template.replace(/%(\d)\$s/g, (match, index) => values[index - 1] ?? match);

    function initBookingPanel(panel) {
        const itemId = panel.dataset.itemId;
        const itemType = (panel.dataset.itemType === 'hotel_room' || panel.dataset.itemType === 'room') ? 'room' : 'tour';
        const baseUnitPrice = parseFloat(panel.dataset.unitPrice) || 0;

        const checkInInput = panel.querySelector('#readscope-check-in');
        const checkOutInput = panel.querySelector('#readscope-check-out');
        const roomsInput = panel.querySelector('#rooms-count');
        const adultsInput = panel.querySelector('#adults-count');
        const childrenInput = panel.querySelector('#children-count');
        const infantsInput = panel.querySelector('#infants-count');
        const breakdownItems = panel.querySelector('#readscope-breakdown-items');
        const calcLabel = panel.querySelector('#breakdown-calc-label');
        const breakdownTotalVal = panel.querySelector('#breakdown-total-val');
        const subtotalRow = panel.querySelector('#breakdown-subtotal-row');
        const subtotalVal = panel.querySelector('#breakdown-subtotal-val');
        const discountRow = panel.querySelector('#breakdown-discount-row');
        const discountLabel = panel.querySelector('#breakdown-discount-label');
        const discountVal = panel.querySelector('#breakdown-discount-val');
        const taxRow = panel.querySelector('#breakdown-tax-row');
        const taxLabel = panel.querySelector('#breakdown-tax-label');
        const taxVal = panel.querySelector('#breakdown-tax-val');
        const grandTotalVal = panel.querySelector('#live-grand-total');
        const statusBadge = panel.querySelector('#readscope-avail-status');
        const bookingForm = panel.querySelector('#readscope-booking-form');
        const submitBtn = panel.querySelector('#readscope-submit-btn');
        const alertBox = panel.querySelector('#readscope-panel-alert');

        let checkAbortController = null;
        let checkDebounceTimer = null;
        let quoteSerial = 0;
        const priceBox = panel.querySelector('#readscope-price-breakdown');

        function setQuotePending(pending) {
            if (!priceBox) return;
            priceBox.classList.toggle('is-calculating', pending);
            priceBox.setAttribute('aria-busy', pending ? 'true' : 'false');
            let status = priceBox.querySelector('.readscope-calculating');
            if (!pending) {
                if (status) status.remove();
                return;
            }
            if (!status) {
                status = document.createElement('p');
                status.className = 'readscope-calculating';
                priceBox.appendChild(status);
            }
            status.textContent = text('calculating', 'Calculating the price...');
        }

        function syncCheckoutStep(available) {
            const datesReady = itemType !== 'room' || !!(checkOutInput && checkOutInput.value);
            const open = !!available && datesReady;
            panel.querySelectorAll('.readscope-checkout-step').forEach(function (el) {
                el.hidden = !open;
            });
        }

        // Helper to format currency
        function formatPrice(amount, symbol) {
            return formatMoney(amount, symbol || panel.dataset.currency || '');
        }

        // 1. Guest & Room +/- buttons
        panel.querySelectorAll('.counter-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const targetId = this.dataset.target;
                const input = panel.querySelector('#' + targetId);
                if (!input) return;

                let val = parseInt(input.value, 10) || 0;
                const min = parseInt(input.min, 10) || 0;
                const max = parseInt(input.max, 10) || 99;

                if (this.classList.contains('plus-btn')) {
                    if (val < max) val++;
                } else if (this.classList.contains('minus-btn')) {
                    if (val > min) val--;
                }

                input.value = val;
                recalculatePrice();
            });
        });

        function addDaysIso(iso, days) {
            const parts = String(iso || '').split('-').map(Number);
            if (parts.length !== 3 || parts.some(n => !n && n !== 0)) {
                return iso;
            }
            const next = new Date(parts[0], parts[1] - 1, parts[2] + days);
            const month = String(next.getMonth() + 1).padStart(2, '0');
            const day = String(next.getDate()).padStart(2, '0');
            return next.getFullYear() + '-' + month + '-' + day;
        }

        // 2. Date input changes
        if (checkInInput) {
            checkInInput.addEventListener('change', function () {
                if (checkOutInput && checkOutInput.value && checkOutInput.value <= this.value) {
                    checkOutInput.value = addDaysIso(this.value, 1);
                }
                recalculatePrice();
            });
        }

        if (checkOutInput) {
            checkOutInput.addEventListener('change', recalculatePrice);
        }

        panel.querySelectorAll('.readscope-addon-checkbox').forEach(function (cb) {
            cb.addEventListener('change', recalculatePrice);
        });

        const couponInput = panel.querySelector('[name="coupon_code"]');
        const couponMessage = panel.querySelector('.readscope-coupon-message');
        panel.querySelector('.readscope-apply-coupon')?.addEventListener('click', function () {
            if (checkInInput && !checkInInput.value) {
                if (couponMessage) {
                    couponMessage.textContent = text('chooseDates', 'Choose your travel dates before applying a code.');
                }
                return;
            }
            recalculatePrice();
        });

        initAvailabilityCalendar();

        function initAvailabilityCalendar() {
            const cal = panel.querySelector('.readscope-cal');
            const summary = panel.querySelector('.readscope-cal-summary');
            const dateFields = panel.querySelector('.readscope-date-fields');
            if (!cal || !checkInInput) {
                return;
            }

            const copy = (window.readscopeData && window.readscopeData.calendar) || {};
            const weekdays = Array.isArray(copy.weekdays) && copy.weekdays.length === 7
                ? copy.weekdays
                : ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
            const months = Array.isArray(copy.months) && copy.months.length === 12
                ? copy.months
                : ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
            const text = {
                soldOut: copy.soldOut || 'Sold out',
                left: copy.left || '%d left',
                loading: copy.loading || 'Loading dates...',
                pickCheckout: copy.pickCheckout || 'Now choose a check-out date.',
                closedRange: copy.closedRange || 'Those nights are not fully open. Choose another check-out.',
                range: copy.range || 'Check-in: %1$s | Check-out: %2$s',
            };

            const today = cal.dataset.today || '';
            const title = cal.querySelector('.readscope-cal-title');
            const weekdayRow = cal.querySelector('.readscope-cal-weekdays');
            const grid = cal.querySelector('.readscope-cal-grid');
            const note = cal.querySelector('.readscope-cal-note');
            const prev = cal.querySelector('.readscope-cal-prev');
            const next = cal.querySelector('.readscope-cal-next');
            const cache = {};
            const inflight = {};
            let awaitingCheckout = false;
            let busy = false;

            const startFrom = checkInInput.value || today;
            const startParts = startFrom.split('-').map(Number);
            const view = {
                y: startParts[0] || new Date().getFullYear(),
                m: startParts[1] || (new Date().getMonth() + 1),
            };

            function useNativeDates() {
                cal.hidden = true;
                if (summary) summary.hidden = true;
                dateFields?.classList.add('is-native');
            }

            function pretty(iso) {
                const parts = String(iso || '').split('-').map(Number);
                if (parts.length !== 3) return iso;
                return parts[2] + ' ' + (months[parts[1] - 1] || '');
            }

            function updateSummary() {
                if (!summary) return;
                const cin = checkInInput.value || '';
                const cout = checkOutInput ? checkOutInput.value : '';
                if (itemType === 'room' && cin && cout) {
                    summary.textContent = text.range.replace('%1$s', pretty(cin)).replace('%2$s', pretty(cout));
                    return;
                }
                summary.textContent = cin ? pretty(cin) : '';
            }

            function setNote(message, warn) {
                if (!note) return;
                note.textContent = message || '';
                note.classList.toggle('is-warn', !!warn && !!message);
            }

            function dayInfo(iso) {
                const parts = iso.split('-').map(Number);
                const monthData = cache[parts[0] + '-' + parts[1]];
                return monthData ? monthData[iso] : null;
            }

            function isClosed(info) {
                return !info || info.status === 'sold_out' || info.status === 'blocked' || Number(info.spots) <= 0;
            }

            function monthIndex(year, month) {
                return year * 12 + (month - 1);
            }

            function paint() {
                if (!grid || !title) return;
                const todayParts = today.split('-').map(Number);
                const ahead = monthIndex(view.y, view.m) - monthIndex(todayParts[0] || view.y, todayParts[1] || view.m);
                if (prev) prev.disabled = ahead <= 0;
                if (next) next.disabled = ahead >= 18;
                title.textContent = (months[view.m - 1] || '') + ' ' + view.y;

                if (weekdayRow && !weekdayRow.childElementCount) {
                    weekdays.forEach(function (name) {
                        const cell = document.createElement('span');
                        cell.textContent = name;
                        weekdayRow.appendChild(cell);
                    });
                }

                grid.textContent = '';
                const monthData = cache[view.y + '-' + view.m];
                if (!monthData) {
                    const loading = document.createElement('p');
                    loading.className = 'readscope-cal-loading';
                    loading.textContent = text.loading;
                    grid.appendChild(loading);
                    return;
                }

                const firstDow = new Date(view.y, view.m - 1, 1).getDay();
                const daysInMonth = new Date(view.y, view.m, 0).getDate();
                const cin = checkInInput.value || '';
                const cout = checkOutInput ? checkOutInput.value : '';

                for (let i = 0; i < firstDow; i++) {
                    grid.appendChild(document.createElement('span')).className = 'readscope-cal-pad';
                }

                for (let day = 1; day <= daysInMonth; day++) {
                    const iso = view.y + '-' + String(view.m).padStart(2, '0') + '-' + String(day).padStart(2, '0');
                    const info = monthData[iso];
                    const closed = isClosed(info);
                    const past = today && iso < today;
                    const canLeave = awaitingCheckout && cin && iso > cin;
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'readscope-cal-day';
                    button.dataset.date = iso;
                    if (past) button.classList.add('is-past');
                    if (closed) button.classList.add('is-soldout');
                    else if (info && info.status === 'limited') button.classList.add('is-limited');
                    if (cin && iso === cin) button.classList.add('is-checkin');
                    if (cout && iso === cout) button.classList.add('is-checkout');
                    if (cin && cout && iso > cin && iso < cout) button.classList.add('is-in-range');
                    button.disabled = past || !info || (closed && !canLeave);

                    const num = document.createElement('span');
                    num.className = 'readscope-cal-num';
                    num.textContent = String(day);
                    const spots = document.createElement('span');
                    spots.className = 'readscope-cal-spots';
                    if (!past && info) {
                        spots.textContent = closed ? text.soldOut : String(info.spots);
                    }
                    button.append(num, spots);

                    let label = pretty(iso);
                    if (!past && info) {
                        label += ', ' + (closed ? text.soldOut : text.left.replace('%d', String(info.spots)));
                    }
                    button.setAttribute('aria-label', label);
                    button.setAttribute('aria-pressed', (iso === cin || iso === cout) ? 'true' : 'false');
                    grid.appendChild(button);
                }
                updateSummary();
            }

            async function fetchMonth(year, month) {
                const key = year + '-' + month;
                if (cache[key]) return;
                if (inflight[key]) {
                    await inflight[key];
                    return;
                }
                const rest = window.readscopeData && window.readscopeData.restUrl;
                if (!rest) throw new Error('calendar');
                const url = new URL(rest + 'readscope/v1/availability/calendar');
                url.searchParams.set('item_id', itemId);
                url.searchParams.set('item_type', itemType);
                url.searchParams.set('year', String(year));
                url.searchParams.set('month', String(month));
                inflight[key] = fetch(url.toString())
                    .then(function (res) {
                        if (!res.ok) throw new Error('calendar');
                        return res.json();
                    })
                    .then(function (data) {
                        if (!data || !data.calendar) throw new Error('calendar');
                        cache[key] = data.calendar;
                    })
                    .finally(function () {
                        delete inflight[key];
                    });
                await inflight[key];
            }

            async function showMonth(year, month) {
                view.y = year;
                view.m = month;
                paint();
                try {
                    await fetchMonth(year, month);
                } catch (err) {
                    if (!cache[year + '-' + month] && Object.keys(cache).length === 0) {
                        useNativeDates();
                        return;
                    }
                }
                if (view.y === year && view.m === month) paint();
            }

            function shiftMonth(delta) {
                let year = view.y;
                let month = view.m + delta;
                if (month < 1) {
                    month = 12;
                    year -= 1;
                }
                if (month > 12) {
                    month = 1;
                    year += 1;
                }
                showMonth(year, month);
            }

            async function rangeIsOpen(start, end) {
                let cursor = start;
                let guard = 0;
                while (cursor < end && guard < 370) {
                    const parts = cursor.split('-').map(Number);
                    await fetchMonth(parts[0], parts[1]);
                    if (isClosed(dayInfo(cursor)) || (today && cursor < today)) return false;
                    cursor = addDaysIso(cursor, 1);
                    guard += 1;
                }
                return cursor === end;
            }

            async function choose(date) {
                if (busy || !date || (today && date < today)) return;
                const info = dayInfo(date);
                if (isClosed(info) && !(awaitingCheckout && checkInInput.value && date > checkInInput.value)) return;

                if (itemType !== 'room') {
                    checkInInput.value = date;
                    setNote('');
                    paint();
                    checkInInput.dispatchEvent(new Event('change'));
                    return;
                }

                const cin = checkInInput.value;
                if (!awaitingCheckout || !cin || date <= cin) {
                    if (isClosed(info)) return;
                    awaitingCheckout = true;
                    checkInInput.value = date;
                    if (checkOutInput) checkOutInput.value = '';
                    setNote(text.pickCheckout, false);
                    paint();
                    checkInInput.dispatchEvent(new Event('change'));
                    return;
                }

                busy = true;
                let open = false;
                try {
                    open = await rangeIsOpen(cin, date);
                } catch (err) {
                    open = false;
                }
                busy = false;
                if (!open) {
                    setNote(text.closedRange, true);
                    paint();
                    return;
                }
                if (checkOutInput) checkOutInput.value = date;
                awaitingCheckout = false;
                setNote('');
                paint();
                checkInInput.dispatchEvent(new Event('change'));
            }

            prev?.addEventListener('click', function () { shiftMonth(-1); });
            next?.addEventListener('click', function () { shiftMonth(1); });
            grid?.addEventListener('click', function (event) {
                const button = event.target.closest('.readscope-cal-day');
                if (!button || button.disabled) return;
                choose(button.dataset.date || '');
            });

            if (!window.readscopeData || !window.readscopeData.restUrl) {
                useNativeDates();
                return;
            }
            updateSummary();
            showMonth(view.y, view.m);
        }

        // 3. Recalculate Live Price, Breakdown & Availability
        function recalculatePrice() {
            const currentUnitPrice = baseUnitPrice;
            const currencySymbol = panel.dataset.currency || '$';
            const adults = parseInt(adultsInput ? adultsInput.value : 1, 10) || 1;
            const children = parseInt(childrenInput ? childrenInput.value : 0, 10) || 0;
            const infants = parseInt(infantsInput ? infantsInput.value : 0, 10) || 0;
            const rooms = parseInt(roomsInput ? roomsInput.value : 1, 10) || 1;
            const totalGuests = adults + children + infants;
            const checkIn = checkInInput ? checkInInput.value : '';
            const checkOut = checkOutInput ? checkOutInput.value : '';

            // Calculate nights / days
            let nightsCount = 1;
            if (checkIn && checkOut && itemType === 'room') {
                const d1 = new Date(checkIn);
                const d2 = new Date(checkOut);
                const diffTime = Math.max(0, d2 - d1);
                nightsCount = Math.max(1, Math.ceil(diffTime / (1000 * 60 * 60 * 24)));
            }

            let estimatedTotal = 0;
            if (itemType === 'room') {
                estimatedTotal = currentUnitPrice * rooms * nightsCount;
                if (calcLabel) {
                    calcLabel.textContent = fill(text('roomCalc', '%1$s × %2$s room(s) × %3$s night(s)'), formatPrice(currentUnitPrice, currencySymbol), rooms, nightsCount);
                }
            } else {
                estimatedTotal = currentUnitPrice * (adults + children);
                if (calcLabel) {
                    calcLabel.textContent = fill(text('guestCalc', '%1$s × %2$s guest(s)'), formatPrice(currentUnitPrice, currencySymbol), adults + children);
                }
            }

            if (breakdownTotalVal) {
                breakdownTotalVal.textContent = formatPrice(estimatedTotal, currencySymbol);
            }

            if (grandTotalVal) {
                grandTotalVal.innerHTML = '<strong>' + formatPrice(estimatedTotal, currencySymbol) + '</strong>';
            }

            // Real-time backend quote & availability verification with debounce (~250ms) & AbortController
            if (window.readscopeData && window.readscopeData.restUrl && checkIn) {
                if (itemType === 'room' && checkOutInput && !checkOutInput.value) {
                    syncCheckoutStep(false);
                }
                setQuotePending(true);
                clearTimeout(checkDebounceTimer);
                checkDebounceTimer = setTimeout(function () {
                    if (checkAbortController) {
                        checkAbortController.abort();
                    }
                    checkAbortController = new AbortController();
                    const serial = ++quoteSerial;

                    // 1. Fetch Authoritative Price Quote
                    const quoteUrl = new URL(window.readscopeData.restUrl + 'readscope/v1/pricing/quote');
                    quoteUrl.searchParams.set('item_id', itemId);
                    quoteUrl.searchParams.set('item_type', itemType);
                    quoteUrl.searchParams.set('check_in', checkIn);
                    if (checkOut) quoteUrl.searchParams.set('check_out', checkOut);
                    quoteUrl.searchParams.set('adults', adults);
                    quoteUrl.searchParams.set('children', children);
                    quoteUrl.searchParams.set('infants', infants);
                    quoteUrl.searchParams.set('rooms', rooms);
                    panel.querySelectorAll('.readscope-addon-checkbox:checked').forEach(function (cb) {
                        if (cb.value) {
                            quoteUrl.searchParams.append('selected_addons[]', cb.value);
                        }
                    });
                    if (couponInput && couponInput.value.trim()) {
                        quoteUrl.searchParams.set('coupon_code', couponInput.value.trim());
                    }

                    fetch(quoteUrl.toString(), { signal: checkAbortController.signal })
                        .then(res => res.json())
                        .then(quote => {
                            if (serial !== quoteSerial) return;
                            setQuotePending(false);
                            if (quote && quote.success) {
                                const symbol = quote.currency_symbol || currencySymbol;

                                // Render itemized lines
                                if (breakdownItems && Array.isArray(quote.lines) && quote.lines.length > 0) {
                                    breakdownItems.innerHTML = '';
                                    quote.lines.forEach(line => {
                                        const row = document.createElement('div');
                                        row.className = 'breakdown-row';
                                        const desc = document.createElement('span');
                                        desc.className = 'breakdown-desc';
                                        desc.textContent = line.adjustment
                                            ? line.title
                                            : `${line.title} (${line.quantity} × ${formatPrice(line.rate, symbol)})`;
                                        const val = document.createElement('span');
                                        val.className = 'breakdown-val';
                                        val.textContent = Number(line.total) < 0
                                            ? '-' + formatPrice(-Number(line.total), symbol)
                                            : formatPrice(line.total, symbol);
                                        row.append(desc, val);
                                        breakdownItems.appendChild(row);
                                    });
                                }

                                // Discount, including a promo code applied on top of the quoted total
                                const couponAmount = quote.coupon && quote.coupon.amount > 0 ? Number(quote.coupon.amount) : 0;
                                if (couponMessage) {
                                    if (quote.coupon_error) {
                                        couponMessage.style.color = '#b91c1c';
                                        couponMessage.textContent = quote.coupon_error;
                                    } else if (quote.coupon && quote.coupon.label) {
                                        couponMessage.style.color = '#0f766e';
                                        couponMessage.textContent = quote.coupon.label;
                                    } else if (couponInput && couponInput.value.trim()) {
                                        couponMessage.textContent = '';
                                    }
                                }
                                // Discounts already itemised as lines are not repeated in the discount row.
                                const unlistedDiscount = Math.max(0, Number(quote.discount || 0) - Number(quote.line_discount || 0));
                                const shownDiscount = couponAmount > 0 ? couponAmount : unlistedDiscount;
                                const shownSubtotal = couponAmount > 0 ? quote.subtotal + couponAmount : quote.subtotal;
                                if (subtotalRow && subtotalVal) {
                                    if (shownDiscount > 0 || quote.tax > 0) {
                                        subtotalRow.style.display = 'flex';
                                        subtotalVal.textContent = formatPrice(shownSubtotal, symbol);
                                    } else {
                                        subtotalRow.style.display = 'none';
                                    }
                                }

                                if (discountRow && discountVal) {
                                    if (shownDiscount > 0) {
                                        discountRow.style.display = 'flex';
                                        discountVal.textContent = '-' + formatPrice(shownDiscount, symbol);
                                        if (discountLabel) {
                                            discountLabel.textContent = (quote.coupon && quote.coupon.label) ? quote.coupon.label : text('discount', 'Discount');
                                        }
                                    } else {
                                        discountRow.style.display = 'none';
                                    }
                                }

                                // Tax
                                if (taxRow && taxVal) {
                                    if (quote.tax > 0) {
                                        taxRow.style.display = 'flex';
                                        taxVal.textContent = formatPrice(quote.tax, symbol);
                                        if (taxLabel && quote.tax_label) {
                                            taxLabel.textContent = quote.tax_label + (quote.tax_rate > 0 ? ` (${quote.tax_rate}%)` : '');
                                        }
                                    } else {
                                        taxRow.style.display = 'none';
                                    }
                                }

                                // Total
                                if (grandTotalVal) {
                                    grandTotalVal.innerHTML = '<strong>' + formatPrice(quote.total, symbol) + '</strong>';
                                }
                            }
                        })
                        .catch(err => {
                            if (err.name === 'AbortError' || serial !== quoteSerial) return;
                            setQuotePending(false);
                        });

                    // 2. Availability Check
                    const checkUrl = new URL(window.readscopeData.restUrl + 'readscope/v1/availability/check');
                    checkUrl.searchParams.set('item_id', itemId);
                    checkUrl.searchParams.set('item_type', itemType);
                    checkUrl.searchParams.set('start_date', checkIn);
                    if (checkOut) checkUrl.searchParams.set('end_date', checkOut);
                    checkUrl.searchParams.set('guests', adults + children);
                    checkUrl.searchParams.set('rooms', rooms);

                    fetch(checkUrl.toString(), { signal: checkAbortController.signal })
                        .then(res => res.json())
                        .then(data => {
                            if (serial !== quoteSerial || !data) return;
                            syncCheckoutStep(!!data.available);
                            if (statusBadge) {
                                statusBadge.innerHTML = '';
                                const badge = document.createElement('span');
                                badge.className = 'status-badge status-check';
                                if (data.available) {
                                    badge.style.background = '#dcfce7';
                                    badge.style.color = '#15803d';
                                    badge.textContent = '✓ ' + (data.message || text('available', 'Available'));
                                    if (submitBtn) submitBtn.disabled = false;
                                } else {
                                    badge.style.background = '#fee2e2';
                                    badge.style.color = '#991b1b';
                                    badge.textContent = '✕ ' + (data.message || text('unavailable', 'Sold out or unavailable'));
                                    if (submitBtn) submitBtn.disabled = true;
                                }
                                statusBadge.appendChild(badge);
                            }
                        })
                        .catch(err => {
                            if (err.name === 'AbortError' || serial !== quoteSerial) return;
                            syncCheckoutStep(true);
                        });
                }, 250);
            } else {
                setQuotePending(false);
            }
        }

        recalculatePrice();

        // 4. Handle Direct Booking Form Submission
        if (bookingForm) {
            bookingForm.addEventListener('submit', function (e) {
                e.preventDefault();

                if (!window.readscopeData || !window.readscopeData.restUrl) {
                    alert(text('notConfigured', 'Booking is not available right now. Please contact us.'));
                    return;
                }

                const formData = new FormData(bookingForm);
                const customFields = {};
                formData.forEach(function (value, key) {
                    const match = key.match(/^readscope_fields\[(.+)\]$/);
                    if (match) {
                        customFields[match[1]] = value;
                    }
                });
                const payload = {
                    item_id: itemId,
                    item_type: itemType,
                    check_in: formData.get('check_in'),
                    check_out: formData.get('check_out') || '',
                    rooms: formData.get('rooms') || 1,
                    adults: formData.get('adults') || 1,
                    children: formData.get('children') || 0,
                    infants: formData.get('infants') || 0,
                    customer_name: formData.get('customer_name'),
                    customer_email: formData.get('customer_email'),
                    customer_phone: formData.get('customer_phone'),
                    customer_notes: formData.get('customer_notes') || '',
                    payment_method: formData.get('payment_method') || 'offline',
                    consent: formData.get('consent') ? 1 : 0,
                    readscope_hp_check: formData.get('readscope_hp_check') || '',
                    selected_addons: formData.getAll('selected_addons[]'),
                    coupon_code: formData.get('coupon_code') || '',
                    custom_fields: customFields,
                };

                // Whatever the button says (a theme or Pro may have changed it) comes back after the request.
                const buttonHtml = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="dashicons dashicons-update spin"></span> ';
                submitBtn.append(text('processingBooking', 'Processing your booking...'));
                if (alertBox) {
                    alertBox.style.display = 'none';
                    alertBox.textContent = '';
                }

                api.withFreshTokens(() => fetch(window.readscopeData.restUrl + 'readscope/v1/bookings/direct', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': window.readscopeData.nonce || '',
                    },
                    body: JSON.stringify(payload),
                }))
                    .then(res => res.json())
                    .then(data => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = buttonHtml;

                        if (data.success) {
                            if (data.redirect_mode === 'thankyou' && data.redirect_url) {
                                window.location.href = data.redirect_url;
                                return;
                            }
                            if (alertBox) {
                                alertBox.className = 'panel-alert alert-success';
                                alertBox.textContent = data.message || text('bookingReceived', 'Your booking has been received.');
                                alertBox.style.display = 'block';
                            }
                            bookingForm.reset();
                        } else {
                            if (alertBox) {
                                alertBox.className = 'panel-alert alert-error';
                                alertBox.textContent = data.message || text('checkInputs', 'Please check your details and try again.');
                                alertBox.style.display = 'block';
                            }
                        }
                    })
                    .catch(() => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = buttonHtml;
                        if (alertBox) {
                            alertBox.className = 'panel-alert alert-error';
                            alertBox.textContent = text('networkError', 'Connection problem. Please try again.');
                            alertBox.style.display = 'block';
                        }
                    });
            });
        }

        // 5. Trip Inquiry Modal Open / Close / Submit
        const openInquiryBtn = panel.querySelector('#readscope-open-inquiry-modal');
        const inquiryModal = panel.querySelector('#readscope-inquiry-modal');
        const closeInquiryBtns = panel.querySelectorAll('.close-inquiry-modal, .readscope-modal-overlay');
        const inquiryForm = panel.querySelector('#readscope-inquiry-form');
        const inquirySubmitBtn = panel.querySelector('#readscope-inquiry-submit-btn');
        const inquiryAlert = panel.querySelector('#readscope-inquiry-alert');

        if (openInquiryBtn && inquiryModal) {
            const closeInquiry = function () {
                if (inquiryModal.style.display === 'none') return;
                inquiryModal.style.display = 'none';
                document.removeEventListener('keydown', inquiryKeys, true);
                openInquiryBtn.focus();
            };
            // Keyboard: Esc closes, Tab stays inside the dialog (WCAG 2.1.2 / 2.4.3).
            const inquiryKeys = function (e) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeInquiry();
                    return;
                }
                if (e.key !== 'Tab') return;
                const focusable = Array.from(inquiryModal.querySelectorAll('button, [href], input:not([type="hidden"]), select, textarea, [tabindex]:not([tabindex="-1"])'))
                    .filter(el => !el.disabled && el.offsetParent !== null);
                if (!focusable.length) return;
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                } else if (!inquiryModal.contains(document.activeElement)) {
                    e.preventDefault();
                    first.focus();
                }
            };

            openInquiryBtn.setAttribute('aria-haspopup', 'dialog');
            openInquiryBtn.addEventListener('click', function () {
                inquiryModal.style.display = 'flex';
                if (inquiryAlert) inquiryAlert.style.display = 'none';
                document.addEventListener('keydown', inquiryKeys, true);
                const firstField = inquiryModal.querySelector('input:not([type="hidden"]):not([tabindex="-1"]), textarea');
                if (firstField) firstField.focus();
            });

            closeInquiryBtns.forEach(btn => {
                btn.addEventListener('click', closeInquiry);
            });
        }

        if (inquiryForm) {
            inquiryForm.addEventListener('submit', function (e) {
                e.preventDefault();

                if (!window.readscopeData || !window.readscopeData.ajaxUrl) {
                    alert(text('notConfigured', 'Booking is not available right now. Please contact us.'));
                    return;
                }

                const inquiryButtonHtml = inquirySubmitBtn.innerHTML;
                inquirySubmitBtn.disabled = true;
                inquirySubmitBtn.innerHTML = '<span class="dashicons dashicons-update spin"></span> ';
                inquirySubmitBtn.append(text('sendingInquiry', 'Sending your inquiry...'));
                if (inquiryAlert) inquiryAlert.style.display = 'none';

                const formData = new FormData(inquiryForm);

                api.withFreshTokens(() => {
                    formData.set('nonce', window.readscopeData.frontendNonce || '');
                    return fetch(window.readscopeData.ajaxUrl, { method: 'POST', body: formData });
                })
                    .then(res => res.json())
                    .then(data => {
                        inquirySubmitBtn.disabled = false;
                        inquirySubmitBtn.innerHTML = inquiryButtonHtml;

                        if (data.success) {
                            if (inquiryAlert) {
                                inquiryAlert.className = 'inquiry-alert alert-success';
                                inquiryAlert.textContent = (data.data && data.data.message) || text('inquirySent', 'Inquiry sent successfully!');
                                inquiryAlert.style.display = 'block';
                            }
                            inquiryForm.reset();
                            setTimeout(() => {
                                inquiryModal.style.display = 'none';
                            }, 2500);
                        } else {
                            if (inquiryAlert) {
                                inquiryAlert.className = 'inquiry-alert alert-error';
                                inquiryAlert.textContent = (data.data && data.data.message) || text('inquiryFailed', 'Your inquiry could not be sent. Please try again.');
                                inquiryAlert.style.display = 'block';
                            }
                        }
                    })
                    .catch(() => {
                        inquirySubmitBtn.disabled = false;
                        inquirySubmitBtn.innerHTML = inquiryButtonHtml;
                        if (inquiryAlert) {
                            inquiryAlert.className = 'inquiry-alert alert-error';
                            inquiryAlert.textContent = text('networkError', 'Connection problem. Please try again.');
                            inquiryAlert.style.display = 'block';
                        }
                    });
            });
        }
    }

    function initPanels() {
        document.querySelectorAll('.readscope-booking-panel').forEach(function (panel) {
            if (!panel.dataset.readscopeReady) {
                panel.dataset.readscopeReady = '1';
                initBookingPanel(panel);
            }
        });
    }

    initPanels();
    if (document.readyState === 'loading') {
        // Panels printed below this script.
        document.addEventListener('DOMContentLoaded', initPanels);
    }
})();
