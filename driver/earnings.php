<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('driver');

$stmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
$stmt->execute([getUserId()]);
$driver = $stmt->fetch();

// Calculate earnings
$stmt = $pdo->prepare("SELECT SUM(driver_earning) as total FROM bookings WHERE driver_id = ? AND status = 'completed'");
$stmt->execute([getUserId()]);
$total_earned = $stmt->fetchColumn() ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM bookings WHERE driver_id = ? AND status = 'completed'");
$stmt->execute([getUserId()]);
$total_trips = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Earnings - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/driver_sidebar.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-left">
                    <h1>Earnings</h1>
                    <p>Track your income</p>
                </div>
            </header>

            <div class="dashboard-content">
                <div class="row">
                    <div class="col-6">
                        <div class="card" style="background: linear-gradient(135deg, var(--primary) 0%, #1e40af 100%); color: white;">
                            <div class="card-body">
                                <h3>Total Earnings</h3>
                                <div style="font-size: 3rem; font-weight: bold; margin: 1rem 0;">
                                    ₹<?php echo number_format($total_earned, 2); ?>
                                </div>
                                <p style="opacity: 0.8;">Lifetime earnings</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="card">
                            <div class="card-body">
                                <h3>Total Rides</h3>
                                <div style="font-size: 3rem; font-weight: bold; margin: 1rem 0; color: var(--success);">
                                    <?php echo $total_trips; ?>
                                </div>
                                <p style="color: var(--gray-600);">Completed trips</p>
                            </div>
                        </div>
                    </div>
                </div>

                <h3 style="margin-top: 2rem; margin-bottom: 1rem;">Payment Method</h3>
                <div class="card">
                    <div class="card-body">
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <div style="font-size: 2rem;">🏦</div>
                                <div>
                                    <h4 style="margin: 0;">Bank Transfer</h4>
                                    <p style="margin: 0; color: var(--gray-600);">Receiving account ending in ****1234</p>
                                </div>
                            </div>
                            <span class="badge badge-success">Active</span>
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
