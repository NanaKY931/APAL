<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Unified PDO Cart repository supporting cross-stream items (consultations, blueprints, milestones, short stays) with deduplication.
 *   - Why AI Was Used: To allow clients to combine Design-Build items and APAL Stays reservations in one cart and prevent duplicate entries.
 *   - Implications of Using AI: Enforces user_id ownership on all read/delete queries so users cannot manipulate another user's cart.
 *
 * Independent Student Contribution:
 *   - Cross-stream item categorization and metadata JSON storage for consultation slots and stay date ranges.
 *   - Why Handled Independently: Designed to unify both APAL revenue streams into a single Paystack checkout flow.
 * ============================================================================
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'Cart.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

require_once __DIR__ . '/../config/database.php';

class Cart
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Add an item to the user's cart while preventing duplicate identical items.
     *
     * @return bool True if newly added, false if already present in cart.
     */
    public function addUniqueItem(
        int $userId,
        string $streamType,
        string $itemCategory,
        int $referenceId,
        string $itemTitle,
        float $unitPrice,
        array $meta = []
    ): bool {
        $check = $this->db->prepare(
            'SELECT cart_id FROM cart_items
             WHERE user_id = :uid AND item_category = :cat AND reference_id = :ref
             LIMIT 1'
        );
        $check->execute([
            ':uid' => $userId,
            ':cat' => $itemCategory,
            ':ref' => $referenceId,
        ]);

        if ($check->fetch()) {
            return false;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO cart_items (user_id, stream_type, item_category, reference_id, item_title, meta_json, unit_price, quantity)
             VALUES (:uid, :stream, :cat, :ref, :title, :meta, :price, 1)'
        );
        $stmt->execute([
            ':uid'    => $userId,
            ':stream' => $streamType,
            ':cat'    => $itemCategory,
            ':ref'    => $referenceId,
            ':title'  => $itemTitle,
            ':meta'   => !empty($meta) ? json_encode($meta) : null,
            ':price'  => $unitPrice,
        ]);

        return true;
    }

    public function getItemsByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT cart_id, stream_type, item_category, reference_id, item_title, meta_json, unit_price, quantity, added_at
             FROM cart_items
             WHERE user_id = :uid
             ORDER BY added_at DESC'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function getCartTotal(int $userId): float
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(unit_price * quantity), 0) FROM cart_items WHERE user_id = :uid'
        );
        $stmt->execute([':uid' => $userId]);
        return (float)$stmt->fetchColumn();
    }

    public function removeItem(int $cartId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM cart_items WHERE cart_id = :cid AND user_id = :uid'
        );
        $stmt->execute([':cid' => $cartId, ':uid' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function clearUserCart(int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM cart_items WHERE user_id = :uid');
        $stmt->execute([':uid' => $userId]);
    }
}
