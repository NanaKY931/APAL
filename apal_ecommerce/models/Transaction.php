<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - PDO Transaction repository handling Paystack initialization records, atomic cross-stream fulfillment, and receipt queries.
 *   - Why AI Was Used: To ensure payment verification atomically settles consultations, milestone tranches, and stay bookings while clearing the cart.
 *   - Implications of Using AI: Uses database transactions with FOR UPDATE row locks to prevent replay attacks or double-crediting.
 *
 * Independent Student Contribution:
 *   - Cross-stream fulfillment routing (updating consultations, project_milestones, client_projects, and rental_bookings).
 *   - Why Handled Independently: Engineered to guarantee financial data integrity across APAL's dual-stream commerce model.
 * ============================================================================
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'Transaction.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

require_once __DIR__ . '/../config/database.php';

class Transaction
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function createInitialized(
        int $userId,
        string $reference,
        string $streamType,
        float $amount,
        string $orderSummary
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO transactions (user_id, paystack_reference, stream_type, amount, currency, payment_status, order_summary)
             VALUES (:uid, :ref, :stream, :amt, :curr, :status, :summary)'
        );
        $stmt->execute([
            ':uid'     => $userId,
            ':ref'     => $reference,
            ':stream'  => $streamType,
            ':amt'     => $amount,
            ':curr'    => 'GHS',
            ':status'  => 'initialized',
            ':summary' => $orderSummary,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function findByReferenceAndUser(string $reference, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM transactions WHERE paystack_reference = :ref AND user_id = :uid LIMIT 1'
        );
        $stmt->execute([':ref' => $reference, ':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Look up a transaction by its Paystack reference alone, with no user filter.
     * Used by the webhook handler, which runs server-to-server with no logged-in
     * session to scope the query to.
     */
    public function findByReference(string $reference): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM transactions WHERE paystack_reference = :ref LIMIT 1');
        $stmt->execute([':ref' => $reference]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Browser-flow settlement: the user is logged in, so we scope the lookup to
     * their session user_id as an extra guard against settling someone else's
     * transaction via a guessed/shared reference.
     */
    public function settleVerifiedTransaction(string $reference, int $userId, string $channel): bool
    {
        return $this->settleByLookup(
            fn () => $this->lockTransaction($reference, $userId),
            $channel
        );
    }

    /**
     * Webhook settlement: Paystack calls this server-to-server with no session, so
     * the transaction's own user_id (read from the locked row) is what scopes the
     * fulfillment — the caller never supplies one.
     */
    public function settleVerifiedTransactionByReference(string $reference, string $channel): bool
    {
        return $this->settleByLookup(
            fn () => $this->lockTransaction($reference, null),
            $channel
        );
    }

    private function lockTransaction(string $reference, ?int $userId): ?array
    {
        if ($userId !== null) {
            $stmt = $this->db->prepare(
                'SELECT * FROM transactions WHERE paystack_reference = :ref AND user_id = :uid FOR UPDATE'
            );
            $stmt->execute([':ref' => $reference, ':uid' => $userId]);
        } else {
            $stmt = $this->db->prepare('SELECT * FROM transactions WHERE paystack_reference = :ref FOR UPDATE');
            $stmt->execute([':ref' => $reference]);
        }
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Atomically mark a Paystack transaction as verified and fulfill all underlying
     * Design-Build and APAL Stays items in the user's cart.
     *
     * @param callable():?array $lock Fetches and row-locks the transaction (FOR UPDATE)
     *                                 within the open DB transaction below.
     */
    private function settleByLookup(callable $lock, string $channel): bool
    {
        $this->db->beginTransaction();
        try {
            $tx = $lock();

            if (!$tx) {
                $this->db->rollBack();
                return false;
            }

            $userId = (int)$tx['user_id'];

            // Idempotency guard: if already settled, return true safely without double-crediting
            if ($tx['payment_status'] === 'success') {
                $this->db->commit();
                return true;
            }

            // 1. Update transaction status
            $updTx = $this->db->prepare(
                "UPDATE transactions
                 SET payment_status = 'success', payment_channel = :channel, verified_at = NOW()
                 WHERE transaction_id = :tid"
            );
            $updTx->execute([
                ':channel' => $channel !== '' ? $channel : 'paystack',
                ':tid'     => (int)$tx['transaction_id'],
            ]);

            // 2. Fetch user's cart items and fulfill each category
            $cartStmt = $this->db->prepare('SELECT * FROM cart_items WHERE user_id = :uid');
            $cartStmt->execute([':uid' => $userId]);
            $items = $cartStmt->fetchAll();

            $updConsult   = $this->db->prepare("UPDATE consultations SET payment_status = 'paid' WHERE consult_id = :id AND user_id = :uid");
            $updBooking   = $this->db->prepare("UPDATE rental_bookings SET booking_status = 'confirmed' WHERE booking_id = :id AND user_id = :uid");
            $updMilestone = $this->db->prepare("UPDATE project_milestones SET payment_status = 'paid' WHERE milestone_id = :id");

            $getMileProj  = $this->db->prepare(
                'SELECT pm.project_id, pm.tranche_amount, cp.agreed_budget, cp.amount_paid
                 FROM project_milestones pm
                 INNER JOIN client_projects cp ON pm.project_id = cp.project_id
                 WHERE pm.milestone_id = :mid AND cp.user_id = :uid'
            );
            $updProject   = $this->db->prepare(
                'UPDATE client_projects
                 SET amount_paid = :paid, completion_pct = :pct
                 WHERE project_id = :pid'
            );
            $insPurchase  = $this->db->prepare(
                'INSERT INTO client_purchases (user_id, transaction_id, purchase_type, reference_id, item_title, unit_price)
                 VALUES (:uid, :tid, :type, :ref, :title, :price)'
            );

            foreach ($items as $item) {
                $cat   = $item['item_category'];
                $refId = (int)$item['reference_id'];

                if ($cat === 'consultation') {
                    $updConsult->execute([':id' => $refId, ':uid' => $userId]);
                } elseif ($cat === 'short_stay') {
                    $updBooking->execute([':id' => $refId, ':uid' => $userId]);
                } elseif ($cat === 'blueprint_boq' || $cat === 'finishing_upgrade') {
                    // No dedicated status table for these (they're one-off purchases,
                    // not ongoing records like a consultation or booking), so give them
                    // a durable row here instead of letting them vanish with the cart.
                    $insPurchase->execute([
                        ':uid'   => $userId,
                        ':tid'   => (int)$tx['transaction_id'],
                        ':type'  => $cat,
                        ':ref'   => $refId,
                        ':title' => $item['item_title'],
                        ':price' => (float)$item['unit_price'],
                    ]);
                } elseif ($cat === 'milestone_tranche') {
                    $getMileProj->execute([':mid' => $refId, ':uid' => $userId]);
                    $mRow = $getMileProj->fetch();
                    if ($mRow) {
                        $updMilestone->execute([':id' => $refId]);
                        $newPaid = (float)$mRow['amount_paid'] + (float)$mRow['tranche_amount'];
                        $budget  = max(1.0, (float)$mRow['agreed_budget']);
                        $newPct  = min(100, max(10, (int)round(($newPaid / $budget) * 100)));
                        $updProject->execute([
                            ':paid' => $newPaid,
                            ':pct'  => $newPct,
                            ':pid'  => (int)$mRow['project_id'],
                        ]);
                    }
                }
            }

            // 3. Clear user cart
            $delCart = $this->db->prepare('DELETE FROM cart_items WHERE user_id = :uid');
            $delCart->execute([':uid' => $userId]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function markTransactionFailed(string $reference, int $userId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE transactions SET payment_status = 'failed'
             WHERE paystack_reference = :ref AND user_id = :uid AND payment_status = 'initialized'"
        );
        $stmt->execute([':ref' => $reference, ':uid' => $userId]);
    }

    public function getUserTransactions(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM transactions WHERE user_id = :uid ORDER BY created_at DESC'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }
}
