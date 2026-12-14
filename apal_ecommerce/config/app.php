<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 55% | Independent Student Contribution: 45% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Dynamic BASE_URL calculation logic across local XAMPP and remote Apache UserDir paths.
 *   - Why AI Was Used: To eliminate hardcoded localhost URLs so all links, redirects, and Paystack callbacks resolve dynamically on the CS server.
 *   - Implications of Using AI: Requires verifying SCRIPT_NAME resolution on reverse-proxied or non-standard port environments (e.g., port 442).
 *
 * Independent Student Contribution:
 *   - Application constants, dual-stream business configuration, and environment toggle logic.
 *   - Why Handled Independently: Aligned directly with the approved APAL Homes & Stays business plan and CS server deployment requirements.
 * ============================================================================
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'app.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

define('APP_NAME', 'APAL Homes & Stays');
define('COMPANY_LEGAL_NAME', 'Anointed Pillars Associates Limited');
define('APP_TAGLINE', 'Integrated Design-Build Contracting & Short-Term Property Stays');
define('APP_CURRENCY', 'GHS');
define('APP_CURRENCY_SYMBOL', 'GH₵');

// Auto-detect environment: an explicit APP_ENV variable always wins; otherwise
// treat localhost/XAMPP-style hosts as development and everything else (the CS
// server, any real domain) as production so verbose errors never leak live.
$envOverride = getenv('APP_ENV');
if ($envOverride === 'development' || $envOverride === 'production') {
    define('APP_ENV', $envOverride);
} else {
    $__host = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
    $__isLocalHost = $__host === '' || in_array($__host, ['localhost', '127.0.0.1', '[::1]'], true)
        || str_starts_with($__host, 'localhost:')
        || str_starts_with($__host, '127.0.0.1:')
        || str_ends_with($__host, '.local')
        || str_ends_with($__host, '.test')
        || PHP_SAPI === 'cli';
    define('APP_ENV', $__isLocalHost ? 'development' : 'production');
}

if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

function getBaseUrl(): string
{
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $projectRootFs = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $docRootFs = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';

    if ($docRootFs !== '' && strpos($projectRootFs, $docRootFs) === 0) {
        $relativePath = substr($projectRootFs, strlen($docRootFs));
    } else {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $relativePath = rtrim(dirname($scriptName), '/');
        $relativePath = preg_replace('#/(config|controllers|models|views|helpers|sql|assets)(/.*)?$#', '', $relativePath);
    }

    $relativePath = '/' . trim((string)$relativePath, '/');
    if ($relativePath === '/') {
        $relativePath = '';
    }

    return $scheme . '://' . $host . $relativePath;
}

define('BASE_URL', getBaseUrl());

function appUrl(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    return BASE_URL . ($cleanPath !== '' ? '/' . $cleanPath : '');
}
