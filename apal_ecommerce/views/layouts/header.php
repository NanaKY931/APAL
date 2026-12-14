<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Responsive navigation bar, SweetAlert2 CDN + fallback hook, and role-aware header controls.
 *   - Why AI Was Used: To provide unified navigation across all pages without hardcoded host URLs and support narrow-window manipulation.
 *   - Implications of Using AI: Requires $pageTitle and optional $activeNav variables to be set before inclusion.
 *
 * Independent Student Contribution:
 *   - Dual-stream menu links, One-Door portal button, and cart badge indicator.
 *   - Why Handled Independently: Structured specifically around the unified APAL Homes & Stays navigation flow.
 * ============================================================================
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'header.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../helpers/Security.php';
require_once __DIR__ . '/../../helpers/Validator.php';

Security::initSession();

$isLoggedIn = Security::isAuthenticated();
$userRole   = $_SESSION['user_role'] ?? '';
$userName   = $_SESSION['user_name'] ?? '';
$cartCount  = 0;

if ($isLoggedIn && $userRole === 'client') {
    try {
        require_once __DIR__ . '/../../models/User.php';
        $uModel = new User();
        $cartCount = $uModel->getCartCount((int)$_SESSION['user_id']);
    } catch (Throwable $e) {
        $cartCount = 0;
    }
}

$flashAlert = Security::consumeFlash();
$currentNav = $activeNav ?? 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Validator::escape(($pageTitle ?? 'Home') . ' | ' . APP_NAME); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo Validator::escape(appUrl('assets/images/favicon.svg')); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo Validator::escape(appUrl('assets/css/style.css')); ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
    <script src="<?php echo Validator::escape(appUrl('assets/js/main.js')); ?>" defer></script>
</head>
<body>
<?php if ($flashAlert !== null): ?>
<script>
    window.__APAL_FLASH__ = <?php echo json_encode($flashAlert, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>
<?php endif; ?>

<div class="top-strip">
    <div class="container top-strip-inner">
        <span><?php echo Validator::escape(COMPANY_LEGAL_NAME); ?> &bull; Design-Build &amp; Short-Stay Ecosystem</span>
        <span>Accra, Ghana &bull; Paystack Secured Checkout</span>
    </div>
</div>

<header class="site-header">
    <div class="container nav-bar">
        <a href="<?php echo Validator::escape(appUrl('index.php')); ?>" class="brand-logo">
            <div class="brand-mark">APAL</div>
            <div class="brand-text">
                <span class="brand-title"><?php echo Validator::escape(APP_NAME); ?></span>
                <span class="brand-sub">Build &bull; Own &bull; Stay</span>
            </div>
        </a>

        <button type="button" id="navToggle" class="nav-toggle" aria-expanded="false" aria-controls="navMenu">
            &#9776; Menu
        </button>

        <nav id="navMenu" class="nav-menu" aria-label="Primary Navigation">
            <a href="<?php echo Validator::escape(appUrl('index.php')); ?>" class="nav-link <?php echo $currentNav === 'home' ? 'active' : ''; ?>">Home</a>
            <a href="<?php echo Validator::escape(appUrl('views/build/catalog.php')); ?>" class="nav-link <?php echo $currentNav === 'build' ? 'active' : ''; ?>">Design-Build Homes</a>
            <a href="<?php echo Validator::escape(appUrl('views/stays/catalog.php')); ?>" class="nav-link <?php echo $currentNav === 'stays' ? 'active' : ''; ?>">APAL Stays (Short-Lets)</a>
            <a href="<?php echo Validator::escape(appUrl('views/policies/insurance.php')); ?>" class="nav-link <?php echo $currentNav === 'insurance' ? 'active' : ''; ?>">Insurance Policy</a>
            <a href="<?php echo Validator::escape(appUrl('views/policies/company_policies.php')); ?>" class="nav-link <?php echo $currentNav === 'policies' ? 'active' : ''; ?>">Policies</a>
            <a href="<?php echo Validator::escape(appUrl('views/policies/contact.php')); ?>" class="nav-link <?php echo $currentNav === 'contact' ? 'active' : ''; ?>">Contact</a>
        </nav>

        <div class="nav-actions">
            <?php if ($isLoggedIn): ?>
                <?php if ($userRole === 'admin'): ?>
                    <a href="<?php echo Validator::escape(appUrl('views/admin/dashboard.php')); ?>" class="btn btn-gold">BTS Admin Portal</a>
                <?php else: ?>
                    <a href="<?php echo Validator::escape(appUrl('views/build/my_projects.php')); ?>" class="btn btn-outline-light">My Projects</a>
                    <a href="<?php echo Validator::escape(appUrl('views/checkout/cart.php')); ?>" class="btn btn-gold">
                        Cart <span class="badge-count"><?php echo (int)$cartCount; ?></span>
                    </a>
                <?php endif; ?>
                <form action="<?php echo Validator::escape(appUrl('controllers/AuthController.php?action=logout')); ?>" method="POST" style="display:inline;">
                    <?php echo Security::csrfField(); ?>
                    <button type="submit" class="btn btn-outline-light" title="Signed in as <?php echo Validator::escape($userName); ?>">Sign Out</button>
                </form>
            <?php else: ?>
                <a href="<?php echo Validator::escape(appUrl('views/auth/login.php')); ?>" class="btn btn-gold">
                    Enter Portal (Sign In)
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main>
