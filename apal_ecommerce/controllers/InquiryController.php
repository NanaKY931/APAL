<?php

/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 30% | Independent Student Contribution: 70% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - POST-only inquiry controller validating and storing contact form submissions in MySQL with SweetAlert2 feedback.
 *   - Why AI Was Used: To process Contact Page messages with strict whitespace cleaning, CSRF protection, and Post/Redirect/Get safety.
 *   - Implications of Using AI: Blocks GET access and prevents duplicate submissions.
 *
 * Independent Student Contribution:
 *   - Stream-specific inquiry routing (Design-Build, APAL Stays, or General/Policy).
 *   - Why Handled Independently: Ensures the Contact Page is fully functional and testable end-to-end.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../helpers/Validator.php';

Security::initSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . appUrl('views/policies/contact.php'));
    exit;
}

if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    Security::setFlash('error', 'Security Token Expired', 'Please refresh the contact page and submit your inquiry again.');
    header('Location: ' . appUrl('views/policies/contact.php'));
    exit;
}

$clean = Validator::cleanArray($_POST);
$name = $clean['sender_name'] ?? '';
$email = $clean['sender_email'] ?? '';
$phone = $clean['sender_phone'] ?? '';
$stream = $clean['stream_interest'] ?? 'General / Policy Inquiry';
$subject = $clean['subject'] ?? '';
$message = $clean['message'] ?? '';

$allowedStreams = ['Design-Build Construction', 'APAL Stays Rental', 'General / Policy Inquiry'];

if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
    Security::setFlash('error', 'Invalid Name', 'Please enter your full name (3–100 characters).');
    header('Location: ' . appUrl('views/policies/contact.php'));
    exit;
}

if (!Validator::isValidEmail($email)) {
    Security::setFlash('error', 'Invalid Email', 'Please provide a valid email address so our team can reply.');
    header('Location: ' . appUrl('views/policies/contact.php'));
    exit;
}

if ($phone !== '' && !Validator::isValidPhone($phone)) {
    Security::setFlash('error', 'Invalid Phone Number', 'Please enter a valid phone number or leave the optional field blank.');
    header('Location: ' . appUrl('views/policies/contact.php'));
    exit;
}

if (!in_array($stream, $allowedStreams, true)) {
    $stream = 'General / Policy Inquiry';
}

if (mb_strlen($subject) < 4 || mb_strlen($subject) > 160 || mb_strlen($message) < 10) {
    Security::setFlash('error', 'Incomplete Message', 'Please provide a clear subject and a message of at least 10 characters.');
    header('Location: ' . appUrl('views/policies/contact.php'));
    exit;
}

try {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO inquiries (sender_name, sender_email, sender_phone, stream_interest, subject, message)
         VALUES (:name, :email, :phone, :stream, :subject, :message)'
    );
    $stmt->execute([
        ':name' => $name,
        ':email' => mb_strtolower($email),
        ':phone' => $phone !== '' ? $phone : null,
        ':stream' => $stream,
        ':subject' => $subject,
        ':message' => $message,
    ]);

    Security::setFlash('success', 'Inquiry Sent', 'Thank you! Your message has been logged for our Accra Engineering & Hospitality Desk.');
    header('Location: ' . appUrl('views/policies/contact.php'));
    exit;
} catch (Throwable $e) {
    error_log('InquiryController Error: ' . $e->getMessage());
    Security::setFlash('error', 'Submission Failed', 'Unable to send your inquiry right now. Please try again shortly.');
    header('Location: ' . appUrl('views/policies/contact.php'));
    exit;
}
