<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
use App\Core\Security;
use App\Core\Shield;
use App\Core\GoogleAuthenticator;

Security::startSession();
Security::setHeaders();

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$ga = new GoogleAuthenticator();

// Fetch Admin Data
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin_data = $stmt->fetch();

// Generate NEW Secret on every refresh if 2FA is not yet enabled (Only on GET requests)
if (!$admin_data['is_two_fa_enabled'] && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $secret = $ga->createSecret();
    $pdo->prepare("UPDATE admins SET two_fa_secret = ? WHERE id = ?")->execute([$secret, $_SESSION['admin_id']]);
    $admin_data['two_fa_secret'] = $secret;
}

$qrCodeUrl = $ga->getQRCodeGoogleUrl($admin_data['email'], $admin_data['two_fa_secret'], 'BoticaModernPharmacy');

$success = '';
$error = '';

// 1. Initial Security Check
Shield::checkIP();
Shield::logTraffic();

// Handle IP Blocking
if (isset($_POST['block_ip'])) {
    Security::validateCSRFToken($_POST['csrf_token']);
    $ip = trim($_POST['ip_to_block']);
    $reason = trim($_POST['reason']);
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        Shield::blockIP($ip, $reason);
        $success = "IP $ip has been blocked.";
    } else {
        $error = "Invalid IP address format.";
    }
}

// Handle IP Unblocking
if (isset($_GET['unblock'])) {
    $id = (int)$_GET['unblock'];
    $pdo->prepare("DELETE FROM blocked_ips WHERE id = ?")->execute([$id]);
    $success = "IP unblocked successfully.";
}

// Handle 2FA Activation
if (isset($_POST['activate_2fa'])) {
    Security::validateCSRFToken($_POST['csrf_token']);
    $code = $_POST['otp_code'];
    if ($ga->verifyCode($admin_data['two_fa_secret'], $code)) {
        $pdo->prepare("UPDATE admins SET is_two_fa_enabled = 1 WHERE id = ?")->execute([$_SESSION['admin_id']]);
        $success = "Wordfence Login Security (2FA) is now ACTIVE!";
        $admin_data['is_two_fa_enabled'] = 1;
    } else {
        $error = "Invalid code. Please scan the QR again and enter the 6-digit code from your app.";
    }
}

// Handle 2FA Deactivation
if (isset($_POST['deactivate_2fa'])) {
    Security::validateCSRFToken($_POST['csrf_token']);
    $pdo->prepare("UPDATE admins SET is_two_fa_enabled = 0 WHERE id = ?")->execute([$_SESSION['admin_id']]);
    $success = "2FA has been disabled.";
    $admin_data['is_two_fa_enabled'] = 0;
}

// Handle Settings Update
if (isset($_POST['update_settings'])) {
    Security::validateCSRFToken($_POST['csrf_token']);
    $max = (int)$_POST['max_attempts'];
    $pdo->prepare("UPDATE security_settings SET setting_value = ? WHERE setting_key = 'max_login_attempts'")->execute([$max]);
    $success = "Security limits updated.";
}

// Fetch Data
$logs = $pdo->query("SELECT * FROM security_logs ORDER BY created_at DESC LIMIT 50")->fetchAll();
$blocked = $pdo->query("SELECT * FROM blocked_ips ORDER BY blocked_at DESC")->fetchAll();
$max_attempts = $pdo->query("SELECT setting_value FROM security_settings WHERE setting_key = 'max_login_attempts'")->fetchColumn();

include_once __DIR__ . '/../../views/admin/layouts/header.php';
?>

<div class="page-header-block">
    <h1 class="page-title"><i class="fa-solid fa-shield-halved"></i> Wordfence Security Dashboard</h1>
    <p>Monitor live traffic, manage firewall, and secure admin accounts.</p>
</div>

<?php if($success): ?><div class="success-alert" style="background:#dcfce7; color:#166534; padding:15px; border-radius:8px; margin-bottom:20px;"><?php echo $success; ?></div><?php endif; ?>
<?php if($error): ?><div class="error-alert" style="background:#fee2e2; color:#991b1b; padding:15px; border-radius:8px; margin-bottom:20px;"><?php echo $error; ?></div><?php endif; ?>

