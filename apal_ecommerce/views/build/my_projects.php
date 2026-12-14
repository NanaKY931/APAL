<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Authenticated client dashboard displaying signed Design-Build contract terms, completion progress, milestone tranches, and consultations.
 *   - Why AI Was Used: To visualize APAL's consultation -> contract agreement -> milestone build -> key handover workflow and allow clients to pay due tranches.
 *   - Implications of Using AI: Protected by Security::requireLogin() and scoped strictly to $_SESSION['user_id'].
 *
 * Independent Student Contribution:
 *   - Signed Contract & Build Frequency Agreement summary box plus 4-tranche construction milestone billing table.
 *   - Why Handled Independently: Directly demonstrates the agreed time, building frequency, budget, and key handover commitments.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../helpers/Security.php';
require_once __DIR__ . '/../../helpers/Validator.php';
require_once __DIR__ . '/../../models/BuildModel.php';

Security::initSession();
Security::requireLogin();

$userId = (int)$_SESSION['user_id'];
$projects = [];
$consultations = [];
$purchases = [];

try {
    $buildModel = new BuildModel();
    $projects = $buildModel->getUserProjectsWithMilestones($userId);
    $consultations = $buildModel->getUserConsultations($userId);
    $purchases = $buildModel->getUserPurchases($userId);
} catch (Throwable $e) {
    error_log('My Projects fetch error: ' . $e->getMessage());
}

$pageTitle = 'My Design-Build Projects';
$activeNav = 'build';

