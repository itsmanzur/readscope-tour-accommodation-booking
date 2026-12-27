/**
 * Readscope Booking Admin Dashboard, Documentation & AJAX Management JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
    // Text in the site language, looked up by its English wording. Extra values fill %s, %1$s, %2$s.
    const t = (english, ...values) => {
        const texts = (window.readscopeAdminConfig && window.readscopeAdminConfig.texts) || {};
        return (texts[english] || english).replace(/%(?:(\d)\$)?s/g, (match, index) => values[(index || 1) - 1] ?? match);
    };
    const statusLabel = (status) => {
        const labels = (window.readscopeAdminConfig && window.readscopeAdminConfig.statuses) || {};
        return labels[status] || status;
    };
    // An amount the way the store writes it.
    const money = (amount) => {
        const m = (window.readscopeAdminConfig && window.readscopeAdminConfig.money) || {};
        const [whole, fraction] = (Number(amount) || 0).toFixed(m.decimals ?? 2).split('.');
        const number = whole.replace(/\B(?=(\d{3})+(?!\d))/g, m.thousand ?? ',') + (fraction ? (m.decimal ?? '.') + fraction : '');
        const symbol = m.symbol ?? '';
        return { right: number + symbol, left_space: symbol + ' ' + number, right_space: number + ' ' + symbol }[m.position] || symbol + number;
    };

    // 1. Documentation Tab Navigation (Sidebar + In-Content Deep Links)
    function switchDocTab(targetId) {
        if (!targetId || !targetId.startsWith('#doc-')) return;

        const targetPane = document.querySelector(targetId);
        if (!targetPane) return;

        // Switch pane
        document.querySelectorAll('.readscope-doc-pane').forEach(pane => pane.classList.remove('active'));
        targetPane.classList.add('active');

        // Set active nav item in sidebar
        document.querySelectorAll('.readscope-docs-nav li').forEach(li => {
            const link = li.querySelector('a');
            if (link && link.getAttribute('href') === targetId) {
                li.classList.add('active');
            } else {
                li.classList.remove('active');
            }
        });

        // Update URL hash without jumping abruptly
        if (history.pushState) {
            history.pushState(null, null, targetId);
        } else {
            location.hash = targetId;
        }
    }

    // Global listener for all documentation navigation links
    document.addEventListener('click', function (e) {
        const docLink = e.target.closest('a[href^="#doc-"]');
        if (docLink) {
            e.preventDefault();
            const targetId = docLink.getAttribute('href');
            switchDocTab(targetId);
        }
    });

    // Check URL hash on initial page load
    if (window.location.hash && window.location.hash.startsWith('#doc-')) {
        switchDocTab(window.location.hash);
    }

    // 2. Universal 1-Click Copy Helper (Supports HTTP, HTTPS, Localhost, and older browsers)
    function copyToClipboard(text, btnElement) {
        if (!text) return;

        function showSuccess() {
            if (!btnElement) return;
            const originalText = btnElement.textContent;
            btnElement.textContent = '✓ ' + t('Copied!');
            btnElement.classList.add('button-primary');
            btnElement.style.background = '#15803d';
            btnElement.style.borderColor = '#15803d';
            btnElement.style.color = '#ffffff';

            setTimeout(() => {
                btnElement.textContent = originalText;
                btnElement.classList.remove('button-primary');
                btnElement.style.background = '';
                btnElement.style.borderColor = '';
                btnElement.style.color = '';
            }, 1800);
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text)
                .then(showSuccess)
                .catch(() => execFallbackCopy(text, showSuccess));
        } else {
            execFallbackCopy(text, showSuccess);
        }
    }

    function execFallbackCopy(text, callback) {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.left = '-999999px';
        textarea.style.top = '-999999px';
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();

        try {
            const successful = document.execCommand('copy');
            if (successful) {
                callback();
            } else {
                prompt(t('Copy this shortcode manually:'), text);
            }
        } catch (err) {
            prompt(t('Copy this shortcode manually:'), text);
        } finally {
            document.body.removeChild(textarea);
        }
    }

    // Global listener for all copy buttons
    document.addEventListener('click', function (e) {
        const copyBtn = e.target.closest('.copy-code-btn');
        if (copyBtn) {
            e.preventDefault();
            const code = copyBtn.dataset.code || copyBtn.getAttribute('data-code');
            copyToClipboard(code, copyBtn);
        }
    });

    // 3. 1-Click Sample Data Importer (Supports Dashboard, Notice, and Docs Hub)
    const importButtons = document.querySelectorAll('.readscope-import-sample-btn, #readscope-import-sample-btn');

    importButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const nonce = this.dataset.nonce || (window.readscopeAdminConfig ? window.readscopeAdminConfig.nonce : '');
            if (!confirm(t('Are you sure you want to import sample tours, hotels, and rooms data? This will add starter packages.'))) {
                return;
            }

            // Disable all import buttons during process
            importButtons.forEach(b => {
                b.dataset.label = b.dataset.label || b.innerHTML;
                b.disabled = true;
                b.innerHTML = '<span class="dashicons dashicons-update spin"></span> ' + t('Importing Starter Packages...');
            });

            const formData = new FormData();
            formData.append('action', 'readscope_import_sample_data');
            formData.append('nonce', nonce);

            fetch(ajaxurl, {
                method: 'POST',
                body: formData,
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) {
                        importButtons.forEach(b => {
                            b.disabled = false;
                            b.innerHTML = b.dataset.label || b.innerHTML;
                        });
                        alert(data.data && data.data.message ? data.data.message : t('An error occurred while importing sample data.'));
                        return;
                    }

                    importButtons.forEach(b => {
                        b.disabled = false;
                        b.innerHTML = '<span class="dashicons dashicons-yes"></span> ' + t('Imported Successfully!');
                    });

                    document.querySelectorAll('.readscope-seeder-notice, #readscope-seeder-notice').forEach(noticeBox => {
                        noticeBox.className = 'notice notice-success inline';
                        const noticeText = document.createElement('p');
                        noticeText.textContent = data.data ? data.data.message : t('Sample data imported successfully!');
                        noticeBox.replaceChildren(noticeText);
                        noticeBox.style.display = 'block';
                    });

                    setTimeout(() => {
                        window.location.reload();
                    }, 1200);
                })
                .catch(() => {
                    importButtons.forEach(b => {
                        b.disabled = false;
                        b.innerHTML = b.dataset.label || b.innerHTML;
                    });
                    alert(t('An error occurred while importing sample data.'));
                });
        });
    });

    // 3.1 Welcome Notice Dismissal Persistence
    document.addEventListener('click', function (e) {
        if (e.target.matches('.readscope-welcome-notice .notice-dismiss') || e.target.closest('.readscope-welcome-notice .notice-dismiss')) {
            const noticeEl = e.target.closest('.readscope-welcome-notice');
            const nonce = noticeEl ? noticeEl.dataset.nonce : (window.readscopeAdminConfig ? window.readscopeAdminConfig.nonce : '');

            const formData = new FormData();
            formData.append('action', 'readscope_dismiss_welcome_notice');
            formData.append('nonce', nonce);

            fetch(ajaxurl, {
                method: 'POST',
                body: formData,
            });
        }
    });

    // 4. Change Booking Status (Inline Ajax)
    document.querySelectorAll('.change-status-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const bookingId = this.dataset.id;
            const newStatus = this.dataset.status;
            const nonce = this.dataset.nonce;

            if (!confirm(t('Change status of booking #%1$s to "%2$s"?', bookingId, statusLabel(newStatus)))) {
                return;
            }

            this.disabled = true;

            const formData = new FormData();
            formData.append('action', 'readscope_update_booking_status');
            formData.append('booking_id', bookingId);
            formData.append('status', newStatus);
            formData.append('nonce', nonce);

            fetch(ajaxurl, {
                method: 'POST',
                body: formData,
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const badge = document.getElementById('status-badge-' + bookingId);
                        if (badge) {
                            badge.className = 'readscope-badge readscope-badge-' + newStatus;
                            badge.textContent = statusLabel(newStatus);
                        }
                    } else {
                        this.disabled = false;
                        alert(data.data ? data.data.message : t('Could not update status.'));
                    }
                })
                .catch(() => {
                    this.disabled = false;
                    alert(t('Network error while updating booking status.'));
                });
        });
    });

    // 4b. Revoke previously shared voucher / calendar links of a booking
    document.querySelectorAll('.revoke-links-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!confirm(t('Revoke all voucher and calendar links already shared for booking #%s?', this.dataset.id))) {
                return;
            }

            this.disabled = true;

            const formData = new FormData();
            formData.append('action', 'readscope_revoke_booking_links');
            formData.append('booking_id', this.dataset.id);
            formData.append('nonce', this.dataset.nonce);

            fetch(ajaxurl, { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    alert(data.data ? data.data.message : t('Request finished.'));
                    this.disabled = false;
                })
                .catch(() => {
                    alert(t('Network error while revoking links.'));
                    this.disabled = false;
                });
        });
    });

    // 5. Manual Booking Modal & Submission
    const openManualBookingBtn = document.getElementById('readscope-open-manual-booking-btn');
    const manualBookingModal = document.getElementById('readscope-manual-booking-modal');
    const manualBookingForm = document.getElementById('readscope-manual-booking-form');
    const itemSelect = document.getElementById('manual_item_select');
    const itemTypeInput = document.getElementById('manual_item_type');

    if (openManualBookingBtn && manualBookingModal) {
        openManualBookingBtn.addEventListener('click', function () {
            manualBookingModal.style.display = 'flex';
        });

        manualBookingModal.querySelectorAll('.close-modal-btn, .modal-overlay').forEach(el => {
            el.addEventListener('click', function () {
                manualBookingModal.style.display = 'none';
            });
        });
    }

    if (itemSelect && itemTypeInput) {
        itemSelect.addEventListener('change', function () {
            const selectedOpt = this.options[this.selectedIndex];
            const type = selectedOpt.dataset.type || 'tour';
            itemTypeInput.value = type;
        });
    }

    if (manualBookingForm) {
        manualBookingForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const submitBtn = document.getElementById('manual-booking-submit-btn');
            const buttonHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.textContent = t('Creating Booking...');

            const formData = new FormData(manualBookingForm);
            formData.append('action', 'readscope_create_manual_booking');
            formData.append('nonce', window.readscopeAdminConfig ? window.readscopeAdminConfig.nonce : '');

            fetch(ajaxurl, {
                method: 'POST',
                body: formData,
            })
                .then(res => res.json())
                .then(data => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = buttonHtml;

                    if (data.success) {
                        alert(data.data ? data.data.message : t('Booking created successfully!'));
                        window.location.reload();
                    } else {
                        alert(data.data ? data.data.message : t('Error creating manual booking.'));
                    }
                })
                .catch(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = buttonHtml;
                    alert(t('Network error creating booking.'));
                });
        });
    }

    // 6. Inquiries Table Status Changer & Delete
    document.querySelectorAll('.change-inquiry-status-select').forEach(select => {
        select.addEventListener('change', function () {
            const inqId = this.dataset.id;
            const newStatus = this.value;
            const nonce = this.dataset.nonce;

            const formData = new FormData();
            formData.append('action', 'readscope_update_inquiry_status');
            formData.append('id', inqId);
            formData.append('status', newStatus);
            formData.append('_wpnonce', nonce);

            fetch(ajaxurl, {
                method: 'POST',
                body: formData,
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.data ? data.data.message : t('Error updating inquiry.'));
                    }
                });
        });
    });

    document.querySelectorAll('.delete-inquiry-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const inqId = this.dataset.id;
            const nonce = this.dataset.nonce;

            if (!confirm(t('Are you sure you want to permanently delete this inquiry?'))) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'readscope_delete_inquiry');
            formData.append('id', inqId);
            formData.append('_wpnonce', nonce);

            fetch(ajaxurl, {
                method: 'POST',
                body: formData,
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('inquiry-row-' + inqId)?.remove();
                    } else {
                        alert(data.data ? data.data.message : t('Error deleting inquiry.'));
                    }
                });
        });
    });

    // 7. Settings Page Tabs Navigation
    const settingsTabs = document.querySelectorAll('.readscope-settings-tabs .nav-tab');
    if (settingsTabs.length > 0) {
        settingsTabs.forEach(tab => {
            tab.addEventListener('click', function (e) {
                e.preventDefault();
                const tabName = this.dataset.tab;

                settingsTabs.forEach(t => t.classList.remove('nav-tab-active'));
                this.classList.add('nav-tab-active');

                document.querySelectorAll('.readscope-settings-tab-pane').forEach(pane => {
                    pane.style.display = 'none';
                });

                const activePane = document.getElementById('settings-tab-' + tabName);
                if (activePane) {
                    activePane.style.display = 'block';
                }
            });
        });

        const openSettingsTabFromHash = function () {
            const match = window.location.hash.match(/^#tab-([a-z0-9-]+)$/);
            if (!match) {
                return;
            }
            const tab = document.querySelector('.readscope-settings-tabs .nav-tab[data-tab="' + match[1] + '"]');
            if (tab && !tab.classList.contains('nav-tab-active')) {
                tab.click();
            }
            if (match[1] === 'advanced') {
                const row = document.getElementById('proxy_mode')?.closest('tr');
                if (row) {
                    row.classList.add('readscope-proxy-target');
                    row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        };
        openSettingsTabFromHash();
        window.addEventListener('hashchange', openSettingsTabFromHash);
    }

    // 8. Test Email Dispatcher
    const sendTestEmailBtn = document.getElementById('readscope-send-test-email-btn');
    const testEmailTypeSelect = document.getElementById('readscope_test_email_type');
    const testEmailInput = document.getElementById('readscope_test_email_recipient');
    const testEmailAlert = document.getElementById('readscope-test-email-alert');

    function performTestEmailSend(btn, email, emailType, nonce) {
        if (!email) {
            alert(t('Please enter an email address.'));
            return;
        }

        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="dashicons dashicons-update spin"></span> ' + t('Sending...');
        if (testEmailAlert) testEmailAlert.style.display = 'none';

        const formData = new FormData();
        formData.append('action', 'readscope_send_test_email');
        formData.append('email', email);
        formData.append('email_type', emailType);
        formData.append('_wpnonce', nonce);

        fetch(ajaxurl, {
            method: 'POST',
            body: formData,
        })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = origHtml;

                if (testEmailAlert) {
                    if (data.success) {
                        testEmailAlert.style.color = '#15803d';
                        testEmailAlert.textContent = `✓ ${data.data ? data.data.message : t('Test email sent!')}`;
                    } else {
                        testEmailAlert.style.color = '#b91c1c';
                        testEmailAlert.textContent = `✕ ${data.data ? data.data.message : t('Failed to send.')}`;
                    }
                    testEmailAlert.style.display = 'block';
                }
            })
            .catch(() => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                if (testEmailAlert) {
                    testEmailAlert.style.color = '#b91c1c';
                    testEmailAlert.innerHTML = '✕ ' + t('Network error while sending test email.');
                    testEmailAlert.style.display = 'block';
                }
            });
    }

    if (sendTestEmailBtn && testEmailInput) {
        sendTestEmailBtn.addEventListener('click', function () {
            const email = testEmailInput.value.trim();
            const emailType = testEmailTypeSelect ? testEmailTypeSelect.value : 'customer_booking_confirmed';
            const nonce = this.dataset.nonce;
            performTestEmailSend(sendTestEmailBtn, email, emailType, nonce);
        });
    }

    document.querySelectorAll('.readscope-send-single-test-email-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const emailType = this.dataset.emailType;
            const nonce = this.dataset.nonce;
            const email = testEmailInput ? testEmailInput.value.trim() : '';
            performTestEmailSend(this, email, emailType, nonce);
        });
    });

    // 8b. Webhook Secret Generator
    const genSecretBtn = document.getElementById('readscope-gen-secret-btn');
    const secretInput = document.getElementById('webhook_secret');
    if (genSecretBtn && secretInput) {
        genSecretBtn.addEventListener('click', function () {
            const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            const random = window.crypto.getRandomValues(new Uint32Array(32));
            let secret = 'sec_trv_';
            for (let i = 0; i < random.length; i++) {
                secret += chars.charAt(random[i] % chars.length);
            }
            secretInput.value = secret;
        });
    }

    // 8c. Test Webhook Dispatcher
    const sendTestWebhookBtn = document.getElementById('readscope-send-test-webhook-btn');
    const webhookUrlInput = document.getElementById('webhook_url');
    const testWebhookAlert = document.getElementById('readscope-test-webhook-alert');

    if (sendTestWebhookBtn && webhookUrlInput) {
        sendTestWebhookBtn.addEventListener('click', function () {
            const url = webhookUrlInput.value.trim();
            const secret = secretInput ? secretInput.value.trim() : '';
            const nonce = this.dataset.nonce;

            if (!url) {
                alert(t('Please enter a Webhook Target URL first.'));
                return;
            }

            sendTestWebhookBtn.dataset.label = sendTestWebhookBtn.dataset.label || sendTestWebhookBtn.innerHTML;
            sendTestWebhookBtn.disabled = true;
            sendTestWebhookBtn.innerHTML = '<span class="dashicons dashicons-update spin"></span> ' + t('Testing...');
            if (testWebhookAlert) testWebhookAlert.style.display = 'none';

            const formData = new FormData();
            formData.append('action', 'readscope_send_test_webhook');
            formData.append('url', url);
            formData.append('secret', secret);
            formData.append('_wpnonce', nonce);

            fetch(ajaxurl, {
                method: 'POST',
                body: formData,
            })
                .then(res => res.json())
                .then(data => {
                    sendTestWebhookBtn.disabled = false;
                    sendTestWebhookBtn.innerHTML = sendTestWebhookBtn.dataset.label;

                    if (testWebhookAlert) {
                        if (data.success) {
                            testWebhookAlert.style.color = '#15803d';
                            testWebhookAlert.textContent = `✓ ${data.data ? data.data.message : t('Webhook test successful!')}`;
                        } else {
                            testWebhookAlert.style.color = '#b91c1c';
                            testWebhookAlert.textContent = `✕ ${data.data ? data.data.message : t('Webhook ping failed.')}`;
                        }
                        testWebhookAlert.style.display = 'block';
                    }
                })
                .catch(() => {
                    sendTestWebhookBtn.disabled = false;
                    sendTestWebhookBtn.innerHTML = sendTestWebhookBtn.dataset.label;
                    if (testWebhookAlert) {
                        testWebhookAlert.style.color = '#b91c1c';
                        testWebhookAlert.innerHTML = '✕ ' + t('Network error while contacting test endpoint.');
                        testWebhookAlert.style.display = 'block';
                    }
                });
        });
    }

    // 9. Booking Details & Activity Timeline Modal
    const timelineModal = document.getElementById('readscope-booking-timeline-modal');
    const logsContainer = document.getElementById('timeline-logs-container');
    const addNoteForm = document.getElementById('readscope-add-note-form');
    let currentTimelineNonce = '';

    document.querySelectorAll('.open-timeline-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            const code = this.dataset.code;
            const name = this.dataset.name;
            const email = this.dataset.email;
            const phone = this.dataset.phone || 'N/A';
            const item = this.dataset.item;
            const amount = this.dataset.amount;
            currentTimelineNonce = this.dataset.nonce;

            if (timelineModal) {
                document.getElementById('timeline-modal-code').textContent = t('Booking #%s', code);
                document.getElementById('timeline-modal-name').textContent = name;
                document.getElementById('timeline-modal-email').textContent = email;
                document.getElementById('timeline-modal-phone').textContent = phone;
                document.getElementById('timeline-modal-item').textContent = item;
                document.getElementById('timeline-modal-amount').textContent = amount;
                document.getElementById('timeline-booking-id').value = id;

                timelineModal.style.display = 'flex';
                fetchTimelineLogs(id, currentTimelineNonce);
            }
        });
    });

    if (timelineModal) {
        timelineModal.querySelectorAll('.close-modal-btn, .modal-overlay').forEach(el => {
            el.addEventListener('click', function () {
                timelineModal.style.display = 'none';
            });
        });
    }

    function fetchTimelineLogs(bookingId, nonce) {
        if (!logsContainer) return;
        logsContainer.innerHTML = '<div class="timeline-loading" style="text-align:center; color:#64748b; padding:10px;"><span class="dashicons dashicons-update spin"></span> ' + t('Loading activity logs...') + '</div>';

        const formData = new FormData();
        formData.append('action', 'readscope_get_booking_timeline');
        formData.append('booking_id', bookingId);
        formData.append('_wpnonce', nonce);

        fetch(ajaxurl, {
            method: 'POST',
            body: formData,
        })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.data) {
                    logsContainer.innerHTML = data.data.html;
                } else {
                    logsContainer.innerHTML = '<div style="color:#ef4444; padding:8px;">' + t('Failed to load logs.') + '</div>';
                }
            })
            .catch(() => {
                logsContainer.innerHTML = '<div style="color:#ef4444; padding:8px;">' + t('Failed to load logs.') + '</div>';
            });
    }

    if (addNoteForm) {
        addNoteForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const noteInput = document.getElementById('internal-note-text');
            const bookingId = document.getElementById('timeline-booking-id').value;
            const submitBtn = document.getElementById('add-note-submit-btn');

            if (!noteInput || !noteInput.value.trim()) return;

            const buttonHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.textContent = t('Adding...');

            const formData = new FormData();
            formData.append('action', 'readscope_add_booking_note');
            formData.append('booking_id', bookingId);
            formData.append('note', noteInput.value.trim());
            formData.append('_wpnonce', currentTimelineNonce);

            fetch(ajaxurl, {
                method: 'POST',
                body: formData,
            })
                .then(res => res.json())
                .then(data => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = buttonHtml;

                    if (data.success) {
                        noteInput.value = '';
                        fetchTimelineLogs(bookingId, currentTimelineNonce);
                    } else {
                        alert(data.data ? data.data.message : t('Error recording note.'));
                    }
                })
                .catch(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = buttonHtml;
                    alert(t('Network error while adding note.'));
                });
        });
    }

    // 10. Privacy & GDPR Retention Dry-Run Button
    const retentionDryRunBtn = document.getElementById('readscope-retention-dry-run-btn');
    const retentionDryRunResult = document.getElementById('readscope-retention-dry-run-result');

    if (retentionDryRunBtn && retentionDryRunResult) {
        retentionDryRunBtn.addEventListener('click', function () {
            const nonce = this.dataset.nonce || (window.readscopeAdminConfig ? window.readscopeAdminConfig.nonce : '');
            retentionDryRunBtn.dataset.label = retentionDryRunBtn.dataset.label || retentionDryRunBtn.textContent;
            retentionDryRunBtn.disabled = true;
            retentionDryRunBtn.textContent = t('Calculating...');
            retentionDryRunResult.style.display = 'none';

            const formData = new FormData();
            formData.append('action', 'readscope_retention_dry_run');
            formData.append('nonce', nonce);

            fetch(ajaxurl, {
                method: 'POST',
                body: formData,
            })
                .then(res => res.json())
                .then(data => {
                    retentionDryRunBtn.disabled = false;
                    retentionDryRunBtn.textContent = retentionDryRunBtn.dataset.label;

                    if (data.success && data.data) {
                        retentionDryRunResult.style.color = '#0f766e';
                        const scanLabel = document.createElement('strong');
                        scanLabel.textContent = t('Dry-Run Scan Results:');
                        retentionDryRunResult.replaceChildren(
                            scanLabel,
                            document.createTextNode(' ' + t('%1$s completed or cancelled booking(s) can be anonymized, and %2$s inquiries can be deleted.', Number(data.data.bookings_to_anonymize), Number(data.data.inquiries_to_delete)))
                        );
                        retentionDryRunResult.style.display = 'block';
                    } else {
                        retentionDryRunResult.style.color = '#b91c1c';
                        retentionDryRunResult.textContent = t('Failed to calculate retention counts.');
                        retentionDryRunResult.style.display = 'block';
                    }
                })
                .catch(() => {
                    retentionDryRunBtn.disabled = false;
                    retentionDryRunBtn.textContent = retentionDryRunBtn.dataset.label;
                    retentionDryRunResult.style.color = '#b91c1c';
                    retentionDryRunResult.textContent = t('Network error during dry-run scan.');
                    retentionDryRunResult.style.display = 'block';
                });
        });
    }

    // 10. Export Bookings & Reporting Modal Management
    const exportModal = document.getElementById('readscope-export-modal');
    const openExportBtns = document.querySelectorAll('.readscope-open-export-modal-btn');
    const exportForm = document.getElementById('readscope-export-form');

    if (exportModal && exportForm) {
        function openExportDialog(btn) {
            exportModal.style.display = 'flex';

            // Pre-select status and search if provided by button dataset
            if (btn && btn.dataset) {
                if (btn.dataset.status && btn.dataset.status !== 'all') {
                    const statusSelect = document.getElementById('export_status');
                    if (statusSelect) statusSelect.value = btn.dataset.status;
                }
                if (btn.dataset.search) {
                    const searchInput = document.getElementById('export_search');
                    if (searchInput) searchInput.value = btn.dataset.search;
                }
            }

            fetchExportPreview();
        }

        function closeExportDialog() {
            exportModal.style.display = 'none';
        }

        openExportBtns.forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                openExportDialog(btn);
            });
        });

        exportModal.querySelectorAll('.close-modal-btn, .modal-overlay').forEach(el => {
            el.addEventListener('click', closeExportDialog);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && exportModal.style.display === 'flex') {
                closeExportDialog();
            }
        });

        // Quick Date Preset Buttons
        const presetBtns = exportModal.querySelectorAll('.export-preset-btn');
        const startDateInput = document.getElementById('export_start_date');
        const endDateInput = document.getElementById('export_end_date');

        function formatDateIso(d) {
            const year = d.getFullYear();
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        presetBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                presetBtns.forEach(b => b.classList.remove('active', 'button-primary'));
                this.classList.add('active', 'button-primary');

                const range = this.dataset.range;
                const now = new Date();

                if (range === 'all') {
                    if (startDateInput) startDateInput.value = '';
                    if (endDateInput) endDateInput.value = '';
                } else if (range === 'today') {
                    const todayStr = formatDateIso(now);
                    if (startDateInput) startDateInput.value = todayStr;
                    if (endDateInput) endDateInput.value = todayStr;
                } else if (range === '7days') {
                    const past = new Date(now);
                    past.setDate(past.getDate() - 7);
                    if (startDateInput) startDateInput.value = formatDateIso(past);
                    if (endDateInput) endDateInput.value = formatDateIso(now);
                } else if (range === 'this_month') {
                    const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
                    const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                    if (startDateInput) startDateInput.value = formatDateIso(firstDay);
                    if (endDateInput) endDateInput.value = formatDateIso(lastDay);
                } else if (range === 'last_month') {
                    const firstDayPrev = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                    const lastDayPrev = new Date(now.getFullYear(), now.getMonth(), 0);
                    if (startDateInput) startDateInput.value = formatDateIso(firstDayPrev);
                    if (endDateInput) endDateInput.value = formatDateIso(lastDayPrev);
                } else if (range === 'custom') {
                    if (startDateInput) startDateInput.focus();
                }

                fetchExportPreview();
            });
        });

        // Live preview calculation on filter changes
        let previewTimer = null;
        function debouncedPreview() {
            clearTimeout(previewTimer);
            previewTimer = setTimeout(fetchExportPreview, 250);
        }

        const previewCountEl = document.getElementById('export-preview-count');
        const previewRevenueEl = document.getElementById('export-preview-revenue');

        function fetchExportPreview() {
            if (!previewCountEl || !previewRevenueEl) return;

            const nonce = (window.readscopeAdminConfig && window.readscopeAdminConfig.nonce)
                ? window.readscopeAdminConfig.nonce
                : (document.getElementById('readscope_admin_nonce_val') ? document.getElementById('readscope_admin_nonce_val').value : '');

            const status = document.getElementById('export_status')?.value || 'all';
            const paymentStatus = document.getElementById('export_payment_status')?.value || 'all';
            const dateType = document.getElementById('export_date_type')?.value || 'booking_date';
            const startDate = startDateInput?.value || '';
            const endDate = endDateInput?.value || '';
            const itemId = document.getElementById('export_item_id')?.value || '0';
            const search = document.getElementById('export_search')?.value || '';

            previewCountEl.textContent = '...';
            previewRevenueEl.textContent = '...';

            const formData = new FormData();
            formData.append('action', 'readscope_get_export_preview');
            formData.append('nonce', nonce);
            formData.append('status', status);
            formData.append('payment_status', paymentStatus);
            formData.append('date_type', dateType);
            formData.append('start_date', startDate);
            formData.append('end_date', endDate);
            formData.append('item_id', itemId);
            formData.append('s', search);

            fetch(ajaxurl, {
                method: 'POST',
                body: formData,
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data) {
                        previewCountEl.textContent = Number(data.data.count).toLocaleString();
                        previewRevenueEl.textContent = data.data.formatted_total || money(data.data.total_amount);
                    } else {
                        previewCountEl.textContent = '0';
                        previewRevenueEl.textContent = money(0);
                    }
                })
                .catch(() => {
                    previewCountEl.textContent = '—';
                    previewRevenueEl.textContent = '—';
                });
        }

        exportForm.querySelectorAll('input, select').forEach(field => {
            field.addEventListener('change', debouncedPreview);
            if (field.type === 'text') {
                field.addEventListener('input', debouncedPreview);
            }
        });
    }

    // 16. Admin Record Payment Modal Handler
    const paymentModal = document.getElementById('readscope-record-payment-modal');
    const paymentForm = document.getElementById('readscope-record-payment-form');
    if (paymentModal && paymentForm) {
        const bIdInput = document.getElementById('payment-modal-booking-id');
        const bNonceInput = document.getElementById('payment-modal-nonce');
        const bCodeSpan = document.getElementById('payment-modal-booking-code');
        const bCustomerEl = document.getElementById('payment-modal-customer');
        const bTotalEl = document.getElementById('payment-modal-total');
        const bPaidEl = document.getElementById('payment-modal-already-paid');
        const bDueEl = document.getElementById('payment-modal-due');
        const amountInput = document.getElementById('payment-amount');
        const statusSelect = document.getElementById('payment-status-select');
        const methodSelect = document.getElementById('payment-method-select');
        const txnIdInput = document.getElementById('payment-txn-id');
        const autoConfirmWrap = document.getElementById('payment-auto-confirm-wrap');
        const autoConfirmCheck = document.getElementById('payment-auto-confirm');
        const alertBox = document.getElementById('payment-modal-alert');
        const submitBtn = document.getElementById('readscope-submit-payment-btn');

        document.querySelectorAll('.readscope-open-payment-modal-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const bookingId = this.dataset.id;
                const bookingCode = this.dataset.code;
                const customer = this.dataset.customer;
                const total = parseFloat(this.dataset.total) || 0;
                const paid = parseFloat(this.dataset.paid) || 0;
                const due = this.dataset.due !== undefined && this.dataset.due !== '' ? Math.max(0, parseFloat(this.dataset.due) || 0) : Math.max(0, total - paid);
                const paymentStatus = this.dataset.paymentStatus || 'pending';
                const paymentMethod = this.dataset.paymentMethod || 'bank_transfer';
                const txnId = this.dataset.transactionId || '';
                const bookingStatus = this.dataset.bookingStatus || 'pending';
                const nonce = this.dataset.nonce || '';

                bIdInput.value = bookingId;
                bNonceInput.value = nonce;
                bCodeSpan.textContent = '#' + bookingCode;
                bCustomerEl.textContent = customer || '—';
                bTotalEl.textContent = money(total);
                bPaidEl.textContent = money(paid);
                bDueEl.textContent = money(due);

                // What is still due. A fully paid booking has nothing left to record.
                amountInput.value = due.toFixed(2);
                paymentModal.dataset.paid = paid.toFixed(2);
                paymentModal.dataset.due = due.toFixed(2);
                statusSelect.value = due <= 0 ? 'paid' : (paid > 0 ? 'partially_paid' : 'paid');
                methodSelect.value = (paymentMethod && methodSelect.querySelector(`option[value="${paymentMethod}"]`)) ? paymentMethod : 'bank_transfer';
                txnIdInput.value = txnId;

                if (autoConfirmWrap) {
                    autoConfirmWrap.style.display = (bookingStatus === 'pending') ? 'block' : 'none';
                    if (autoConfirmCheck) autoConfirmCheck.checked = (bookingStatus === 'pending');
                }

                if (alertBox) {
                    alertBox.style.display = 'none';
                    alertBox.textContent = '';
                }

                paymentModal.style.display = 'block';
            });
        });

        // A refund gives money back, so it starts from what was paid.
        statusSelect.addEventListener('change', function () {
            amountInput.value = (this.value === 'refunded' ? paymentModal.dataset.paid : paymentModal.dataset.due) || '0.00';
        });

        // Close modal buttons & background overlay
        paymentModal.querySelectorAll('.close-modal-btn, .readscope-modal-overlay').forEach(el => {
            el.addEventListener('click', () => {
                paymentModal.style.display = 'none';
            });
        });

        // Submit Payment Record via AJAX
        paymentForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!bIdInput.value) return;

            const buttonHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.textContent = t('Saving...');
            if (alertBox) alertBox.style.display = 'none';

            const formData = new FormData(paymentForm);
            formData.append('action', 'readscope_record_payment');

            fetch(ajaxurl, {
                method: 'POST',
                body: formData,
            })
                .then(res => res.json())
                .then(data => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = buttonHtml;

                    if (data.success) {
                        if (alertBox) {
                            alertBox.style.display = 'block';
                            alertBox.style.background = '#dcfce7';
                            alertBox.style.color = '#15803d';
                            alertBox.textContent = data.data.message || t('Payment updated successfully!');
                        }
                        setTimeout(() => {
                            window.location.reload();
                        }, 800);
                    } else {
                        if (alertBox) {
                            alertBox.style.display = 'block';
                            alertBox.style.background = '#fee2e2';
                            alertBox.style.color = '#991b1b';
                            alertBox.textContent = data.data?.message || t('Failed to update payment.');
                        }
                    }
                })
                .catch(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = buttonHtml;
                    if (alertBox) {
                        alertBox.style.display = 'block';
                        alertBox.style.background = '#fee2e2';
                        alertBox.style.color = '#991b1b';
                        alertBox.textContent = t('Connection error. Please try again.');
                    }
                });
        });
    }
});

