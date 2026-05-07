<?php

namespace App\Core;

use PDO;

class Shield {
    private static $pdo;

    private static function init() {
        if (!self::$pdo) {
            global $pdo;
            self::$pdo = $pdo;
        }
    }

    /**
     * Check if the current IP is blocked
     */
    public static function checkIP() {
        self::init();
        $ip = $_SERVER['REMOTE_ADDR'];

        $stmt = self::$pdo->prepare("SELECT * FROM blocked_ips WHERE ip_address = ? AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP)");
        $stmt->execute([$ip]);
        $blocked = $stmt->fetch();

        if ($blocked) {
            die("<h1>Access Denied</h1><p>Your IP ($ip) has been blocked by the system firewall.</p><p>Reason: " . htmlspecialchars($blocked['reason']) . "</p>");
        }
    }

    /**
     * Log a security event
     */
    public static function logEvent($type, $details = null) {
        self::init();
        $ip = $_SERVER['REMOTE_ADDR'];
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

        $stmt = self::$pdo->prepare("INSERT INTO security_logs (ip_address, user_agent, event_type, details) VALUES (?, ?, ?, ?)");
        $stmt->execute([$ip, $ua, $type, $details]);
    }

    /**
     * Track page view (Live Traffic)
     */
    public static function logTraffic() {
        if (strpos($_SERVER['REQUEST_URI'], '/admin/ajax/') !== false) return; // Skip ajax
        self::logEvent('page_view', $_SERVER['REQUEST_URI']);
    }

    /**
     * Brute Force Check
     */
    public static function checkBruteForce() {
        self::init();
        $ip = $_SERVER['REMOTE_ADDR'];
        
        // Get limits from settings
        $stmt = self::$pdo->query("SELECT setting_value FROM security_settings WHERE setting_key = 'max_login_attempts'");
        $maxAttempts = (int)($stmt->fetchColumn() ?: 5);

        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM security_logs WHERE ip_address = ? AND event_type = 'login_failed' AND created_at > (NOW() - INTERVAL 30 MINUTE)");
        $stmt->execute([$ip]);
        $failedCount = $stmt->fetchColumn();

        if ($failedCount >= $maxAttempts) {
            self::blockIP($ip, "Too many failed login attempts");
            return false;
        }
        return true;
    }

    /**
     * Block an IP
     */
    public static function blockIP($ip, $reason, $durationMinutes = 60) {
        self::init();
        $expires = date('Y-m-d H:i:s', strtotime("+$durationMinutes minutes"));
        $stmt = self::$pdo->prepare("INSERT IGNORE INTO blocked_ips (ip_address, reason, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$ip, $reason, $expires]);
        self::logEvent('blocked_attempt', "IP $ip blocked for: $reason");
    }

    /**
     * Generate 2FA Code (Email OTP)
     */
    public static function generateOTP($adminId) {
        self::init();
        $otp = rand(100000, 999999);
        $_SESSION['2fa_otp'] = $otp;
        $_SESSION['2fa_admin_id'] = $adminId;
        $_SESSION['2fa_expiry'] = time() + 600; // 10 minutes
        return $otp;
    }

    /**
     * Verify 2FA Code
     */
    public static function verifyOTP($code) {
        if (!isset($_SESSION['2fa_otp']) || !isset($_SESSION['2fa_expiry'])) return false;
        if (time() > $_SESSION['2fa_expiry']) return false;
        
        if ((string)$code === (string)$_SESSION['2fa_otp']) {
            unset($_SESSION['2fa_otp']);
            unset($_SESSION['2fa_expiry']);
            return true;
        }
        return false;
    }

    /**
     * MNC Level: Simple Bot Protection
     */
    public static function checkBot() {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $bots = ['bot', 'crawler', 'spider', 'curl', 'wget', 'python', 'java', 'scanner', 'sqlmap'];
        foreach ($bots as $bot) {
            if (stripos($userAgent, $bot) !== false) {
                self::logEvent('bot_detected', "User Agent: $userAgent");
                // Optional: block if it's a known bad bot
                // self::blockIP($_SERVER['REMOTE_ADDR'], "Bot Detected");
            }
        }
    }
}
