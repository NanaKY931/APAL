<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - PDO repository for APAL Stays short-term rental catalog, date-range overlap detection, and atomic reservation creation.
 *   - Why AI Was Used: To prevent double-booking of short-stay apartments and isolate Stream 2 persistence inside the Model layer.
 *   - Implications of Using AI: Uses SQL interval overlap logic NOT (check_out <= :check_in OR check_in >= :check_out) for accurate nightly booking checks.
 *
 * Independent Student Contribution:
 *   - Booking code generation (APAL-STY-YYYY-XXXX) and guest reservation history queries.
 *   - Why Handled Independently: Implements the second commercial stream requested by the APAL founder/CEO.
 * ============================================================================
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'StayModel.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

require_once __DIR__ . '/../config/database.php';

class StayModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getProperties(?string $neighborhood = null, ?int $minGuests = null, ?float $maxRate = null): array
    {
        $sql = 'SELECT property_id, title, slug, neighborhood, property_type, bedrooms, bathrooms,
                       max_guests, nightly_rate, cleaning_fee, amenities, description, image_url
                FROM rental_properties
                WHERE is_active = 1';
        $params = [];

        if ($neighborhood !== null && $neighborhood !== '') {
            $sql .= ' AND neighborhood LIKE :nb';
            $params[':nb'] = '%' . $neighborhood . '%';
        }
        if ($minGuests !== null && $minGuests > 0) {
            $sql .= ' AND max_guests >= :guests';
            $params[':guests'] = $minGuests;
        }
        if ($maxRate !== null && $maxRate > 0) {
            $sql .= ' AND nightly_rate <= :rate';
            $params[':rate'] = $maxRate;
        }

        $sql .= ' ORDER BY nightly_rate ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getPropertyById(int $propertyId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM rental_properties WHERE property_id = :id AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([':id' => $propertyId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Check whether a rental property has zero conflicting active/pending bookings
     * for the requested [check_in, check_out) date range.
     */
    public function isRangeAvailable(int $propertyId, string $checkIn, string $checkOut): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM rental_bookings
             WHERE property_id = :pid
               AND booking_status IN ('pending_payment', 'confirmed', 'checked_in')
               AND NOT (check_out <= :check_in OR check_in >= :check_out)"
        );
        $stmt->execute([
            ':pid'       => $propertyId,
            ':check_in'  => $checkIn,
            ':check_out' => $checkOut,
        ]);
        return (int)$stmt->fetchColumn() === 0;
    }

    /**
     * Atomically verify availability and create a pending short-stay reservation.
     *
     * @return array{booking_id: int, booking_code: string}|null Returns null if date conflict occurs.
     */
    public function createBooking(
        int $userId,
        int $propertyId,
        string $checkIn,
        string $checkOut,
        int $nights,
        int $guestsCount,
        float $totalAmount
    ): ?array {
        $this->db->beginTransaction();
        try {
            // Re-check inside transaction to prevent concurrent race condition
            $checkStmt = $this->db->prepare(
                "SELECT COUNT(*) FROM rental_bookings
                 WHERE property_id = :pid
                   AND booking_status IN ('pending_payment', 'confirmed', 'checked_in')
                   AND NOT (check_out <= :check_in OR check_in >= :check_out)
                 FOR UPDATE"
            );
            $checkStmt->execute([
                ':pid'       => $propertyId,
                ':check_in'  => $checkIn,
                ':check_out' => $checkOut,
            ]);

            if ((int)$checkStmt->fetchColumn() > 0) {
                $this->db->rollBack();
                return null;
            }

            $bookingCode = 'APAL-STY-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $ins = $this->db->prepare(
                'INSERT INTO rental_bookings
                 (booking_code, user_id, property_id, check_in, check_out, nights, guests_count, total_amount, booking_status)
                 VALUES (:code, :uid, :pid, :cin, :cout, :nights, :guests, :total, :status)'
            );
            $ins->execute([
                ':code'   => $bookingCode,
                ':uid'    => $userId,
                ':pid'    => $propertyId,
                ':cin'    => $checkIn,
                ':cout'   => $checkOut,
                ':nights' => $nights,
                ':guests' => $guestsCount,
                ':total'  => $totalAmount,
                ':status' => 'pending_payment',
            ]);

            $bookingId = (int)$this->db->lastInsertId();
            $this->db->commit();

            return [
                'booking_id'   => $bookingId,
                'booking_code' => $bookingCode,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getUserBookings(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT rb.*, rp.title AS property_title, rp.neighborhood, rp.property_type
             FROM rental_bookings rb
             INNER JOIN rental_properties rp ON rb.property_id = rp.property_id
             WHERE rb.user_id = :uid
             ORDER BY rb.created_at DESC'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }
}
