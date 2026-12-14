<?php

/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 40% | Independent Student Contribution: 60% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - POST-only authentication controller handling login, registration, logout, CSRF checks, session regeneration, and rate throttling.
 *   - Why AI Was Used: To enforce strict backend validation, password_verify() checks, and Post/Redirect/Get SweetAlert2 responses.
 *   - Implications of Using AI: Blocks direct GET access to authentication actions to eliminate redundant or insecure form submissions.
 *
 * Independent Student Contribution:
 *   - One-Door role routing (directing Admins to BTS Operations and Clients to the storefront/project tracker).
 *   - Why Handled Independently: Engineered specifically to satisfy the 'One Door' entryway and penetration-testing requirements.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/User.php';

Security::initSession();

$action = Validator::cleanString($_GET['action'] ?? $_POST['action'] ?? '');

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    Security::initSession();
    Security::setFlash('success', 'Signed Out Safely', 'Your session has been closed. Return anytime via the One-Door portal.');
    header('Location: ' . appUrl('views/auth/login.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . appUrl('views/auth/login.php'));
    exit;
}

if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    Security::setFlash('error', 'Security Token Expired', 'Please refresh the page and submit your request again.');
    header('Location: ' . appUrl('views/auth/login.php'));
    exit;
}

$cleanPost = Validator::cleanArray($_POST);

try {
    $userModel = new User();

    if ($action === 'login') {
        handleLogin($userModel, $cleanPost);
    } elseif ($action === 'register') {
        handleRegister($userModel, $cleanPost);
    } else {
        Security::setFlash('error', 'Invalid Request', 'Unsupported authentication action.');
        header('Location: ' . appUrl('views/auth/login.php'));
        exit;
    }
} catch (Throwable $e) {
    error_log('AuthController Error: ' . $e->getMessage());
    Security::setFlash('error', 'System Notice', 'Unable to process authentication right now. Please verify database connectivity.');
    header('Location: ' . appUrl('views/auth/login.php'));
    exit;
}

function handleLogin(User $userModel, array $data): void
{
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    if (!Validator::isValidEmail($email) || $password === '') {
        Security::setFlash('error', 'Validation Error', 'Please enter a valid email address and password.');
        header('Location: ' . appUrl('views/auth/login.php'));
        exit;
    }

    $user = $userModel->findByEmail($email);

    // DB-backed lockout: tied to the account itself, not the browser session, so
    // it can't be reset just by clearing cookies or opening a private window.
    if ($user && $user['lockout_until'] !== null && strtotime((string) $user['lockout_until']) > time()) {
        $wait = strtotime((string) $user['lockout_until']) - time();
        Security::setFlash('warning', 'Too Many Attempts', "Please wait {$wait} seconds before trying to sign in again.");
        header('Location: ' . appUrl('views/auth/login.php'));
        exit;
    }

    if (!$user || !password_verify($password, $user['password_hash'])) {
        if ($user) {
            $userModel->registerFailedAttempt((int) $user['user_id']);
        }
        Security::setFlash('error', 'Authentication Failed', 'Invalid email address or password. Please check your credentials.');
        header('Location: ' . appUrl('views/auth/login.php'));
        exit;
    }

    if ((int) $user['is_active'] !== 1) {
        Security::setFlash('error', 'Account Suspended', 'This account is currently inactive. Contact APAL support for assistance.');
        header('Location: ' . appUrl('views/auth/login.php'));
        exit;
    }

    $userModel->resetLoginThrottle((int) $user['user_id']);
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['client_segment'] = $user['client_segment'];

    if ($user['role'] === 'admin') {
        Security::setFlash('success', 'Welcome, Operations Admin', 'Signed into the APAL Behind-the-Scenes (BTS) Management Portal.');
        header('Location: ' . appUrl('views/admin/dashboard.php'));
        exit;
    }

    Security::setFlash('success', 'Welcome Back, ' . $user['full_name'], 'You are now signed in to APAL Homes & Stays.');
    header('Location: ' . appUrl('index.php'));
    exit;
}

function handleRegister(User $userModel, array $data): void
{
    $fullName = $data['full_name'] ?? '';
    $email = $data['email'] ?? '';
    $phone = $data['phone'] ?? '';
    $clientSegment = $data['client_segment'] ?? 'local_homebuyer';
    $password = $data['password'] ?? '';
    $confirmPassword = $data['confirm_password'] ?? '';

    if (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 100) {
        Security::setFlash('error', 'Invalid Full Name', 'Please enter your full name (between 3 and 100 characters).');
        header('Location: ' . appUrl('views/auth/login.php?tab=register'));
        exit;
    }

    if (!Validator::isValidEmail($email)) {
        Security::setFlash('error', 'Invalid Email', 'Please provide a valid email address.');
        header('Location: ' . appUrl('views/auth/login.php?tab=register'));
        exit;
    }

    if (!Validator::isValidPhone($phone)) {
        Security::setFlash('error', 'Invalid Phone Number', 'Please enter a valid Ghana or international phone number (e.g., +233244123456).');
        header('Location: ' . appUrl('views/auth/login.php?tab=register'));
        exit;
    }

    if (!Validator::isStrongPassword($password)) {
        Security::setFlash('error', 'Weak Password', 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.');
        header('Location: ' . appUrl('views/auth/login.php?tab=register'));
        exit;
    }

    if ($password !== $confirmPassword) {
        Security::setFlash('error', 'Password Mismatch', 'Your password and confirmation password do not match.');
        header('Location: ' . appUrl('views/auth/login.php?tab=register'));
        exit;
    }

    if ($userModel->findByEmail($email) !== null) {
        Security::setFlash('warning', 'Account Already Exists', 'An account with this email is already registered. Please sign in.');
        header('Location: ' . appUrl('views/auth/login.php?tab=login'));
        exit;
    }

    $newUserId = $userModel->createClient($fullName, $email, $phone, $clientSegment, $password);

    session_regenerate_id(true);
    $_SESSION['user_id'] = $newUserId;
    $_SESSION['user_name'] = $fullName;
    $_SESSION['user_email'] = mb_strtolower($email);
    $_SESSION['user_role'] = 'client';
    $_SESSION['client_segment'] = $clientSegment;

    Security::setFlash('success', 'Account Created', 'Welcome to APAL Homes & Stays! You can now book consultations, track builds, and reserve stays.');
    header('Location: ' . appUrl('index.php'));
    exit;
}
