<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 55% | Independent Student Contribution: 45% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Responsive Contact Page with validated inquiry form and Accra office directory.
 *   - Why AI Was Used: To satisfy the mandatory Contacts Page testing requirement with SweetAlert2 feedback and database persistence.
 *   - Implications of Using AI: Pre-fills authenticated user's name and email when signed in.
 *
 * Independent Student Contribution:
 *   - North Kaneshie Accra office coordinates and dual-stream inquiry selector.
 *   - Why Handled Independently: Provides direct communication channels for both homebuilders and short-stay guests.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../helpers/Security.php';
require_once __DIR__ . '/../../helpers/Validator.php';

Security::initSession();

$prefillName  = $_SESSION['user_name'] ?? '';
$prefillEmail = $_SESSION['user_email'] ?? '';

$pageTitle = 'Contact & Accra Office';
$activeNav = 'contact';

require_once __DIR__ . '/../layouts/header.php';
?>
<section class="hero" style="padding-block:2.25rem;">
    <div class="container">
        <span class="eyebrow">Client &amp; Guest Support</span>
        <h1 style="font-size:clamp(1.55rem, 3.5vw, 2.3rem);">Contact APAL Homes &amp; Stays</h1>
        <p style="max-width:740px; margin-bottom:0;">
            Reach our Design-Build Engineering Desk or APAL Stays Hospitality Team in Accra, Ghana.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 310px), 1fr)); align-items:start;">
            <!-- OFFICE DETAILS -->
            <div class="card" style="padding:1.5rem; border-top:4px solid var(--navy-900);">
                <h2 style="font-size:1.25rem; margin-bottom:0.75rem;">Head Office &amp; Operations Base</h2>
                <div style="display:grid; gap:0.85rem; font-size:0.92rem; color:var(--slate-700);">
                    <div>
                        <strong>Physical Address:</strong><br>
                        North Kaneshie, Accra, Ghana<br>
                        Digital Address: <code>GA-171-5469</code>
                    </div>
                    <div>
                        <strong>Postal Address:</strong><br>
                        P.O. Box GP 18345, Accra
                    </div>
                    <div>
                        <strong>Consultation &amp; Reservation Hours:</strong><br>
                        Monday – Friday: 8:30 AM – 5:00 PM GMT<br>
                        Saturday (Site Visits &amp; Check-Ins): 9:00 AM – 2:00 PM GMT
                    </div>
                    <div>
                        <strong>Direct Support Channels:</strong><br>
                        Design-Build Desk &amp; APAL Stays Concierge<br>
                        <a href="<?php echo Validator::escape(appUrl('views/build/catalog.php#consultationBooking')); ?>" style="color:var(--terracotta); font-weight:600; text-decoration:underline;">
                            Schedule an Online or In-Person Consultation &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <!-- VALIDATED INQUIRY FORM -->
            <div class="card" style="padding:1.5rem; border-top:4px solid var(--gold-500);">
                <h2 style="font-size:1.25rem; margin-bottom:0.75rem;">Send Us a Direct Inquiry</h2>
                <form action="<?php echo Validator::escape(appUrl('controllers/InquiryController.php')); ?>" method="POST" data-validate="true" data-form-type="contact_inquiry" novalidate>
                    <?php echo Security::csrfField(); ?>

                    <div class="form-group">
                        <label for="c_name" class="form-label">Full Name</label>
                        <input type="text" id="c_name" name="sender_name" class="form-control" data-clean="true" value="<?php echo Validator::escape($prefillName); ?>" placeholder="Your full name" required>
                    </div>

                    <div class="form-group">
                        <label for="c_email" class="form-label">Email Address</label>
                        <input type="email" id="c_email" name="sender_email" class="form-control" data-clean="true" value="<?php echo Validator::escape($prefillEmail); ?>" placeholder="you@example.com" required>
                    </div>

                    <div class="form-group">
                        <label for="c_phone" class="form-label">Phone / WhatsApp (Optional)</label>
                        <input type="tel" id="c_phone" name="sender_phone" class="form-control" data-clean="true" placeholder="+233244123456">
                    </div>

                    <div class="form-group">
                        <label for="c_stream" class="form-label">Department / Commercial Stream</label>
                        <select id="c_stream" name="stream_interest" class="form-control">
                            <option value="Design-Build Construction">Design-Build Construction</option>
                            <option value="APAL Stays Rental">APAL Stays Rental</option>
                            <option value="General / Policy Inquiry">General / Policy Inquiry</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="c_subject" class="form-label">Subject</label>
                        <input type="text" id="c_subject" name="subject" class="form-control" data-clean="true" placeholder="e.g., Custom 4-Bedroom Quote or Extended Stay" required>
                    </div>

                    <div class="form-group">
                        <label for="c_msg" class="form-label">Message</label>
                        <textarea id="c_msg" name="message" rows="4" class="form-control" data-clean="true" placeholder="Describe your building site, timeline, or stay requirements..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-navy" style="width:100%;">Submit Inquiry</button>
                </form>
            </div>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
