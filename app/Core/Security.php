<?php

namespace App\Core;

class Security {
    /**
     * Start a secure session
     */
    public static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_samesite', 'Lax');
            
            // Set secure cookie if on HTTPS
            if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
                ini_set('session.cookie_secure', 1);
            }
            
            session_start();
        }
    }

    /**
     * Set global security headers
     */
    public static function setHeaders() {
        header("X-Content-Type-Options: nosniff");
        header("X-Frame-Options: SAMEORIGIN");
        header("X-XSS-Protection: 1; mode=block");
        header("Referrer-Policy: strict-origin-when-cross-origin");
        // CSP - This is a basic one, can be adjusted based on needs
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data: https:;");
    }

    /**
     * Generate CSRF Token
     */
    public static function generateCSRFToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate CSRF Token
     */
    public static function validateCSRFToken($token) {
        if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
            die("CSRF token validation failed. Request blocked for security.");
        }
        return true;
    }

    /**
     * Sanitize output for XSS protection
     */
    public static function escape($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Automatically link specific drug names and categories in content
     */
    public static function autoLink($text) {
        if (empty($text)) return '';

        // 1. Link specific category: Diazepam (ID: 3)
        $text = preg_replace(
            '/category:\s*diazepam/i', 
            '<a href="shop.php?cat=3" style="color:#e31e24; font-weight:bold; text-decoration:underline;">category: diazepam</a>', 
            $text
        );
        
        // 2. Link specific product: Dizaepam15mg - 120 Pills (Slug: dizaepam15mg)
        $text = preg_replace(
            '/Dizaepam15mg\s*-\s*120\s*Pills/i', 
            '<a href="product/dizaepam15mg/" style="color:#e31e24; font-weight:bold; text-decoration:underline;">Dizaepam15mg - 120 Pills</a>', 
            $text
        );
        
        // 3. Link specific product: Dizaepam10mg (Slug: dizaepam10mg)
        // Using word boundary to avoid partial matches
        $text = preg_replace(
            '/\bDizaepam10mg\b/i', 
            '<a href="product/dizaepam10mg/" style="color:#e31e24; font-weight:bold; text-decoration:underline;">Dizaepam10mg</a>', 
            $text
        );
        
        return $text;
    }
}
