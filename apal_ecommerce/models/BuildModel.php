<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - PDO repository for Design-Build prototypes, consultation slot collision checks, and client project milestone queries.
 *   - Why AI Was Used: To isolate Stream 1 database operations inside the Model layer using parameterized queries.
 *   - Implications of Using AI: Relies on UNIQUE KEY (scheduled_date, time_slot) in consultations for atomic slot protection.
 *
 * Independent Student Contribution:
 *   - End-to-end Design-Build lifecycle queries mapping consultation -> contract -> milestones -> key handover.
 *   - Why Handled Independently: Built directly around APAL's consultation-to-key-handover route of commerce.
 * ============================================================================
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'BuildModel.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

require_once __DIR__ . '/../config/database.php';

class BuildModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getPackages(?string $houseType = null, ?string $finishingTier = null, ?int $maxMonths = null): array
    {
        $sql = 'SELECT package_id, title, slug, house_type, bedrooms, bathrooms, storeys,
                       floor_area_sqm, estimated_months, base_build_cost, blueprint_boq_price,
                       consultation_fee, finishing_tier, summary, specifications, image_url
                FROM build_packages
                WHERE is_available = 1';
        $params = [];

        if ($houseType !== null && $houseType !== '') {
            $sql .= ' AND house_type = :house_type';
            $params[':house_type'] = $houseType;
        }
        if ($finishingTier !== null && $finishingTier !== '') {
            $sql .= ' AND finishing_tier = :finishing_tier';
            $params[':finishing_tier'] = $finishingTier;
        }
        if ($maxMonths !== null && $maxMonths > 0) {
            $sql .= ' AND estimated_months <= :max_months';
            $params[':max_months'] = $maxMonths;
        }

        $sql .= ' ORDER BY base_build_cost ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getPackageById(int $packageId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM build_packages WHERE package_id = :id AND is_available = 1 LIMIT 1'
        );
        $stmt->execute([':id' => $packageId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getBookedSlotsForDate(string $date): array
    {
        $stmt = $this->db->prepare(
            "SELECT time_slot FROM consultations
             WHERE scheduled_date = :dt AND consult_status != 'cancelled'"
        );
        $stmt->execute([':dt' => $date]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function isSlotAvailable(string $date, string $timeSlot): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM consultations
             WHERE scheduled_date = :dt AND time_slot = :slot AND consult_status != 'cancelled'"
        );
        $stmt->execute([':dt' => $date, ':slot' => $timeSlot]);
        return (int)$stmt->fetchColumn() === 0;
    }

    public function createConsultation(
        int $userId,
        ?int $packageId,
        string $scheduledDate,
        string $timeSlot,
        string $meetingMode,
        string $plotLocation,
        string $notes,
        float $feeAmount
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO consultations
             (user_id, package_id, scheduled_date, time_slot, meeting_mode, plot_location, notes, fee_amount, payment_status, consult_status)
             VALUES (:uid, :pkg, :dt, :slot, :mode, :loc, :notes, :fee, :pstat, :cstat)'
        );
        $stmt->execute([
            ':uid'   => $userId,
            ':pkg'   => $packageId,
            ':dt'    => $scheduledDate,
            ':slot'  => $timeSlot,
            ':mode'  => $meetingMode,
            ':loc'   => $plotLocation,
            ':notes' => $notes,
            ':fee'   => $feeAmount,
            ':pstat' => 'pending',
            ':cstat' => 'scheduled',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function getUserConsultations(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, bp.title AS package_title
             FROM consultations c
             LEFT JOIN build_packages bp ON c.package_id = bp.package_id
             WHERE c.user_id = :uid
             ORDER BY c.scheduled_date DESC, c.created_at DESC'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function getUserProjectsWithMilestones(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT cp.*, bp.title AS package_title, bp.house_type, bp.bedrooms, bp.estimated_months, bp.image_url
             FROM client_projects cp
             INNER JOIN build_packages bp ON cp.package_id = bp.package_id
             WHERE cp.user_id = :uid
             ORDER BY cp.created_at DESC'
        );
        $stmt->execute([':uid' => $userId]);
        $projects = $stmt->fetchAll();

        $mStmt = $this->db->prepare(
            'SELECT * FROM project_milestones WHERE project_id = :pid ORDER BY stage_order ASC'
        );

        foreach ($projects as &$proj) {
            $mStmt->execute([':pid' => (int)$proj['project_id']]);
            $proj['milestones'] = $mStmt->fetchAll();
        }
        unset($proj);

        return $projects;
    }

    public function getUserPurchases(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM client_purchases WHERE user_id = :uid ORDER BY purchased_at DESC'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function getUserUnpaidMilestone(int $milestoneId, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT pm.*, cp.project_code, cp.user_id, bp.title AS package_title
             FROM project_milestones pm
             INNER JOIN client_projects cp ON pm.project_id = cp.project_id
             INNER JOIN build_packages bp ON cp.package_id = bp.package_id
             WHERE pm.milestone_id = :mid AND cp.user_id = :uid AND pm.payment_status = 'unpaid'
             LIMIT 1"
        );
        $stmt->execute([':mid' => $milestoneId, ':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
