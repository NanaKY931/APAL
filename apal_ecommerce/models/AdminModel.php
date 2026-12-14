<?php
/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 60% | Independent Student Contribution: 40% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - PDO Administrative repository for Behind-the-Scenes (BTS) CRUD across prototypes, contracts, milestones, rentals, bookings, and transactions.
 *   - Why AI Was Used: To centralize all administrative database queries and mutations in the Model layer using parameterized statements.
 *   - Implications of Using AI: Uses atomic database transactions when creating new client construction projects with 4 auto-generated milestones.
 *
 * Independent Student Contribution:
 *   - Full operational visibility across APAL's Design-Build and APAL Stays streams.
 *   - Why Handled Independently: Powers the BTS administrative behaviors tested during project evaluation.
 * ============================================================================
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'AdminModel.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

require_once __DIR__ . '/../config/database.php';

class AdminModel
{
    // Single source of truth for these option lists — the dashboard view builds
    // its <select> options from the same arrays the controller validates
    // against below, so a crafted POST outside the UI's own dropdowns can't
    // insert a value the `project_stage`/catalog ENUM columns don't allow.
    public const PROJECT_STAGES = [
        'Planning & Permits',
        'Foundation & Substructure',
        'Superstructure & Blockwork',
        'Roofing & Shell',
        'MEP & Interior Finishing',
        'Key Handover Complete',
    ];

    public const HOUSE_TYPES = ['Bungalow', 'Duplex', 'Executive Villa'];

    public const FINISHING_TIERS = ['Standard', 'Executive', 'Luxury'];

