<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - PDO User repository implementing parameterized queries for account lookup, registration, and cart counter retrieval.
 *   - Why AI Was Used: To isolate all user persistence logic inside the Model layer of our MVC architecture and prevent SQL injection.
 *   - Implications of Using AI: Requires active MySQL connection via Database::getConnection().
 *
 * Independent Student Contribution:
 *   - Client segmentation fields (Local Homebuyer, Diaspora Investor, Short-Stay Guest) and role-based user hydration.
 *   - Why Handled Independently: Designed around the customer segments identified in the APAL business plan.
 * ============================================================================
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'User.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

require_once __DIR__ . '/../config/database.php';

class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, full_name, email, phone, client_segment, role, password_hash, is_active,
                    failed_attempts, lockout_until, created_at
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => mb_strtolower($email)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Record a failed login attempt and, past the threshold, start a lockout window.
     * This lives in the database (not the session) specifically so it can't be
     * bypassed by clearing cookies or opening a private window.
     */
    public function registerFailedAttempt(int $userId, int $maxAttempts = 5, int $lockoutSeconds = 180): void
    {
        // Note: MySQL/MariaDB evaluates a multi-column SET left to right, so by
        // the time the `lockout_until` CASE runs, `failed_attempts` already
        // reflects the incremented value from the assignment just before it —
        // comparing against `failed_attempts` (not `failed_attempts + 1`) here
        // is what makes the lockout trigger on the Nth failure, not the (N-1)th.
        $stmt = $this->db->prepare(
            "UPDATE users
             SET failed_attempts = failed_attempts + 1,
                 lockout_until = CASE
                     WHEN failed_attempts >= :max THEN DATE_ADD(NOW(), INTERVAL :secs SECOND)
                     ELSE lockout_until
                 END
             WHERE user_id = :uid"
        );
        $stmt->execute([':max' => $maxAttempts, ':secs' => $lockoutSeconds, ':uid' => $userId]);
    }

    public function resetLoginThrottle(int $userId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET failed_attempts = 0, lockout_until = NULL WHERE user_id = :uid'
        );
        $stmt->execute([':uid' => $userId]);
    }

    public function findById(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, full_name, email, phone, client_segment, role, is_active, created_at
             FROM users
             WHERE user_id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createClient(
        string $fullName,
        string $email,
        string $phone,
        string $clientSegment,
        string $plainPassword
    ): int {
        $allowedSegments = ['local_homebuyer', 'diaspora_investor', 'short_stay_guest'];
        if (!in_array($clientSegment, $allowedSegments, true)) {
            $clientSegment = 'local_homebuyer';
        }

        $passwordHash = password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 10]);

        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, phone, client_segment, role, password_hash)
             VALUES (:full_name, :email, :phone, :client_segment, :role, :password_hash)'
        );
        $stmt->execute([
            ':full_name'      => $fullName,
            ':email'          => mb_strtolower($email),
            ':phone'          => $phone,
            ':client_segment' => $clientSegment,
            ':role'           => 'client',
            ':password_hash'  => $passwordHash,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function getCartCount(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = :uid');
        $stmt->execute([':uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }
}
