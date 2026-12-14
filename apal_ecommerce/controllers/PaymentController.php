<?php

/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 40% | Independent Student Contribution: 60% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Paystack API integration controller implementing server-side cURL transaction initialization and callback verification.
 *   - Why AI Was Used: To process live Paystack sandbox payments securely without trusting client-submitted prices or exposing secret keys.
 *   - Implications of Using AI: Requires valid Paystack Test Public and Secret keys in config/paystack.php and outbound HTTPS cURL access.
 *
 * Independent Student Contribution:
 *   - Dynamic stream classification ('design_build', 'apal_stays', or 'mixed') and server-computed GHS pesewa conversion.
 *   - Why Handled Independently: Directly fulfills the mandatory Paystack payment portal and security verification requirements.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/paystack.php';
require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/Transaction.php';

Security::initSession();

$action = Validator::cleanString($_GET['action'] ?? $_POST['action'] ?? '');

// ============================================================================
// WEBHOOK: Paystack calls this server-to-server, with no browser session, so it
// must run before Security::requireLogin() below. It authenticates the request
// itself via the x-paystack-signature HMAC header instead of a login — this is
// the same channel-independent path the "verify" action uses, so a payment
// still gets settled even if the customer never makes it back to the redirect
// (closed tab, network drop, etc.). Register PAYSTACK_WEBHOOK_URL (see
// config/paystack.php) in the Paystack Dashboard under
// Settings -> API Keys & Webhooks.
// ============================================================================
if ($action === 'webhook') {
    require_once __DIR__ . '/../models/Transaction.php';

    $rawBody = file_get_contents('php://input') ?: '';
    $signature = (string) ($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '');

    // Reject anything not signed with our secret key before touching the body at
    // all — this is what stands in for authentication on this endpoint.
    if (
        $signature === ''
        || strpos(PAYSTACK_SECRET_KEY, 'replace_with') !== false
        || !hash_equals(hash_hmac('sha512', $rawBody, PAYSTACK_SECRET_KEY), $signature)
    ) {
        error_log('Paystack webhook: missing/invalid signature.');
        http_response_code(401);
        exit('Invalid signature.');
    }

    $event = json_decode($rawBody, true);
    $eventType = (string) ($event['event'] ?? '');
    $data = is_array($event['data'] ?? null) ? $event['data'] : [];
    $reference = Validator::cleanString((string) ($data['reference'] ?? ''));

    if ($eventType === 'charge.success' && $reference !== '' && preg_match('/^[A-Za-z0-9\-_]+$/', $reference)) {
        try {
            $txModel = new Transaction();
            $localTx = $txModel->findByReference($reference);

            // Defense in depth: even though the payload is signature-verified,
            // re-check the paid amount against what we recorded at initialize
            // time before settling, exactly as the browser "verify" path does.
            if ($localTx) {
                $paidPesewas = (int) ($data['amount'] ?? 0);
                $expectedPesewas = (int) round((float) $localTx['amount'] * 100);
                $channel = (string) ($data['channel'] ?? 'paystack');

                if ($paidPesewas >= $expectedPesewas) {
                    $txModel->settleVerifiedTransactionByReference($reference, $channel);
                } else {
                    error_log("Paystack webhook: amount mismatch for {$reference}.");
                }
            }
        } catch (Throwable $e) {
            error_log('Paystack webhook settlement error: ' . $e->getMessage());
            // Still answer 200 below — Paystack retries on non-2xx, and the browser
            // "verify" callback will settle this idempotently if the customer
            // does return, so a transient DB hiccup here shouldn't trigger a
            // retry storm.
        }
    }

    // Paystack only cares that this responds 2xx; anything else triggers retries.
    http_response_code(200);
    echo 'OK';
    exit;
}

Security::requireLogin();

$userId = (int) $_SESSION['user_id'];
$userEmail = (string) ($_SESSION['user_email'] ?? '');

