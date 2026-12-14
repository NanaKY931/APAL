<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Unified cross-stream shopping cart and Paystack checkout view with verified transaction history.
 *   - Why AI Was Used: To let authenticated clients review queued Design-Build and APAL Stays items, remove items, and initiate Paystack checkout.
 *   - Implications of Using AI: Protected by Security::requireLogin() and backed by server-side price calculation.
 *
 * Independent Student Contribution:
 *   - Dual-stream cart summary and Paystack payment gateway trigger.
 *   - Why Handled Independently: Unifies both APAL commercial streams into a single checkout experience.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../helpers/Security.php';
require_once __DIR__ . '/../../helpers/Validator.php';
require_once __DIR__ . '/../../models/Cart.php';
require_once __DIR__ . '/../../models/Transaction.php';

Security::initSession();
Security::requireLogin();

$userId = (int)$_SESSION['user_id'];
$cartItems = [];
$cartTotal = 0.0;
$transactions = [];

try {
    $cartModel = new Cart();
    $txModel   = new Transaction();
    $cartItems = $cartModel->getItemsByUser($userId);
    $cartTotal = $cartModel->getCartTotal($userId);
    $transactions = $txModel->getUserTransactions($userId);
} catch (Throwable $e) {
    error_log('Cart view error: ' . $e->getMessage());
}

$pageTitle = 'Unified Cart & Paystack Checkout';
$activeNav = 'cart';

require_once __DIR__ . '/../layouts/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="stream-pill stream-build">Unified Cross-Stream Checkout</span>
                <h1>Shopping Cart &amp; Paystack Payment Portal</h1>
                <p>Review your queued Design-Build services and APAL Stays reservations before completing payment via Paystack (Mobile Money &amp; Card).</p>
            </div>
            <div class="btn-group">
                <a href="<?php echo Validator::escape(appUrl('views/build/catalog.php')); ?>" class="btn btn-outline-dark">+ Design-Build</a>
                <a href="<?php echo Validator::escape(appUrl('views/stays/catalog.php')); ?>" class="btn btn-outline-dark">+ APAL Stays</a>
            </div>
        </div>

        <?php if (!empty($cartItems)): ?>
            <div class="card" style="padding:1.5rem; margin-bottom:2rem; border-top:4px solid var(--gold-500);">
                <div class="table-responsive" style="margin-bottom:1.25rem;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Commercial Stream</th>
                                <th>Item &amp; Reservation Details</th>
                                <th>Amount (GHS)</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): ?>
                                <?php
                                    $meta = !empty($item['meta_json']) ? json_decode((string)$item['meta_json'], true) : [];
                                    $isBuild = ($item['stream_type'] === 'design_build');
                                ?>
                                <tr>
                                    <td>
                                        <span class="stream-pill <?php echo $isBuild ? 'stream-build' : 'stream-stays'; ?>">
                                            <?php echo $isBuild ? 'Design-Build' : 'APAL Stays'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo Validator::escape($item['item_title']); ?></strong>
                                        <?php if (is_array($meta) && !empty($meta)): ?>
                                            <div style="font-size:0.82rem; color:var(--slate-600); margin-top:0.25rem;">
                                                <?php foreach ($meta as $k => $v): ?>
                                                    <span class="meta-tag" style="margin-right:0.35rem; margin-bottom:0.2rem;">
                                                        <?php echo Validator::escape(ucwords(str_replace('_', ' ', (string)$k))); ?>: <?php echo Validator::escape((string)$v); ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$item['unit_price'], 2); ?></strong></td>
                                    <td>
                                        <form action="<?php echo Validator::escape(appUrl('controllers/CartController.php?action=remove')); ?>" method="POST">
                                            <?php echo Security::csrfField(); ?>
                                            <input type="hidden" name="cart_id" value="<?php echo (int)$item['cart_id']; ?>">
                                            <button type="submit" class="btn btn-outline-dark" style="padding:0.35rem 0.7rem; font-size:0.8rem; color:var(--crimson-700);">
                                                Remove
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:1rem; padding-top:1rem; border-top:2px solid var(--slate-100);">
                    <div>
                        <form action="<?php echo Validator::escape(appUrl('controllers/CartController.php?action=clear')); ?>" method="POST" style="display:inline;">
                            <?php echo Security::csrfField(); ?>
                            <button type="submit" class="btn btn-outline-dark">Clear Cart</button>
                        </form>
                    </div>

                    <div style="text-align:right;">
                        <div style="font-size:0.85rem; color:var(--slate-600);">Total Payable via Paystack</div>
                        <div style="font-size:1.65rem; font-weight:800; color:var(--navy-900); margin-bottom:0.65rem;">
                            <?php echo APP_CURRENCY_SYMBOL . ' ' . number_format($cartTotal, 2); ?>
                        </div>
                        <form action="<?php echo Validator::escape(appUrl('controllers/PaymentController.php?action=initialize')); ?>" method="POST" data-validate="true" data-form-type="paystack_checkout">
                            <?php echo Security::csrfField(); ?>
                            <button type="submit" class="btn btn-gold" style="padding:0.75rem 1.6rem; font-size:1rem;">
                                Pay Now with Paystack (MoMo / Card)
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="card" style="padding:1.75rem; margin-bottom:2rem;">
                <h3>Your Cart is Currently Empty</h3>
                <p style="color:var(--slate-600); margin-block:0.5rem 1rem;">
                    Explore our Design-Build house prototypes, schedule a paid architectural consultation, or reserve an APAL Stays short-term apartment.
                </p>
                <div class="btn-group">
                    <a href="<?php echo Validator::escape(appUrl('views/build/catalog.php')); ?>" class="btn btn-navy">Browse Design-Build</a>
                    <a href="<?php echo Validator::escape(appUrl('views/stays/catalog.php')); ?>" class="btn btn-gold">Browse APAL Stays</a>
                </div>
            </div>
        <?php endif; ?>

        <!-- VERIFIED PAYSTACK TRANSACTION HISTORY -->
        <div class="card" style="padding:1.5rem;">
            <h2 style="font-size:1.2rem; margin-bottom:0.85rem;">My Paystack Payment Receipts</h2>
            <?php if (!empty($transactions)): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Paystack Reference</th>
                                <th>Stream</th>
                                <th>Order Summary</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $tx): ?>
                                <tr>
                                    <td><code><?php echo Validator::escape($tx['paystack_reference']); ?></code></td>
                                    <td><?php echo Validator::escape(strtoupper(str_replace('_', ' ', $tx['stream_type']))); ?></td>
                                    <td style="font-size:0.84rem;"><?php echo Validator::escape($tx['order_summary']); ?></td>
                                    <td><strong><?php echo APP_CURRENCY_SYMBOL . ' ' . number_format((float)$tx['amount'], 2); ?></strong></td>
                                    <td>
                                        <span class="meta-tag" style="<?php echo $tx['payment_status'] === 'success' ? 'background:var(--emerald-100);color:var(--emerald-700);' : 'background:var(--gold-100);color:#78350f;'; ?>">
                                            <?php echo Validator::escape(strtoupper($tx['payment_status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($tx['payment_status'] === 'success'): ?>
                                            <a href="<?php echo Validator::escape(appUrl('views/checkout/receipt.php?ref=' . urlencode($tx['paystack_reference']))); ?>" class="btn btn-outline-dark" style="padding:0.35rem 0.7rem; font-size:0.8rem;">
                                                View Receipt
                                            </a>
                                        <?php else: ?>
                                            <span style="font-size:0.8rem; color:var(--slate-400);">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="color:var(--slate-600); font-size:0.9rem;">No Paystack transactions recorded yet.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
