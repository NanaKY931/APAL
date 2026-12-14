<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Unified One-Door authentication interface combining Sign-In and Registration tabs with CSRF tokens and client-side validation.
 *   - Why AI Was Used: To satisfy the strict 'Use one door as the entryway into your app (login)' rule with SweetAlert2 feedback and password hashing.
 *   - Implications of Using AI: Automatically redirects already-authenticated users to their respective role dashboard to prevent redundant login flows.
 *
 * Independent Student Contribution:
 *   - Client segment selector (Local Homebuyer, Diaspora Investor, Short-Stay Guest) and instant demo credential loader.
 *   - Why Handled Independently: Tailored directly around the APAL customer segments and testing requirements.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../helpers/Security.php';
require_once __DIR__ . '/../../helpers/Validator.php';

Security::initSession();

if (Security::isAuthenticated()) {
    if (($_SESSION['user_role'] ?? '') === 'admin') {
        header('Location: ' . appUrl('views/admin/dashboard.php'));
    } else {
        header('Location: ' . appUrl('index.php'));
    }
    exit;
}

$activeTab = (($_GET['tab'] ?? '') === 'register') ? 'register' : 'login';
$pageTitle = 'One-Door Portal Entry';
$activeNav = 'auth';

require_once __DIR__ . '/../layouts/header.php';
?>
<div class="container auth-wrapper">
    <div class="auth-box">
        <div class="auth-banner">
            <span class="eyebrow" style="margin-bottom:0.5rem;">Unified One-Door Entryway</span>
            <h1 style="font-size:1.45rem; margin-bottom:0.25rem;">APAL Homes &amp; Stays Portal</h1>
            <p style="font-size:0.86rem; color:#cbd5e1;">
                Single secure gateway for Homebuyers, Diaspora Investors, Short-Stay Guests &amp; Operations Staff.
            </p>
        </div>

        <div class="auth-tabs" role="tablist">
            <button type="button" class="auth-tab <?php echo $activeTab === 'login' ? 'active' : ''; ?>" data-auth-tab="login">
                Sign In
            </button>
            <button type="button" class="auth-tab <?php echo $activeTab === 'register' ? 'active' : ''; ?>" data-auth-tab="register">
                Create Client Account
            </button>
        </div>

        <div class="auth-form-pane" data-auth-pane="login" style="display: <?php echo $activeTab === 'login' ? 'block' : 'none'; ?>;">
            <form action="<?php echo Validator::escape(appUrl('controllers/AuthController.php?action=login')); ?>" method="POST" data-validate="true" data-form-type="login" novalidate>
                <?php echo Security::csrfField(); ?>
                <div class="form-group">
                    <label for="login_email" class="form-label">Email Address</label>
                    <input type="email" id="login_email" name="email" class="form-control" data-clean="true" placeholder="e.g., client@apalhomes.demo" required autocomplete="email">
                </div>
                <div class="form-group">
                    <label for="login_password" class="form-label">Password</label>
                    <input type="password" id="login_password" name="password" class="form-control" placeholder="Enter your password" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-navy" style="width:100%; margin-top:0.5rem;">Sign In to Portal</button>
            </form>

            <div class="demo-credentials">
                <strong>Evaluator &amp; Demo Quick-Access:</strong><br>
                Use the buttons below to populate seeded accounts (bcrypt hashed):
                <div class="btn-group" style="margin-top:0.55rem;">
                    <button type="button" class="btn btn-outline-dark" style="padding:0.4rem 0.7rem; font-size:0.8rem;"
                            data-fill-email="client@apalhomes.demo" data-fill-pass="Client@2026!">
                        Load Client Demo
                    </button>
                    <button type="button" class="btn btn-outline-dark" style="padding:0.4rem 0.7rem; font-size:0.8rem;"
                            data-fill-email="admin@apalhomes.demo" data-fill-pass="Admin@2026!">
                        Load Admin BTS Demo
                    </button>
                </div>
            </div>
        </div>

        <div class="auth-form-pane" data-auth-pane="register" style="display: <?php echo $activeTab === 'register' ? 'block' : 'none'; ?>;">
            <form action="<?php echo Validator::escape(appUrl('controllers/AuthController.php?action=register')); ?>" method="POST" data-validate="true" data-form-type="register" novalidate>
                <?php echo Security::csrfField(); ?>
                <div class="form-group">
                    <label for="reg_name" class="form-label">Full Name</label>
                    <input type="text" id="reg_name" name="full_name" class="form-control" data-clean="true" placeholder="e.g., Ama Boateng" required>
                </div>
                <div class="form-group">
                    <label for="reg_email" class="form-label">Email Address</label>
                    <input type="email" id="reg_email" name="email" class="form-control" data-clean="true" placeholder="e.g., ama.boateng@example.com" required>
                </div>
                <div class="form-group">
                    <label for="reg_phone" class="form-label">Phone Number (WhatsApp / Mobile Money)</label>
                    <input type="tel" id="reg_phone" name="phone" class="form-control" data-clean="true" placeholder="+233244123456" required>
                </div>
                <div class="form-group">
                    <label for="reg_segment" class="form-label">Primary Interest</label>
                    <select id="reg_segment" name="client_segment" class="form-control">
                        <option value="local_homebuyer">Local Homebuyer (Design-Build Construction)</option>
                        <option value="diaspora_investor">Diaspora Investor (Remote Build &amp; Tracking)</option>
                        <option value="short_stay_guest">Short-Stay Guest (APAL Stays Rentals)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="reg_password" class="form-label">Create Strong Password</label>
                    <input type="password" id="reg_password" name="password" class="form-control" placeholder="Min. 8 chars (A-Z, a-z, 0-9, symbol)" required autocomplete="new-password">
                    <div class="pw-meter"><div id="pwStrengthBar" class="pw-meter-bar"></div></div>
                    <span id="pwStrengthLabel" class="field-hint">Must include uppercase, lowercase, number &amp; special character.</span>
                </div>
                <div class="form-group">
                    <label for="reg_confirm" class="form-label">Confirm Password</label>
                    <input type="password" id="reg_confirm" name="confirm_password" class="form-control" placeholder="Re-enter your password" required autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-gold" style="width:100%; margin-top:0.5rem;">Create Account &amp; Enter Portal</button>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
