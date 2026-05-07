<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
use App\Core\Security;
use App\Core\Shield;
use App\Core\GoogleAuthenticator;

Security::startSession();
Security::setHeaders();

if (!isset($_SESSION['2fa_admin_id'])) {
    header("Location: login.php");
    exit;
}

// Fetch Admin Secret from DB
$stmt = $pdo->prepare("SELECT two_fa_secret FROM admins WHERE id = ?");
$stmt->execute([$_SESSION['2fa_admin_id']]);
$secret = $stmt->fetchColumn();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::validateCSRFToken($_POST['csrf_token'] ?? '');
    
    $otp = $_POST['otp'] ?? '';
    $ga = new GoogleAuthenticator();
    
    if ($ga->verifyCode($secret, $otp)) {
        // Log in the user
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $_SESSION['2fa_admin_id'];
        $_SESSION['admin_email'] = $_SESSION['temp_admin_email'];
        
        unset($_SESSION['temp_admin_email']);
        unset($_SESSION['2fa_admin_id']);
        
        header("Location: index.php");
        exit;
    } else {
        $error = "Invalid code. Please check your Google Authenticator app.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Authentication | Botica Modern</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <style>
        .admin-login-wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; background-color: #0f172a; }
        .login-card { background: #fff; padding: 40px; border-radius: 12px; width: 100%; max-width: 400px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
        .login-header { text-align: center; margin-bottom: 30px; }
        .login-header h1 { color: #0f172a; font-size: 24px; font-weight: 800; }
        .login-header p { color: #64748b; font-size: 14px; margin-top: 5px; }
        .login-form-group { margin-bottom: 20px; }
        .login-form-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 13px; }
        .login-form-group input { width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 6px; text-align: center; font-size: 20px; letter-spacing: 5px; }
        .btn-login { width: 100%; padding: 12px; background-color: #e31e24; color: white; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
        .error-msg { color: #e31e24; background: rgba(227, 30, 36, 0.1); padding: 10px; border-radius: 6px; font-size: 13px; margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>
<div class="admin-login-wrapper">
    <div class="login-card">
        <div class="login-header">
            <h1>2FA <span>Verification</span></h1>
            <p>Please enter the 6-digit code sent to your email.</p>
        </div>
        <?php if($error): ?>
            <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
            <div class="login-form-group">
                <label>Verification Code</label>
                <input type="text" name="otp" required placeholder="000000" maxlength="6" pattern="\d{6}">
            </div>
            <button type="submit" class="btn-login">Verify & Login</button>
            <p style="text-align:center; margin-top:20px; font-size:12px;"><a href="login.php" style="color:#64748b; text-decoration:none;">&larr; Back to Login</a></p>
        </form>
    </div>
</div>
</body>
</html>
