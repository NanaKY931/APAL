<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 55% | Independent Student Contribution: 45% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Responsive multi-column footer template with dynamic appUrl() links.
 *   - Why AI Was Used: To provide consistent navigation to policy pages, contact details, and the One-Door entryway across all views.
 *   - Implications of Using AI: Closes the main layout wrapper opened by views/layouts/header.php.
 *
 * Independent Student Contribution:
 *   - Links to Insurance Policy, Company Terms, Privacy, and dual-stream directories.
 *   - Why Handled Independently: Aligned with the mandatory policy and navigation checks in the grading rubric.
 * ============================================================================
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'footer.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}
?>
</main>
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <h4><?php echo Validator::escape(APP_NAME); ?></h4>
                <p style="font-size:0.86rem; color:#94a3b8;">
                    A unified digital platform by <?php echo Validator::escape(COMPANY_LEGAL_NAME); ?> integrating turnkey residential design-build contracting and short-term furnished apartment stays in Greater Accra.
                </p>
            </div>
            <div>
                <h4>Commercial Streams</h4>
                <ul class="footer-links">
                    <li><a href="<?php echo Validator::escape(appUrl('views/build/catalog.php')); ?>">Turnkey House Prototypes</a></li>
                    <li><a href="<?php echo Validator::escape(appUrl('views/build/catalog.php#consultationBooking')); ?>">Book Architectural Consultation</a></li>
                    <li><a href="<?php echo Validator::escape(appUrl('views/stays/catalog.php')); ?>">APAL Stays Short-Term Rentals</a></li>
                    <li><a href="<?php echo Validator::escape(appUrl('views/auth/login.php')); ?>">One-Door Client &amp; Admin Portal</a></li>
                </ul>
            </div>
            <div>
                <h4>Governance &amp; Policies</h4>
                <ul class="footer-links">
                    <li><a href="<?php echo Validator::escape(appUrl('views/policies/insurance.php')); ?>">Construction &amp; Stay Insurance Policy</a></li>
                    <li><a href="<?php echo Validator::escape(appUrl('views/policies/company_policies.php')); ?>">Terms, Privacy &amp; Refund Policies</a></li>
                    <li><a href="<?php echo Validator::escape(appUrl('views/policies/contact.php')); ?>">Contact &amp; Accra Office</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?php echo date('Y'); ?> <?php echo Validator::escape(COMPANY_LEGAL_NAME); ?>. All rights reserved.</span>
            <span>Design-Build Contracting &amp; Short-Stay Rentals, Accra</span>
        </div>
    </div>
</footer>
</body>
</html>
