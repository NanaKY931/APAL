<?php

/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 40% | Independent Student Contribution: 60% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Admin Behind-the-Scenes (BTS) controller strictly guarded by Security::requireAdmin(), CSRF verification, and POST-only enforcement.
 *   - Why AI Was Used: To process all operational CRUD updates across Design-Build contracts, milestones, APAL Stays listings, bookings, and inquiries.
 *   - Implications of Using AI: Rejects non-admin users and non-POST requests immediately.
 *
 * Independent Student Contribution:
 *   - End-to-end operational control for APAL administrators.
 *   - Why Handled Independently: Enforces role-based authorization during penetration and BTS behavior testing.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/AdminModel.php';

Security::initSession();
Security::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . appUrl('views/admin/dashboard.php'));
    exit;
}

if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    Security::setFlash('error', 'Security Token Expired', 'Please refresh the admin dashboard and retry.');
    header('Location: ' . appUrl('views/admin/dashboard.php'));
    exit;
}

$action = Validator::cleanString($_GET['action'] ?? $_POST['action'] ?? '');
$clean = Validator::cleanArray($_POST);

try {
    $adminModel = new AdminModel();

    if ($action === 'create_package') {
        $title = $clean['title'] ?? '';
        $cost = (float) ($clean['base_build_cost'] ?? 0);
        $bp = (float) ($clean['blueprint_boq_price'] ?? 0);
        $houseType = $clean['house_type'] ?? '';
        $finishTier = $clean['finishing_tier'] ?? '';
        if (
            mb_strlen($title) < 4 || $cost <= 0 || $bp <= 0
            || !in_array($houseType, AdminModel::HOUSE_TYPES, true)
            || !in_array($finishTier, AdminModel::FINISHING_TIERS, true)
        ) {
            Security::setFlash('error', 'Validation Error', 'Provide a valid prototype title, turnkey cost, blueprint price, house type, and finishing tier.');
            header('Location: ' . appUrl('views/admin/dashboard.php'));
            exit;
        }
        $adminModel->createBuildPackage($clean);
        Security::setFlash('success', 'Prototype Published', "{$title} is now live in the Design-Build catalog.");
        header('Location: ' . appUrl('views/admin/dashboard.php'));
        exit;
    }

    if ($action === 'toggle_package') {
        $adminModel->toggleBuildPackageAvailability((int) ($clean['package_id'] ?? 0));
        Security::setFlash('success', 'Catalog Updated', 'Design-Build prototype visibility updated.');
        header('Location: ' . appUrl('views/admin/dashboard.php'));
        exit;
    }

    if ($action === 'create_project') {
        $clientId = (int) ($clean['user_id'] ?? 0);
        $pkgId = (int) ($clean['package_id'] ?? 0);
        $site = $clean['site_location'] ?? '';
        $budget = (float) ($clean['agreed_budget'] ?? 0);
        $freq = $clean['payment_frequency'] ?? 'Milestone-Based (4 Tranches)';
        $start = $clean['start_date'] ?? '';
        $end = $clean['target_handover_date'] ?? '';

        if ($clientId <= 0 || $pkgId <= 0 || mb_strlen($site) < 3 || $budget <= 0 || !Validator::isValidDate($start) || !Validator::isValidDate($end) || $end <= $start) {
            Security::setFlash('error', 'Invalid Contract Details', 'Verify client, prototype, site location, budget, and start/handover dates.');
            header('Location: ' . appUrl('views/admin/dashboard.php'));
            exit;
        }

        $adminModel->createClientProjectWithMilestones($clientId, $pkgId, $site, $budget, $freq, $start, $end);
        Security::setFlash('success', 'Design-Build Contract Created', 'New project contract and 4 milestone tranches generated for the client.');
        header('Location: ' . appUrl('views/admin/dashboard.php'));
        exit;
    }

    if ($action === 'update_project') {
        $pid = (int) ($clean['project_id'] ?? 0);
        $stage = $clean['current_stage'] ?? 'Planning & Permits';
        $pct = (int) ($clean['completion_pct'] ?? 10);
        if ($pid <= 0 || !in_array($stage, AdminModel::PROJECT_STAGES, true) || $pct < 0 || $pct > 100) {
            Security::setFlash('error', 'Invalid Stage Update', 'Select a valid construction stage and completion percentage.');
            header('Location: ' . appUrl('views/admin/dashboard.php'));
            exit;
        }
        $adminModel->updateProjectProgress($pid, $stage, $pct);
        Security::setFlash('success', 'Project Progress Updated', "Contract stage updated to {$stage} ({$pct}%).");
        header('Location: ' . appUrl('views/admin/dashboard.php'));
        exit;
    }

    if ($action === 'update_milestone_work') {
        $mid = (int) ($clean['milestone_id'] ?? 0);
        $wstat = $clean['work_status'] ?? 'upcoming';
        if (in_array($wstat, ['upcoming', 'in_progress', 'completed'], true)) {
            $adminModel->updateMilestoneWorkStatus($mid, $wstat);
            Security::setFlash('success', 'Milestone Updated', 'Site work status updated for client visibility.');
        }
        header('Location: ' . appUrl('views/admin/dashboard.php'));
        exit;
    }

    if ($action === 'update_consult') {
        $cid = (int) ($clean['consult_id'] ?? 0);
        $cstat = $clean['consult_status'] ?? 'scheduled';
        if (in_array($cstat, ['scheduled', 'completed', 'cancelled'], true)) {
            $adminModel->updateConsultationStatus($cid, $cstat);
            Security::setFlash('success', 'Consultation Updated', 'Consultation status updated.');
        }
        header('Location: ' . appUrl('views/admin/dashboard.php'));
        exit;
    }

    if ($action === 'create_rental') {
        $title = $clean['title'] ?? '';
        $rate = (float) ($clean['nightly_rate'] ?? 0);
        $propType = $clean['property_type'] ?? '';
        if (mb_strlen($title) < 4 || $rate <= 0 || !in_array($propType, AdminModel::PROPERTY_TYPES, true)) {
            Security::setFlash('error', 'Validation Error', 'Provide a valid property title, nightly rate, and property type.');
            header('Location: ' . appUrl('views/admin/dashboard.php'));
            exit;
        }
        $adminModel->createRentalProperty($clean);
        Security::setFlash('success', 'APAL Stay Listed', "{$title} is now active on the short-term rental catalog.");
        header('Location: ' . appUrl('views/admin/dashboard.php'));
        exit;
    }

    if ($action === 'toggle_rental') {
        $adminModel->toggleRentalPropertyActive((int) ($clean['property_id'] ?? 0));
        Security::setFlash('success', 'Listing Updated', 'Short-stay property availability toggled.');
        header('Location: ' . appUrl('views/admin/dashboard.php'));
        exit;
    }

    if ($action === 'update_booking') {
        $bid = (int) ($clean['booking_id'] ?? 0);
        $bstat = $clean['booking_status'] ?? 'confirmed';
        if (in_array($bstat, ['pending_payment', 'confirmed', 'checked_in', 'completed', 'cancelled'], true)) {
            $adminModel->updateBookingStatus($bid, $bstat);
            Security::setFlash('success', 'Reservation Updated', 'Short-stay booking status updated.');
        }
        header('Location: ' . appUrl('views/admin/dashboard.php'));
        exit;
    }

    if ($action === 'update_inquiry') {
        $iid = (int) ($clean['inquiry_id'] ?? 0);
        $istat = $clean['status'] ?? 'replied';
        if (in_array($istat, ['unread', 'replied', 'archived'], true)) {
            $adminModel->updateInquiryStatus($iid, $istat);
            Security::setFlash('success', 'Inquiry Status Updated', 'Client inquiry status updated.');
        }
        header('Location: ' . appUrl('views/admin/dashboard.php'));
        exit;
    }

    header('Location: ' . appUrl('views/admin/dashboard.php'));
    exit;
} catch (Throwable $e) {
    error_log('AdminController Error: ' . $e->getMessage());
    Security::setFlash('error', 'BTS Operation Error', 'Unable to execute administrative update right now.');
    header('Location: ' . appUrl('views/admin/dashboard.php'));
    exit;
}
