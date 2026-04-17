<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

if (isLoggedIn()) {
    redirectToDashboard();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = sanitizeInput($_POST['role']);
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $password_plain = $_POST['password'];
    
    // Validate Full Name (letters and spaces only)
    if (!preg_match('/^[a-zA-Z\s]+$/', $full_name)) {
        $error = 'Full name can only contain letters and spaces';
    }
    // Validate Phone Number (Exactly 10 digits)
    elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = 'Mobile number must be exactly 10 digits long and contain only numbers';
    }
    // Validate email domain (Gmail only)
    elseif (!preg_match('/^[a-zA-Z0-9._%+-]+@gmail\.com$/', $email)) {
        $error = 'Only Gmail addresses (@gmail.com) are allowed';
    }
    // Validate password strength
    elseif (strlen($password_plain) < 8) {
        $error = 'Password must be at least 8 characters long';
    }
    elseif (!preg_match('/[A-Z]/', $password_plain)) {
        $error = 'Password must contain at least one uppercase letter';
    }
    elseif (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password_plain)) {
        $error = 'Password must contain at least one special character';
    }
    else {
        try {
            // Check if email already exists in ANY user table
            $emailExists = false;
            $existingRole = '';
            
            $userTables = [
                'admins' => 'Admin',
                'users' => 'Patient',
                'drivers' => 'Driver'
            ];
            
            foreach ($userTables as $table => $roleName) {
                $stmt = $pdo->prepare("SELECT id FROM $table WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $emailExists = true;
                    $existingRole = $roleName;
                    break;
                }
            }
            
            if ($emailExists) {
                $error = "This email is already registered as a {$existingRole} account. Each email can only be used once across all user types.";
            }
            else {
                $password_hash = password_hash($password_plain, PASSWORD_BCRYPT);
                
                // Generate OTP
                $otp = rand(100000, 999999);
                
                // Store data in session
                $_SESSION['temp_data'] = [
                    'role' => $role,
                    'full_name' => $full_name,
                    'email' => $email,
                    'phone' => $phone,
                    'password' => $password_hash,
                    'otp' => $otp,
                    'otp_expiry' => time() + 600 // 10 minutes
                ];
                
                // Send OTP Email
                require_once 'config/mail.php';
                if (sendOTP($email, $otp, $full_name)) {
                    header('Location: verify_otp.php');
                    exit;
                } else {
                    $error = 'Failed to send OTP email. Please check your email address.';
                }
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = 'This email or phone number is already registered';
            } else {
                $error = 'Registration failed. Please try again later';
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
    <title>Register - <?php echo SITE_NAME; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
            display: flex;
        }
        .container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: 100%;
            min-height: 100vh;
        }
        
        /* Left Side - Illustration */
        .left-side {
            background: linear-gradient(135deg, #fce7f3 0%, #fbcfe8 50%, #f3e8ff 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            position: relative;
        }
        .illustration-card {
            width: 100%;
            max-width: 450px;
            height: 400px;
            background: white;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 2.5rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .illustration-card img {
            width: 90%;
            height: 90%;
            object-fit: contain;
        }
        .join-title {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.75rem;
        }
        .join-text {
            color: #6b7280;
            text-align: center;
            max-width: 400px;
        }
        
        /* Right Side - Form */
        .right-side {
            background: white;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            max-width: 550px;
            margin: auto;
            overflow-y: auto;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 2rem;
        }
        .logo-icon {
            width: 45px;
            height: 45px;
            background: #dc2626;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.25rem;
            font-weight: 700;
        }
        .logo-text {
            font-size: 1.375rem;
            font-weight: 700;
            color: #1f2937;
        }
        h1 {
            font-size: 2rem;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        .subtitle {
            color: #6b7280;
            margin-bottom: 2rem;
        }
        
        .role-section {
            margin-bottom: 1.5rem;
        }
        .role-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.75rem;
            display: block;
        }
        .role-tabs {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.75rem;
        }
        .role-tab {
            padding: 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }
        .role-tab:hover {
            border-color: #fecaca;
            background: #fef2f2;
        }
        .role-tab.active {
            border-color: #dc2626;
            background: #fef2f2;
        }
        .role-tab input[type="radio"] {
            display: none;
        }
        .role-icon {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        .role-name {
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
        }
        
        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-group label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }
        .input-wrapper {
            position: relative;
        }
        .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 1rem;
        }
        input[type="text"],
        input[type="email"],
        input[type="tel"],
        input[type="password"] {
            width: 100%;
            padding: 0.875rem 1rem 0.875rem 2.75rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.9375rem;
            transition: border-color 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #dc2626;
        }
        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #9ca3af;
            cursor: pointer;
        }
        
        .terms-checkbox {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            color: #6b7280;
        }
        .terms-checkbox input[type="checkbox"] {
            margin-top: 0.25rem;
            width: 16px;
            height: 16px;
            cursor: pointer;
        }
        .terms-checkbox a {
            color: #2563eb;
            text-decoration: none;
        }
        
        .btn-register {
            width: 100%;
            padding: 0.875rem;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .btn-register:hover {
            background: #b91c1c;
        }
        
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.875rem;
            color: #6b7280;
        }
        .login-link a {
            color: #dc2626;
            text-decoration: none;
            font-weight: 600;
        }
        
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 0.875rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
        }
        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 0.875rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
        }
        
        @media (max-width: 968px) {
            .container { grid-template-columns: 1fr; }
            .left-side { display: none; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Left Side - Illustration -->
        <div class="left-side">
            <div class="illustration-card">
                <img src="assets/images/illustrations/patient_mobile.png" alt="Join Our Network">
            </div>
            <h2 class="join-title">Join Our Network</h2>
            <p class="join-text">Be part of the revolution in emergency healthcare.</p>
        </div>
        
        <!-- Right Side - Form -->
        <div class="right-side">
            <a href="index.php" class="logo" style="text-decoration: none;">
                <div class="logo-icon">🚑</div>
                <div class="logo-text">QuickMed</div>
            </a>
            
            <h1>Create Account</h1>
            <p class="subtitle">Join thousands of users saving lives.</p>
            
            <?php if ($error): ?>
                <div class="error-message">❌ <?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registerForm">
                <div class="role-section">
                    <label class="role-label">I want to register as</label>
                    <div class="role-tabs">
                        <label class="role-tab active">
                            <input type="radio" name="role" value="patient" checked>
                            <div class="role-icon">👤</div>
                            <div class="role-name">Patient</div>
                        </label>
                        <label class="role-tab">
                            <input type="radio" name="role" value="driver">
                            <div class="role-icon">🚑</div>
                            <div class="role-name">Driver</div>
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Full Name</label>
                    <div class="input-wrapper">
                        <span class="input-icon">👤</span>
                        <input type="text" name="full_name" placeholder="John Doe" pattern="[a-zA-Z\s]+" title="Name must contain only letters and spaces" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-wrapper">
                        <span class="input-icon">✉️</span>
                        <input type="email" name="email" placeholder="yourname@gmail.com" pattern="[a-zA-Z0-9._%+-]+@gmail\.com" title="Please enter a valid Gmail address" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Phone Number (10 Digits)</label>
                    <div class="input-wrapper">
                        <span class="input-icon">📞</span>
                        <input type="tel" name="phone" placeholder="9876543210" pattern="[0-9]{10}" maxlength="10" title="Please enter exactly 10 digits" oninput="this.value = this.value.replace(/[^0-9]/g, '');" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Password (Min 8 chars, 1 uppercase, 1 special char)</label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="password" id="password" placeholder="e.g., MyPass@123" pattern="^(?=.*[A-Z])(?=.*[!@#$%^&*(),.?&quot;:{}|<>]).{8,}$" title="Password must be at least 8 characters with 1 uppercase letter and 1 special character" required>
                        <button type="button" class="password-toggle" onclick="togglePassword()">👁️</button>
                    </div>
                </div>
                
                <label class="terms-checkbox">
                    <input type="checkbox" required>
                    <span>By registering, you agree to our <a href="terms_and_privacy.php#terms" target="_blank" style="color: #2563eb; text-decoration: none;">Terms</a> and <a href="terms_and_privacy.php#privacy" target="_blank" style="color: #2563eb; text-decoration: none;">Privacy Policy</a></span>
                </label>
                
                <button type="submit" class="btn-register">
                    Create Account
                    <span>→</span>
                </button>
            </form>
            
            <div class="login-link">
                Already have an account? <a href="login.php">Sign in</a>
            </div>
        </div>
    </div>
    
    <script>
        // Role tab selection
        document.querySelectorAll('.role-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.role-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
            });
        });
        
        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>
