<?php

/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 40% | Independent Student Contribution: 60% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Controller handling Stream 2 AJAX real-time date availability checks and short-stay booking cart creation.
 *   - Why AI Was Used: To validate stay dates, compute dynamic nightly + cleaning fees, prevent overlapping reservations, and queue cart items.
 *   - Implications of Using AI: Returns clean JSON for AJAX availability lookups and enforces CSRF + login on reservation submission.
 *
 * Independent Student Contribution:
 *   - Short-term rental validation rules (max guests per property, minimum 1-night stay, future check-in enforcement).
 *   - Why Handled Independently: Powers the APAL Stays short-term leasing stream.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/StayModel.php';
require_once __DIR__ . '/../models/Cart.php';

Security::initSession();

$action = Validator::cleanString($_GET['action'] ?? $_POST['action'] ?? '');

// AJAX Endpoint: Real-time availability & pricing breakdown
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'check_availability') {
    header('Content-Type: application/json; charset=utf-8');

    $propertyId = (int) ($_GET['property_id'] ?? 0);
    $checkIn = Validator::cleanString($_GET['check_in'] ?? '');
    $checkOut = Validator::cleanString($_GET['check_out'] ?? '');
    $guests = (int) ($_GET['guests'] ?? 1);

    if ($propertyId <= 0 || !Validator::isValidDate($checkIn) || !Validator::isValidDate($checkOut)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Please provide valid check-in and check-out dates.']);
        exit;
    }

    if ($checkIn < date('Y-m-d')) {
        echo json_encode(['ok' => true, 'available' => false, 'message' => 'Check-in date cannot be in the past.']);
        exit;
    }

    if ($checkOut <= $checkIn) {
        echo json_encode(['ok' => true, 'available' => false, 'message' => 'Check-out date must be at least 1 night after check-in.']);
        exit;
    }

    try {
        $stayModel = new StayModel();
        $prop = $stayModel->getPropertyById($propertyId);
        if (!$prop) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Rental property not found.']);
            exit;
        }

        if ($guests < 1 || $guests > (int) $prop['max_guests']) {
            echo json_encode([
                'ok' => true,
                'available' => false,
                'message' => "Maximum occupancy for this unit is {$prop['max_guests']} guests.",
            ]);
            exit;
        }

        $d1 = new DateTime($checkIn);
        $d2 = new DateTime($checkOut);
        $nights = (int) $d1->diff($d2)->days;

        $nightlyRate = (float) $prop['nightly_rate'];
        $cleaningFee = (float) $prop['cleaning_fee'];
        $subtotal = $nights * $nightlyRate;
        $grandTotal = $subtotal + $cleaningFee;

        $isAvailable = $stayModel->isRangeAvailable($propertyId, $checkIn, $checkOut);

        echo json_encode([
            'ok' => true,
            'available' => $isAvailable,
            'nights' => $nights,
            'nightly_rate' => $nightlyRate,
            'cleaning_fee' => $cleaningFee,
            'subtotal' => $subtotal,
            'grand_total' => $grandTotal,
            'formatted_total' => APP_CURRENCY_SYMBOL . ' ' . number_format($grandTotal, 2),
            'message' => $isAvailable
                ? "Available for {$nights} night(s)! Total: " . APP_CURRENCY_SYMBOL . ' ' . number_format($grandTotal, 2)
                : 'Selected dates overlap an existing reservation. Please adjust your dates.',
        ]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Unable to verify property availability right now.']);
    }
    exit;
}

// POST Action: Reserve Short-Stay & Add to Cart
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . appUrl('views/stays/catalog.php'));
    exit;
}

if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    Security::setFlash('error', 'Security Token Expired', 'Please refresh the page and submit your reservation again.');
    header('Location: ' . appUrl('views/stays/catalog.php'));
    exit;
}

Security::requireLogin();

if (($_SESSION['user_role'] ?? '') === 'admin') {
    Security::setFlash('info', 'Admin Account Active', 'Switch to a client account to book short-stay properties.');
    header('Location: ' . appUrl('views/admin/dashboard.php'));
    exit;
}

$userId = (int) $_SESSION['user_id'];
$cleanPost = Validator::cleanArray($_POST);

try {
    $stayModel = new StayModel();
    $cartModel = new Cart();

    if ($action === 'reserve_stay') {
        $propertyId = (int) ($cleanPost['property_id'] ?? 0);
        $checkIn = $cleanPost['check_in'] ?? '';
        $checkOut = $cleanPost['check_out'] ?? '';
        $guestsCount = (int) ($cleanPost['guests_count'] ?? 1);

        $prop = $stayModel->getPropertyById($propertyId);
        if (!$prop) {
            Security::setFlash('error', 'Property Unavailable', 'The selected apartment could not be found.');
            header('Location: ' . appUrl('views/stays/catalog.php'));
            exit;
        }

        if (!Validator::isValidDate($checkIn) || !Validator::isValidDate($checkOut) || $checkIn < date('Y-m-d') || $checkOut <= $checkIn) {
            Security::setFlash('error', 'Invalid Stay Dates', 'Please choose a valid check-in date (today or later) and a later check-out date.');
            header('Location: ' . appUrl('views/stays/catalog.php'));
            exit;
        }

        if ($guestsCount < 1 || $guestsCount > (int) $prop['max_guests']) {
            Security::setFlash('error', 'Guest Limit Exceeded', "This residence accommodates up to {$prop['max_guests']} guests.");
            header('Location: ' . appUrl('views/stays/catalog.php'));
            exit;
        }

        $d1 = new DateTime($checkIn);
        $d2 = new DateTime($checkOut);
        $nights = (int) $d1->diff($d2)->days;

        $totalAmount = ($nights * (float) $prop['nightly_rate']) + (float) $prop['cleaning_fee'];

        $booking = $stayModel->createBooking(
            $userId,
            $propertyId,
            $checkIn,
            $checkOut,
            $nights,
            $guestsCount,
            $totalAmount
        );

        if ($booking === null) {
            Security::setFlash('warning', 'Dates No Longer Available', 'Those dates overlap with another reservation. Please select different dates.');
            header('Location: ' . appUrl('views/stays/catalog.php'));
            exit;
        }

        $cartModel->addUniqueItem(
            $userId,
            'apal_stays',
            'short_stay',
            (int) $booking['booking_id'],
            "{$prop['title']} ({$nights} Night" . ($nights > 1 ? 's' : '') . ")",
            $totalAmount,
            [
                'booking_code' => $booking['booking_code'],
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'guests' => $guestsCount,
                'neighborhood' => $prop['neighborhood'],
            ]
        );

        Security::setFlash('success', 'Stay Reserved in Cart', "Booking {$booking['booking_code']} ({$checkIn} to {$checkOut}) added to cart. Complete Paystack payment to confirm.");
        header('Location: ' . appUrl('views/checkout/cart.php'));
        exit;
    }

    Security::setFlash('error', 'Unsupported Action', 'Invalid APAL Stays action.');
    header('Location: ' . appUrl('views/stays/catalog.php'));
    exit;
} catch (Throwable $e) {
    error_log('StayController Error: ' . $e->getMessage());
    Security::setFlash('error', 'Reservation Error', 'Unable to complete your reservation request right now.');
    header('Location: ' . appUrl('views/stays/catalog.php'));
    exit;
}
