<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - APAL Stays short-term rental catalog with neighborhood/guest/rate filtering, AJAX date-range availability checker, and reservation history.
 *   - Why AI Was Used: To enable guests to check real-time apartment availability, view dynamic nightly totals, and book short stays online.
 *   - Implications of Using AI: Uses AJAX calls to StayController.php?action=check_availability and CSRF-protected POST reservation forms.
 *
 * Independent Student Contribution:
 *   - APAL-built residential property listings (East Legon, Cantonments, Sakumono) and guest booking tracker.
 *   - Why Handled Independently: Delivers the holistic short-term leasing stream outlined in the APAL business plan.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../helpers/Security.php';
require_once __DIR__ . '/../../helpers/Validator.php';
require_once __DIR__ . '/../../models/StayModel.php';

Security::initSession();

$filterArea   = Validator::cleanString($_GET['neighborhood'] ?? '');
$filterGuests = (int)($_GET['min_guests'] ?? 0);
$filterRate   = (float)($_GET['max_rate'] ?? 0);

$properties   = [];
$userBookings = [];

try {
    $stayModel = new StayModel();
    $properties = $stayModel->getProperties(
        $filterArea,
        $filterGuests > 0 ? $filterGuests : null,
        $filterRate > 0 ? $filterRate : null
    );

    if (Security::isAuthenticated() && ($_SESSION['user_role'] ?? '') === 'client') {
        $userBookings = $stayModel->getUserBookings((int)$_SESSION['user_id']);
    }
} catch (Throwable $e) {
    error_log('Stays catalog error: ' . $e->getMessage());
}

$todayStr    = date('Y-m-d');
$tomorrowStr = date('Y-m-d', strtotime('+1 day'));
$pageTitle   = 'APAL Stays — Short-Term & Executive Rentals';
$activeNav   = 'stays';

require_once __DIR__ . '/../layouts/header.php';
?>