try {
    $cartModel = new Cart();
    $txModel = new Transaction();

    // ========================================================================
    // ACTION 1: INITIALIZE PAYSTACK TRANSACTION (POST + CSRF)
    // ========================================================================
    if ($action === 'initialize') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . appUrl('views/checkout/cart.php'));
            exit;
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::setFlash('error', 'Security Token Expired', 'Please refresh your cart and try again.');
            header('Location: ' . appUrl('views/checkout/cart.php'));
            exit;
        }

        // Verify Paystack Sandbox keys are configured
        if (
            strpos(PAYSTACK_SECRET_KEY, 'replace_with') !== false
            || strpos(PAYSTACK_PUBLIC_KEY, 'replace_with') !== false
            || PAYSTACK_SECRET_KEY === ''
        ) {
            Security::setFlash(
                'warning',
                'Paystack Sandbox Keys Needed',
                'Paste your Paystack Test Public & Secret keys into config/paystack.php to launch the live Paystack checkout gateway.'
            );
            header('Location: ' . appUrl('views/checkout/cart.php'));
            exit;
        }

        $items = $cartModel->getItemsByUser($userId);
        if (empty($items)) {
            Security::setFlash('warning', 'Empty Cart', 'Add a consultation, blueprint, milestone, or short stay before checking out.');
            header('Location: ' . appUrl('views/checkout/cart.php'));
            exit;
        }

        // Compute total strictly on the server from database records
        $totalAmount = 0.0;
        $streams = [];
        $summaryParts = [];

        foreach ($items as $it) {
            $lineTotal = (float) $it['unit_price'] * (int) $it['quantity'];
            $totalAmount += $lineTotal;
            $streams[$it['stream_type']] = true;
            $summaryParts[] = $it['item_title'] . ' (' . APP_CURRENCY_SYMBOL . ' ' . number_format($lineTotal, 2) . ')';
        }

        $streamType = count($streams) > 1 ? 'mixed' : (string) array_key_first($streams);
        $orderSummary = implode('; ', $summaryParts);
        $reference = 'APAL-TX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

        // Persist initialized transaction
        $txModel->createInitialized($userId, $reference, $streamType, $totalAmount, $orderSummary);

        // Paystack expects amount in pesewas (minor currency unit: GHS * 100)
        $amountInPesewas = (int) round($totalAmount * 100);

        // Paystack rejects reserved .demo TLDs during transaction initialization;
        // map seeded .demo accounts to .com for sandbox gateway calls only.
        $paystackEmail = str_ends_with(strtolower($userEmail), '.demo')
            ? (string) preg_replace('/\.demo$/i', '.com', $userEmail)
            : $userEmail;

        $payload = [
            'email' => $paystackEmail,
            'amount' => $amountInPesewas,
            'currency' => APP_CURRENCY,
            'reference' => $reference,
            'callback_url' => PAYSTACK_CALLBACK_URL,
            'metadata' => [
                'user_id' => $userId,
                'account_email' => $userEmail,
                'stream_type' => $streamType,
                'custom_fields' => [
                    [
                        'display_name' => 'Platform',
                        'variable_name' => 'platform',
                        'value' => APP_NAME,
                    ],
                ],
            ],
        ];

        [$rawResponse, $curlErr] = paystackHttpRequest(
            'POST',
            PAYSTACK_INIT_URL,
            [
                'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
                'Content-Type: application/json',
                'Cache-Control: no-cache',
            ],
            json_encode($payload) ?: '{}'
        );

        if ($rawResponse === false) {
            error_log('Paystack Init cURL Error: ' . $curlErr);
            $txModel->markTransactionFailed($reference, $userId);
            Security::setFlash('error', 'Gateway Connection Failed', 'Unable to reach Paystack servers. Check internet connectivity and try again.');
            header('Location: ' . appUrl('views/checkout/cart.php'));
            exit;
        }

        $decoded = json_decode((string) $rawResponse, true);
        if (!is_array($decoded) || empty($decoded['status']) || empty($decoded['data']['authorization_url'])) {
            $msg = $decoded['message'] ?? 'Paystack rejected transaction initialization.';
            $txModel->markTransactionFailed($reference, $userId);
            Security::setFlash('error', 'Paystack Initialization Error', (string) $msg);
            header('Location: ' . appUrl('views/checkout/cart.php'));
            exit;
        }

        // Redirect browser to Paystack hosted checkout portal (URL bar clearly visible)
        header('Location: ' . $decoded['data']['authorization_url']);
        exit;
    }

    // ========================================================================
    // ACTION 2: VERIFY PAYSTACK CALLBACK (GET ?reference=...)
    // ========================================================================
    if ($action === 'verify') {
        $reference = Validator::cleanString($_GET['reference'] ?? $_GET['trxref'] ?? '');
        if ($reference === '' || !preg_match('/^[A-Za-z0-9\-_]+$/', $reference)) {
            Security::setFlash('error', 'Invalid Payment Reference', 'Missing or malformed transaction reference.');
            header('Location: ' . appUrl('views/checkout/cart.php'));
            exit;
        }

        $localTx = $txModel->findByReferenceAndUser($reference, $userId);
        if (!$localTx) {
            Security::setFlash('error', 'Transaction Not Found', 'No matching transaction record was found for your account.');
            header('Location: ' . appUrl('views/checkout/cart.php'));
            exit;
        }

        if ($localTx['payment_status'] === 'success') {
            header('Location: ' . appUrl('views/checkout/receipt.php?ref=' . urlencode($reference)));
            exit;
        }

        [$rawVerify, $curlErr] = paystackHttpRequest(
            'GET',
            PAYSTACK_VERIFY_URL . rawurlencode($reference),
            [
                'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
                'Cache-Control: no-cache',
            ]
        );

        if ($rawVerify === false) {
            error_log('Paystack Verify cURL Error: ' . $curlErr);
            Security::setFlash('error', 'Verification Timeout', 'Could not verify payment with Paystack right now.');
            header('Location: ' . appUrl('views/checkout/cart.php'));
            exit;
        }

        $vData = json_decode((string) $rawVerify, true);
        $txStatus = $vData['data']['status'] ?? '';
        $paidPesewas = (int) ($vData['data']['amount'] ?? 0);
        $expectedPesewas = (int) round((float) $localTx['amount'] * 100);
        $channel = (string) ($vData['data']['channel'] ?? 'paystack');

        if (!empty($vData['status']) && $txStatus === 'success' && $paidPesewas >= $expectedPesewas) {
            $txModel->settleVerifiedTransaction($reference, $userId, $channel);
            Security::setFlash('success', 'Payment Verified via Paystack', 'Your booking/order has been confirmed and your receipt is ready.');
            header('Location: ' . appUrl('views/checkout/receipt.php?ref=' . urlencode($reference)));
            exit;
        }

        $txModel->markTransactionFailed($reference, $userId);
        Security::setFlash('error', 'Payment Not Completed', 'Paystack reported that the transaction was cancelled or unsuccessful.');
        header('Location: ' . appUrl('views/checkout/cart.php'));
        exit;
    }

    header('Location: ' . appUrl('views/checkout/cart.php'));
    exit;
} catch (Throwable $e) {
    error_log('PaymentController Error: ' . $e->getMessage());
    Security::setFlash('error', 'Checkout Error', 'An unexpected error occurred during payment processing.');
    header('Location: ' . appUrl('views/checkout/cart.php'));
    exit;
}

