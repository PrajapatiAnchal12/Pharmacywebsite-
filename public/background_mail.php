<?php
// background_mail.php - Processes email in the background
ignore_user_abort(true);
set_time_limit(300);

$log_file = __DIR__ . '/mail_log.txt';
file_put_contents($log_file, "[" . date('Y-m-d H:i:s') . "] BACKGROUND WORKER STARTED\n", FILE_APPEND);

// Get raw POST data
$rawData = file_get_contents('php://input');
$data = json_decode($rawData, true);

if ($data && isset($data['orderData'])) {
    try {
        require_once __DIR__ . '/../app/Core/MailHelper.php';
        $result = MailHelper::sendOrderEmail($data['orderData'], $data['items']);
        
        if ($result) {
            file_put_contents($log_file, "[" . date('Y-m-d H:i:s') . "] BACKGROUND WORKER SUCCESS\n", FILE_APPEND);
        } else {
            file_put_contents($log_file, "[" . date('Y-m-d H:i:s') . "] BACKGROUND WORKER FAILED in MailHelper\n", FILE_APPEND);
        }
    } catch (\Throwable $e) {
        file_put_contents($log_file, "[" . date('Y-m-d H:i:s') . "] BACKGROUND WORKER ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
    }
} else {
    file_put_contents($log_file, "[" . date('Y-m-d H:i:s') . "] BACKGROUND WORKER INVALID DATA\n", FILE_APPEND);
}
