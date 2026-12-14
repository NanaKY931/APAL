<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Behind-the-Scenes (BTS) administrative operations portal for managing both commercial streams, milestones, bookings, and transactions.
 *   - Why AI Was Used: To satisfy the mandatory BTS behaviors testing criteria with full CRUD controls protected by Security::requireAdmin().
 *   - Implications of Using AI: All state-changing forms include CSRF tokens and Post/Redirect/Get SweetAlert2 notifications.
 *
 * Independent Student Contribution:
 *   - Operational KPI cards, contract & milestone stage progression, APAL Stays listing manager, and Paystack ledger audit.
 *   - Why Handled Independently: Gives APAL operations staff complete control over the consultation-to-handover and short-let workflows.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../helpers/Security.php';
require_once __DIR__ . '/../../helpers/Validator.php';
require_once __DIR__ . '/../../models/AdminModel.php';

Security::initSession();
Security::requireAdmin();

$stats = ['total_clients' => 0, 'active_projects' => 0, 'total_bookings' => 0, 'verified_rev' => 0.0, 'unread_inquiries' => 0];
$clients = [];
$packages = [];
$projects = [];
$consultations = [];
$rentals = [];
$bookings = [];
$transactions = [];
$inquiries = [];

try {
    $admin = new AdminModel();
    $stats         = $admin->getDashboardStats();
    $clients       = $admin->getAllClients();
    $packages      = $admin->getAllBuildPackages();
    $projects      = $admin->getAllProjectsWithMilestones();
    $consultations = $admin->getAllConsultations();
    $rentals       = $admin->getAllRentalProperties();
    $bookings      = $admin->getAllRentalBookings();
    $transactions  = $admin->getAllTransactions();
    $inquiries     = $admin->getAllInquiries();
} catch (Throwable $e) {
    error_log('Admin dashboard load error: ' . $e->getMessage());
}

$stagesList = AdminModel::PROJECT_STAGES;

$pageTitle = 'BTS Admin Operations Portal';
$activeNav = 'admin';

require_once __DIR__ . '/../layouts/header.php';
?>

