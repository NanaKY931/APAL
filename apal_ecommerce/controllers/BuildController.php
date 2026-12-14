<?php

/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 40% | Independent Student Contribution: 60% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Controller handling Stream 1 AJAX slot checks, paid consultation bookings, blueprint/BoQ purchases, finishing upgrades, and milestone tranche queuing.
 *   - Why AI Was Used: To enforce server-side validation, CSRF protection, and race-condition guards on all Design-Build e-commerce actions.
 *   - Implications of Using AI: Returns JSON for AJAX slot queries and uses Post/Redirect/Get with SweetAlert2 for all state-changing actions.
 *
 * Independent Student Contribution:
 *   - Consultation booking workflow, turnkey finishing add-on catalog validation, and milestone tranche billing integration.
 *   - Why Handled Independently: Directly implements APAL's consultation -> contract -> milestone payment -> key handover pipeline.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/BuildModel.php';
require_once __DIR__ . '/../models/Cart.php';

Security::initSession();

$action = Validator::cleanString($_GET['action'] ?? $_POST['action'] ?? '');

// AJAX Endpoint: Check booked consultation slots for a selected date
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'check_slots') {
    header('Content-Type: application/json; charset=utf-8');
    $date = Validator::cleanString($_GET['date'] ?? '');

    if (!Validator::isValidDate($date)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Invalid date format.']);
        exit;
    }

    try {
        $buildModel = new BuildModel();
        $booked = $buildModel->getBookedSlotsForDate($date);
        echo json_encode(['ok' => true, 'date' => $date, 'booked_slots' => $booked]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Unable to load slot availability.']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . appUrl('views/build/catalog.php'));
    exit;
}

if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    Security::setFlash('error', 'Security Token Expired', 'Please refresh the page and submit your request again.');
    header('Location: ' . appUrl('views/build/catalog.php'));
    exit;
}

Security::requireLogin();

if (($_SESSION['user_role'] ?? '') === 'admin') {
    Security::setFlash('info', 'Admin Account Active', 'Switch to a client account to place orders or book consultations.');
    header('Location: ' . appUrl('views/admin/dashboard.php'));
    exit;
}

$userId = (int) $_SESSION['user_id'];
$cleanPost = Validator::cleanArray($_POST);

try {
    $buildModel = new BuildModel();
    $cartModel = new Cart();

    if ($action === 'add_blueprint') {
        $packageId = (int) ($cleanPost['package_id'] ?? 0);
        $pkg = $buildModel->getPackageById($packageId);

        if (!$pkg) {
            Security::setFlash('error', 'Package Not Found', 'The selected house prototype is no longer available.');
            header('Location: ' . appUrl('views/build/catalog.php'));
            exit;
        }

        $added = $cartModel->addUniqueItem(
            $userId,
            'design_build',
            'blueprint_boq',
            $packageId,
            $pkg['title'] . ' — Architectural Blueprint & BoQ',
            (float) $pkg['blueprint_boq_price'],
            [
                'house_type' => $pkg['house_type'],
                'finishing_tier' => $pkg['finishing_tier'],
                'estimated_months' => (int) $pkg['estimated_months'],
            ]
        );

        if ($added) {
            Security::setFlash('success', 'Blueprint & BoQ Added', 'Added to your cart. Proceed to checkout when ready.');
        } else {
            Security::setFlash('info', 'Already in Cart', 'This Blueprint & BoQ package is already in your shopping cart.');
        }
        header('Location: ' . appUrl('views/checkout/cart.php'));
        exit;
    }

    if ($action === 'add_upgrade') {
        $upgradeCatalog = [
            101 => ['title' => 'Modular Kitchen Cabinetry & Island Package', 'price' => 18500.00, 'scope' => 'Custom moisture-resistant cabinetry, quartz countertop & soft-close hardware'],
            102 => ['title' => 'Hybrid Solar & 10kVA Inverter Backup System', 'price' => 24000.00, 'scope' => 'Monocrystalline roof array, lithium battery bank & automatic changeover'],
            103 => ['title' => 'Smart Perimeter Security & Automated Gate Kit', 'price' => 9500.00, 'scope' => 'Motorized sliding gate, IP CCTV cameras & video intercom access'],
        ];

        $upgradeId = (int) ($cleanPost['upgrade_id'] ?? 0);
        if (!isset($upgradeCatalog[$upgradeId])) {
            Security::setFlash('error', 'Invalid Upgrade Selection', 'The selected turnkey finishing package is unavailable.');
            header('Location: ' . appUrl('views/build/catalog.php'));
            exit;
        }

        $item = $upgradeCatalog[$upgradeId];
        $added = $cartModel->addUniqueItem(
            $userId,
            'design_build',
            'finishing_upgrade',
            $upgradeId,
            $item['title'],
            $item['price'],
            ['scope' => $item['scope']]
        );

        if ($added) {
            Security::setFlash('success', 'Finishing Upgrade Added', $item['title'] . ' has been added to your cart.');
        } else {
            Security::setFlash('info', 'Already in Cart', 'This finishing upgrade package is already in your cart.');
        }
        header('Location: ' . appUrl('views/checkout/cart.php'));
        exit;
    }

    if ($action === 'book_consultation') {
        $packageId = (int) ($cleanPost['package_id'] ?? 0);
        $scheduledDate = $cleanPost['scheduled_date'] ?? '';
        $timeSlot = $cleanPost['time_slot'] ?? '';
        $meetingMode = $cleanPost['meeting_mode'] ?? '';
        $plotLocation = $cleanPost['plot_location'] ?? '';
        $notes = $cleanPost['notes'] ?? '';

        $allowedSlots = ['09:00 AM', '11:30 AM', '02:00 PM', '04:00 PM'];
        $allowedModes = ['In-Person (Accra Office)', 'Virtual Video Call (Diaspora/Remote)'];

        if (!Validator::isValidDate($scheduledDate) || $scheduledDate <= date('Y-m-d')) {
            Security::setFlash('error', 'Invalid Consultation Date', 'Please select a future date (at least 24 hours ahead).');
            header('Location: ' . appUrl('views/build/catalog.php'));
            exit;
        }

        if (!in_array($timeSlot, $allowedSlots, true)) {
            Security::setFlash('error', 'Invalid Time Slot', 'Please select a valid consultation time window.');
            header('Location: ' . appUrl('views/build/catalog.php'));
            exit;
        }

        if (!in_array($meetingMode, $allowedModes, true)) {
            Security::setFlash('error', 'Invalid Meeting Mode', 'Please choose In-Person or Virtual Video Call.');
            header('Location: ' . appUrl('views/build/catalog.php'));
            exit;
        }

        if (mb_strlen($plotLocation) < 3 || mb_strlen($plotLocation) > 140) {
            Security::setFlash('error', 'Plot Location Required', 'Please specify your target build neighborhood or city (e.g., East Legon, Tema).');
            header('Location: ' . appUrl('views/build/catalog.php'));
            exit;
        }

        $pkg = $packageId > 0 ? $buildModel->getPackageById($packageId) : null;
        $feeAmount = $pkg ? (float) $pkg['consultation_fee'] : 500.00;
        $pkgTitle = $pkg ? $pkg['title'] : 'Custom Architectural Design-Build';

        if (!$buildModel->isSlotAvailable($scheduledDate, $timeSlot)) {
            Security::setFlash('warning', 'Time Slot Taken', "The {$timeSlot} slot on {$scheduledDate} was just reserved. Please pick another time.");
            header('Location: ' . appUrl('views/build/catalog.php'));
            exit;
        }

        $consultId = $buildModel->createConsultation(
            $userId,
            $pkg ? (int) $pkg['package_id'] : null,
            $scheduledDate,
            $timeSlot,
            $meetingMode,
            $plotLocation,
            $notes,
            $feeAmount
        );

        $cartModel->addUniqueItem(
            $userId,
            'design_build',
            'consultation',
            $consultId,
            "Architectural & Cost Consultation ({$pkgTitle})",
            $feeAmount,
            [
                'scheduled_date' => $scheduledDate,
                'time_slot' => $timeSlot,
                'meeting_mode' => $meetingMode,
                'plot_location' => $plotLocation,
            ]
        );

        Security::setFlash('success', 'Consultation Reserved', "Slot held for {$scheduledDate} at {$timeSlot}. Complete Paystack payment in your cart to confirm.");
        header('Location: ' . appUrl('views/checkout/cart.php'));
        exit;
    }

    if ($action === 'pay_milestone') {
        $milestoneId = (int) ($cleanPost['milestone_id'] ?? 0);
        $milestone = $buildModel->getUserUnpaidMilestone($milestoneId, $userId);

        if (!$milestone) {
            Security::setFlash('error', 'Milestone Unavailable', 'This tranche is either already paid or does not belong to your active projects.');
            header('Location: ' . appUrl('views/build/my_projects.php'));
            exit;
        }

        $added = $cartModel->addUniqueItem(
            $userId,
            'design_build',
            'milestone_tranche',
            $milestoneId,
            $milestone['project_code'] . ' — ' . $milestone['stage_title'],
            (float) $milestone['tranche_amount'],
            [
                'project_code' => $milestone['project_code'],
                'due_date' => $milestone['due_date'],
            ]
        );

        if ($added) {
            Security::setFlash('success', 'Milestone Tranche Queued', 'Added to your cart for Paystack settlement.');
        } else {
            Security::setFlash('info', 'Already in Cart', 'This milestone payment is already queued in your shopping cart.');
        }
        header('Location: ' . appUrl('views/checkout/cart.php'));
        exit;
    }

    Security::setFlash('error', 'Unsupported Action', 'Invalid Design-Build request.');
    header('Location: ' . appUrl('views/build/catalog.php'));
    exit;
} catch (Throwable $e) {
    error_log('BuildController Error: ' . $e->getMessage());
    Security::setFlash('error', 'Processing Error', 'Unable to process your Design-Build request. Please try again.');
    header('Location: ' . appUrl('views/build/catalog.php'));
    exit;
}