<section class="hero" style="padding-block:2.5rem;">
    <div class="container">
        <span class="eyebrow" style="background:rgba(56,189,248,0.18); color:#bae6fd; border-color:rgba(56,189,248,0.4);">
            Stream 2 &bull; APAL Stays (Short-Term &amp; Airbnb Leasing)
        </span>
        <h1 style="font-size:clamp(1.55rem, 3.5vw, 2.35rem);">Direct Short-Let Apartments &amp; Executive Villas</h1>
        <p style="max-width:740px; margin-bottom:0;">
            Book verified, architect-engineered residences built and managed by APAL across Accra. Check live date availability, view transparent nightly + cleaning rates, and reserve directly with Paystack.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">

        <!-- FILTER BAR -->
        <form method="GET" action="<?php echo Validator::escape(appUrl('views/stays/catalog.php')); ?>" class="card" style="padding:1.15rem; margin-bottom:1.75rem;">
            <div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap:0.85rem; align-items:end;">
                <div class="form-group" style="margin-bottom:0;">
                    <label for="s_area" class="form-label">Neighborhood</label>
                    <select id="s_area" name="neighborhood" class="form-control">
                        <option value="">All Accra Locations</option>
                        <?php foreach (['East Legon', 'Cantonments', 'Sakumono'] as $area): ?>
                            <option value="<?php echo $area; ?>" <?php echo $filterArea === $area ? 'selected' : ''; ?>><?php echo $area; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="s_guests" class="form-label">Minimum Guests</label>
                    <select id="s_guests" name="min_guests" class="form-control">
                        <option value="0">Any Guest Count</option>
                        <option value="2" <?php echo $filterGuests === 2 ? 'selected' : ''; ?>>2+ Guests</option>
                        <option value="4" <?php echo $filterGuests === 4 ? 'selected' : ''; ?>>4+ Guests</option>
                        <option value="6" <?php echo $filterGuests === 6 ? 'selected' : ''; ?>>6+ Guests</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="s_rate" class="form-label">Max Nightly Rate (GH₵)</label>
                    <select id="s_rate" name="max_rate" class="form-control">
                        <option value="0">Any Budget</option>
                        <option value="800" <?php echo (int)$filterRate === 800 ? 'selected' : ''; ?>>Up to GH₵ 800 / night</option>
                        <option value="1200" <?php echo (int)$filterRate === 1200 ? 'selected' : ''; ?>>Up to GH₵ 1,200 / night</option>
                        <option value="2000" <?php echo (int)$filterRate === 2000 ? 'selected' : ''; ?>>Up to GH₵ 2,000 / night</option>
                    </select>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-navy">Filter Stays</button>
                    <a href="<?php echo Validator::escape(appUrl('views/stays/catalog.php')); ?>" class="btn btn-outline-dark">Reset</a>
                </div>
            </div>
        </form>

        <!-- RENTAL LISTINGS WITH LIVE AJAX AVAILABILITY CHECK -->
        <div class="cards-grid" style="margin-bottom:2.5rem;">
            <?php if (!empty($properties)): ?>
                <?php foreach ($properties as $prop): ?>
                    <?php $pid = (int)$prop['property_id']; ?>
                    <article class="card">
                        <div class="card-media">
                            <img src="<?php echo Validator::escape(appUrl($prop['image_url'])); ?>" alt="<?php echo Validator::escape($prop['title']); ?>">
                        </div>
                        <div class="card-body">
                            <div class="card-meta">
                                <span class="meta-tag"><?php echo Validator::escape($prop['neighborhood']); ?></span>
                                <span class="meta-tag"><?php echo Validator::escape($prop['property_type']); ?></span>
                                <span class="meta-tag">Max <?php echo (int)$prop['max_guests']; ?> Guests</span>
                            </div>

                            <h3 class="card-title"><?php echo Validator::escape($prop['title']); ?></h3>
                            <p style="font-size:0.9rem; color:var(--slate-600);"><?php echo Validator::escape($prop['description']); ?></p>
                            <p style="font-size:0.82rem; color:var(--slate-700); background:var(--slate-100); padding:0.6rem; border-radius:6px;">
                                <strong>Amenities:</strong> <?php echo Validator::escape($prop['amenities']); ?>
                            </p>

                            <div class="card-price">
                                <?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$prop['nightly_rate'], 2); ?>
                                <span style="font-size:0.82rem; font-weight:500; color:var(--slate-600);">/ night (+ <?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$prop['cleaning_fee'], 2); ?> cleaning)</span>
                            </div>

                            <!-- INLINE AJAX AVAILABILITY & RESERVATION FORM -->
                            <form action="<?php echo Validator::escape(appUrl('controllers/StayController.php?action=reserve_stay')); ?>"
                                  method="POST"
                                  class="stay-booking-form"
                                  data-validate="true"
                                  data-form-type="stay_booking"
                                  data-check-url="<?php echo Validator::escape(appUrl('controllers/StayController.php?action=check_availability')); ?>"
                                  data-property-id="<?php echo $pid; ?>"
                                  style="margin-top:0.5rem; padding-top:0.75rem; border-top:1px dashed var(--slate-200);">
                                <?php echo Security::csrfField(); ?>
                                <input type="hidden" name="property_id" value="<?php echo $pid; ?>">

                                <div class="cards-grid" style="grid-template-columns: 1fr 1fr; gap:0.55rem; margin-bottom:0.55rem;">
                                    <div>
                                        <label class="form-label" style="font-size:0.78rem;">Check-In</label>
                                        <input type="date" name="check_in" class="form-control stay-checkin" min="<?php echo $todayStr; ?>" required style="padding:0.45rem; font-size:0.84rem;">
                                    </div>
                                    <div>
                                        <label class="form-label" style="font-size:0.78rem;">Check-Out</label>
                                        <input type="date" name="check_out" class="form-control stay-checkout" min="<?php echo $tomorrowStr; ?>" required style="padding:0.45rem; font-size:0.84rem;">
                                    </div>
                                </div>

                                <div class="form-group" style="margin-bottom:0.6rem;">
                                    <label class="form-label" style="font-size:0.78rem;">Guests (Max <?php echo (int)$prop['max_guests']; ?>)</label>
                                    <input type="number" name="guests_count" class="form-control stay-guests" min="1" max="<?php echo (int)$prop['max_guests']; ?>" value="1" required style="padding:0.45rem; font-size:0.84rem;">
                                </div>

                                <div class="stay-status-box" style="font-size:0.82rem; padding:0.55rem 0.7rem; border-radius:6px; background:var(--slate-100); color:var(--slate-700); margin-bottom:0.65rem;">
                                    Select check-in &amp; check-out dates to check live availability.
                                </div>

                                <button type="submit" class="btn btn-gold stay-submit-btn" style="width:100%;">
                                    Reserve Dates &amp; Add to Cart
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card" style="padding:1.5rem;">
                    <p>No apartments match your selected criteria. Click <strong>Reset</strong> to view all APAL Stays properties.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- LOGGED-IN GUEST RESERVATIONS TRACKER -->
        <?php if (Security::isAuthenticated() && ($_SESSION['user_role'] ?? '') === 'client'): ?>
            <div class="card" style="padding:1.5rem;">
                <h2 style="font-size:1.2rem; margin-bottom:0.85rem;">My APAL Stays Reservations</h2>
                <?php if (!empty($userBookings)): ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Booking Code</th>
                                    <th>Residence</th>
                                    <th>Check-In &rarr; Check-Out</th>
                                    <th>Guests</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($userBookings as $b): ?>
                                    <tr>
                                        <td><strong><?php echo Validator::escape($b['booking_code']); ?></strong></td>
                                        <td><?php echo Validator::escape($b['property_title']); ?><br><small><?php echo Validator::escape($b['neighborhood']); ?></small></td>
                                        <td><?php echo Validator::escape($b['check_in']); ?> &rarr; <?php echo Validator::escape($b['check_out']); ?> (<?php echo (int)$b['nights']; ?> nights)</td>
                                        <td><?php echo (int)$b['guests_count']; ?></td>
                                        <td><strong><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$b['total_amount'], 2); ?></strong></td>
                                        <td>
                                            <span class="meta-tag" style="<?php echo $b['booking_status'] === 'confirmed' ? 'background:var(--emerald-100);color:var(--emerald-700);' : 'background:var(--gold-100);color:#78350f;'; ?>">
                                                <?php echo Validator::escape(strtoupper(str_replace('_', ' ', $b['booking_status']))); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color:var(--slate-600); font-size:0.9rem;">No short-stay reservations yet. Choose dates on any property above to reserve.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