<section class="hero" style="padding-block:2rem;">
    <div class="container">
        <span class="eyebrow">Behind-the-Scenes (BTS) Operations Portal</span>
        <h1 style="font-size:clamp(1.45rem, 3vw, 2.1rem);">APAL Dual-Stream Control Center</h1>
        <p style="margin-bottom:0; max-width:760px;">
            Manage Design-Build house prototypes, execute new client construction contracts, update milestone build stages, oversee APAL Stays short-let inventory, and audit Paystack transactions.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">

        <!-- KPI METRICS -->
        <div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 180px), 1fr)); gap:1rem; margin-bottom:2rem;">
            <div class="card" style="padding:1.15rem;">
                <span style="font-size:0.78rem; color:var(--slate-600);">Registered Clients</span>
                <strong style="font-size:1.5rem; color:var(--navy-900);"><?php echo (int)$stats['total_clients']; ?></strong>
            </div>
            <div class="card" style="padding:1.15rem;">
                <span style="font-size:0.78rem; color:var(--slate-600);">Active Build Contracts</span>
                <strong style="font-size:1.5rem; color:var(--navy-900);"><?php echo (int)$stats['active_projects']; ?></strong>
            </div>
            <div class="card" style="padding:1.15rem;">
                <span style="font-size:0.78rem; color:var(--slate-600);">APAL Stays Reservations</span>
                <strong style="font-size:1.5rem; color:var(--navy-900);"><?php echo (int)$stats['total_bookings']; ?></strong>
            </div>
            <div class="card" style="padding:1.15rem;">
                <span style="font-size:0.78rem; color:var(--emerald-700);">Paystack Verified Revenue</span>
                <strong style="font-size:1.35rem; color:var(--emerald-700);"><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$stats['verified_rev'], 2); ?></strong>
            </div>
            <div class="card" style="padding:1.15rem;">
                <span style="font-size:0.78rem; color:var(--terracotta);">Unread Client Inquiries</span>
                <strong style="font-size:1.5rem; color:var(--terracotta);"><?php echo (int)$stats['unread_inquiries']; ?></strong>
            </div>
        </div>

        <!-- ================================================================
             SECTION A: ACTIVE DESIGN-BUILD CONTRACTS & MILESTONE UPDATES
             ================================================================ -->
        <div class="card" style="padding:1.5rem; margin-bottom:2rem; border-top:4px solid var(--navy-900);">
            <h2 style="font-size:1.25rem; margin-bottom:0.35rem;">1. Active Design-Build Contracts &amp; Key Handover Progression</h2>
            <p style="font-size:0.88rem; color:var(--slate-600); margin-bottom:1.25rem;">
                Update construction stages and completion percentages as teams progress toward key handover, or issue a new contract after consultation.
            </p>

            <?php foreach ($projects as $p): ?>
                <div style="border:1px solid var(--slate-200); border-radius:8px; padding:1.15rem; margin-bottom:1.25rem; background:var(--bg-canvas);">
                    <div style="display:flex; flex-wrap:wrap; justify-content:space-between; gap:1rem; margin-bottom:0.85rem;">
                        <div>
                            <span class="meta-tag tag-gold"><?php echo Validator::escape($p['project_code']); ?></span>
                            <strong style="font-size:1.05rem; margin-left:0.4rem;"><?php echo Validator::escape($p['package_title']); ?></strong>
                            <div style="font-size:0.84rem; color:var(--slate-600); margin-top:0.2rem;">
                                Client: <strong><?php echo Validator::escape($p['client_name']); ?></strong> (<?php echo Validator::escape($p['client_email']); ?>) &bull;
                                Site: <?php echo Validator::escape($p['site_location']); ?> &bull;
                                Paid: <?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$p['amount_paid'], 2); ?> / <?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$p['agreed_budget'], 2); ?>
                            </div>
                        </div>

                        <form action="<?php echo Validator::escape(appUrl('controllers/AdminController.php?action=update_project')); ?>" method="POST" style="display:flex; flex-wrap:wrap; gap:0.5rem; align-items:center;">
                            <?php echo Security::csrfField(); ?>
                            <input type="hidden" name="project_id" value="<?php echo (int)$p['project_id']; ?>">
                            <select name="current_stage" class="form-control" style="width:auto; padding:0.4rem 0.65rem; font-size:0.84rem;">
                                <?php foreach ($stagesList as $st): ?>
                                    <option value="<?php echo $st; ?>" <?php echo $p['current_stage'] === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" name="completion_pct" min="0" max="100" value="<?php echo (int)$p['completion_pct']; ?>" class="form-control" style="width:82px; padding:0.4rem; font-size:0.84rem;" title="Completion %">
                            <button type="submit" class="btn btn-navy" style="padding:0.42rem 0.85rem; font-size:0.82rem;">Update Stage</button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Tranche</th>
                                    <th>Amount</th>
                                    <th>Payment</th>
                                    <th>Site Work Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($p['milestones'] as $m): ?>
                                    <tr>
                                        <td><?php echo Validator::escape($m['stage_title']); ?></td>
                                        <td><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$m['tranche_amount'], 2); ?></td>
                                        <td>
                                            <span class="meta-tag <?php echo $m['payment_status'] === 'paid' ? 'tag-success' : 'tag-gold'; ?>">
                                                <?php echo Validator::escape(strtoupper($m['payment_status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form action="<?php echo Validator::escape(appUrl('controllers/AdminController.php?action=update_milestone_work')); ?>" method="POST" style="display:flex; gap:0.4rem; align-items:center;">
                                                <?php echo Security::csrfField(); ?>
                                                <input type="hidden" name="milestone_id" value="<?php echo (int)$m['milestone_id']; ?>">
                                                <select name="work_status" class="form-control" style="width:auto; padding:0.3rem 0.5rem; font-size:0.8rem;">
                                                    <?php foreach (['upcoming', 'in_progress', 'completed'] as $ws): ?>
                                                        <option value="<?php echo $ws; ?>" <?php echo $m['work_status'] === $ws ? 'selected' : ''; ?>><?php echo strtoupper(str_replace('_', ' ', $ws)); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-outline-dark" style="padding:0.3rem 0.6rem; font-size:0.78rem;">Save</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Issue New Client Contract Form -->
            <details style="margin-top:1rem;">
                <summary style="cursor:pointer; font-weight:700; color:var(--navy-900);">+ Execute New Client Design-Build Contract (Auto-Generates 4 Milestones)</summary>
                <form action="<?php echo Validator::escape(appUrl('controllers/AdminController.php?action=create_project')); ?>" method="POST" style="margin-top:1rem; padding-top:1rem; border-top:1px solid var(--slate-200);">
                    <?php echo Security::csrfField(); ?>
                    <div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap:0.85rem;">
                        <div class="form-group">
                            <label class="form-label">Select Client</label>
                            <select name="user_id" class="form-control" required>
                                <?php foreach ($clients as $cl): ?>
                                    <option value="<?php echo (int)$cl['user_id']; ?>"><?php echo Validator::escape($cl['full_name'] . ' (' . $cl['email'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">House Prototype</label>
                            <select name="package_id" class="form-control" required>
                                <?php foreach ($packages as $pk): ?>
                                    <option value="<?php echo (int)$pk['package_id']; ?>"><?php echo Validator::escape($pk['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Site Location</label>
                            <input type="text" name="site_location" class="form-control" data-clean="true" placeholder="e.g., Tema Community 25" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Agreed Budget (GH₵)</label>
                            <input type="number" step="0.01" name="agreed_budget" class="form-control" placeholder="850000" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Payment Frequency</label>
                            <select name="payment_frequency" class="form-control">
                                <option value="Milestone-Based (4 Tranches)">Milestone-Based (4 Tranches)</option>
                                <option value="Monthly Structured">Monthly Structured</option>
                                <option value="60/40 Split">60/40 Split</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Target Key Handover Date</label>
                            <input type="date" name="target_handover_date" class="form-control" value="<?php echo date('Y-m-d', strtotime('+8 months')); ?>" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-gold">Create Contract &amp; Milestones</button>
                </form>
            </details>
        </div>

        <!-- ================================================================
             SECTION B: DESIGN-BUILD CATALOG & APAL STAYS INVENTORY CRUD
             ================================================================ -->
        <div class="cards-grid" style="margin-bottom:2rem;">
            <!-- Design-Build Prototypes -->
            <div class="card" style="padding:1.5rem;">
                <h2 style="font-size:1.15rem; margin-bottom:0.75rem;">2. Design-Build Prototypes</h2>
                <div class="table-responsive" style="margin-bottom:1rem;">
                    <table class="data-table" style="min-width:420px;">
                        <thead>
                            <tr><th>Prototype</th><th>Build Cost</th><th>Status</th><th>Toggle</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($packages as $pk): ?>
                                <tr>
                                    <td><strong><?php echo Validator::escape($pk['title']); ?></strong><br><small><?php echo (int)$pk['estimated_months']; ?> mos &bull; <?php echo Validator::escape($pk['finishing_tier']); ?></small></td>
                                    <td><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$pk['base_build_cost'], 0); ?></td>
                                    <td><span class="meta-tag"><?php echo (int)$pk['is_available'] === 1 ? 'ACTIVE' : 'HIDDEN'; ?></span></td>
                                    <td>
                                        <form action="<?php echo Validator::escape(appUrl('controllers/AdminController.php?action=toggle_package')); ?>" method="POST">
                                            <?php echo Security::csrfField(); ?>
                                            <input type="hidden" name="package_id" value="<?php echo (int)$pk['package_id']; ?>">
                                            <button type="submit" class="btn btn-outline-dark" style="padding:0.3rem 0.6rem; font-size:0.78rem;">Toggle</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <details>
                    <summary style="cursor:pointer; font-weight:700; font-size:0.88rem;">+ Add New House Prototype</summary>
                    <form action="<?php echo Validator::escape(appUrl('controllers/AdminController.php?action=create_package')); ?>" method="POST" style="margin-top:0.75rem; display:grid; gap:0.6rem;">
                        <?php echo Security::csrfField(); ?>
                        <input type="text" name="title" class="form-control" data-clean="true" placeholder="Prototype Title (e.g., The Oak 3-Bed Townhouse)" required>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.5rem;">
                            <select name="house_type" class="form-control">
                                <option value="Bungalow">Bungalow</option>
                                <option value="Duplex" selected>Duplex</option>
                                <option value="Executive Villa">Executive Villa</option>
                            </select>
                            <select name="finishing_tier" class="form-control">
                                <option value="Standard">Standard</option>
                                <option value="Executive" selected>Executive</option>
                                <option value="Luxury">Luxury</option>
                            </select>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.5rem;">
                            <input type="number" name="bedrooms" class="form-control" placeholder="Beds" value="3" required>
                            <input type="number" name="bathrooms" class="form-control" placeholder="Baths" value="4" required>
                            <input type="number" name="storeys" class="form-control" placeholder="Storeys" value="2" required>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.5rem;">
                            <input type="number" step="0.01" name="floor_area_sqm" class="form-control" placeholder="Floor Area (sqm)" value="220" required>
                            <input type="number" name="estimated_months" class="form-control" placeholder="Months" value="8" required>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.5rem;">
                            <input type="number" step="0.01" name="base_build_cost" class="form-control" placeholder="Turnkey GHS" required>
                            <input type="number" step="0.01" name="blueprint_boq_price" class="form-control" placeholder="Blueprint GHS" required>
                            <input type="number" step="0.01" name="consultation_fee" class="form-control" value="500" required>
                        </div>
                        <input type="text" name="summary" class="form-control" data-clean="true" placeholder="Short marketing summary" required>
                        <input type="text" name="specifications" class="form-control" data-clean="true" placeholder="Included structural & finishing specs" required>
                        <button type="submit" class="btn btn-navy">Save Prototype</button>
                    </form>
                </details>
            </div>

            <!-- APAL Stays Properties -->
            <div class="card" style="padding:1.5rem;">
                <h2 style="font-size:1.15rem; margin-bottom:0.75rem;">3. APAL Stays Short-Term Units</h2>
                <div class="table-responsive" style="margin-bottom:1rem;">
                    <table class="data-table" style="min-width:420px;">
                        <thead>
                            <tr><th>Residence</th><th>Nightly Rate</th><th>Status</th><th>Toggle</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rentals as $r): ?>
                                <tr>
                                    <td><strong><?php echo Validator::escape($r['title']); ?></strong><br><small><?php echo Validator::escape($r['neighborhood']); ?></small></td>
                                    <td><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$r['nightly_rate'], 0); ?>/nt</td>
                                    <td><span class="meta-tag"><?php echo (int)$r['is_active'] === 1 ? 'LISTED' : 'PAUSED'; ?></span></td>
                                    <td>
                                        <form action="<?php echo Validator::escape(appUrl('controllers/AdminController.php?action=toggle_rental')); ?>" method="POST">
                                            <?php echo Security::csrfField(); ?>
                                            <input type="hidden" name="property_id" value="<?php echo (int)$r['property_id']; ?>">
                                            <button type="submit" class="btn btn-outline-dark" style="padding:0.3rem 0.6rem; font-size:0.78rem;">Toggle</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <details>
                    <summary style="cursor:pointer; font-weight:700; font-size:0.88rem;">+ Add New APAL Stays Rental Unit</summary>
                    <form action="<?php echo Validator::escape(appUrl('controllers/AdminController.php?action=create_rental')); ?>" method="POST" style="margin-top:0.75rem; display:grid; gap:0.6rem;">
                        <?php echo Security::csrfField(); ?>
                        <input type="text" name="title" class="form-control" data-clean="true" placeholder="Property Name (e.g., Airport View Penthouse)" required>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.5rem;">
                            <input type="text" name="neighborhood" class="form-control" data-clean="true" placeholder="Neighborhood (e.g., Airport Residential)" required>
                            <select name="property_type" class="form-control">
                                <option value="1-Bedroom Suite">1-Bedroom Suite</option>
                                <option value="2-Bedroom Apartment" selected>2-Bedroom Apartment</option>
                                <option value="3-Bedroom Penthouse">3-Bedroom Penthouse</option>
                                <option value="Executive Villa">Executive Villa</option>
                            </select>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.5rem;">
                            <input type="number" name="bedrooms" class="form-control" placeholder="Beds" value="2" required>
                            <input type="number" name="bathrooms" class="form-control" placeholder="Baths" value="2" required>
                            <input type="number" name="max_guests" class="form-control" placeholder="Max Guests" value="4" required>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.5rem;">
                            <input type="number" step="0.01" name="nightly_rate" class="form-control" placeholder="Nightly Rate (GHS)" required>
                            <input type="number" step="0.01" name="cleaning_fee" class="form-control" value="150" required>
                        </div>
                        <input type="text" name="amenities" class="form-control" data-clean="true" placeholder="Wi-Fi, Backup Generator, A/C, Kitchen..." required>
                        <input type="text" name="description" class="form-control" data-clean="true" placeholder="Short stay description" required>
                        <button type="submit" class="btn btn-gold">Publish Stay Listing</button>
                    </form>
                </details>
            </div>
        </div>

        <!-- ================================================================
             SECTION C: CONSULTATIONS, STAY BOOKINGS, TRANSACTIONS & INQUIRIES
             ================================================================ -->
        <div class="card" style="padding:1.5rem; margin-bottom:2rem;">
            <h2 style="font-size:1.2rem; margin-bottom:0.85rem;">4. Architectural Consultations &amp; APAL Stays Reservations</h2>
            <div class="table-responsive" style="margin-bottom:1.5rem;">
                <table class="data-table">
                    <thead>
                        <tr><th>Booking / Type</th><th>Client / Guest</th><th>Schedule / Dates</th><th>Payment</th><th>Operations Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($consultations as $c): ?>
                            <tr>
                                <td><span class="stream-pill stream-build">Consultation</span><br><small><?php echo Validator::escape($c['meeting_mode']); ?></small></td>
                                <td><?php echo Validator::escape($c['client_name']); ?><br><small><?php echo Validator::escape($c['plot_location']); ?></small></td>
                                <td><?php echo Validator::escape($c['scheduled_date'] . ' @ ' . $c['time_slot']); ?></td>
                                <td><span class="meta-tag"><?php echo Validator::escape(strtoupper($c['payment_status'])); ?></span></td>
                                <td>
                                    <form action="<?php echo Validator::escape(appUrl('controllers/AdminController.php?action=update_consult')); ?>" method="POST" style="display:flex; gap:0.4rem;">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="consult_id" value="<?php echo (int)$c['consult_id']; ?>">
                                        <select name="consult_status" class="form-control" style="width:auto; padding:0.3rem; font-size:0.8rem;">
                                            <?php foreach (['scheduled', 'completed', 'cancelled'] as $cs): ?>
                                                <option value="<?php echo $cs; ?>" <?php echo $c['consult_status'] === $cs ? 'selected' : ''; ?>><?php echo strtoupper($cs); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-outline-dark" style="padding:0.3rem 0.6rem; font-size:0.78rem;">Update</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td><span class="stream-pill stream-stays">Stay</span> <code><?php echo Validator::escape($b['booking_code']); ?></code><br><small><?php echo Validator::escape($b['property_title']); ?></small></td>
                                <td><?php echo Validator::escape($b['guest_name']); ?> (<?php echo (int)$b['guests_count']; ?> guests)</td>
                                <td><?php echo Validator::escape($b['check_in'] . ' to ' . $b['check_out']); ?></td>
                                <td><strong><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$b['total_amount'], 2); ?></strong></td>
                                <td>
                                    <form action="<?php echo Validator::escape(appUrl('controllers/AdminController.php?action=update_booking')); ?>" method="POST" style="display:flex; gap:0.4rem;">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="booking_id" value="<?php echo (int)$b['booking_id']; ?>">
                                        <select name="booking_status" class="form-control" style="width:auto; padding:0.3rem; font-size:0.8rem;">
                                            <?php foreach (['pending_payment', 'confirmed', 'checked_in', 'completed', 'cancelled'] as $bs): ?>
                                                <option value="<?php echo $bs; ?>" <?php echo $b['booking_status'] === $bs ? 'selected' : ''; ?>><?php echo strtoupper(str_replace('_', ' ', $bs)); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-outline-dark" style="padding:0.3rem 0.6rem; font-size:0.78rem;">Update</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h3 style="font-size:1.1rem; margin-bottom:0.75rem;">5. Paystack Transaction Ledger &amp; Client Inquiries</h3>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr><th>Reference / Inquiry</th><th>Client</th><th>Details</th><th>Amount / Stream</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td><code><?php echo Validator::escape($t['paystack_reference']); ?></code></td>
                                <td><?php echo Validator::escape($t['client_name']); ?></td>
                                <td style="font-size:0.83rem;"><?php echo Validator::escape($t['order_summary']); ?></td>
                                <td><strong><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$t['amount'], 2); ?></strong></td>
                                <td><span class="meta-tag <?php echo $t['payment_status'] === 'success' ? 'tag-success' : ''; ?>"><?php echo Validator::escape(strtoupper($t['payment_status'])); ?></span></td>
                            </tr>
                        <?php endforeach; ?>

                        <?php foreach ($inquiries as $iq): ?>
                            <tr>
                                <td><span class="meta-tag">INQUIRY #<?php echo (int)$iq['inquiry_id']; ?></span><br><small><?php echo Validator::escape($iq['stream_interest']); ?></small></td>
                                <td><?php echo Validator::escape($iq['sender_name']); ?><br><small><?php echo Validator::escape($iq['sender_email']); ?></small></td>
                                <td style="font-size:0.83rem;"><strong><?php echo Validator::escape($iq['subject']); ?>:</strong> <?php echo Validator::escape($iq['message']); ?></td>
                                <td><?php echo Validator::escape($iq['created_at']); ?></td>
                                <td>
                                    <form action="<?php echo Validator::escape(appUrl('controllers/AdminController.php?action=update_inquiry')); ?>" method="POST" style="display:flex; gap:0.4rem;">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="inquiry_id" value="<?php echo (int)$iq['inquiry_id']; ?>">
                                        <select name="status" class="form-control" style="width:auto; padding:0.3rem; font-size:0.8rem;">
                                            <?php foreach (['unread', 'replied', 'archived'] as $is): ?>
                                                <option value="<?php echo $is; ?>" <?php echo $iq['status'] === $is ? 'selected' : ''; ?>><?php echo strtoupper($is); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-outline-dark" style="padding:0.3rem 0.6rem; font-size:0.78rem;">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
