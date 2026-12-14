<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 55% | Independent Student Contribution: 45% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Responsive Insurance Policy page detailing coverage for both Design-Build construction sites and APAL Stays short-term rentals.
 *   - Why AI Was Used: To satisfy the mandatory Insurance Policy testing requirement in the final project rubric.
 *   - Implications of Using AI: Static informational policy view backed by the shared layout and dynamic navigation.
 *
 * Independent Student Contribution:
 *   - Contractor's All-Risk (CAR), Structural Defects Warranty, and Short-Stay Guest/Property Liability terms.
 *   - Why Handled Independently: Tailored directly to APAL's dual-stream construction and rental risk profile.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../helpers/Security.php';
require_once __DIR__ . '/../../helpers/Validator.php';

Security::initSession();

$pageTitle = 'Insurance & Risk Protection Policy';
$activeNav = 'insurance';

require_once __DIR__ . '/../layouts/header.php';
?>
<section class="hero" style="padding-block:2.25rem;">
    <div class="container">
        <span class="eyebrow">Risk Governance &amp; Client Protection</span>
        <h1 style="font-size:clamp(1.55rem, 3.5vw, 2.3rem);">Construction &amp; Short-Stay Insurance Policy</h1>
        <p style="max-width:740px; margin-bottom:0;">
            How Anointed Pillars Associates Limited (APAL) safeguards residential construction sites, client investments, and short-term rental guests across Greater Accra.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cards-grid" style="margin-bottom:2rem;">
            <article class="card" style="padding:1.5rem; border-top:4px solid var(--gold-500);">
                <span class="stream-pill stream-build">Stream 1 &bull; Design-Build Coverage</span>
                <h2 style="font-size:1.25rem; margin-bottom:0.75rem;">1. Contractor's All-Risk (CAR) Policy</h2>
                <p style="font-size:0.9rem; color:var(--slate-600); margin-bottom:0.75rem;">
                    Every active Design-Build contract executed through APAL is covered under a comprehensive Contractor's All-Risk (CAR) policy from site mobilization until formal key handover.
                </p>
                <ul style="padding-left:1.25rem; font-size:0.88rem; color:var(--slate-700); display:grid; gap:0.4rem;">
                    <li><strong>Material &amp; Work-in-Progress Protection:</strong> Covers structural works, stored cement, steel reinforcement, and MEP installations against fire, storm, and accidental site damage.</li>
                    <li><strong>Third-Party &amp; Public Liability:</strong> Indemnifies neighboring properties and passersby against accidental bodily injury or property damage arising from site operations.</li>
                    <li><strong>Workmen's Compensation &amp; EHS:</strong> Full statutory insurance for all site engineers, artisans, and supervisors under APAL's Environmental, Health &amp; Safety policy.</li>
                </ul>
            </article>

            <article class="card" style="padding:1.5rem; border-top:4px solid var(--navy-900);">
                <span class="stream-pill stream-build">Post-Handover Assurance</span>
                <h2 style="font-size:1.25rem; margin-bottom:0.75rem;">2. Structural &amp; Defects Liability Warranty</h2>
                <p style="font-size:0.9rem; color:var(--slate-600); margin-bottom:0.75rem;">
                    Following final inspection and key handover, APAL provides structured post-completion protection for homeowners and diaspora investors:
                </p>
                <ul style="padding-left:1.25rem; font-size:0.88rem; color:var(--slate-700); display:grid; gap:0.4rem;">
                    <li><strong>12-Month Defects Liability Period:</strong> APAL rectifies any plumbing, electrical, roofing, or finishing workmanship defects at zero cost to the homeowner.</li>
                    <li><strong>10-Year Structural Integrity Guarantee:</strong> Covers load-bearing reinforced concrete foundations, columns, beams, and floor slabs engineered by APAL.</li>
                </ul>
            </article>

            <article class="card" style="padding:1.5rem; border-top:4px solid #0284c7;">
                <span class="stream-pill stream-stays">Stream 2 &bull; APAL Stays Coverage</span>
                <h2 style="font-size:1.25rem; margin-bottom:0.75rem;">3. Short-Term Rental &amp; Guest Liability</h2>
                <p style="font-size:0.9rem; color:var(--slate-600); margin-bottom:0.75rem;">
                    All furnished apartments and executive villas listed on APAL Stays carry active hospitality and property protection:
                </p>
                <ul style="padding-left:1.25rem; font-size:0.88rem; color:var(--slate-700); display:grid; gap:0.4rem;">
                    <li><strong>Building &amp; Furnishings Cover:</strong> Protects architectural fixtures, appliances, and backup power systems during guest occupancy.</li>
                    <li><strong>Guest Premises Liability:</strong> Covers verified guests against accidental injury caused by building facility faults within gated APAL compounds.</li>
                    <li><strong>Personal Belongings Advisory:</strong> Guests are advised to maintain personal travel insurance for high-value portable electronics and jewelry.</li>
                </ul>
            </article>
        </div>

        <div class="card" style="padding:1.5rem; background:var(--slate-100);">
            <h3 style="font-size:1.1rem; margin-bottom:0.4rem;">Insurance Certificates &amp; Claims Verification</h3>
            <p style="font-size:0.9rem; color:var(--slate-700); margin-bottom:1rem;">
                Policy schedules for active construction contracts are issued alongside signed build agreements. For claims reporting or underwriting verification, contact our Risk &amp; Compliance Desk.
            </p>
            <a href="<?php echo Validator::escape(appUrl('views/policies/contact.php')); ?>" class="btn btn-navy">Contact Risk &amp; Compliance Desk</a>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
