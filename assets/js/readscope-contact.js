/**
 * Readscope Booking: contact form. Loaded only on pages with the form.
 */
(function () {
    'use strict';

    const api = window.readscopeFrontend;
    if (!api || api.loaded.contact) return;
    api.loaded.contact = true;

    // Listens on the page, so forms printed below this script work too.
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form.matches || !form.matches('.readscope-contact-form')) return;
        e.preventDefault();

        const button = form.querySelector('[type="submit"]');
        const notice = form.querySelector('.inquiry-alert');
        if (button.disabled || !window.readscopeData) return;

        const label = button.textContent;
        const show = function (sent, message) {
            notice.className = 'inquiry-alert ' + (sent ? 'alert-success' : 'alert-error');
            notice.textContent = message;
            notice.hidden = false;
        };

        const data = new FormData(form);
        button.disabled = true;
        button.textContent = api.text('sendingInquiry', 'Sending your inquiry...');
        notice.hidden = true;

        api.withFreshTokens(function () {
            data.set('nonce', window.readscopeData.frontendNonce || '');
            return fetch(window.readscopeData.ajaxUrl, { method: 'POST', body: data });
        })
            .then((res) => res.json())
            .then(function (answer) {
                const message = answer.data && answer.data.message;
                if (answer.success) {
                    form.reset();
                    show(true, message || api.text('inquirySent', 'Inquiry sent successfully!'));
                } else {
                    show(false, message || api.text('inquiryFailed', 'Your inquiry could not be sent. Please try again.'));
                }
            })
            .catch(() => show(false, api.text('networkError', 'Connection problem. Please try again.')))
            .finally(function () {
                button.disabled = false;
                button.textContent = label;
            });
    });
})();