require_once __DIR__ . '/../layouts/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="stream-pill stream-build">Client Build Portal</span>
                <h1>My Construction Projects &amp; Milestone Tracker</h1>
                <p>Review your signed Design-Build contract terms, site progress stages, tranche payment schedules, and key handover timeline.</p>
            </div>
            <a href="<?php echo Validator::escape(appUrl('views/build/catalog.php')); ?>" class="btn btn-navy">
                + New Consultation or Blueprint
            </a>
        </div>

        <?php if (!empty($projects)): ?>
            <?php foreach ($projects as $proj): ?>
                <?php
                    $agreed = (float)$proj['agreed_budget'];
                    $paid   = (float)$proj['amount_paid'];
                    $balance = max(0, $agreed - $paid);
                    $pct    = min(100, max(0, (int)$proj['completion_pct']));
                ?>
                <div class="card" style="padding:1.5rem; margin-bottom:2rem; border-top:4px solid var(--navy-900);">
                    <div class="section-header" style="margin-bottom:1rem;">
                        <div>
                            <span class="meta-tag tag-gold">
                                Contract Code: <?php echo Validator::escape($proj['project_code']); ?>
                            </span>
                            <span class="meta-tag tag-success">
                                &#10003; Agreement Executed
                            </span>
                            <h2 style="font-size:1.35rem; margin-top:0.45rem;"><?php echo Validator::escape($proj['package_title']); ?></h2>
                            <p style="font-size:0.9rem;">
                                <strong>Site:</strong> <?php echo Validator::escape($proj['site_location']); ?> &bull;
                                <strong>Agreed Duration:</strong> <?php echo (int)$proj['estimated_months']; ?> Months (<?php echo Validator::escape($proj['start_date']); ?> to <?php echo Validator::escape($proj['target_handover_date']); ?>)
                            </p>
                        </div>
                        <div style="text-align:right;">
                            <span class="status-pill tag-success">
                                Current Stage: <?php echo Validator::escape($proj['current_stage']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Executed Contract Terms Summary -->
                    <div style="background:var(--slate-100); border-left:4px solid var(--gold-500); padding:0.9rem 1.1rem; border-radius:6px; margin-bottom:1.25rem; font-size:0.86rem; color:var(--slate-700);">
                        <strong>Executed Design-Build Agreement Summary:</strong>
                        APAL commits to full architectural execution, raw material procurement, and site engineering at <strong><?php echo Validator::escape($proj['site_location']); ?></strong> under a <strong><?php echo Validator::escape($proj['payment_frequency']); ?></strong> billing cadence, culminating in quality inspection and formal <strong>Key Handover on or before <?php echo Validator::escape($proj['target_handover_date']); ?></strong>.
                    </div>

                    <?php if (!empty($proj['image_url'])): ?>
                    <div style="margin-bottom:1.25rem;">
                        <div style="font-size:0.85rem; font-weight:700; margin-bottom:0.45rem; color:var(--navy-900);">
                            Approved Architectural Blueprint Sheet (Click to Inspect Full Scale)
                        </div>
                        <div class="card-media card-media--blueprint"
                             style="max-width:520px; border-radius:8px; border:1px solid var(--slate-200);"
                             role="button"
                             tabindex="0"
                             data-blueprint-src="<?php echo Validator::escape(appUrl($proj['image_url'])); ?>"
                             data-blueprint-title="<?php echo Validator::escape($proj['package_title'] . ' (' . $proj['project_code'] . ')'); ?>"
                             aria-label="Inspect architectural blueprint for <?php echo Validator::escape($proj['package_title']); ?>">
                            <img src="<?php echo Validator::escape(appUrl($proj['image_url'])); ?>" alt="<?php echo Validator::escape($proj['package_title']); ?> Blueprint">
                            <span class="blueprint-zoom-pill">Inspect Full Blueprint</span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Overall Completion Progress Bar -->
                    <div style="margin-bottom:1.25rem;">
                        <div style="display:flex; justify-content:space-between; font-size:0.85rem; font-weight:700; margin-bottom:0.35rem;">
                            <span>Overall Construction Progress to Key Handover</span>
                            <span><?php echo $pct; ?>% Complete</span>
                        </div>
                        <div style="height:12px; background:var(--slate-200); border-radius:999px; overflow:hidden;">
                            <div style="height:100%; width:<?php echo $pct; ?>%; background:linear-gradient(90deg, var(--navy-900), var(--gold-500));"></div>
                        </div>
                    </div>

                    <!-- Financial Summary Strip -->
                    <div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr)); gap:1rem; margin-bottom:1.5rem;">
                        <div style="background:var(--slate-100); padding:0.85rem; border-radius:8px;">
                            <div style="font-size:0.78rem; color:var(--slate-600);">Agreed Contract Budget</div>
                            <div style="font-size:1.1rem; font-weight:800;"><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format($agreed, 2); ?></div>
                        </div>
                        <div style="background:var(--emerald-100); padding:0.85rem; border-radius:8px;">
                            <div style="font-size:0.78rem; color:var(--emerald-700);">Total Settled to Date</div>
                            <div style="font-size:1.1rem; font-weight:800; color:var(--emerald-700);"><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format($paid, 2); ?></div>
                        </div>
                        <div style="background:var(--gold-100); padding:0.85rem; border-radius:8px;">
                            <div style="font-size:0.78rem; color:#78350f;">Remaining Balance</div>
                            <div style="font-size:1.1rem; font-weight:800; color:#78350f;"><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format($balance, 2); ?></div>
                        </div>
                        <div style="background:var(--slate-100); padding:0.85rem; border-radius:8px;">
                            <div style="font-size:0.78rem; color:var(--slate-600);">Building &amp; Billing Frequency</div>
                            <div style="font-size:0.95rem; font-weight:700;"><?php echo Validator::escape($proj['payment_frequency']); ?></div>
                        </div>
                    </div>

                    <!-- Milestone Tranches Table -->
                    <h3 style="font-size:1.05rem; margin-bottom:0.75rem;">Agreed Build Milestones &amp; Tranche Schedule</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Stage &amp; Deliverable</th>
                                    <th>Due Date</th>
                                    <th>Site Work Status</th>
                                    <th>Tranche Amount</th>
                                    <th>Payment Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($proj['milestones'] as $m): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo Validator::escape($m['stage_title']); ?></strong><br>
                                            <span style="font-size:0.83rem; color:var(--slate-600);"><?php echo Validator::escape($m['deliverable_desc']); ?></span>
                                        </td>
                                        <td><?php echo Validator::escape($m['due_date']); ?></td>
                                        <td>
                                            <span class="meta-tag"><?php echo Validator::escape(strtoupper(str_replace('_', ' ', $m['work_status']))); ?></span>
                                        </td>
                                        <td><strong><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$m['tranche_amount'], 2); ?></strong></td>
                                        <td>
                                            <?php if ($m['payment_status'] === 'paid'): ?>
                                                <span class="meta-tag tag-success">PAID</span>
                                            <?php else: ?>
                                                <form action="<?php echo Validator::escape(appUrl('controllers/BuildController.php?action=pay_milestone')); ?>" method="POST">
                                                    <?php echo Security::csrfField(); ?>
                                                    <input type="hidden" name="milestone_id" value="<?php echo (int)$m['milestone_id']; ?>">
                                                    <button type="submit" class="btn btn-gold" style="padding:0.4rem 0.75rem; font-size:0.82rem;">
                                                        Add Tranche to Cart
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="card" style="padding:1.75rem; margin-bottom:2rem;">
                <h3>No Active Construction Contracts Yet</h3>
                <p style="color:var(--slate-600); margin-block:0.5rem 1rem;">
                    Begin your Design-Build journey by booking an architectural and project-planning consultation. Once your drawings, budget, and timeline are agreed upon, your contract milestones will appear here.
                </p>
                <a href="<?php echo Validator::escape(appUrl('views/build/catalog.php#consultationBooking')); ?>" class="btn btn-gold">
                    Book Architectural Consultation
                </a>
            </div>
        <?php endif; ?>

        <!-- BLUEPRINT & FINISHING UPGRADE PURCHASES -->
        <div class="card" style="padding:1.5rem; margin-bottom:2rem;">
            <h2 style="font-size:1.2rem; margin-bottom:0.85rem;">My Blueprints &amp; Finishing Upgrades</h2>
            <?php if (!empty($purchases)): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Amount Paid</th>
                                <th>Purchased</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($purchases as $pu): ?>
                                <tr>
                                    <td><strong><?php echo Validator::escape($pu['item_title']); ?></strong></td>
                                    <td>
                                        <span class="meta-tag"><?php echo $pu['purchase_type'] === 'blueprint_boq' ? 'BLUEPRINT & BOQ' : 'FINISHING UPGRADE'; ?></span>
                                    </td>
                                    <td><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$pu['unit_price'], 2); ?></td>
                                    <td><?php echo Validator::escape($pu['purchased_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="color:var(--slate-600); font-size:0.9rem;">You have not purchased any blueprints, BoQ packages, or finishing upgrades yet.</p>
            <?php endif; ?>
        </div>

        <!-- BOOKED CONSULTATIONS LIST -->
        <div class="card" style="padding:1.5rem;">
            <h2 style="font-size:1.2rem; margin-bottom:0.85rem;">My Scheduled Consultations</h2>
            <?php if (!empty($consultations)): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date &amp; Slot</th>
                                <th>Prototype / Scope</th>
                                <th>Meeting Mode</th>
                                <th>Plot Location</th>
                                <th>Fee</th>
                                <th>Payment Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($consultations as $c): ?>
                                <tr>
                                    <td><strong><?php echo Validator::escape($c['scheduled_date']); ?></strong><br><small><?php echo Validator::escape($c['time_slot']); ?></small></td>
                                    <td><?php echo Validator::escape($c['package_title'] ?? 'Custom Design-Build'); ?></td>
                                    <td><?php echo Validator::escape($c['meeting_mode']); ?></td>
                                    <td><?php echo Validator::escape($c['plot_location']); ?></td>
                                    <td><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$c['fee_amount'], 2); ?></td>
                                    <td>
                                        <span class="meta-tag" style="<?php echo $c['payment_status'] === 'paid' ? 'background:var(--emerald-100);color:var(--emerald-700);' : 'background:var(--gold-100);color:#78350f;'; ?>">
                                            <?php echo Validator::escape(strtoupper($c['payment_status'])); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="color:var(--slate-600); font-size:0.9rem;">You have not booked any architectural consultations yet.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
