<?php

/**
 * ============================================================================
 * TASK 1.4 - AI DECLARATION
 * ============================================================================
 * AI Contribution: 20% | Independent Student Contribution: 50% (Total: 100%)
 *
 * AI-Assisted Sections:
 *   - Cross-checking
 *   - Why AI Was Used: To guarantee that directory listings are never exposed even if Apache AllowOverride is disabled on the CS server.
 *   - Implications of Using AI: Prevents accidental browsing of internal PHP classes, views, or SQL files.
 *
 * Independent Student Contribution:
 *   - Silent redirect directory guard script.
 *   - Placement across all internal MVC directories.
 *   - Why Handled Independently: Directly enforces the rubric requirement: 'No root directory on the server should be shown'.
 * ============================================================================
 */

declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
header('Location: ' . appUrl('index.php'));
exit;
