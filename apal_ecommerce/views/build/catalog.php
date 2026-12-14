<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Responsive Design-Build catalog with GET filters, interactive budget/timeline estimator, turnkey finishing add-ons, and consultation booking.
 *   - Why AI Was Used: To let homebuyers and diaspora clients filter prototypes, estimate turnkey costs/schedules, buy blueprints/upgrades, and book paid consultations.
 *   - Implications of Using AI: Uses sanitized GET filter parameters and CSRF-protected POST forms routed through BuildController.php.
 *
 * Independent Student Contribution:
 *   - Interactive 4-step consultation-to-key-handover workflow, turnkey finishing add-on store, and Accra/Diaspora meeting selector.
 *   - Why Handled Independently: Directly embodies APAL's core residential construction business stream.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../helpers/Security.php';
require_once __DIR__ . '/../../helpers/Validator.php';
require_once __DIR__ . '/../../models/BuildModel.php';

Security::initSession();

$filterType   = Validator::cleanString($_GET['house_type'] ?? '');
$filterTier   = Validator::cleanString($_GET['finishing_tier'] ?? '');
$filterMonths = (int)($_GET['max_months'] ?? 0);

$packages = [];
try {
    $buildModel = new BuildModel();
    $packages = $buildModel->getPackages($filterType, $filterTier, $filterMonths > 0 ? $filterMonths : null);
} catch (Throwable $e) {
    error_log('Build catalog error: ' . $e->getMessage());
}

$finishingUpgrades = [
    [
        'id'    => 101,
        'tag'   => 'Interior Cabinetry',
        'title' => 'Modular Kitchen Cabinetry & Island Package',
        'desc'  => 'Bespoke moisture-resistant cabinetry, quartz countertops, soft-close hardware, and pantry fittings installed prior to key handover.',
        'price' => 18500.00,
    ],
    [
        'id'    => 102,
        'tag'   => 'Energy Resilience',
        'title' => 'Hybrid Solar & 10kVA Inverter Backup System',
        'desc'  => 'Roof-mounted monocrystalline solar array, lithium battery storage, and automatic changeover integration for uninterrupted power.',
        'price' => 24000.00,
    ],
    [
        'id'    => 103,
        'tag'   => 'Perimeter & Smart Access',
        'title' => 'Smart Perimeter Security & Automated Gate Kit',
        'desc'  => 'Motorized sliding gate system, outdoor IP CCTV surveillance, and mobile-connected video intercom for local or diaspora monitoring.',
        'price' => 9500.00,
    ],
];

$minConsultDate = date('Y-m-d', strtotime('+1 day'));
$pageTitle = 'Design-Build Homes & Consultation';
$activeNav = 'build';

require_once __DIR__ . '/../layouts/header.php';
?>