/**
 * Sends an HTTPS request to Paystack, preferring the PHP cURL extension,
 * then PHP's HTTPS stream wrapper, and finally the system `curl` binary when
 * Apache on Windows cannot load php_curl.dll.
 *
 * @return array{0: string|false, 1: string}
 */
function paystackHttpRequest(string $method, string $url, array $headers, ?string $jsonBody = null): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
        ];
        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = $jsonBody ?? '';
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        return [$raw, $err];
    }

    if (in_array('https', stream_get_wrappers(), true)) {
        $ctx = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $method === 'POST' ? ($jsonBody ?? '') : '',
                'timeout' => 30,
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        return [$raw !== false ? $raw : false, $raw === false ? 'HTTPS stream request failed.' : ''];
    }

    if (function_exists('proc_open')) {
        $cmd = ['curl', '-sS', '--max-time', '30', '-X', $method];
        foreach ($headers as $h) {
            $cmd[] = '-H';
            $cmd[] = $h;
        }
        if ($method === 'POST') {
            $cmd[] = '--data-binary';
            $cmd[] = '@-';
        }
        $cmd[] = $url;

        $proc = @proc_open($cmd, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, null, null, ['bypass_shell' => true]);

        if (is_resource($proc)) {
            if ($method === 'POST') {
                fwrite($pipes[0], $jsonBody ?? '');
            }
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exitCode = proc_close($proc);
            if ($exitCode === 0 && $stdout !== false && $stdout !== '') {
                return [$stdout, ''];
            }
            return [false, trim((string) $stderr) ?: "curl exited with code {$exitCode}"];
        }
    }

    return [false, 'No HTTPS client available in PHP (enable php_curl or php_openssl).'];
}
