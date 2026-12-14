<?php

/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 40% | Independent Student Contribution: 60% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Responsive dual-stream storefront homepage querying build_packages and rental_properties via PDO prepared statements.
 *   - Why AI Was Used: To present APAL's integrated Design-Build Contracting and Short-Term Property Rental value proposition with live catalog previews.
 *   - Implications of Using AI: Includes graceful fallback handling if the SQL schema has not yet been imported on a fresh server.
 *
 * Independent Student Contribution:
 *   -  Cross-checking compliance with business model and client company standards via 
 *   - End-to-end Design-Build workflow steps (Consultation -> Agreement -> Build -> Key Handover) and APAL Stays showcase.
 *   - Why Handled Independently: Directly translates the approved APAL business plan into a working e-commerce storefront.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/Security.php';
require_once __DIR__ . '/helpers/Validator.php';

Security::initSession();

$buildPackages = [];
$rentalUnits = [];

try {
    $pdo = Database::getConnection();
    $buildPackages = $pdo->query(
        'SELECT package_id, title, house_type, bedrooms, bathrooms, floor_area_sqm, estimated_months, base_build_cost, blueprint_boq_price, finishing_tier, summary, image_url
         FROM build_packages
         WHERE is_available = 1
         ORDER BY package_id ASC
         LIMIT 3'
    )->fetchAll();

    $rentalUnits = $pdo->query(
        'SELECT property_id, title, neighborhood, property_type, bedrooms, bathrooms, max_guests, nightly_rate, description, image_url
         FROM rental_properties
         WHERE is_active = 1
         ORDER BY property_id ASC
         LIMIT 3'
    )->fetchAll();
} catch (Throwable $e) {
    error_log('Homepage catalog fetch notice: ' . $e->getMessage());
}

$pageTitle = 'Turnkey Design-Build & Short-Term Stays';
$activeNav = 'home';

