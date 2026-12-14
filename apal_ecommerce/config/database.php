<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - PDO singleton connection wrapper with strict ATTR_EMULATE_PREPARES = false and UTF-8 charset enforcement.
 *   - Why AI Was Used: To enforce parameterized queries across all models and prevent SQL injection attacks during penetration testing.
 *   - Implications of Using AI: Database credentials must be updated to match the CS server MySQL account during deployment.
 *
 * Independent Student Contribution:
 *   - Database naming, connection error handling strategy, and CS server vs. local XAMPP credential structure.
 *   - Why Handled Independently: Configured specifically to match the course lab phpMyAdmin environment and CS server database naming rules.
 * ============================================================================
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'database.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

require_once __DIR__ . '/app.php';

$localDbFile = __DIR__ . '/database.local.php';
if (is_file($localDbFile)) {
    require_once $localDbFile;
}

if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: (APP_ENV === 'development' ? '127.0.0.1' : 'localhost'));
}
if (!defined('DB_PORT')) {
    define('DB_PORT', getenv('DB_PORT') ?: (APP_ENV === 'development' ? '3307' : '3306'));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: 'apal_ecommerce_db');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                error_log('Database Connection Error: ' . $e->getMessage());
                throw new RuntimeException('Unable to connect to the database service. Please verify MySQL is running and credentials are configured.');
            }
        }

        return self::$instance;
    }
}
