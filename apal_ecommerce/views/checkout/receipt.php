<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 55% | Independent Student Contribution: 45% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Verified Paystack transaction receipt view scoped strictly to the authenticated user.
 *   - Why AI Was Used: To provide immediate confirmation and an official payment record after Paystack callback verification.
 *   - Implications of Using AI: Requires both authenticated session and matching user_id ownership of the transaction reference.
 *
 * Independent Student Contribution:
 *   - Cross-stream post-payment navigation links.
 *   - Why Handled Independently: Completes the live Paystack payment demo flow.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../helpers/Security.php';
require_once __DIR__ . '/../../helpers/Validator.php';
require_once __DIR__ . '/../../models/Transaction.php';

Security::initSession();
Security::requireLogin();

$userId = (int)$_SESSION['user_id'];
$ref = Validator::cleanString($_GET['ref'] ?? '');
$tx = null;

if ($ref !== '') {
    try {
        $txModel = new Transaction();
        $tx = $txModel->findByReferenceAndUser($ref, $userId);
    } catch (Throwable $e) {
        $tx = null;
    }
}

if (!$tx || $tx['payment_status'] !== 'success') {
    Security::setFlash('warning', 'Receipt Unavailable', 'No verified payment receipt matches that reference.');
    header('Location: ' . appUrl('views/checkout/cart.php'));
    exit;
}

$pageTitle = 'Verified Payment Receipt';
$activeNav = 'cart';

require_once __DIR__ . '/../layouts/header.php';
?>
<section class="section">
    <div class="container" style="max-width:740px;">
        <div class="card" style="padding:2rem; border-top:5px solid var(--emerald-700);">
            <span class="meta-tag tag-success" style="margin-bottom:0.75rem;">
                &#10003; PAYSTACK VERIFIED TRANSACTION
            </span>
            <h1 style="font-size:1.55rem; margin-bottom:0.35rem;">Official Payment Receipt</h1>
            <p style="color:var(--slate-600); font-size:0.9rem; margin-bottom:1.5rem;">
                Thank you, <strong><?php echo Validator::escape($_SESSION['user_name'] ?? 'Client'); ?></strong>. Your payment has been verified and applied to your APAL account.
            </p>

            <div style="background:var(--slate-100); padding:1.25rem; border-radius:8px; margin-bottom:1.5rem; display:grid; gap:0.65rem; font-size:0.92rem;">
                <div><strong>Paystack Reference:</strong> <code><?php echo Validator::escape($tx['paystack_reference']); ?></code></div>
                <div><strong>Commercial Stream:</strong> <?php echo Validator::escape(strtoupper(str_replace('_', ' ', $tx['stream_type']))); ?></div>
                <div><strong>Payment Channel:</strong> <?php echo Validator::escape(strtoupper((string)($tx['payment_channel'] ?? 'Paystack'))); ?></div>
                <div><strong>Verified At:</strong> <?php echo Validator::escape((string)$tx['verified_at']); ?></div>
                <div><strong>Items Settled:</strong> <?php echo Validator::escape($tx['order_summary']); ?></div>
                <div style="font-size:1.2rem; padding-top:0.5rem; border-top:1px solid #cbd5e1;">
                    <strong>Total Paid: <?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$tx['amount'], 2); ?></strong>
                </div>
            </div>

            <div class="btn-group">
                <a href="<?php echo Validator::escape(appUrl('views/build/my_projects.php')); ?>" class="btn btn-navy">Go to My Projects</a>
                <a href="<?php echo Validator::escape(appUrl('views/stays/catalog.php')); ?>" class="btn btn-outline-dark">View My Stays</a>
                <button type="button" onclick="window.print()" class="btn btn-gold">Print Receipt</button>
            </div>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
