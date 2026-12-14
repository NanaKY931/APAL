<?php
declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'paystack.local.example.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

// Copy this file to paystack.local.php (gitignored) and add your Paystack Test keys.
define('PAYSTACK_PUBLIC_KEY', 'pk_test_replace_with_your_paystack_public_key');
define('PAYSTACK_SECRET_KEY', 'sk_test_replace_with_your_paystack_secret_key');
