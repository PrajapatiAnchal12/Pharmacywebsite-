<?php
/**
 * Bootstrap file for Pharmacy Website
 * Handles Autoloading, Security, and Global Config
 */

// 1. Simple Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// 2. Global Security Logic
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Production Error Handling: Don't show errors on Live Site
if (strpos($_SERVER['HTTP_HOST'], 'localhost') === false) {
    error_reporting(0);
    ini_set('display_errors', 0);
    
    // Force HTTPS on Live Site
    if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
        header("Location: https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
        exit();
    }
}

// Global Input Sanitization Layer (MNC Level)
function secure_input($data) {
    if (is_array($data)) {
        return array_map('secure_input', $data);
    }
    // Remove null bytes and other suspicious characters
    $data = str_replace(chr(0), '', $data);
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Apply to all incoming data immediately
$_GET = secure_input($_GET);
$_POST = secure_input($_POST);

// 3. Initialize Security Engine
use App\Core\Security;
Security::startSession();
Security::setHeaders();

// 4. Global Constants
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
$dir = dirname($script_name);
$dir = str_replace('/public', '', $dir);
if ($dir === '\\' || $dir === '/') {
    $dir = '';
}
define('APP_URL', $protocol . "://" . $host . $dir);
define('ASSETS_URL', APP_URL . '/public/assets');
