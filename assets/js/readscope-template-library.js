/**
 * Template library: scales the live pictures of the designs, and creates or removes a design.
 * The setup wizard uses the pictures and window.readscopeTemplates.install().
 */
(function () {
    'use strict';

    const config = window.readscopeTemplatesConfig;
    if (!config) return;

    // A picture shows the page as it looks on a wide screen.
    const WIDTH = 1280;
    const fit = new ResizeObserver(function (entries) {
        entries.forEach((entry) => {
            entry.target.style.setProperty('--readscope-scale', String(entry.contentRect.width / WIDTH));
        });
    });
    document.querySelectorAll('.readscope-design-frame').forEach((frame) => fit.observe(frame));

    function send(action, fields, nonce) {
        const data = new FormData();
        data.append('action', action);
        data.append('nonce', nonce || config.nonce);
        Object.keys(fields).forEach((name) => data.append(name, fields[name]));

        return fetch(config.ajaxUrl, { method: 'POST', body: data })
            .then((res) => res.json())
            .catch(() => { throw new Error(config.i18n.failed); })
            .then((answer) => {
                if (!answer || !answer.success) {
                    throw new Error((answer && answer.data && answer.data.message) || config.i18n.failed);
                }
                return answer.data || {};
            });
    }

    const install = (fields) => send('readscope_install_template', fields);
    window.readscopeTemplates = { install: install };

    const page = document.querySelector('.readscope-designs');
    if (!page) return;

    function showError(box, problem) {
        box.textContent = problem.message;
        box.hidden = false;
    }

    const dialog = page.querySelector('dialog');
    const form = dialog.querySelector('form');
    const submit = form.querySelector('[type="submit"]');
    let chosen = '';

    function open(button) {
        chosen = button.dataset.useDesign;
        dialog.querySelector('h2').textContent = button.dataset.name;
        dialog.querySelector('.readscope-design-error').hidden = true;
        dialog.showModal();
    }

    page.querySelectorAll('[data-use-design]').forEach((button) => button.addEventListener('click', () => open(button)));
    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
    // Work in progress: closing would hide what happens.
    dialog.addEventListener('cancel', (e) => { if (submit.disabled) e.preventDefault(); });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (submit.disabled) return;

        const label = submit.textContent;
        const checked = (name) => Boolean(form.elements[name] && form.elements[name].checked);
        const cancel = dialog.querySelector('[data-close]');
        submit.disabled = true;
        cancel.disabled = true;

        let samples = Promise.resolve();
        if (checked('demo')) {
            submit.textContent = config.i18n.samples;
            samples = send('readscope_wizard_import_demo', {}, config.wizardNonce);
        }
        samples
            .then(() => {
                submit.textContent = config.i18n.creating;
                return install({ design: chosen, home: checked('home') ? '1' : '', colors: checked('colors') ? '1' : '' });
            })
            .then(() => {
                // Back to the card, which now links to the new website.
                window.location.hash = chosen;
                window.location.reload();
            })
            .catch((problem) => {
                showError(dialog.querySelector('.readscope-design-error'), problem);
                submit.disabled = false;
                cancel.disabled = false;
                submit.textContent = label;
            });
    });

    const remove = page.querySelector('[data-remove-design]');
    if (remove) {
        remove.addEventListener('click', function () {
            if (!window.confirm(config.i18n.remove)) return;
            remove.disabled = true;
            remove.textContent = config.i18n.removing;
            send('readscope_remove_template', {})
                .then(() => window.location.reload())
                .catch((problem) => {
                    remove.disabled = false;
                    showError(page.querySelector(':scope > .readscope-design-error'), problem);
                });
        });
    }

    // "Use this design" in a preview leads here with the design in the address.
    const wanted = page.querySelector('[data-use-design="' + CSS.escape(window.location.hash.slice(1)) + '"]');
    if (wanted) open(wanted);
})();
