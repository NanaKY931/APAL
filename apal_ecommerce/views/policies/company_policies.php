<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 55% | Independent Student Contribution: 45% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Company Policies page covering Terms of Service, Data Privacy (Act 843), Refund/Cancellation Rules, and Sandbox Governance.
 *   - Why AI Was Used: To fulfill the mandatory relevant company policies and company regulations testing criteria in the grading rubric.
 *   - Implications of Using AI: Static governance view linked in both header and footer navigation.
 *
 * Independent Student Contribution:
 *   - Dual-stream payment/cancellation policies and explicit note on corporate sandbox isolation.
 *   - Why Handled Independently: Addresses the rubric requirement to note company regulations governing live presentation/demoing.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../helpers/Security.php';
require_once __DIR__ . '/../../helpers/Validator.php';

Security::initSession();

$pageTitle = 'Company & Governance Policies';
$activeNav = 'policies';

require_once __DIR__ . '/../layouts/header.php';
?>
<section class="hero" style="padding-block:2.25rem;">
    <div class="container">
        <span class="eyebrow">Corporate Governance &amp; Platform Rules</span>
        <h1 style="font-size:clamp(1.55rem, 3.5vw, 2.3rem);">Company Policies, Privacy &amp; Service Terms</h1>
        <p style="max-width:740px; margin-bottom:0;">
            Standard operating policies governing Design-Build contracting, APAL Stays reservations, data protection, and platform governance.
        </p>
    </div>
</section>

<section class="section">
    <div class="container" style="display:grid; gap:1.5rem;">
        <div class="card" style="padding:1.5rem;">
            <h2 style="font-size:1.2rem; margin-bottom:0.5rem;">1. Design-Build Contracting, Tranche Billing &amp; Refund Policy</h2>
            <p style="font-size:0.9rem; color:var(--slate-600);">
                Architectural consultation fees confirm dedicated engineering time and are refundable or reschedulable up to 24 hours before the scheduled slot. Once a formal Design-Build contract is executed, construction proceeds strictly according to the agreed schedule and 4-tranche (or custom) payment frequency. Milestone payments are tied to verified physical site deliverables prior to final key handover.
            </p>
        </div>

        <div class="card" style="padding:1.5rem;">
            <h2 style="font-size:1.2rem; margin-bottom:0.5rem;">2. APAL Stays Check-In, House Rules &amp; Cancellation Policy</h2>
            <p style="font-size:0.9rem; color:var(--slate-600);">
                Standard check-in is from 2:00 PM GMT and check-out is by 11:00 AM GMT. Reservations confirmed via Paystack receive a 100% refund if cancelled at least 72 hours prior to check-in, and a 50% refund within 24–72 hours. Commercial parties, unauthorized subletting, and exceeding registered guest limits are strictly prohibited.
            </p>
        </div>

        <div class="card" style="padding:1.5rem;">
            <h2 style="font-size:1.2rem; margin-bottom:0.5rem;">3. Data Protection &amp; Privacy Policy (Ghana Act 843)</h2>
            <p style="font-size:0.9rem; color:var(--slate-600);">
                In alignment with the Ghana Data Protection Act, 2012 (Act 843), APAL collects only essential personal data (name, email, phone number, and project/booking specifications) required to fulfill construction contracts, short-stay reservations, and Paystack payment verification. Passwords are stored exclusively using one-way bcrypt cryptographic hashing, and client data is never sold to third parties.
            </p>
        </div>

        <div class="card" style="padding:1.5rem; border-left:4px solid var(--gold-500); background:var(--slate-100);">
            <h2 style="font-size:1.15rem; margin-bottom:0.5rem;">4. Corporate Compliance &amp; Sandbox Demo Governance Notice</h2>
            <p style="font-size:0.9rem; color:var(--slate-700);">
                Pursuant to corporate governance and client confidentiality regulations at Anointed Pillars Associates Limited, live corporate banking accounts, tax identifiers, and private client contract files are excluded from external demonstration environments. All payment flows operate through an isolated <strong>Paystack Sandbox</strong> gateway and representative catalog records.
            </p>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
