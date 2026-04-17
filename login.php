<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

if (isLoggedIn()) {
    redirectToDashboard();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    
    // Validate email domain (Gmail only)
    if (!preg_match('/^[a-zA-Z0-9._%+-]+@gmail\.com$/', $email)) {
        $error = 'Only Gmail addresses (@gmail.com) are allowed';
    } else {
        try {
            // Check in all user tables
            $userTypes = [
                'admins' => 'admin',
                'users' => 'patient',
                'drivers' => 'driver'
            ];
            
            $userFound = false;
            $passwordCorrect = false;
            
            foreach ($userTypes as $table => $role) {
                $stmt = $pdo->prepare("SELECT * FROM $table WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user) {
                    $userFound = true;
                    
                    // Check for soft delete
                    if (isset($user['is_deleted']) && $user['is_deleted'] == 1) {
                        $error = 'Your account has been deactivated. Please contact support.';
                        break;
                    }

                    if (password_verify($password, $user['password'])) {
                        $passwordCorrect = true;
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['role'] = $role;  // Changed from user_role to role
                        $_SESSION['user_name'] = $user['full_name'];
                        
                        redirectToDashboard();
                        exit;
                    }
                    break; // Email found, no need to check other tables
                }
            }
            
            // Specific error messages
            if (!$userFound) {
                $error = 'No account found with this email address';
            } elseif (!$passwordCorrect) {
                $error = 'Incorrect password. Please try again';
            }
            
        } catch (PDOException $e) {
            $error = 'Login failed. Please try again later';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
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
        
        /* Left Side - Form */
        .left-side {
            background: white;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            max-width: 500px;
            margin: auto;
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
            margin-bottom: 2.5rem;
            line-height: 1.5;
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
        input[type="email"],
        input[type="password"],
        input[type="text"] {
            width: 100%;
            min-width: 0;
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
            font-size: 1rem;
        }
        
        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .remember-me {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            color: #374151;
        }
        .remember-me input[type="checkbox"] {
            width: 16px;
            height: 16px;
            cursor: pointer;
        }
        .forgot-link {
            color: #dc2626;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .btn-signin {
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
        .btn-signin:hover {
            background: #b91c1c;
        }
        
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 0.875rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
        }
        
        .demo-section {
            margin-top: 2rem;
            padding: 1.25rem;
            background: #fef9f9;
            border-radius: 10px;
            border: 1px solid #fee2e2;
        }
        .demo-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 1rem;
        }
        .demo-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
        }
        .demo-item {
            font-size: 0.8125rem;
        }
        .demo-item strong {
            display: block;
            color: #1f2937;
            margin-bottom: 0.125rem;
        }
        .demo-item span {
            color: #2563eb;
        }
        .demo-note {
            font-size: 0.8125rem;
            color: #6b7280;
            margin-top: 0.75rem;
        }
        
        .register-link {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.875rem;
            color: #6b7280;
        }
        .register-link a {
            color: #dc2626;
            text-decoration: none;
            font-weight: 600;
        }
        
        /* Right Side - Illustration */
        .right-side {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            position: relative;
            overflow: hidden;
        }
        .illustration {
            width: 100%;
            max-width: 500px;
            height: 400px;
            background: white;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 2.5rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            position: relative;
        }
        .lock-icon {
            font-size: 8rem;
            position: relative;
            animation: float 3s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        .security-rays {
            position: absolute;
            width: 100%;
            height: 100%;
        }
        .ray {
            position: absolute;
            width: 3px;
            height: 40px;
            background: linear-gradient(to bottom, #f87171, transparent);
            top: 50%;
            left: 50%;
            transform-origin: center;
        }
        .ray:nth-child(1) { transform: translate(-50%, -50%) rotate(0deg) translateY(-80px); }
        .ray:nth-child(2) { transform: translate(-50%, -50%) rotate(45deg) translateY(-80px); }
        .ray:nth-child(3) { transform: translate(-50%, -50%) rotate(90deg) translateY(-80px); }
        .ray:nth-child(4) { transform: translate(-50%, -50%) rotate(135deg) translateY(-80px); }
        .ray:nth-child(5) { transform: translate(-50%, -50%) rotate(180deg) translateY(-80px); }
        .ray:nth-child(6) { transform: translate(-50%, -50%) rotate(225deg) translateY(-80px); }
        .ray:nth-child(7) { transform: translate(-50%, -50%) rotate(270deg) translateY(-80px); }
        .ray:nth-child(8) { transform: translate(-50%, -50%) rotate(315deg) translateY(-80px); }
        
        .security-title {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 1rem;
        }
        .security-text {
            color: #6b7280;
            text-align: center;
            max-width: 400px;
            line-height: 1.6;
        }
        
        @media (max-width: 968px) {
            .container { grid-template-columns: 1fr; }
            .right-side { display: none; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Left Side - Form -->
        <div class="left-side">
            <a href="index.php" class="logo" style="text-decoration: none;">
                <div class="logo-icon">🚑</div>
                <div class="logo-text">QuickMed</div>
            </a>
            
            <h1>Welcome Back</h1>
            <p class="subtitle">Sign in to access your dashboard and manage emergencies.</p>
            
            <?php if ($error): ?>
                <div class="error-message">❌ <?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-wrapper">
                        <span class="input-icon">✉️</span>
                        <input type="email" name="email" placeholder="yourname@gmail.com" pattern="[a-zA-Z0-9._%+-]+@gmail\.com" title="Please enter a valid Gmail address" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="password" id="password" placeholder="••••••••" required>
                        <button type="button" class="password-toggle" onclick="togglePassword()">👁️</button>
                    </div>
                </div>
                
                <div class="form-footer">
                    <label class="remember-me">
                        <input type="checkbox" name="remember">
                        <span>Remember me for 30 days</span>
                    </label>
                    <a href="forgot_password.php" class="forgot-link">Forgot password?</a>
                </div>
                
                <button type="submit" class="btn-signin">
                    Sign In
                    <span>→</span>
                </button>
            
            <div class="register-link">
                Don't have an account? <a href="register.php">Create account</a>
            </div>
        </div>
        
        <!-- Right Side - Illustration -->
        <div class="right-side">
            <div class="illustration">
                <div class="security-rays">
                    <div class="ray"></div>
                    <div class="ray"></div>
                    <div class="ray"></div>
                    <div class="ray"></div>
                    <div class="ray"></div>
                    <div class="ray"></div>
                    <div class="ray"></div>
                    <div class="ray"></div>
                </div>
                <div class="lock-icon">🔐</div>
            </div>
            <h2 class="security-title">Secure Access</h2>
            <p class="security-text">Your data is protected with enterprise-grade encryption and security.</p>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>
