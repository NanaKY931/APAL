/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 65% | Independent Student Contribution: 35% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Frontend validation, SweetAlert2 wrapper, Design-Build budget/schedule estimator, and AJAX slot & stay availability checks.
 *   - Why AI Was Used: To deliver responsive real-time feedback across both commercial streams without redundant full-page reloads.
 *   - Implications of Using AI: Relies on dynamic data-*-url attributes rendered by PHP appUrl() so AJAX calls never hardcode hostnames.
 *
 * Independent Student Contribution:
 *   - Estimator formula logic, consultation slot locking, and short-stay date validation.
 *   - Why Handled Independently: Built to fulfill AJAX interactivity, validation, and SweetAlert2 testing requirements.
 * ============================================================================
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Safe SweetAlert2 Helper
    window.notifyUser = function (icon, title, text) {
        if (typeof window.Swal !== 'undefined') {
            return window.Swal.fire({
                icon: icon || 'info',
                title: title || 'Notice',
                text: text || '',
                confirmButtonColor: '#0f172a'
            });
        } else {
            alert((title ? title + ': ' : '') + (text || ''));
            return Promise.resolve();
        }
    };

    if (window.__APAL_FLASH__) {
        const f = window.__APAL_FLASH__;
        window.notifyUser(f.icon, f.title, f.text);
    }

    // 2. Responsive Navigation Toggle
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            const expanded = navMenu.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        });
    }

    // 3. Automatic Whitespace Cleaning
    document.querySelectorAll('input[data-clean="true"], textarea[data-clean="true"]').forEach((field) => {
        field.addEventListener('blur', () => {
            field.value = field.value.trim().replace(/\s+/g, ' ');
        });
    });

    // 4. One-Door Portal Tab Switcher
    const tabs = document.querySelectorAll('[data-auth-tab]');
    const panes = document.querySelectorAll('[data-auth-pane]');
    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.getAttribute('data-auth-tab');
            tabs.forEach((t) => t.classList.toggle('active', t === tab));
            panes.forEach((p) => {
                p.style.display = p.getAttribute('data-auth-pane') === target ? 'block' : 'none';
            });
        });
    });

    // 5. Password Strength Meter
    const regPassword = document.getElementById('reg_password');
    const pwBar = document.getElementById('pwStrengthBar');
    const pwLabel = document.getElementById('pwStrengthLabel');

    function evaluatePasswordStrength(pw) {
        let score = 0;
        if (pw.length >= 8) score++;
        if (/[A-Z]/.test(pw)) score++;
        if (/[a-z]/.test(pw)) score++;
        if (/\d/.test(pw)) score++;
        if (/[^a-zA-Z\d]/.test(pw)) score++;
        return score;
    }

    if (regPassword && pwBar && pwLabel) {
        regPassword.addEventListener('input', () => {
            const score = evaluatePasswordStrength(regPassword.value);
            const widths = ['0%', '20%', '45%', '70%', '88%', '100%'];
            const colors = ['#b91c1c', '#b91c1c', '#d97706', '#eab308', '#16a34a', '#15803d'];
            const labels = [
                'Enter at least 8 characters with uppercase, lowercase, number & symbol',
                'Very Weak — add uppercase, numbers & special symbols',
                'Weak — keep adding character variety',
                'Fair — almost meets security policy',
                'Good — 1 requirement remaining',
                'Strong Password — Meets APAL Security Policy'
            ];
            pwBar.style.width = widths[score];
            pwBar.style.background = colors[score];
            pwLabel.textContent = labels[score];
        });
    }

    // 6. Demo Credential Quick-Fill
    document.querySelectorAll('[data-fill-email]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const emailInput = document.getElementById('login_email');
            const pwInput = document.getElementById('login_password');
            if (emailInput && pwInput) {
                emailInput.value = btn.getAttribute('data-fill-email');
                pwInput.value = btn.getAttribute('data-fill-pass');
                window.notifyUser('info', 'Demo Credentials Loaded', 'Click "Sign In to Portal" to enter.');
            }
        });
    });

    // 7. Stream 1: Interactive Design-Build Cost & Timeline Estimator
    const estPrototype = document.getElementById('estPrototype');
    const estTier = document.getElementById('estTier');
    const estFrequency = document.getElementById('estFrequency');
    const estTotalDisplay = document.getElementById('estTotalDisplay');
    const estBreakdownDisplay = document.getElementById('estBreakdownDisplay');

    function updateBuildEstimator() {
        if (!estPrototype || !estTier || !estFrequency || !estTotalDisplay || !estBreakdownDisplay) return;
        const selectedOpt = estPrototype.options[estPrototype.selectedIndex];
        const baseCost = parseFloat(selectedOpt.value || '0');
        const months = parseInt(selectedOpt.getAttribute('data-months') || '6', 10);
        const multiplier = parseFloat(estTier.value || '1');
        const installments = parseInt(estFrequency.value || '4', 10);

        const total = baseCost * multiplier;
        const perInstallment = total / installments;

        estTotalDisplay.textContent = 'GH₵ ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        estBreakdownDisplay.textContent = `${months} Months Build • ~GH₵ ${perInstallment.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} / installment`;
    }

    if (estPrototype && estTier && estFrequency) {
        estPrototype.addEventListener('change', updateBuildEstimator);
        estTier.addEventListener('change', updateBuildEstimator);
        estFrequency.addEventListener('change', updateBuildEstimator);
        updateBuildEstimator();
    }

    // Pre-select prototype in consultation dropdown when clicking "Book Consultation" on a card
    document.querySelectorAll('[data-select-package]').forEach((link) => {
        link.addEventListener('click', () => {
            const pkgId = link.getAttribute('data-select-package');
            const selectEl = document.getElementById('consult_package');
            if (selectEl && pkgId) {
                selectEl.value = pkgId;
            }
        });
    });

    // 8. Stream 1: AJAX Consultation Slot Availability Checker
    const consultDateInput = document.getElementById('consult_date');
    const consultSlotSelect = document.getElementById('consult_slot');
    const slotStatusHint = document.getElementById('slotStatusHint');

    if (consultDateInput && consultSlotSelect) {
        consultDateInput.addEventListener('change', async () => {
            const chosenDate = consultDateInput.value;
            const slotsUrl = consultDateInput.getAttribute('data-slots-url');
            if (!chosenDate || !slotsUrl) return;

            try {
                const res = await fetch(`${slotsUrl}&date=${encodeURIComponent(chosenDate)}`);
                const data = await res.json();
                if (data.ok && Array.isArray(data.booked_slots)) {
                    let availableCount = 0;
                    Array.from(consultSlotSelect.options).forEach((opt) => {
                        const isBooked = data.booked_slots.includes(opt.value);
                        opt.disabled = isBooked;
                        opt.textContent = isBooked ? `${opt.value} (Booked)` : opt.value;
                        if (!isBooked) availableCount++;
                    });
                    if (slotStatusHint) {
                        slotStatusHint.textContent = availableCount > 0
                            ? `${availableCount} architect consultation slot(s) available on ${chosenDate}.`
                            : `All slots on ${chosenDate} are booked. Please choose another date.`;
                        slotStatusHint.style.color = availableCount > 0 ? '#15803d' : '#b91c1c';
                    }
                }
            } catch (err) {
                console.error('Slot check failed:', err);
            }
        });
    }

    // 9. Stream 2: AJAX Real-Time APAL Stays Availability & Rate Calculator
    document.querySelectorAll('.stay-booking-form').forEach((form) => {
        const checkInEl = form.querySelector('.stay-checkin');
        const checkOutEl = form.querySelector('.stay-checkout');
        const guestsEl = form.querySelector('.stay-guests');
        const statusBox = form.querySelector('.stay-status-box');
        const submitBtn = form.querySelector('.stay-submit-btn');
        const checkUrl = form.getAttribute('data-check-url');
        const propertyId = form.getAttribute('data-property-id');

        async function verifyStayAvailability() {
            const cin = checkInEl?.value || '';
            const cout = checkOutEl?.value || '';
            const guests = guestsEl?.value || '1';

            if (!cin || !cout) return;

            if (cout <= cin) {
                statusBox.textContent = 'Check-out date must be after check-in date.';
                statusBox.style.background = '#fee2e2';
                statusBox.style.color = '#b91c1c';
                submitBtn.disabled = true;
                return;
            }

            statusBox.textContent = 'Checking real-time calendar availability...';
            statusBox.style.background = '#f1f5f9';
            statusBox.style.color = '#334155';

            try {
                const url = `${checkUrl}&property_id=${encodeURIComponent(propertyId)}&check_in=${encodeURIComponent(cin)}&check_out=${encodeURIComponent(cout)}&guests=${encodeURIComponent(guests)}`;
                const res = await fetch(url);
                const data = await res.json();

                if (data.ok && data.available) {
                    statusBox.textContent = data.message;
                    statusBox.style.background = '#dcfce7';
                    statusBox.style.color = '#15803d';
                    submitBtn.disabled = false;
                    form.dataset.dateValid = 'true';
                } else {
                    statusBox.textContent = data.message || 'Selected dates are unavailable.';
                    statusBox.style.background = '#fee2e2';
                    statusBox.style.color = '#b91c1c';
                    submitBtn.disabled = true;
                    form.dataset.dateValid = 'false';
                }
            } catch (err) {
                statusBox.textContent = 'Could not verify availability. Please retry.';
                statusBox.style.background = '#fef3c7';
                statusBox.style.color = '#b45309';
            }
        }

        [checkInEl, checkOutEl, guestsEl].forEach((input) => {
            if (input) input.addEventListener('change', verifyStayAvailability);
        });
    });

    // 10. Unified Frontend Form Validation & Double-Submit Lock
    document.querySelectorAll('form[data-validate="true"]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.submitting === 'true') {
                e.preventDefault();
                return;
            }

            form.querySelectorAll('input[data-clean="true"], textarea[data-clean="true"]').forEach((el) => {
                el.value = el.value.trim().replace(/\s+/g, ' ');
            });

            const formType = form.getAttribute('data-form-type') || '';

            if (formType === 'login') {
                const email = (form.querySelector('[name="email"]')?.value || '').trim();
                const pw = form.querySelector('[name="password"]')?.value || '';
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || pw.length === 0) {
                    e.preventDefault();
                    window.notifyUser('error', 'Check Your Inputs', 'Please enter a valid email address and your password.');
                    return;
                }
            }

            if (formType === 'register') {
                const fullName = (form.querySelector('[name="full_name"]')?.value || '').trim();
                const email = (form.querySelector('[name="email"]')?.value || '').trim();
                const phone = (form.querySelector('[name="phone"]')?.value || '').replace(/[\s\-\(\)]/g, '');
                const pw = form.querySelector('[name="password"]')?.value || '';
                const confirmPw = form.querySelector('[name="confirm_password"]')?.value || '';

                if (fullName.length < 3) {
                    e.preventDefault();
                    window.notifyUser('error', 'Full Name Required', 'Please enter your full name (at least 3 characters).');
                    return;
                }
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    e.preventDefault();
                    window.notifyUser('error', 'Invalid Email', 'Please enter a valid email address.');
                    return;
                }
                if (!/^(\+?[1-9]\d{7,14}|0\d{9})$/.test(phone)) {
                    e.preventDefault();
                    window.notifyUser('error', 'Invalid Phone Number', 'Enter a valid Ghana or international number (e.g., +233244123456).');
                    return;
                }
                if (evaluatePasswordStrength(pw) < 5) {
                    e.preventDefault();
                    window.notifyUser('error', 'Weak Password', 'Password must be at least 8 characters with uppercase, lowercase, number, and special character.');
                    return;
                }
                if (pw !== confirmPw) {
                    e.preventDefault();
                    window.notifyUser('error', 'Passwords Do Not Match', 'Please ensure both password fields match exactly.');
                    return;
                }
            }

            if (formType === 'consultation') {
                const dt = form.querySelector('[name="scheduled_date"]')?.value || '';
                const loc = (form.querySelector('[name="plot_location"]')?.value || '').trim();
                if (!dt || loc.length < 3) {
                    e.preventDefault();
                    window.notifyUser('error', 'Missing Consultation Details', 'Please choose a future consultation date and specify your target plot location.');
                    return;
                }
            }

            if (formType === 'stay_booking') {
                const cin = form.querySelector('[name="check_in"]')?.value || '';
                const cout = form.querySelector('[name="check_out"]')?.value || '';
                if (!cin || !cout || cout <= cin || form.dataset.dateValid === 'false') {
                    e.preventDefault();
                    window.notifyUser('error', 'Invalid Stay Dates', 'Please select available check-in and check-out dates before reserving.');
                    return;
                }
            }


            if (formType === 'contact_inquiry') {
                const name = (form.querySelector('[name="sender_name"]')?.value || '').trim();
                const email = (form.querySelector('[name="sender_email"]')?.value || '').trim();
                const subject = (form.querySelector('[name="subject"]')?.value || '').trim();
                const msg = (form.querySelector('[name="message"]')?.value || '').trim();
                if (name.length < 3 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || subject.length < 4 || msg.length < 10) {
                    e.preventDefault();
                    window.notifyUser('error', 'Check Inquiry Fields', 'Please provide your name, a valid email, a subject, and a message (min. 10 characters).');
                    return;
                }
            }

            form.dataset.submitting = 'true';
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Processing...';
            }
        });
    });

    // 11. Blueprint Lightbox Viewer (Full-Resolution Architectural Sheet Inspection)
    const blueprintTriggers = document.querySelectorAll('[data-blueprint-src]');
    if (blueprintTriggers.length > 0) {
        const modal = document.createElement('div');
        modal.className = 'blueprint-modal';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-hidden', 'true');
        modal.innerHTML = `
            <div class="blueprint-modal-dialog">
                <div class="blueprint-modal-header">
                    <span class="blueprint-modal-title">Architectural Blueprint</span>
                    <button type="button" class="blueprint-modal-close" aria-label="Close blueprint viewer">Close &times;</button>
                </div>
                <div class="blueprint-modal-body">
                    <img src="" alt="">
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        const modalTitle = modal.querySelector('.blueprint-modal-title');
        const modalImg = modal.querySelector('.blueprint-modal-body img');
        const closeBtn = modal.querySelector('.blueprint-modal-close');

        function closeBlueprintModal() {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            modalImg.src = '';
        }

        function openBlueprintModal(trigger) {
            const src = trigger.getAttribute('data-blueprint-src');
            const title = trigger.getAttribute('data-blueprint-title') || 'Architectural Blueprint';
            if (!src) return;
            modalTitle.textContent = title;
            modalImg.src = src;
            modalImg.alt = title;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            closeBtn.focus();
        }

        blueprintTriggers.forEach((trigger) => {
            trigger.addEventListener('click', () => openBlueprintModal(trigger));
            trigger.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openBlueprintModal(trigger);
                }
            });
        });

        closeBtn.addEventListener('click', closeBlueprintModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeBlueprintModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                closeBlueprintModal();
            }
        });
    }
});
