var ReadscopeWizard = {
    currentStep: 1,
    nonce: readscopeWizardConfig.nonce,
    ajaxUrl: readscopeWizardConfig.ajaxUrl,

    goToStep: function(step) {
        for (var i = 1; i <= 4; i++) {
            var card = document.getElementById('wizard-card-' + i);
            var nav = document.getElementById('step-nav-' + i);
            if (card) card.style.display = (i === step) ? 'block' : 'none';
            if (nav) {
                nav.classList.remove('active');
                if (i < step) nav.classList.add('completed');
                if (i === step) nav.classList.add('active');
            }
        }
        this.currentStep = step;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
};

document.addEventListener('DOMContentLoaded', function() {
    var currSelect = document.getElementById('wz_currency_code');
    var currSymbol = document.getElementById('wz_currency_symbol');
    if (currSelect && currSymbol) {
        currSelect.addEventListener('change', function() {
            var opt = currSelect.options[currSelect.selectedIndex];
            var symbol = opt.getAttribute('data-symbol');
            if (symbol) currSymbol.value = symbol;
        });
    }

    // Step 1 Save
    var btn1 = document.getElementById('btnSaveStep1');
    if (btn1) {
        btn1.addEventListener('click', function() {
            var nameInput = document.getElementById('wz_agency_name');
            var emailInput = document.getElementById('wz_notify_email');
            if (!nameInput.value.trim() || !emailInput.value.trim() || !emailInput.checkValidity()) {
                alert(readscopeWizardConfig.i18n.checkFields);
                (nameInput.value.trim() ? emailInput : nameInput).focus();
                return;
            }

            btn1.disabled = true;
            btn1.textContent = readscopeWizardConfig.i18n.saving;

            var formData = new FormData();
            formData.append('action', 'readscope_wizard_save_step1');
            formData.append('nonce', ReadscopeWizard.nonce);
            formData.append('agency_name', document.getElementById('wz_agency_name').value);
            formData.append('notify_email', document.getElementById('wz_notify_email').value);
            formData.append('currency', document.getElementById('wz_currency_code').value);
            formData.append('currency_symbol', document.getElementById('wz_currency_symbol').value);
            formData.append('currency_position', document.getElementById('wz_currency_pos').value);

            fetch(ReadscopeWizard.ajaxUrl, { method: 'POST', body: formData })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                btn1.disabled = false;
                btn1.textContent = readscopeWizardConfig.i18n.continueToPages;
                if (data.success) {
                    ReadscopeWizard.goToStep(2);
                } else {
                    alert(data.data && data.data.message ? data.data.message : readscopeWizardConfig.i18n.saveFailed);
                }
            })
            .catch(function() {
                btn1.disabled = false;
                btn1.textContent = readscopeWizardConfig.i18n.continueToPages;
                alert(readscopeWizardConfig.i18n.connectionError);
            });
        });
    }

    // Step 2 Create Pages
    var btn2 = document.getElementById('btnCreatePages');
    if (btn2) {
        btn2.addEventListener('click', function() {
            btn2.disabled = true;
            btn2.textContent = readscopeWizardConfig.i18n.creatingPages;

            var checkedPages = [];
            document.querySelectorAll('input[name="pages[]"]:checked').forEach(function(cb) {
                checkedPages.push(cb.value);
            });

            var formData = new FormData();
            formData.append('action', 'readscope_wizard_create_pages');
            formData.append('nonce', ReadscopeWizard.nonce);
            formData.append('pages', JSON.stringify(checkedPages));

            fetch(ReadscopeWizard.ajaxUrl, { method: 'POST', body: formData })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                btn2.disabled = false;
                btn2.textContent = readscopeWizardConfig.i18n.generatePagesNext;
                if (!data.success) {
                    alert(data.data && data.data.message ? data.data.message : readscopeWizardConfig.i18n.pagesFailed);
                    return;
                }
                // The last step links to the pages that now exist, whatever address they got.
                var pages = (data.data && data.data.pages) || {};
                document.querySelectorAll('[data-wizard-page]').forEach(function(link) {
                    var url = pages[link.getAttribute('data-wizard-page')];
                    if (url) link.href = url;
                });
                ReadscopeWizard.goToStep(3);
            })
            .catch(function() {
                btn2.disabled = false;
                btn2.textContent = readscopeWizardConfig.i18n.generatePagesNext;
                alert(readscopeWizardConfig.i18n.connectionError);
            });
        });
    }

    // Step 3 Import Demo Data
    var btn3 = document.getElementById('btnImportDemo');
    var progBox = document.getElementById('demoImportProgress');
    if (btn3) {
        btn3.addEventListener('click', function() {
            btn3.disabled = true;
            if (progBox) progBox.style.display = 'block';

            var formData = new FormData();
            formData.append('action', 'readscope_wizard_import_demo');
            formData.append('nonce', ReadscopeWizard.nonce);

            fetch(ReadscopeWizard.ajaxUrl, { method: 'POST', body: formData })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (progBox) progBox.style.display = 'none';
                btn3.disabled = false;
                if (!data.success) {
                    alert(data.data && data.data.message ? data.data.message : readscopeWizardConfig.i18n.demoFailed);
                    return;
                }
                ReadscopeWizard.goToStep(4);
            })
            .catch(function() {
                if (progBox) progBox.style.display = 'none';
                btn3.disabled = false;
                alert(readscopeWizardConfig.i18n.connectionError);
            });
        });
    }
});

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('[data-wizard-step]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            ReadscopeWizard.goToStep(parseInt(btn.getAttribute('data-wizard-step'), 10));
        });
    });
    ['wizardFormStep1', 'wizardFormStep2'].forEach(function(id) {
        var form = document.getElementById(id);
        if (form) {
            form.addEventListener('submit', function(e) { e.preventDefault(); });
        }
    });
});
