<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

if (!isset($_SESSION['reset_data'])) {
    header('Location: forgot_password.php');
    exit;
}

$error = '';
$success = '';
$step = isset($_SESSION['reset_data']['verified']) && $_SESSION['reset_data']['verified'] ? 2 : 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify_otp'])) {
        // STEP 1: VERIFY OTP
        $entered_otp = $_POST['otp'];
        if (time() > $_SESSION['reset_data']['otp_expiry']) {
            $error = 'OTP has expired. Please request a new one.';
        } elseif ($entered_otp == $_SESSION['reset_data']['otp']) {
            $_SESSION['reset_data']['verified'] = true;
            $step = 2; // Move to password reset step
        } else {
            $error = 'Invalid OTP. Please try again.';
        }
    } elseif (isset($_POST['reset_password'])) {
        // STEP 2: UPDATE PASSWORD
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Basic validation
        if ($new_password !== $confirm_password) {
            $error = 'Passwords do not match';
        } elseif (strlen($new_password) < 8) {
            $error = 'Password must be at least 8 characters long';
        } elseif (!preg_match('/[A-Z]/', $new_password)) {
            $error = 'Password must contain at least one uppercase letter';
        } elseif (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $new_password)) {
            $error = 'Password must contain at least one special character';
        } else {
            try {
                $table = $_SESSION['reset_data']['table'];
                $email = $_SESSION['reset_data']['email'];
                $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                
                // Allowed tables validation to prevent injection
                $allowed_tables = ['users', 'drivers', 'hospitals', 'admins'];
                if (in_array($table, $allowed_tables)) {
                    $stmt = $pdo->prepare("UPDATE $table SET password = ? WHERE email = ?");
                    $stmt->execute([$hashed_password, $email]);
                    
                    // Clear session and redirect
                    unset($_SESSION['reset_data']);
                    $success = 'Password has been reset successfully! Redirecting to login...';
                    header('refresh:3;url=login.php');
                } else {
                    $error = 'Invalid user type.';
                }
            } catch (PDOException $e) {
                $error = 'Failed to update password. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo SITE_NAME; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .container {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            text-align: center;
        }
        h2 { color: #1f2937; margin-bottom: 1rem; }
        .subtitle { color: #6b7280; margin-bottom: 2rem; }
        .form-control {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 1rem;
            margin-bottom: 1rem;
        }
        .otp-input {
            letter-spacing: 5px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: bold;
        }
        .btn-submit {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
        }
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .alert-success { background: #dcfce7; color: #166534; }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($success): ?>
            <div style="font-size: 3rem; margin-bottom: 1rem;">✅</div>
            <h2>Password Reset!</h2>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php else: ?>
            
            <?php if ($step === 1): ?>
                <!-- STEP 1: OTP FORM -->
                <div style="font-size: 3rem; margin-bottom: 1rem;">📧</div>
                <h2>Verify OTP</h2>
                <p class="subtitle">Enter the 6-digit code sent to<br><strong><?php echo htmlspecialchars($_SESSION['reset_data']['email']); ?></strong></p>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <input type="text" name="otp" class="form-control otp-input" placeholder="000000" maxlength="6" required pattern="[0-9]{6}" autofocus>
                    <button type="submit" name="verify_otp" class="btn-submit">Verify Code</button>
                    <div style="margin-top: 1.5rem;">
                        <a href="forgot_password.php" style="color: #6b7280; text-decoration: none;">Resend OTP / Change Email</a>
                    </div>
                </form>

            <?php else: ?>
                <!-- STEP 2: NEW PASSWORD FORM -->
                <div style="font-size: 3rem; margin-bottom: 1rem;">🔒</div>
                <h2>Create New Password</h2>
                <p class="subtitle">Please enter your new password below.</p>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <input type="password" name="new_password" class="form-control" placeholder="New Password" required minlength="8">
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm Password" required minlength="8">
                    <div style="text-align: left; font-size: 0.8rem; color: #6b7280; margin-bottom: 1.5rem; background: #f9fafb; padding: 10px; border-radius: 8px;">
                        Password must be 8+ chars, have 1 uppercase & 1 special char.
                    </div>
                    <button type="submit" name="reset_password" class="btn-submit">Set New Password</button>
                </form>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</body>
</html>
