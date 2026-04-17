<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('patient');

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([getUserId()]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/patient_nav.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-left">
                    <h1>My Profile</h1>
                    <p>View and manage your account information</p>
                </div>
            </header>

            <div class="dashboard-content">
                <?php $flash = getFlash(); if ($flash): ?>
                    <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
                        <?php echo $flash['message']; ?>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-4">
                        <div class="card">
                            <div class="card-body" style="text-align: center;">
                                <img src="../assets/uploads/profiles/<?php echo $user['profile_photo']; ?>" 
                                     alt="Profile" 
                                     style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; margin-bottom: 1rem;"
                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22150%22 height=%22150%22%3E%3Crect fill=%22%232563eb%22 width=%22150%22 height=%22150%22/%3E%3Ctext x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-size=%2260%22 fill=%22white%22%3E<?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>%3C/text%3E%3C/svg%3E'">
                                
                                <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                                <p style="color: var(--gray-600);"><?php echo htmlspecialchars($user['email']); ?></p>
                                <span class="badge badge-<?php echo $user['status'] === 'active' ? 'success' : 'secondary'; ?>" style="margin-top: 0.5rem;">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                                
                                <a href="edit_profile.php" class="btn btn-primary btn-block" style="margin-top: 1.5rem;">
                                    ✏️ Edit Profile
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="col-8">
                        <div class="card" style="margin-bottom: 1.5rem;">
                            <div class="card-header">
                                <h3>Personal Information</h3>
                            </div>
                            <div class="card-body">
                                <div class="row" style="margin-bottom: 1rem;">
                                    <div class="col-6">
                                        <p style="color: var(--gray-600); margin: 0; font-size: 0.875rem;">Full Name</p>
                                        <p style="font-weight: 600;"><?php echo htmlspecialchars($user['full_name']); ?></p>
                                    </div>
                                    <div class="col-6">
                                        <p style="color: var(--gray-600); margin: 0; font-size: 0.875rem;">Phone</p>
                                        <p style="font-weight: 600;"><?php echo htmlspecialchars($user['phone']); ?></p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-12">
                                        <p style="color: var(--gray-600); margin: 0; font-size: 0.875rem;">Address</p>
                                        <p style="font-weight: 600;">
                                            <?php echo htmlspecialchars($user['address'] ?? 'Not provided'); ?>
                                            <?php if ($user['city']): ?>
                                                <br><?php echo htmlspecialchars($user['city']) . ', ' . htmlspecialchars($user['state']) . ' - ' . htmlspecialchars($user['pincode']); ?>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card" style="margin-bottom: 1.5rem;">
                            <div class="card-header">
                                <h3>Medical Information</h3>
                            </div>
                            <div class="card-body">
                                <div class="row" style="margin-bottom: 1rem;">
                                    <div class="col-6">
                                        <p style="color: var(--gray-600); margin: 0; font-size: 0.875rem;">Blood Group</p>
                                        <p style="font-weight: 600; color: var(--secondary);">
                                            <?php echo $user['blood_group'] ?? 'Not specified'; ?>
                                        </p>
                                    </div>
                                    <div class="col-6">
                                        <p style="color: var(--gray-600); margin: 0; font-size: 0.875rem;">Emergency Contact 1</p>
                                        <p style="font-weight: 600;">
                                            <?php echo $user['emergency_contact_1'] ?? 'Not provided'; ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-12">
                                        <p style="color: var(--gray-600); margin: 0; font-size: 0.875rem;">Allergies</p>
                                        <p><?php echo htmlspecialchars($user['allergies'] ?? 'None reported'); ?></p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-12">
                                        <p style="color: var(--gray-600); margin: 0; font-size: 0.875rem;">Chronic Conditions</p>
                                        <p><?php echo htmlspecialchars($user['chronic_conditions'] ?? 'None reported'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h3>Account Details</h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <p style="color: var(--gray-600); margin: 0; font-size: 0.875rem;">Member Since</p>
                                        <p style="font-weight: 600;"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
                                    </div>
                                    <div class="col-6">
                                        <p style="color: var(--gray-600); margin: 0; font-size: 0.875rem;">Account Status</p>
                                        <p style="font-weight: 600; color: var(--success);"><?php echo ucfirst($user['status']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.querySelector('.mobile-menu-btn')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>
