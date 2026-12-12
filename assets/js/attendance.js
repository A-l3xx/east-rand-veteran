(() => {
    'use strict';

    const ready = () => {
        document.querySelectorAll('[data-erv-qr]').forEach((node) => {
            const value = node.getAttribute('data-erv-qr') || '';
            if (!value || !window.ERVQRCode) return;
            try {
                window.ERVQRCode.render(node, value, { label: 'East Rand Veteran attendance check-in QR code' });
            } catch (error) {
                console.error('Attendance QR generation failed', error);
                node.innerHTML = '<small>QR could not be generated. Use the attendance code instead.</small>';
            }
        });

        document.querySelectorAll('[data-auto-attendance-code]').forEach((form) => {
            const input = form.querySelector('input[name="checkin_code"]');
            if (!input) return;

            input.addEventListener('input', () => {
                const normalized = input.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 6);
                if (input.value !== normalized) input.value = normalized;
                if (normalized.length === 6 && form.dataset.submitting !== '1') {
                    form.dataset.submitting = '1';
                    if (typeof form.requestSubmit === 'function') form.requestSubmit();
                    else form.submit();
                }
            });
        });

        const qrCheckinForm = document.querySelector('[data-auto-qr-checkin]');
        if (qrCheckinForm && qrCheckinForm.dataset.submitting !== '1') {
            qrCheckinForm.dataset.submitting = '1';
            window.setTimeout(() => {
                if (typeof qrCheckinForm.requestSubmit === 'function') qrCheckinForm.requestSubmit();
                else qrCheckinForm.submit();
            }, 120);
        }


        const registerRows = Array.from(document.querySelectorAll('[data-register-row]'));
        const registerSearch = document.querySelector('[data-register-search]');
        const registerStatusFilter = document.querySelector('[data-register-status-filter]');
        const registerReset = document.querySelector('[data-register-reset]');
        const registerVisibleCount = document.querySelector('[data-register-visible-count]');
        const registerNoResults = document.querySelector('[data-register-no-results]');

        const applyRegisterFilters = () => {
            if (!registerRows.length) return;

            const query = (registerSearch?.value || '').trim().toLowerCase();
            const status = registerStatusFilter?.value || 'all';
            let visible = 0;

            registerRows.forEach((row) => {
                const searchText = (row.getAttribute('data-register-search-text') || '').toLowerCase();
                const rowStatus = row.getAttribute('data-register-status') || 'missing';
                const matchesSearch = query === '' || searchText.includes(query);
                const matchesStatus = status === 'all' || rowStatus === status;
                const show = matchesSearch && matchesStatus;
                row.hidden = !show;
                if (show) visible += 1;
            });

            if (registerVisibleCount) registerVisibleCount.textContent = String(visible);
            if (registerNoResults) registerNoResults.hidden = visible !== 0;
        };

        registerSearch?.addEventListener('input', applyRegisterFilters);
        registerStatusFilter?.addEventListener('change', applyRegisterFilters);
        registerReset?.addEventListener('click', () => {
            if (registerSearch) registerSearch.value = '';
            if (registerStatusFilter) registerStatusFilter.value = 'all';
            applyRegisterFilters();
            registerSearch?.focus();
        });
        applyRegisterFilters();

        const liveRegister = document.querySelector('[data-live-attendance-register]');
        if (liveRegister) {
            const endpoint = liveRegister.getAttribute('data-live-endpoint') || '';
            const indicator = liveRegister.querySelector('[data-live-indicator]');
            const updatedNode = liveRegister.querySelector('[data-live-updated]');
            const missingNote = document.querySelector('[data-live-missing-note]');
            const missingCopy = document.querySelector('[data-live-missing-copy]');
            const countNodes = {};
            liveRegister.querySelectorAll('[data-live-count]').forEach((node) => {
                countNodes[node.getAttribute('data-live-count')] = node;
            });

            const rowState = new Map();
            document.querySelectorAll('[data-attendance-user-id]').forEach((row) => {
                const id = row.getAttribute('data-attendance-user-id');
                const statusNode = row.querySelector('[data-live-status]');
                rowState.set(id, statusNode ? statusNode.textContent.trim().toLowerCase() : 'missing');
                const select = row.querySelector('[data-manual-attendance-status]');
                const note = row.querySelector('[data-manual-attendance-note]');
                if (select) select.addEventListener('change', () => { select.dataset.dirty = '1'; });
                if (note) note.addEventListener('input', () => { note.dataset.dirty = '1'; });
            });

            let liveTimer = null;
            let polling = false;

            const setIndicator = (mode, label) => {
                if (!indicator) return;
                indicator.classList.remove('paused', 'error');
                if (mode) indicator.classList.add(mode);
                indicator.textContent = label;
            };

            const updateLiveRegister = async () => {
                if (!endpoint || polling || document.hidden) return;
                polling = true;
                try {
                    const response = await fetch(endpoint, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store'
                    });
                    const data = await response.json();
                    if (!response.ok || !data.ok) throw new Error(data.message || 'Could not refresh attendance.');

                    if (data.session && data.session.status !== 'active') {
                        window.location.reload();
                        return;
                    }

                    ['early', 'late', 'absent', 'excused', 'missing'].forEach((key) => {
                        if (countNodes[key] && data.counts && Object.prototype.hasOwnProperty.call(data.counts, key)) {
                            countNodes[key].textContent = String(data.counts[key]);
                        }
                    });

                    const missing = data.counts ? Number(data.counts.missing || 0) : 0;
                    if (missingNote) missingNote.hidden = missing === 0;
                    if (missingCopy) {
                        missingCopy.textContent = `${missing} eligible ${missing === 1 ? 'person has' : 'people have'} no attendance status.`;
                    }

                    document.querySelectorAll('[data-attendance-user-id]').forEach((row) => {
                        const id = row.getAttribute('data-attendance-user-id');
                        const record = data.records ? data.records[id] : null;
                        const nextStatus = record ? record.status : 'missing';
                        const previousStatus = rowState.get(id) || 'missing';
                        const statusNode = row.querySelector('[data-live-status]');
                        const sourceNode = row.querySelector('[data-live-source]');
                        const timeNode = row.querySelector('[data-live-time]');
                        const select = row.querySelector('[data-manual-attendance-status]');
                        const note = row.querySelector('[data-manual-attendance-note]');

                        if (statusNode) {
                            statusNode.classList.remove('green', 'amber', 'red');
                            if (nextStatus === 'missing') {
                                statusNode.classList.add('amber');
                                statusNode.textContent = 'Missing';
                            } else {
                                if (record.class) statusNode.classList.add(record.class);
                                statusNode.textContent = record.label || nextStatus;
                            }
                        }
                        if (sourceNode) sourceNode.textContent = record ? (record.source || 'Self') : 'Not checked in';
                        if (timeNode) timeNode.textContent = record && record.checked_in_at ? record.checked_in_at : '—';
                        if (select && select.dataset.dirty !== '1') {
                            select.value = record && ['early','late','absent','excused'].includes(nextStatus) ? nextStatus : '';
                        }
                        if (note && note.dataset.dirty !== '1' && record) note.value = record.note || '';

                        if (previousStatus !== nextStatus && nextStatus !== 'missing') {
                            row.classList.remove('erv-live-row-flash');
                            void row.offsetWidth;
                            row.classList.add('erv-live-row-flash');
                        }
                        row.setAttribute('data-register-status', nextStatus);
                        rowState.set(id, nextStatus);
                    });

                    applyRegisterFilters();
                    setIndicator('', '● Live');
                    if (updatedNode) {
                        const now = new Date();
                        updatedNode.textContent = `Updated ${now.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit', second: '2-digit'})}`;
                    }
                } catch (error) {
                    console.error('Live attendance refresh failed', error);
                    setIndicator('error', '● Reconnecting');
                    if (updatedNode) updatedNode.textContent = 'Live refresh temporarily unavailable';
                } finally {
                    polling = false;
                }
            };

            const scheduleLiveRegister = () => {
                if (liveTimer) window.clearInterval(liveTimer);
                liveTimer = window.setInterval(updateLiveRegister, 3000);
            };

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    setIndicator('paused', '● Paused');
                } else {
                    applyRegisterFilters();
                    setIndicator('', '● Live');
                    updateLiveRegister();
                }
            });

            updateLiveRegister();
            scheduleLiveRegister();
        }

        document.addEventListener('click', async (event) => {
            const copyButton = event.target.closest('[data-copy-value], [data-copy-target]');
            if (copyButton) {
                const directValue = copyButton.getAttribute('data-copy-value');
                const targetId = copyButton.getAttribute('data-copy-target');
                let value = directValue || '';
                if (!value && targetId) {
                    const target = document.getElementById(targetId);
                    value = target ? ('value' in target ? target.value : target.textContent || '') : '';
                }
                if (!value) return;

                const original = copyButton.textContent;
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(value);
                    } else {
                        const helper = document.createElement('textarea');
                        helper.value = value;
                        helper.setAttribute('readonly', '');
                        helper.style.position = 'fixed';
                        helper.style.opacity = '0';
                        document.body.appendChild(helper);
                        helper.select();
                        document.execCommand('copy');
                        helper.remove();
                    }
                    copyButton.textContent = 'Copied';
                } catch (error) {
                    console.error('Copy failed', error);
                    copyButton.textContent = 'Copy failed';
                }
                setTimeout(() => { copyButton.textContent = original; }, 1400);
                return;
            }

            const downloadButton = event.target.closest('[data-download-qr]');
            if (downloadButton && window.ERVQRCode) {
                const targetId = downloadButton.getAttribute('data-download-qr');
                const target = targetId ? document.getElementById(targetId) : null;
                const filename = downloadButton.getAttribute('data-download-name') || 'attendance-qr.svg';
                window.ERVQRCode.download(target, filename);
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ready, { once: true });
    } else {
        ready();
    }
})();