    public const PROPERTY_TYPES = [
        '1-Bedroom Suite',
        '2-Bedroom Apartment',
        '3-Bedroom Penthouse',
        'Executive Villa',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getDashboardStats(): array
    {
        return [
            'total_clients'   => (int)$this->db->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn(),
            'active_projects' => (int)$this->db->query("SELECT COUNT(*) FROM client_projects")->fetchColumn(),
            'total_bookings'  => (int)$this->db->query("SELECT COUNT(*) FROM rental_bookings")->fetchColumn(),
            'verified_rev'    => (float)$this->db->query("SELECT COALESCE(SUM(amount), 0) FROM transactions WHERE payment_status = 'success'")->fetchColumn(),
            'unread_inquiries'=> (int)$this->db->query("SELECT COUNT(*) FROM inquiries WHERE status = 'unread'")->fetchColumn(),
        ];
    }

    public function getAllClients(): array
    {
        return $this->db->query("SELECT user_id, full_name, email, client_segment FROM users WHERE role = 'client' ORDER BY full_name ASC")->fetchAll();
    }

    public function getAllBuildPackages(): array
    {
        return $this->db->query('SELECT * FROM build_packages ORDER BY package_id ASC')->fetchAll();
    }

    public function createBuildPackage(array $d): int
    {
        $slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $d['title']), '-')) . '-' . random_int(100, 999);
        $stmt = $this->db->prepare(
            'INSERT INTO build_packages
             (title, slug, house_type, bedrooms, bathrooms, storeys, floor_area_sqm, estimated_months, base_build_cost, blueprint_boq_price, consultation_fee, finishing_tier, summary, specifications, image_url)
             VALUES (:title, :slug, :htype, :beds, :baths, :storeys, :area, :months, :cost, :bp_price, :cfee, :tier, :summary, :specs, :img)'
        );
        $blueprintMap = [
            'Bungalow'             => 'assets/images/build-bungalow.jpg',
            'Duplex'               => 'assets/images/build-duplex.jpg',
            'Executive Villa'      => 'assets/images/build-villa.jpg',
            'Multi-Unit Apartment' => 'assets/images/build-duplex.jpg',
        ];
        $imageUrl = $blueprintMap[$d['house_type']] ?? 'assets/images/build-duplex.jpg';

        $stmt->execute([
            ':title'    => $d['title'],
            ':slug'     => $slug,
            ':htype'    => $d['house_type'],
            ':beds'     => (int)$d['bedrooms'],
            ':baths'    => (int)$d['bathrooms'],
            ':storeys'  => (int)$d['storeys'],
            ':area'     => (float)$d['floor_area_sqm'],
            ':months'   => (int)$d['estimated_months'],
            ':cost'     => (float)$d['base_build_cost'],
            ':bp_price' => (float)$d['blueprint_boq_price'],
            ':cfee'     => (float)$d['consultation_fee'],
            ':tier'     => $d['finishing_tier'],
            ':summary'  => $d['summary'],
            ':specs'    => $d['specifications'],
            ':img'      => $imageUrl,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function toggleBuildPackageAvailability(int $packageId): void
    {
        $stmt = $this->db->prepare('UPDATE build_packages SET is_available = 1 - is_available WHERE package_id = :id');
        $stmt->execute([':id' => $packageId]);
    }

    public function getAllProjectsWithMilestones(): array
    {
        $projects = $this->db->query(
            'SELECT cp.*, u.full_name AS client_name, u.email AS client_email, bp.title AS package_title
             FROM client_projects cp
             INNER JOIN users u ON cp.user_id = u.user_id
             INNER JOIN build_packages bp ON cp.package_id = bp.package_id
             ORDER BY cp.created_at DESC'
        )->fetchAll();

        $mStmt = $this->db->prepare('SELECT * FROM project_milestones WHERE project_id = :pid ORDER BY stage_order ASC');
        foreach ($projects as &$p) {
            $mStmt->execute([':pid' => (int)$p['project_id']]);
            $p['milestones'] = $mStmt->fetchAll();
        }
        unset($p);
        return $projects;
    }

    public function createClientProjectWithMilestones(
        int $clientId,
        int $packageId,
        string $siteLocation,
        float $agreedBudget,
        string $paymentFrequency,
        string $startDate,
        string $handoverDate
    ): int {
        $this->db->beginTransaction();
        try {
            $code = 'APAL-PRJ-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $stmt = $this->db->prepare(
                'INSERT INTO client_projects
                 (project_code, user_id, package_id, site_location, agreed_budget, amount_paid, payment_frequency, start_date, target_handover_date, current_stage, completion_pct, contract_signed)
                 VALUES (:code, :uid, :pid, :loc, :budget, 0.00, :freq, :start, :end, :stage, 10, 1)'
            );
            $stmt->execute([
                ':code'   => $code,
                ':uid'    => $clientId,
                ':pid'    => $packageId,
                ':loc'    => $siteLocation,
                ':budget' => $agreedBudget,
                ':freq'   => $paymentFrequency,
                ':start'  => $startDate,
                ':end'    => $handoverDate,
                ':stage'  => 'Planning & Permits',
            ]);
            $projectId = (int)$this->db->lastInsertId();

            $tranche1 = round($agreedBudget * 0.30, 2);
            $tranche2 = round($agreedBudget * 0.30, 2);
            $tranche3 = round($agreedBudget * 0.25, 2);
            $tranche4 = round($agreedBudget - ($tranche1 + $tranche2 + $tranche3), 2);

            $stages = [
                [1, 'Tranche 1: Architectural Finalization & Substructure', 'Site mobilization, soil verification, excavation & concrete foundation.', $tranche1, $startDate],
                [2, 'Tranche 2: Superstructure, Columns & Blockwork', 'Structural columns, slab casting & external/internal blockwork.', $tranche2, $startDate],
                [3, 'Tranche 3: Roofing & MEP First-Fix', 'Roof trusses, roofing sheets, electrical conduits & plumbing piping.', $tranche3, $handoverDate],
                [4, 'Tranche 4: Interior Finishing & Final Key Handover', 'Tiling, cabinetry, painting, external paving & formal key handover.', $tranche4, $handoverDate],
            ];

            $mIns = $this->db->prepare(
                'INSERT INTO project_milestones (project_id, stage_order, stage_title, deliverable_desc, tranche_amount, due_date, work_status, payment_status)
                 VALUES (:pid, :ord, :title, :desc, :amt, :due, :wstat, :pstat)'
            );
            foreach ($stages as $s) {
                $mIns->execute([
                    ':pid'   => $projectId,
                    ':ord'   => $s[0],
                    ':title' => $s[1],
                    ':desc'  => $s[2],
                    ':amt'   => $s[3],
                    ':due'   => $s[4],
                    ':wstat' => $s[0] === 1 ? 'in_progress' : 'upcoming',
                    ':pstat' => 'unpaid',
                ]);
            }

            $this->db->commit();
            return $projectId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateProjectProgress(int $projectId, string $stage, int $completionPct): void
    {
        $stmt = $this->db->prepare(
            'UPDATE client_projects SET current_stage = :stage, completion_pct = :pct WHERE project_id = :pid'
        );
        $stmt->execute([
            ':stage' => $stage,
            ':pct'   => min(100, max(0, $completionPct)),
            ':pid'   => $projectId,
        ]);
    }

    public function updateMilestoneWorkStatus(int $milestoneId, string $workStatus): void
    {
        $stmt = $this->db->prepare('UPDATE project_milestones SET work_status = :wstat WHERE milestone_id = :mid');
        $stmt->execute([':wstat' => $workStatus, ':mid' => $milestoneId]);
    }

    public function getAllConsultations(): array
    {
        return $this->db->query(
            'SELECT c.*, u.full_name AS client_name, u.email AS client_email, bp.title AS package_title
             FROM consultations c
             INNER JOIN users u ON c.user_id = u.user_id
             LEFT JOIN build_packages bp ON c.package_id = bp.package_id
             ORDER BY c.scheduled_date DESC'
        )->fetchAll();
    }

    public function updateConsultationStatus(int $consultId, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE consultations SET consult_status = :stat WHERE consult_id = :cid');
        $stmt->execute([':stat' => $status, ':cid' => $consultId]);
    }

    public function getAllRentalProperties(): array
    {
        return $this->db->query('SELECT * FROM rental_properties ORDER BY property_id ASC')->fetchAll();
    }

    public function createRentalProperty(array $d): int
    {
        $slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $d['title']), '-')) . '-' . random_int(100, 999);
        $stmt = $this->db->prepare(
            'INSERT INTO rental_properties
             (title, slug, neighborhood, property_type, bedrooms, bathrooms, max_guests, nightly_rate, cleaning_fee, amenities, description, image_url)
             VALUES (:title, :slug, :nb, :ptype, :beds, :baths, :guests, :rate, :clean, :amen, :desc, :img)'
        );
        $rentalImgMap = [
            '1-Bedroom Suite'     => 'assets/images/stay-cantonments.jpg',
            '2-Bedroom Apartment' => 'assets/images/stay-eastlegon.jpg',
            '3-Bedroom Penthouse' => 'assets/images/stay-eastlegon.jpg',
            'Executive Villa'     => 'assets/images/stay-sakumono.jpg',
        ];
        $rentalImg = $rentalImgMap[$d['property_type']] ?? 'assets/images/stay-eastlegon.jpg';

        $stmt->execute([
            ':title'  => $d['title'],
            ':slug'   => $slug,
            ':nb'     => $d['neighborhood'],
            ':ptype'  => $d['property_type'],
            ':beds'   => (int)$d['bedrooms'],
            ':baths'  => (int)$d['bathrooms'],
            ':guests' => (int)$d['max_guests'],
            ':rate'   => (float)$d['nightly_rate'],
            ':clean'  => (float)$d['cleaning_fee'],
            ':amen'   => $d['amenities'],
            ':desc'   => $d['description'],
            ':img'    => $rentalImg,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function toggleRentalPropertyActive(int $propertyId): void
    {
        $stmt = $this->db->prepare('UPDATE rental_properties SET is_active = 1 - is_active WHERE property_id = :id');
        $stmt->execute([':id' => $propertyId]);
    }

    public function getAllRentalBookings(): array
    {
        return $this->db->query(
            'SELECT rb.*, u.full_name AS guest_name, u.email AS guest_email, rp.title AS property_title
             FROM rental_bookings rb
             INNER JOIN users u ON rb.user_id = u.user_id
             INNER JOIN rental_properties rp ON rb.property_id = rp.property_id
             ORDER BY rb.created_at DESC'
        )->fetchAll();
    }

    public function updateBookingStatus(int $bookingId, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE rental_bookings SET booking_status = :stat WHERE booking_id = :bid');
        $stmt->execute([':stat' => $status, ':bid' => $bookingId]);
    }

    public function getAllTransactions(): array
    {
        return $this->db->query(
            'SELECT t.*, u.full_name AS client_name, u.email AS client_email
             FROM transactions t
             INNER JOIN users u ON t.user_id = u.user_id
             ORDER BY t.created_at DESC'
        )->fetchAll();
    }

    public function getAllInquiries(): array
    {
        return $this->db->query('SELECT * FROM inquiries ORDER BY created_at DESC')->fetchAll();
    }

    public function updateInquiryStatus(int $inquiryId, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE inquiries SET status = :stat WHERE inquiry_id = :iid');
        $stmt->execute([':stat' => $status, ':iid' => $inquiryId]);
    }
}
