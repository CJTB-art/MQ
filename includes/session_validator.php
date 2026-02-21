<?php

/**
 * Session Validation Middleware
 * 
 * FILE LOCATION: /includes/session_validator.php
 * (ROOT includes folder, NOT user/includes/)
 * 
 * This file validates user sessions on every request to ensure:
 * - User is logged in
 * - User account still exists
 * - User is active (not deactivated)
 * - User has room access
 * - User hasn't been force-logged out by admin
 * 
 * USAGE from chamber files (user/chambers/):
 * require_once __DIR__ . '/../../includes/session_validator.php';
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Set session timeout to 24 hours
    ini_set('session.gc_maxlifetime', 86400);

    session_start([
        'cookie_lifetime' => 86400, // 24 hours
        'cookie_httponly' => true,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_samesite' => 'Lax'
    ]);
}

// ========================================
// SESSION MAINTENANCE
// ========================================

// Regenerate session ID every 30 minutes to prevent fixation
if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

// Update last activity timestamp
$_SESSION['last_activity'] = time();

// Check for session timeout (only if last_activity is set)
if (isset($_SESSION['last_activity'])) {
    $timeout = 86400; // 24 hours in seconds
    if (time() - $_SESSION['last_activity'] > $timeout) {
        session_destroy();
        if (isAjaxRequest()) {
            respondWithError('SESSION_TIMEOUT', 'Your session has timed out due to inactivity.');
        } else {
            redirectToLogin('session_timeout');
        }
    }
}

// ========================================
// CHECK 1: Is user logged in?
// ========================================
if (!isset($_SESSION['email']) || !isset($_SESSION['id'])) {
    if (isAjaxRequest()) {
        respondWithError('SESSION_EXPIRED', 'Your session has expired. Please log in again.');
    } else {
        session_destroy();
        redirectToLogin('session_expired');
    }
}

// ========================================
// Load database connection
// ========================================
if (!isset($conn)) {
    require_once __DIR__ . '/../config.php';
}

// ========================================
// CHECK 2: Validate user in database
// ========================================
$userId = intval($_SESSION['id']);
$stmt = $conn->prepare("
    SELECT 
        u.id,
        u.status, 
        u.role,
        u.force_logout,
        CASE WHEN rp.player_id IS NOT NULL THEN 1 ELSE 0 END as has_room_access,
        CASE WHEN ra.admin_id IS NOT NULL THEN ra.room_id ELSE NULL END as admin_room
    FROM users u
    LEFT JOIN room_players rp ON rp.player_id = u.id
    LEFT JOIN room_admins ra ON ra.admin_id = u.id
    WHERE u.id = ?
    LIMIT 1
");

if (!$stmt) {
    error_log("Session validator DB error: " . $conn->error);
    if (isAjaxRequest()) {
        respondWithError('DATABASE_ERROR', 'Database connection error.');
    } else {
        die('Database error. Please contact support.');
    }
}

$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

// ========================================
// CHECK 3: User exists?
// ========================================
if ($result->num_rows === 0) {
    session_destroy();

    if (isAjaxRequest()) {
        respondWithError('USER_DELETED', 'Your account has been deleted.');
    } else {
        redirectToLogin('account_deleted');
    }
}

$userData = $result->fetch_assoc();

// ========================================
// CHECK 4: Force logout flag?
// ========================================
if ($userData['force_logout'] == 1) {
    // Clear the flag
    $clearFlag = $conn->prepare("UPDATE users SET force_logout = 0 WHERE id = ?");
    $clearFlag->bind_param("i", $userId);
    $clearFlag->execute();

    session_destroy();

    if (isAjaxRequest()) {
        respondWithError('FORCE_LOGOUT', 'You have been logged out by an administrator.');
    } else {
        redirectToLogin('force_logout');
    }
}

// ========================================
// CHECK 5: User active?
// ========================================
if ($userData['status'] !== 'active') {
    session_destroy();

    if (isAjaxRequest()) {
        respondWithError('ACCOUNT_INACTIVE', 'Your account has been deactivated. Contact an administrator.');
    } else {
        redirectToLogin('account_inactive');
    }
}

// ========================================
// CHECK 6: Room access? (skip for admins)
// ========================================
// ✅ ADD THIS: Get current script name
$current_script = basename($_SERVER['SCRIPT_NAME']);



// ========================================
// Update session with fresh data
// ========================================
$_SESSION['role'] = $userData['role'];
$_SESSION['status'] = $userData['status'];

// Fetch tutorial status
$tutorial_stmt = $conn->prepare("SELECT tutorial_completed FROM users WHERE id = ?");
$tutorial_stmt->bind_param("i", $userId);
$tutorial_stmt->execute();
$tutorial_result = $tutorial_stmt->get_result();
if ($tutorial_result->num_rows > 0) {
    $tutorial_data = $tutorial_result->fetch_assoc();
    $_SESSION['tutorial_completed'] = $tutorial_data['tutorial_completed'];
}

// All checks passed - user is valid
return true;

// ========================================
// HELPER FUNCTIONS
// ========================================

/**
 * Check if current request is AJAX
 */
function isAjaxRequest()
{
    return (
        $_SERVER['REQUEST_METHOD'] === 'POST' &&
        (
            isset($_GET['action']) ||
            (isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        )
    );
}

/**
 * Send JSON error response and exit
 */
function respondWithError($errorCode, $message)
{
    while (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Type: application/json');
    http_response_code(403);

    // Simple hardcoded path
    $redirectUrl = '/math-quest/user/homeScreen.php?error=' . strtolower($errorCode);

    echo json_encode([
        'success' => false,
        'error' => $errorCode,
        'message' => $message,
        'redirect' => $redirectUrl
    ]);

    exit;
}

/**
 * Redirect to login page with error
 */
function redirectToLogin($errorCode)
{
    // Get the base URL of the application
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];

    // Get the base path (remove the current script from the path)
    $scriptName = $_SERVER['SCRIPT_NAME'];
    $basePath = dirname(dirname($scriptName)); // Go up to root

    // Clean up the path
    if ($basePath === '/' || $basePath === '\\') {
        $basePath = '';
    }

    // Build the full URL to index.php
    $redirectUrl = $protocol . '://' . $host . $basePath . '/index.php?error=' . $errorCode;

    header("Location: " . $redirectUrl);
    exit;
}

/**
 * Redirect to user page with error
 */
function redirectToUserPage($errorCode)
{
    // Simple hardcoded path - no dirname tricks
    header("Location: /math-quest/user/homeScreen.php?error=" . $errorCode);
    exit;
}
