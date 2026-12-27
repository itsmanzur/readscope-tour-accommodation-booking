/**
 * Setup wizard: moves between the steps and saves each one as it is left.
 */
document.addEventListener('DOMContentLoaded', function () {
    const config = window.readscopeWizardConfig;
    const wizard = document.querySelector('.readscope-wizard-body');
    if (!config || !wizard) return;

    const cards = Array.from(wizard.querySelectorAll('[data-step]'));
    const byId = (id) => document.getElementById(id);

    function goTo(step, moveFocus) {
        const card = cards.find((item) => item.dataset.step === String(step));
        if (!card) return;

        cards.forEach((item) => { item.hidden = item !== card; });
        wizard.querySelectorAll('[data-step-nav]').forEach((nav) => {
            const number = Number(nav.dataset.stepNav);
            nav.classList.toggle('active', number === Number(step));
            nav.classList.toggle('completed', number < Number(step));
            if (number === Number(step)) nav.setAttribute('aria-current', 'step');
            else nav.removeAttribute('aria-current');
        });
        if (moveFocus) {
            window.scrollTo({ top: 0 });
            card.querySelector('h2').focus({ preventScroll: true });
        }
    }

    function send(data) {
        data.append('nonce', config.nonce);
        return fetch(config.ajaxUrl, { method: 'POST', body: data })
            .then((res) => res.json())
            .catch(() => { throw new Error(config.i18n.connectionError); })
            .then((answer) => {
                if (!answer || !answer.success) {
                    throw new Error((answer && answer.data && answer.data.message) || config.i18n.failed);
                }
                return answer.data || {};
            });
    }

    // Steps that do more than save their fields.
    const saveStep = {
        3: function (form, data, status) {
            const pages = data.getAll('pages[]');
            const demo = data.has('demo');
            data.delete('pages[]');
            data.delete('demo');
            const design = data.get('design');
            data.delete('design');
            // Already in use: creating it again would replace the pages.
            const chosen = design && !form.querySelector('[name="design"][value="' + design + '"]').defaultChecked ? design : '';
            data.append('pages', JSON.stringify(pages));

            return send(data).then(() => {
                if (!demo) return;
                status(config.i18n.importing);
                const request = new FormData();
                request.append('action', 'readscope_wizard_import_demo');
                return send(request).then(() => form.querySelector('[name="demo"]').closest('label').remove());
            }).then(() => {
                if (!chosen) return;
                status(config.i18n.creating);
                // The colour was picked above.
                return window.readscopeTemplates.install({ design: chosen, home: '1', colors: '' }).then((site) => {
                    form.querySelectorAll('[name="design"]').forEach((radio) => { radio.defaultChecked = radio.value === chosen; });
                    const link = wizard.querySelector('[data-site-link]');
                    link.href = site.url;
                    link.hidden = false;
                });
            });
        },
        5: function (form, data) {
            return send(data).then((listing) => {
                wizard.querySelector('[data-done-link]').href = listing.viewUrl;
                const edit = wizard.querySelector('[data-edit-link]');
                edit.href = listing.editUrl;
                edit.hidden = false;
            });
        },
    };

    wizard.querySelectorAll('form').forEach(function (form) {
        const button = form.querySelector('[type="submit"]');
        const error = form.querySelector('.wizard-error');
        const label = button.textContent;

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (button.disabled) return;

            const step = Number(form.dataset.step);
            const data = new FormData(form);
            const status = (text) => { button.textContent = text; };
            data.append('action', form.dataset.action);
            error.hidden = true;
            button.disabled = true;
            status(config.i18n.saving);

            (saveStep[step] ? saveStep[step](form, data, status) : send(data))
                .then(() => goTo(step + 1, true))
                .catch((problem) => {
                    error.textContent = problem.message;
                    error.hidden = false;
                })
                .finally(() => {
                    button.disabled = false;
                    button.textContent = label;
                });
        });
    });

    wizard.querySelectorAll('[data-go]').forEach((btn) => {
        btn.addEventListener('click', () => goTo(btn.dataset.go, true));
    });

    // Fields that are out of sight do not count: a hidden required field would block the form without a word.
    function show(element, visible) {
        element.hidden = !visible;
        element.querySelectorAll('input, select').forEach((field) => { field.disabled = !visible; });
    }

    // What the business sells decides which pages and which first listing are offered.
    const kindChoice = wizard.querySelector('[data-kind-choice]');
    function showKind() {
        const kind = wizard.querySelector('[name="kind"]:checked').value;
        wizard.querySelectorAll('[data-kind]').forEach((part) => show(part, part.dataset.kind === kind));
    }
    function applyType() {
        const sells = wizard.querySelector('[name="business_type"]:checked').value;
        wizard.querySelectorAll('.wizard-pages [data-for]').forEach((page) => {
            show(page, page.dataset.for === 'both' || sells === 'both' || page.dataset.for === sells);
        });
        kindChoice.hidden = sells !== 'both';
        if (sells !== 'both') {
            wizard.querySelector('[name="kind"][value="' + (sells === 'hotels' ? 'room' : 'tour') + '"]').checked = true;
        }
        showKind();
    }
    wizard.querySelectorAll('[name="business_type"]').forEach((radio) => radio.addEventListener('change', applyType));
    wizard.querySelectorAll('[name="kind"]').forEach((radio) => radio.addEventListener('change', showKind));

    // A design brings its own colour and homepage.
    const homepageChoice = wizard.querySelector('[data-without-design]');
    function applyDesign(e) {
        const design = wizard.querySelector('[name="design"]:checked');
        show(homepageChoice, design.value === '');
        const color = design.dataset.color && wizard.querySelector('[name="color"][value="' + design.dataset.color + '"]');
        if (e && color) color.checked = true;
    }
    wizard.querySelectorAll('[name="design"]').forEach((radio) => radio.addEventListener('change', applyDesign));

    // The country suggests a currency, the currency its symbol and position.
    const country = byId('wz_country');
    const currency = byId('wz_currency_code');
    const symbol = byId('wz_currency_symbol');
    const position = byId('wz_currency_pos');
    function showExample() {
        const glyph = symbol.value.trim();
        const space = position.value.endsWith('_space') ? '\u00a0' : '';
        byId('wz_price_example').textContent = position.value.startsWith('left') ? glyph + space + '1,500' : '1,500' + space + glyph;
        wizard.querySelectorAll('[data-currency-symbol]').forEach((el) => { el.textContent = glyph; });
    }
    function useCurrency() {
        const option = currency.selectedOptions[0];
        symbol.value = option.dataset.symbol;
        position.value = option.dataset.position;
        showExample();
    }
    country.addEventListener('change', function () {
        const code = country.selectedOptions[0].dataset.currency;
        if (code && Array.from(currency.options).some((option) => option.value === code)) {
            currency.value = code;
            useCurrency();
        }
    });
    currency.addEventListener('change', useCurrency);
    symbol.addEventListener('input', showExample);
    position.addEventListener('change', showExample);

    const bank = byId('wz_bank');
    const showBank = () => { byId('wz_bank_fields').hidden = !bank.checked; };
    bank.addEventListener('change', showBank);

    // Photo of the first listing, from the media library.
    const photoButton = byId('wz_photo');
    let frame = null;
    photoButton.addEventListener('click', function () {
        if (!frame) {
            frame = window.wp.media({
                title: config.i18n.choosePhoto,
                button: { text: config.i18n.usePhoto },
                library: { type: 'image' },
                multiple: false,
            });
            frame.on('select', function () {
                const photo = frame.state().get('selection').first().toJSON();
                const img = document.createElement('img');
                img.src = (photo.sizes && (photo.sizes.medium || photo.sizes.full) || photo).url;
                img.alt = config.i18n.choosePhoto;
                wizard.querySelector('[name="photo"]').value = photo.id;
                photoButton.replaceChildren(img);
            });
        }
        frame.open();
    });

    applyType();
    applyDesign();
    showExample();
    showBank();

    // The dashboard checklist links straight to a step.
    const wanted = Number(window.location.hash.slice(1));
    goTo(wanted >= 1 && wanted <= 5 ? wanted : 1, false);
});
