<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
use App\Core\Security;
use App\Core\Shield;

// Start secure session and set headers
Security::startSession();
Security::setHeaders();

// 1. Initial Security Check: Blocked IP?
Shield::checkIP();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF Token
    Security::validateCSRFToken($_POST['csrf_token'] ?? '');

    // 2. Brute Force Protection
    if (!Shield::checkBruteForce()) {
        $error = "Too many failed attempts. Your IP has been restricted.";
    } else {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        // 3. Database Authentication
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            // Success!
            Shield::logEvent('login_success', "Admin $email logged in.");
            
            // 4. Handle 2FA
            if ($admin['is_two_fa_enabled']) {
                $otp = Shield::generateOTP($admin['id']);
                
                // In a real scenario, send this $otp via mail()
                // For now, we will log it so the user can see it in mail_debug.log
                file_put_contents(__DIR__ . '/../mail_debug.log', "2FA OTP for $email: $otp\n", FILE_APPEND);
                
                $_SESSION['temp_admin_email'] = $email;
                header("Location: verify-2fa.php");
                exit;
            } else {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_email'] = $admin['email'];
                header("Location: index.php");
                exit;
            }
        } else {
            // Failure
            Shield::logEvent('login_failed', "Failed login attempt for $email");
            $error = "Invalid credentials. Please check your email and password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Botica Modern</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Specific Styles for Login */
        .admin-login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--admin-primary);
        }
        .login-card {
            background: var(--admin-surface);
            padding: 40px;
            border-radius: 12px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h1 {
            font-family: 'Montserrat', sans-serif;
            color: var(--admin-primary);
            font-size: 24px;
            font-weight: 800;
        }
        .login-header span {
            color: var(--admin-accent);
        }
        .login-header p {
            color: var(--admin-text-light);
            font-size: 14px;
            margin-top: 5px;
        }
        .login-form-group {
            margin-bottom: 20px;
        }
        .login-form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 13px;
            color: var(--admin-text-main);
        }
        .login-form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--admin-border);
            border-radius: 6px;
            font-family: 'Inter', sans-serif;
        }
        .btn-login {
            width: 100%;
            padding: 12px;
            background-color: var(--admin-accent);
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-login:hover {
            background-color: #c81a20;
        }
        .error-msg {
            color: var(--admin-accent);
            background: rgba(227, 30, 36, 0.1);
            padding: 10px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="admin-login-wrapper">
    <div class="login-card">
        <div class="login-header">
            <h1>Botica Modern <span>Admin</span></h1>
            <p>Enter your credentials to access the dashboard</p>
        </div>
        
        <?php if($error): ?>
            <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if(isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
            <div class="success-msg" style="color: #166534; background: rgba(22, 101, 52, 0.1); padding: 10px; border-radius: 6px; font-size: 13px; margin-bottom: 20px; text-align: center;">
                You have been successfully logged out.
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
            <div class="login-form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="admin@boticamodern.com">
            </div>
            <div class="login-form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn-login">Secure Login</button>
        </form>
    </div>
</div>

</body>
</html>
