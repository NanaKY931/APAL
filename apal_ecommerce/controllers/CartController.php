<?php

/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 40% | Independent Student Contribution: 60% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - POST-only cart management controller enforcing CSRF validation and user_id ownership on item removal.
 *   - Why AI Was Used: To allow clients to review and modify items in their unified cart safely before Paystack checkout.
 *   - Implications of Using AI: Blocks GET requests and enforces Post/Redirect/Get SweetAlert2 notifications.
 *
 * Independent Student Contribution:
 *   - Cross-stream cart cleanup integration.
 *   - Why Handled Independently: Eliminates redundant cart requests and prevents cross-user cart tampering.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/Cart.php';

Security::initSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . appUrl('views/checkout/cart.php'));
    exit;
}

if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    Security::setFlash('error', 'Security Token Expired', 'Please refresh the cart page and try again.');
    header('Location: ' . appUrl('views/checkout/cart.php'));
    exit;
}

Security::requireLogin();

$userId = (int) $_SESSION['user_id'];
$action = Validator::cleanString($_GET['action'] ?? $_POST['action'] ?? '');

try {
    $cartModel = new Cart();

    if ($action === 'remove') {
        $cartId = (int) ($_POST['cart_id'] ?? 0);
        if ($cartId > 0 && $cartModel->removeItem($cartId, $userId)) {
            Security::setFlash('success', 'Item Removed', 'The selected item has been removed from your cart.');
        } else {
            Security::setFlash('warning', 'Item Not Found', 'Could not remove the requested cart item.');
        }
        header('Location: ' . appUrl('views/checkout/cart.php'));
        exit;
    }

    if ($action === 'clear') {
        $cartModel->clearUserCart($userId);
        Security::setFlash('info', 'Cart Cleared', 'All pending items have been cleared from your cart.');
        header('Location: ' . appUrl('views/checkout/cart.php'));
        exit;
    }

    header('Location: ' . appUrl('views/checkout/cart.php'));
    exit;
} catch (Throwable $e) {
    error_log('CartController Error: ' . $e->getMessage());
    Security::setFlash('error', 'Cart Error', 'Unable to update your cart right now.');
    header('Location: ' . appUrl('views/checkout/cart.php'));
    exit;
}
