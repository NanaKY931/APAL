<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 55% | Independent Student Contribution: 45% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Paystack API endpoint constants and dynamic callback URL mapping.
 *   - Why AI Was Used: To structure clean sandbox payment initialization and server-side cURL transaction verification.
 *   - Implications of Using AI: Requires pasting valid Paystack Test Public and Secret keys before running live checkout demos.
 *
 * Independent Student Contribution:
 *   - Selection of GHS currency, Paystack sandbox isolation policy (protecting APAL corporate accounts), and callback routing.
 *   - Why Handled Independently: Designed to satisfy company consent rules and the mandatory Paystack payment rubric.
 * ============================================================================
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'paystack.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

require_once __DIR__ . '/app.php';

// Optional gitignored local override file for test/sandbox keys on localhost
// or deployments that cannot set Apache/env variables.
$localPaystackFile = __DIR__ . '/paystack.local.php';
if (is_file($localPaystackFile)) {
    require_once $localPaystackFile;
}

// Prefer environment variables (set these in your Apache vhost, .env loader, or
// shell before `php -S`) so real sandbox keys never have to live in source.
// Falls back to the placeholder strings so the "keys not configured" warning
// in PaymentController still fires on a fresh checkout.
if (!defined('PAYSTACK_PUBLIC_KEY')) {
    define('PAYSTACK_PUBLIC_KEY', getenv('PAYSTACK_PUBLIC_KEY') ?: 'pk_test_replace_with_your_paystack_public_key');
}
if (!defined('PAYSTACK_SECRET_KEY')) {
    define('PAYSTACK_SECRET_KEY', getenv('PAYSTACK_SECRET_KEY') ?: 'sk_test_replace_with_your_paystack_secret_key');
}

define('PAYSTACK_INIT_URL', 'https://api.paystack.co/transaction/initialize');
define('PAYSTACK_VERIFY_URL', 'https://api.paystack.co/transaction/verify/');
define('PAYSTACK_CALLBACK_URL', appUrl('controllers/PaymentController.php?action=verify'));

// Server-to-server webhook endpoint: register this exact URL in the Paystack
// Dashboard under Settings -> API Keys & Webhooks -> Webhook URL. Paystack
// calls this directly (no browser involved), so a payment still gets settled
// even if the customer closes the tab before the callback redirect fires.
define('PAYSTACK_WEBHOOK_URL', appUrl('controllers/PaymentController.php?action=webhook'));