<section class="hero" style="padding-block:2.5rem;">
    <div class="container">
        <span class="eyebrow">Stream 1 &bull; Turnkey Residential Design-Build</span>
        <h1 style="font-size:clamp(1.55rem, 3.5vw, 2.35rem);">Consultation, Architecture, Milestone Build &amp; Key Handover</h1>
        <p style="max-width:740px; margin-bottom:0;">
            Select an APAL residential prototype to purchase stamped Architectural Drawings &amp; Bills of Quantities (BoQ), configure turnkey finishing upgrades, estimate your build budget and schedule, or book a consultation with our engineers.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">

        <!-- INTERACTIVE BUILD COST & TIMELINE ESTIMATOR -->
        <div class="card" style="padding:1.5rem; margin-bottom:2rem; border-top:4px solid var(--gold-500);">
            <div class="section-header" style="margin-bottom:1rem;">
                <div>
                    <span class="stream-pill stream-build">Interactive Planning Tool</span>
                    <h2 style="font-size:1.3rem;">Turnkey Build Budget &amp; Schedule Estimator</h2>
                    <p style="font-size:0.88rem;">Model your estimated construction cost, duration, and agreed payment frequency before booking your consultation.</p>
                </div>
            </div>

            <div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr)); gap:1rem; align-items:end;">
                <div class="form-group" style="margin-bottom:0;">
                    <label for="estPrototype" class="form-label">Select House Prototype</label>
                    <select id="estPrototype" class="form-control">
                        <option value="680000" data-months="6">The Cedar 3-Bed Bungalow (6 mos)</option>
                        <option value="1150000" data-months="9" selected>The Meridian 4-Bed Duplex (9 mos)</option>
                        <option value="1850000" data-months="12">The Sovereign 5-Bed Villa (12 mos)</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="estTier" class="form-label">Finishing Specification Tier</label>
                    <select id="estTier" class="form-control">
                        <option value="1.00">Standard Turnkey (1.00x)</option>
                        <option value="1.15" selected>Executive Turnkey (+15%)</option>
                        <option value="1.35">Luxury Bespoke (+35%)</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="estFrequency" class="form-label">Payment Schedule Structure</label>
                    <select id="estFrequency" class="form-control">
                        <option value="4">Milestone-Based (4 Tranches)</option>
                        <option value="9">Monthly Structured Installments</option>
                        <option value="2">60% Mobilization / 40% Handover</option>
                    </select>
                </div>

                <div style="background:var(--navy-900); color:#fff; padding:0.95rem 1.1rem; border-radius:8px;">
                    <div style="font-size:0.75rem; color:#fde68a; text-transform:uppercase; font-weight:700;">Estimated Turnkey Total</div>
                    <div id="estTotalDisplay" style="font-size:1.3rem; font-weight:800; margin-block:0.15rem;">GH₵ 1,322,500.00</div>
                    <div id="estBreakdownDisplay" style="font-size:0.78rem; color:#cbd5e1;">9 Months Build &bull; ~GH₵ 330,625.00 / tranche</div>
                </div>
            </div>
        </div>

        <!-- CATALOG FILTER BAR -->
        <form method="GET" action="<?php echo Validator::escape(appUrl('views/build/catalog.php')); ?>" class="card" style="padding:1.15rem; margin-bottom:1.75rem;">
            <div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap:0.85rem; align-items:end;">
                <div class="form-group" style="margin-bottom:0;">
                    <label for="f_type" class="form-label">House Type</label>
                    <select id="f_type" name="house_type" class="form-control">
                        <option value="">All House Types</option>
                        <?php foreach (['Bungalow', 'Duplex', 'Executive Villa'] as $ht): ?>
                            <option value="<?php echo $ht; ?>" <?php echo $filterType === $ht ? 'selected' : ''; ?>><?php echo $ht; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="f_tier" class="form-label">Base Tier</label>
                    <select id="f_tier" name="finishing_tier" class="form-control">
                        <option value="">All Tiers</option>
                        <?php foreach (['Standard', 'Executive', 'Luxury'] as $ft): ?>
                            <option value="<?php echo $ft; ?>" <?php echo $filterTier === $ft ? 'selected' : ''; ?>><?php echo $ft; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="f_months" class="form-label">Max Build Timeline</label>
                    <select id="f_months" name="max_months" class="form-control">
                        <option value="0">Any Duration</option>
                        <option value="6" <?php echo $filterMonths === 6 ? 'selected' : ''; ?>>Up to 6 Months</option>
                        <option value="9" <?php echo $filterMonths === 9 ? 'selected' : ''; ?>>Up to 9 Months</option>
                        <option value="12" <?php echo $filterMonths === 12 ? 'selected' : ''; ?>>Up to 12 Months</option>
                    </select>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-navy">Filter Catalog</button>
                    <a href="<?php echo Validator::escape(appUrl('views/build/catalog.php')); ?>" class="btn btn-outline-dark">Reset</a>
                </div>
            </div>
        </form>

        <!-- HOUSE PROTOTYPE CARDS -->
        <div class="cards-grid" style="margin-bottom:2.5rem;">
            <?php if (!empty($packages)): ?>
                <?php foreach ($packages as $pkg): ?>
                    <article class="card">
                        <div class="card-media card-media--blueprint"
                             role="button"
                             tabindex="0"
                             data-blueprint-src="<?php echo Validator::escape(appUrl($pkg['image_url'])); ?>"
                             data-blueprint-title="<?php echo Validator::escape($pkg['title'] . ' — Architectural Blueprint'); ?>"
                             aria-label="Inspect full blueprint for <?php echo Validator::escape($pkg['title']); ?>">
                            <img src="<?php echo Validator::escape(appUrl($pkg['image_url'])); ?>" alt="<?php echo Validator::escape($pkg['title']); ?>">
                            <span class="blueprint-zoom-pill">Inspect Blueprint</span>
                        </div>
                        <div class="card-body">
                            <div class="card-meta">
                                <span class="meta-tag"><?php echo Validator::escape($pkg['house_type']); ?></span>
                                <span class="meta-tag"><?php echo Validator::escape($pkg['finishing_tier']); ?> Tier</span>
                                <span class="meta-tag"><?php echo (int)$pkg['bedrooms']; ?> Bed / <?php echo (int)$pkg['bathrooms']; ?> Bath</span>
                                <span class="meta-tag"><?php echo number_format((float)$pkg['floor_area_sqm'], 0); ?> m&sup2;</span>
                                <span class="meta-tag"><?php echo (int)$pkg['estimated_months']; ?> Months</span>
                            </div>

                            <h3 class="card-title"><?php echo Validator::escape($pkg['title']); ?></h3>
                            <p style="font-size:0.9rem; color:var(--slate-600);"><?php echo Validator::escape($pkg['summary']); ?></p>
                            <p style="font-size:0.83rem; color:var(--slate-700); background:var(--slate-100); padding:0.65rem; border-radius:6px;">
                                <strong>Included Specs:</strong> <?php echo Validator::escape($pkg['specifications']); ?>
                            </p>

                            <div class="card-price">
                                Est. Turnkey Build: <?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$pkg['base_build_cost'], 2); ?>
                                <div style="font-size:0.82rem; font-weight:600; color:var(--terracotta); margin-top:0.2rem;">
                                    Architectural Blueprint &amp; BoQ: <?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$pkg['blueprint_boq_price'], 2); ?>
                                </div>
                            </div>

                            <div class="btn-group" style="margin-top:0.5rem;">
                                <form action="<?php echo Validator::escape(appUrl('controllers/BuildController.php?action=add_blueprint')); ?>" method="POST" style="flex:1;">
                                    <?php echo Security::csrfField(); ?>
                                    <input type="hidden" name="package_id" value="<?php echo (int)$pkg['package_id']; ?>">
                                    <button type="submit" class="btn btn-gold" style="width:100%;">
                                        Buy Blueprint &amp; BoQ
                                    </button>
                                </form>
                                <a href="#consultationBooking" class="btn btn-outline-dark"
                                   data-select-package="<?php echo (int)$pkg['package_id']; ?>">
                                    Book Consultation
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card" style="padding:1.5rem;">
                    <p>No house prototypes match your selected filters. Click <strong>Reset</strong> to view all designs.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- TURNKEY FINISHING & INTERIOR UPGRADE ADD-ONS -->
        <div class="section-header" style="margin-bottom:1.15rem;">
            <div>
                <span class="stream-pill stream-build">Turnkey Customization</span>
                <h2 style="font-size:1.45rem;">Interior &amp; Smart-Home Finishing Add-On Packages</h2>
                <p style="font-size:0.9rem;">Add modular cabinetry, solar backup, or automated perimeter security directly to your build cart prior to key handover.</p>
            </div>
        </div>

        <div class="cards-grid" style="margin-bottom:2.5rem;">
            <?php foreach ($finishingUpgrades as $upg): ?>
                <article class="card">
                    <div class="card-body">
                        <div>
                            <span class="meta-tag tag-gold"><?php echo Validator::escape($upg['tag']); ?></span>
                        </div>
                        <h3 class="card-title"><?php echo Validator::escape($upg['title']); ?></h3>
                        <p style="font-size:0.88rem; color:var(--slate-600);"><?php echo Validator::escape($upg['desc']); ?></p>
                        <div class="card-price">
                            <?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$upg['price'], 2); ?>
                            <span style="font-size:0.78rem; font-weight:500; color:var(--slate-600);">installed</span>
                        </div>
                        <form action="<?php echo Validator::escape(appUrl('controllers/BuildController.php?action=add_upgrade')); ?>" method="POST" style="margin-top:0.5rem;">
                            <?php echo Security::csrfField(); ?>
                            <input type="hidden" name="upgrade_id" value="<?php echo (int)$upg['id']; ?>">
                            <button type="submit" class="btn btn-outline-dark" style="width:100%;">
                                Add Upgrade to Cart
                            </button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- PAID ARCHITECTURAL & FINANCIAL CONSULTATION BOOKING SECTION -->
        <div id="consultationBooking" class="card" style="padding:clamp(1.25rem, 3vw, 2rem); border-left:5px solid var(--navy-900);">
            <div class="section-header" style="margin-bottom:1.25rem;">
                <div>
                    <span class="stream-pill stream-build">Step 1 of Design-Build</span>
                    <h2>Book Paid Architectural &amp; Project Planning Consultation</h2>
                    <p>Schedule a dedicated session with APAL architects and quantity surveyors (Accra office or Diaspora video call) to finalize drawings, budget, and build timeline.</p>
                </div>
                <?php if (Security::isAuthenticated()): ?>
                    <a href="<?php echo Validator::escape(appUrl('views/build/my_projects.php')); ?>" class="btn btn-outline-dark">
                        View My Active Builds &amp; Consultations &rarr;
                    </a>
                <?php endif; ?>
            </div>

            <form action="<?php echo Validator::escape(appUrl('controllers/BuildController.php?action=book_consultation')); ?>" method="POST" data-validate="true" data-form-type="consultation" id="consultForm">
                <?php echo Security::csrfField(); ?>

                <div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr)); gap:1rem;">
                    <div class="form-group">
                        <label for="consult_package" class="form-label">Preferred House Prototype</label>
                        <select id="consult_package" name="package_id" class="form-control">
                            <option value="0">Custom Design-Build Brief (GH₵ 500.00)</option>
                            <?php foreach ($packages as $pkg): ?>
                                <option value="<?php echo (int)$pkg['package_id']; ?>">
                                    <?php echo Validator::escape($pkg['title']); ?> (GH₵ <?php echo number_format((float)$pkg['consultation_fee'], 2); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="consult_date" class="form-label">Preferred Consultation Date</label>
                        <input type="date" id="consult_date" name="scheduled_date" class="form-control"
                               min="<?php echo $minConsultDate; ?>"
                               data-slots-url="<?php echo Validator::escape(appUrl('controllers/BuildController.php?action=check_slots')); ?>"
                               required>
                        <span id="slotStatusHint" class="field-hint">Select a date to check real-time architect slot availability.</span>
                    </div>

                    <div class="form-group">
                        <label for="consult_slot" class="form-label">Time Slot (GMT)</label>
                        <select id="consult_slot" name="time_slot" class="form-control" required>
                            <option value="09:00 AM">09:00 AM</option>
                            <option value="11:30 AM">11:30 AM</option>
                            <option value="02:00 PM">02:00 PM</option>
                            <option value="04:00 PM">04:00 PM</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="consult_mode" class="form-label">Consultation Mode</label>
                        <select id="consult_mode" name="meeting_mode" class="form-control" required>
                            <option value="In-Person (Accra Office)">In-Person (Accra Office)</option>
                            <option value="Virtual Video Call (Diaspora/Remote)">Virtual Video Call (Diaspora/Remote)</option>
                        </select>
                    </div>
                </div>

                <div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap:1rem;">
                    <div class="form-group">
                        <label for="plot_location" class="form-label">Target Site / Plot Location</label>
                        <input type="text" id="plot_location" name="plot_location" class="form-control" data-clean="true" placeholder="e.g., East Legon, Tema Comm. 25, or Need Land Sourcing" required>
                    </div>

                    <div class="form-group">
                        <label for="consult_notes" class="form-label">Project Scope &amp; Financing Notes (Optional)</label>
                        <input type="text" id="consult_notes" name="notes" class="form-control" data-clean="true" placeholder="e.g., Preferred start month, milestone frequency, or plot size">
                    </div>
                </div>

                <div class="btn-group" style="margin-top:0.5rem;">
                    <button type="submit" class="btn btn-navy">
                        Reserve Consultation &amp; Proceed to Cart
                    </button>
                </div>
            </form>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