require_once __DIR__ . '/views/layouts/header.php';
?>
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="eyebrow">One Unified Platform &bull; Two Commercial Streams</span>
            <h1>Build Your Dream Home or Book an Executive Stay in Accra.</h1>
            <p>
                <strong>Anointed Pillars Associates Limited (APAL)</strong> brings end-to-end residential design-build contracting and furnished short-term apartment rentals together under one transparent digital roof.
            </p>
            <div class="btn-group">
                <a href="<?php echo Validator::escape(appUrl('views/build/catalog.php')); ?>" class="btn btn-gold">Explore Design-Build Homes</a>
                <a href="<?php echo Validator::escape(appUrl('views/stays/catalog.php')); ?>" class="btn btn-outline-light">Browse APAL Stays</a>
                <?php if (!Security::isAuthenticated()): ?>
                        <a href="<?php echo Validator::escape(appUrl('views/auth/login.php')); ?>" class="btn btn-ghost-light">One-Door Portal Sign In</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-panel">
            <h2 style="font-size:1.15rem; margin-bottom:1rem; color:#fde68a;">How Our Holistic Commerce Model Works</h2>
            <div style="display:flex; flex-direction:column; gap:1rem;">
                <div style="background:rgba(255,255,255,0.06); padding:1rem; border-radius:8px; border-left:3px solid var(--gold-500);">
                    <strong style="display:block; margin-bottom:0.25rem;">1. Turnkey Design-Build Contracting</strong>
                    <span style="font-size:0.88rem; color:#cbd5e1;">
                        Book an architectural consultation, purchase verified floor plans &amp; BoQs, lock in build timelines and milestone tranches, and track progress until key handover.
                    </span>
                </div>
                <div style="background:rgba(255,255,255,0.06); padding:1rem; border-radius:8px; border-left:3px solid #38bdf8;">
                    <strong style="display:block; margin-bottom:0.25rem;">2. APAL Stays (Short-Term &amp; Airbnb Leasing)</strong>
                    <span style="font-size:0.88rem; color:#cbd5e1;">
                        Reserve APAL-engineered serviced apartments and villas in East Legon, Cantonments, and Sakumono with instant availability checks and Paystack checkout.
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="stream-pill stream-build">Stream 1 &bull; Design-Build Contracting</span>
                <h2>Turnkey Residential Prototypes</h2>
                <p>From initial consultation and architectural planning to site mobilization, milestone billing, and final key handover.</p>
            </div>
            <a href="<?php echo Validator::escape(appUrl('views/build/catalog.php')); ?>" class="btn btn-navy">View All Build Packages &rarr;</a>
        </div>
        <div class="cards-grid">
            <?php if (!empty($buildPackages)): ?>
                    <?php foreach ($buildPackages as $pkg): ?>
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
                                        <span class="meta-tag"><?php echo (int) $pkg['bedrooms']; ?> Beds &bull; <?php echo (int) $pkg['bathrooms']; ?> Baths</span>
                                        <span class="meta-tag"><?php echo (int) $pkg['estimated_months']; ?> Months Build</span>
                                    </div>
                                    <h3 class="card-title"><?php echo Validator::escape($pkg['title']); ?></h3>
                                    <p style="font-size:0.9rem; color:var(--slate-600);"><?php echo Validator::escape($pkg['summary']); ?></p>
                                    <div class="card-price">
                                        Est. Turnkey: <?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float) $pkg['base_build_cost'], 2); ?>
                                        <div style="font-size:0.8rem; font-weight:500; color:var(--slate-600);">
                                            Blueprint &amp; BoQ Package: <?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float) $pkg['blueprint_boq_price'], 2); ?>
                                        </div>
                                    </div>
                                    <a href="<?php echo Validator::escape(appUrl('views/build/catalog.php')); ?>" class="btn btn-outline-dark" style="margin-top:0.5rem;">Configure &amp; Book Consultation</a>
                                </div>
                            </article>
                    <?php endforeach; ?>
            <?php else: ?>
                    <div class="card" style="padding:1.5rem;"><p>Import <code>sql/apal_ecommerce.sql</code> in phpMyAdmin to populate the live Design-Build catalog.</p></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section" style="background:var(--slate-100); border-top:1px solid var(--slate-200); border-bottom:1px solid var(--slate-200);">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="stream-pill stream-stays">Stream 2 &bull; APAL Stays</span>
                <h2>Furnished Short-Term &amp; Executive Rentals</h2>
                <p>Direct short-let bookings in APAL-built residences with zero third-party OTA commissions.</p>
            </div>
            <a href="<?php echo Validator::escape(appUrl('views/stays/catalog.php')); ?>" class="btn btn-navy">Check Stay Availability &rarr;</a>
        </div>
        <div class="cards-grid">
            <?php if (!empty($rentalUnits)): ?>
                    <?php foreach ($rentalUnits as $unit): ?>
                            <article class="card">
                                <div class="card-media">
                                    <img src="<?php echo Validator::escape(appUrl($unit['image_url'])); ?>" alt="<?php echo Validator::escape($unit['title']); ?>">
                                </div>
                                <div class="card-body">
                                    <div class="card-meta">
                                        <span class="meta-tag"><?php echo Validator::escape($unit['neighborhood']); ?></span>
                                        <span class="meta-tag"><?php echo (int) $unit['bedrooms']; ?> Bed &bull; Max <?php echo (int) $unit['max_guests']; ?> Guests</span>
                                    </div>
                                    <h3 class="card-title"><?php echo Validator::escape($unit['title']); ?></h3>
                                    <p style="font-size:0.9rem; color:var(--slate-600);"><?php echo Validator::escape($unit['description']); ?></p>
                                    <div class="card-price">
                                        <?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float) $unit['nightly_rate'], 2); ?> <span style="font-size:0.82rem; font-weight:500; color:var(--slate-600);">/ night</span>
                                    </div>
                                    <a href="<?php echo Validator::escape(appUrl('views/stays/catalog.php')); ?>" class="btn btn-gold" style="margin-top:0.5rem;">Select Dates &amp; Reserve</a>
                                </div>
                            </article>
                    <?php endforeach; ?>
            <?php else: ?>
                    <div class="card" style="padding:1.5rem;"><p>Import <code>sql/apal_ecommerce.sql</code> in phpMyAdmin to populate the live APAL Stays catalog.</p></div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/views/layouts/footer.php'; ?>