<div class="admin-grid-2" style="display: grid; grid-template-columns: 1fr 2fr; gap: 25px;">
    
    <!-- Sidebar: 2FA & IP Block -->
    <div class="admin-column">
        <!-- Wordfence Login Security (2FA) -->
        <div class="admin-panel" style="margin-bottom:25px; border: 2px solid <?php echo $admin_data['is_two_fa_enabled'] ? '#166534' : '#e31e24'; ?>;">
            <div class="panel-header" style="background: <?php echo $admin_data['is_two_fa_enabled'] ? '#dcfce7' : '#fee2e2'; ?>;">
                <div class="panel-title" style="color: <?php echo $admin_data['is_two_fa_enabled'] ? '#166534' : '#991b1b'; ?>;">
                    <i class="fa-solid fa-key"></i> Wordfence Login Security
                </div>
            </div>
            <div class="panel-body" style="padding:20px; text-align:center;">
                <?php if(!$admin_data['is_two_fa_enabled']): ?>
                    <p style="font-size:12px; color:#666; margin-bottom:15px;">Scan this QR code with <b>Google Authenticator</b> or <b>Authy</b> app to enable 2FA.</p>
                    <img src="<?php echo $qrCodeUrl; ?>" alt="QR Code" style="border:1px solid #ddd; padding:10px; border-radius:8px; margin-bottom:15px;">
                    <div style="font-size:12px; margin-bottom:20px; background:#f8fafc; padding:10px; border-radius:4px;">
                        <b>Key:</b> <code style="color:#e31e24;"><?php echo $admin_data['two_fa_secret']; ?></code>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                        <div class="admin-form-group" style="margin-bottom:15px;">
                            <input type="text" name="otp_code" placeholder="Enter 6-digit code" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px; text-align:center; font-size:18px; letter-spacing:4px;">
                        </div>
                        <button type="submit" name="activate_2fa" class="admin-btn" style="width:100%; background:#2271b1; color:#fff; border:none; padding:10px; border-radius:4px; cursor:pointer; font-weight:700;">ACTIVATE 2FA</button>
                    </form>
                <?php else: ?>
                    <div style="color:#166534; font-weight:700; margin-bottom:20px;">
                        <i class="fa-solid fa-circle-check" style="font-size:40px;"></i><br>
                        2FA IS ACTIVE
                    </div>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                        <button type="submit" name="deactivate_2fa" class="admin-btn" style="width:100%; background:#991b1b; color:#fff; border:none; padding:10px; border-radius:4px; cursor:pointer;">DEACTIVATE 2FA</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-panel" style="margin-bottom:25px;">
            <div class="panel-header"><div class="panel-title">Firewall Limits</div></div>
            <div class="panel-body" style="padding:20px;">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                    <div class="admin-form-group" style="margin-bottom:15px;">
                        <label style="display:block; margin-bottom:5px; font-weight:600;">Max Login Attempts</label>
                        <input type="number" name="max_attempts" value="<?php echo $max_attempts; ?>" class="admin-input" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px;">
                    </div>
                    <button type="submit" name="update_settings" class="admin-btn btn-primary" style="width:100%;">Update Limits</button>
                </form>
            </div>
        </div>

        <div class="admin-panel">
            <div class="panel-header"><div class="panel-title">Block New IP (Firewall)</div></div>
            <div class="panel-body" style="padding:20px;">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                    <div class="admin-form-group" style="margin-bottom:15px;">
                        <label style="display:block; margin-bottom:5px; font-weight:600;">IP Address</label>
                        <input type="text" name="ip_to_block" placeholder="e.g. 192.168.1.1" required class="admin-input" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px;">
                    </div>
                    <div class="admin-form-group" style="margin-bottom:15px;">
                        <label style="display:block; margin-bottom:5px; font-weight:600;">Reason</label>
                        <input type="text" name="reason" placeholder="Manual block" class="admin-input" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px;">
                    </div>
                    <button type="submit" name="block_ip" class="admin-btn btn-danger" style="width:100%; background:#e31e24; color:#fff; border:none; padding:10px; border-radius:4px; cursor:pointer;">Block IP Address</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Main: Live Traffic & Logs -->
    <div class="admin-column">
        <div class="admin-panel" style="margin-bottom:25px;">
            <div class="panel-header" style="display:flex; justify-content:space-between; align-items:center;">
                <div class="panel-title">Blocked IP List</div>
                <span class="badge" style="background:#fee2e2; color:#991b1b; padding:2px 10px; border-radius:20px; font-size:12px; font-weight:700;"><?php echo count($blocked); ?> Blocked</span>
            </div>
            <div class="table-responsive">
                <table class="admin-table" style="width:100%; border-collapse:collapse; font-size:13px;">
                    <thead style="background:#f8fafc; text-align:left;">
                        <tr>
                            <th style="padding:12px; border-bottom:1px solid #e2e8f0;">IP Address</th>
                            <th style="padding:12px; border-bottom:1px solid #e2e8f0;">Reason</th>
                            <th style="padding:12px; border-bottom:1px solid #e2e8f0;">Expires</th>
                            <th style="padding:12px; border-bottom:1px solid #e2e8f0;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($blocked)): ?>
                            <tr><td colspan="4" style="padding:20px; text-align:center; color:#666;">No active IP blocks.</td></tr>
                        <?php else: ?>
                            <?php foreach($blocked as $b): ?>
                            <tr>
                                <td style="padding:12px; border-bottom:1px solid #f1f5f9;"><strong><?php echo $b['ip_address']; ?></strong></td>
                                <td style="padding:12px; border-bottom:1px solid #f1f5f9;"><?php echo $b['reason']; ?></td>
                                <td style="padding:12px; border-bottom:1px solid #f1f5f9;"><?php echo $b['expires_at'] ?: 'Permanent'; ?></td>
                                <td style="padding:12px; border-bottom:1px solid #f1f5f9;"><a href="security.php?unblock=<?php echo $b['id']; ?>" style="color:#2271b1; text-decoration:none;">Unblock</a></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="admin-panel">
            <div class="panel-header"><div class="panel-title">Live Traffic & Security Audit (Last 50 Events)</div></div>
            <div class="table-responsive">
                <table class="admin-table" style="width:100%; border-collapse:collapse; font-size:12px;">
                    <thead style="background:#f8fafc; text-align:left;">
                        <tr>
                            <th style="padding:10px; border-bottom:1px solid #e2e8f0;">Time</th>
                            <th style="padding:10px; border-bottom:1px solid #e2e8f0;">IP</th>
                            <th style="padding:10px; border-bottom:1px solid #e2e8f0;">Event</th>
                            <th style="padding:10px; border-bottom:1px solid #e2e8f0;">Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($logs as $l): ?>
                        <tr>
                            <td style="padding:10px; border-bottom:1px solid #f1f5f9; white-space:nowrap;"><?php echo date('H:i:s d M', strtotime($l['created_at'])); ?></td>
                            <td style="padding:10px; border-bottom:1px solid #f1f5f9;"><?php echo $l['ip_address']; ?></td>
                            <td style="padding:10px; border-bottom:1px solid #f1f5f9;">
                                <?php if($l['event_type'] == 'login_failed'): ?>
                                    <span style="color:#e31e24; font-weight:700;">FAILED LOGIN</span>
                                <?php elseif($l['event_type'] == 'blocked_attempt'): ?>
                                    <span style="color:#991b1b; font-weight:700; background:#fee2e2; padding:1px 4px;">FIREWALL BLOCK</span>
                                <?php elseif($l['event_type'] == 'login_success'): ?>
                                    <span style="color:#166534; font-weight:700;">LOGIN</span>
                                <?php else: ?>
                                    <span style="color:#64748b;">VIEW</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:10px; border-bottom:1px solid #f1f5f9;"><?php echo htmlspecialchars($l['details']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
