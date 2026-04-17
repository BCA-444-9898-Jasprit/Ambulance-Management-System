<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

if (!isset($_SESSION['temp_data'])) {
    header('Location: register.php');
    exit;
}

$error = '';
$success = '';


$email_display = $_SESSION['temp_data']['email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered_otp = $_POST['otp'];
    $temp_data = $_SESSION['temp_data'];
    
    if (time() > $temp_data['otp_expiry']) {
        $error = 'OTP has expired. Please register again.';
        unset($_SESSION['temp_data']);
        header('refresh:3;url=register.php');
    } elseif ($entered_otp == $temp_data['otp']) {
        // OTP Verified - Insert into Database
        try {
            $role = $temp_data['role'];
            $full_name = $temp_data['full_name'];
            $email = $temp_data['email'];
            $phone = $temp_data['phone'];
            $password = $temp_data['password'];
            
            if ($role === 'patient') {
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password, email_verified) VALUES (?, ?, ?, ?, 1)");
                $stmt->execute([$full_name, $email, $phone, $password]);
            } elseif ($role === 'driver') {
                $license = 'DL' . time(); // Placeholder logic
                $stmt = $pdo->prepare("INSERT INTO drivers (full_name, email, phone, password, license_number, license_expiry, verification_status) VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 5 YEAR), 'pending')");
                $stmt->execute([$full_name, $email, $phone, $password, $license]);
            } elseif ($role === 'hospital') {
                $stmt = $pdo->prepare("INSERT INTO hospitals (hospital_name, email, phone, password, address, city, state) VALUES (?, ?, ?, ?, 'TBD', 'TBD', 'TBD')");
                $stmt->execute([$full_name, $email, $phone, $password]);
            }
            
            // Log OTP Verification
            $stmt = $pdo->prepare("INSERT INTO otp_logs (phone, otp, purpose, is_verified, verified_at, expires_at) VALUES (?, ?, 'registration', 1, NOW(), FROM_UNIXTIME(?))");
            $stmt->execute([$phone, $temp_data['otp'], $temp_data['otp_expiry']]);

            unset($_SESSION['temp_data']);
            $success = 'Email verified successfully! Account created.';
            header('refresh:2;url=login.php');
            
        } catch (PDOException $e) {
            $error = 'Registration failed. Database error: ' . $e->getMessage();
            error_log($e->getMessage());
        }
    } else {
        $error = 'Invalid OTP. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <style>
        .otp-input {
            letter-spacing: 5px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card" style="max-width: 400px; padding: 2rem; margin: 2rem auto; border-radius: 1rem; background: white; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
            <?php if (!$success): ?>
            <div style="text-align: center; margin-bottom: 2rem;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">📧</div>
                <h2>Verify Your Email</h2>
                <p style="color: var(--gray-600);">We sent a 6-digit verification code to<br><strong><?php echo htmlspecialchars($email_display); ?></strong></p>
            </div>
            <?php else: ?>
            <div style="text-align: center; margin-bottom: 2rem;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">✅</div>
                <h2>Success!</h2>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger" style="margin-bottom: 1.5rem; background: #fee2e2; color: #991b1b; padding: 0.75rem; border-radius: 0.5rem; text-align: center;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success" style="margin-bottom: 1.5rem; background: #dcfce7; color: #166534; padding: 0.75rem; border-radius: 0.5rem; text-align: center;">
                    <?php echo $success; ?>
                </div>
            <?php else: ?>
                <form method="POST">
                    <div class="form-group">
                        <input type="text" name="otp" class="form-control otp-input" placeholder="Enter 6-digit OTP" maxlength="6" required pattern="[0-9]{6}" autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block" style="width: 100%; padding: 0.75rem; margin-top: 1rem;">Verify & Create Account</button>
                </form>
                <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem;">
                    <a href="register.php" style="color: var(--gray-600); text-decoration: none;">Wrong email? Back to Register</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
