<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Hardened session initialization, CSRF token lifecycle management, and One-Door role-based access guards.
 *   - Why AI Was Used: To protect against CSRF, session hijacking, and unauthorized direct-URL access to protected routes.
 *   - Implications of Using AI: Requires calling Security::initSession() before any HTTP output is sent.
 *
 * Independent Student Contribution:
 *   - Single-entryway ('One Door') authentication flow and SweetAlert2 flash messaging integration.
 *   - Why Handled Independently: Implemented directly to fulfill the 'One Door' login rule and penetration testing resilience.
 * ============================================================================
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'Security.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

require_once __DIR__ . '/../config/app.php';

class Security
{
    public static function initSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (
                (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            );

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            session_start();
        }
    }

    public static function getCsrfToken(): string
    {
        self::initSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        $token = htmlspecialchars(self::getCsrfToken(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }

    public static function verifyCsrfToken(?string $submittedToken): bool
    {
        self::initSession();
        if (empty($_SESSION['csrf_token']) || empty($submittedToken)) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $submittedToken);
    }

    public static function isAuthenticated(): bool
    {
        self::initSession();
        return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
    }

    public static function requireLogin(): void
    {
        if (!self::isAuthenticated()) {
            self::setFlash('warning', 'One-Door Portal Entry Required', 'Please sign in or register through our unified entryway to continue.');
            header('Location: ' . appUrl('views/auth/login.php'));
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (($_SESSION['user_role'] ?? '') !== 'admin') {
            self::setFlash('error', 'Access Restricted', 'Administrative privileges are required to view Behind-the-Scenes operations.');
            header('Location: ' . appUrl('index.php'));
            exit;
        }

        // The session role is only ever set at login, so a session alone can't
        // tell us whether this admin has since been deactivated. Re-check
        // is_active against the database on every admin request so revoking
        // access actually takes effect immediately, not just on next login.
        require_once __DIR__ . '/../models/User.php';
        $user = (new User())->findById((int)($_SESSION['user_id'] ?? 0));
        if (!$user || (int)$user['is_active'] !== 1) {
            $_SESSION = [];
            session_destroy();
            self::initSession();
            self::setFlash('error', 'Account Deactivated', 'Your administrator access has been revoked. Contact a system owner if this is unexpected.');
            header('Location: ' . appUrl('views/auth/login.php'));
            exit;
        }
    }

    public static function setFlash(string $icon, string $title, string $text): void
    {
        self::initSession();
        $_SESSION['swal_flash'] = [
            'icon'  => $icon,
            'title' => $title,
            'text'  => $text,
        ];
    }

    public static function consumeFlash(): ?array
    {
        self::initSession();
        if (!empty($_SESSION['swal_flash'])) {
            $flash = $_SESSION['swal_flash'];
            unset($_SESSION['swal_flash']);
            return $flash;
        }
        return null;
    }
}
