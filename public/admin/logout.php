<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Core/Shield.php';
use App\Core\Shield;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log the logout event
if (isset($_SESSION['admin_email'])) {
    Shield::logEvent('access_denied', "Admin " . $_SESSION['admin_email'] . " logged out.");
}

// Clear all session data
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-42000, '/');
}

// Destroy session
session_destroy();

// Redirect to login
header("Location: login.php?logout=success");
exit;
