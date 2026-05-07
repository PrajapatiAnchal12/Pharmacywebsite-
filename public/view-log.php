<?php
$logFile = __DIR__ . '/mail_log.txt';

echo "<html><body style='font-family:monospace; background:#1e293b; color:#cbd5e1; padding:30px;'>";
echo "<h1 style='color:#fff; border-bottom:1px solid #334155; padding-bottom:10px;'>SMTP Mail Logs</h1>";

if (file_exists($logFile)) {
    $content = file_get_contents($logFile);
    echo "<pre style='font-size:14px; line-height:1.5; white-space:pre-wrap;'>";
    echo !empty($content) ? htmlspecialchars($content) : "Log file is empty. Try placing an order first.";
    echo "</pre>";
    echo "<hr style='border:0; border-top:1px solid #334155; margin:20px 0;'>";
    echo "<form method='POST'><button type='submit' name='clear' style='background:#ef4444; color:#fff; border:none; padding:10px 20px; border-radius:4px; cursor:pointer;'>Clear Logs</button></form>";
} else {
    echo "<p style='font-size:18px;'>No log file found yet. Please go to Checkout and click 'Place Order' first.</p>";
    echo "<p>Path checked: $logFile</p>";
}

if (isset($_POST['clear'])) {
    file_put_contents($logFile, "");
    header("Location: view-log.php");
}
echo "</body></html>";
?>
