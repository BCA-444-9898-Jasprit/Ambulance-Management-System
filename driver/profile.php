<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('driver');

// Get driver data
$stmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
$stmt->execute([getUserId()]);
$driver = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .profile-header {
            background: linear-gradient(135deg, var(--primary) 0%, #1e40af 100%);
            color: white;
            padding: 3rem 2rem;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 2rem;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            background: white;
            border-radius: 50%;
            margin: 0 auto 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: var(--primary);
            font-weight: bold;
            border: 4px solid rgba(255,255,255,0.3);
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/driver_sidebar.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-left">
                    <h1>My Profile</h1>
                </div>
                <div class="header-right">
                    <a href="edit_profile.php" class="btn btn-primary">Edit Profile</a>
                </div>
            </header>

            <div class="dashboard-content">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($driver['full_name'], 0, 1)); ?>
                    </div>
                    <h2><?php echo htmlspecialchars($driver['full_name']); ?></h2>
                    <p style="opacity: 0.9;"><?php echo htmlspecialchars($driver['email']); ?></p>
                    <div style="margin-top: 1rem;">
                        <span class="badge badge-<?php echo $driver['verification_status'] == 'verified' ? 'success' : 'warning'; ?>" style="background: rgba(255,255,255,0.2); color: white;">
                            <?php echo ucfirst($driver['verification_status']); ?> Driver
                        </span>
                    </div>
                </div>

                <div class="row">
                    <div class="col-8" style="margin: 0 auto;">
                        <div class="card">
                            <div class="card-header">
                                <h3>Driver Details</h3>
                            </div>
                            <div class="card-body">
                                <div class="info-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                                    <div>
                                        <small style="color: var(--gray-600);">Phone</small>
                                        <div style="font-size: 1.1rem; font-weight: 500;"><?php echo htmlspecialchars($driver['phone']); ?></div>
                                    </div>
                                    <div>
                                        <small style="color: var(--gray-600);">License Number</small>
                                        <div style="font-size: 1.1rem; font-weight: 500;"><?php echo htmlspecialchars($driver['license_number']); ?></div>
                                    </div>
                                    <div>
                                        <small style="color: var(--gray-600);">Total Rides</small>
                                        <div style="font-size: 1.1rem; font-weight: 500;"><?php echo $driver['total_rides']; ?></div>
                                    </div>
                                    <div>
                                        <small style="color: var(--gray-600);">Joined Date</small>
                                        <div style="font-size: 1.1rem; font-weight: 500;"><?php echo date('M d, Y', strtotime($driver['created_at'])); ?></div>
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
