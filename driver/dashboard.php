<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('driver');

// Get driver data
$stmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
$stmt->execute([getUserId()]);
$driver = $stmt->fetch();

// Get ambulance assigne                                                                                                                                                                    d
$stmt = $pdo->prepare("SELECT * FROM ambulances WHERE driver_id = ? LIMIT 1");
$stmt->execute([getUserId()]);
$ambulance = $stmt->fetch();

// Get stats
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings WHERE driver_id = ?");
$stmt->execute([getUserId()]);
$total_rides = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) as today FROM bookings WHERE driver_id = ? AND DATE(dropoff_time) = CURDATE() AND status = 'completed'");
$stmt->execute([getUserId()]);
$today_rides = $stmt->fetchColumn();

// Get earnings
$earnings_today = 0;
$earnings_week = 0;
$stmt = $pdo->prepare("SELECT SUM(driver_earning) as today FROM bookings WHERE driver_id = ? AND DATE(dropoff_time) = CURDATE() AND status = 'completed'");
$stmt->execute([getUserId()]);
$earnings_today = $stmt->fetchColumn() ?? 0;

$stmt = $pdo->prepare("SELECT SUM(driver_earning) as week FROM bookings WHERE driver_id = ? AND WEEK(dropoff_time) = WEEK(CURDATE()) AND status = 'completed'");
$stmt->execute([getUserId()]);
$earnings_week = $stmt->fetchColumn() ?? 0;

// Get pending requests
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE status = 'pending' ORDER BY created_at DESC LIMIT 3");
$stmt->execute();
$pending_requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <?php include '../includes/driver_sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-left">
                    <h1>Driver Dashboard</h1>
                    <p>Manage your rides and earnings</p>
                </div>
                <div class="header-right">
                    <div style="display: flex; align-items: center; gap: 1rem; margin-right: 1rem;">
                        <span style="font-weight: 600;">Status:</span>
                        <label class="toggle-switch">
                            <input type="checkbox" <?php echo $driver['is_online'] ? 'checked' : ''; ?>>
                            <span class="toggle-slider"></span>
                        </label>
                        <span style="color: var(--<?php echo $driver['is_online'] ? 'success' : 'gray-500'; ?>); font-weight: 600;">
                            <?php echo $driver['is_online'] ? 'Online' : 'Offline'; ?>
                        </span>
                    </div>
                   
                    <div class="user-profile">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($driver['full_name'], 0, 1)); ?>
                        </div>
                        <div class="user-info">
                            <div class="user-name"><?php echo htmlspecialchars($driver['full_name']); ?></div>
                            <div class="user-role">Driver</div>
                        </div>
                    </div>
                </div>
            </header>


            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger" style="margin-bottom: 1rem;">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success" style="margin-bottom: 1rem;">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['info'])): ?>
                    <div class="alert alert-info" style="margin-bottom: 1rem;">
                        <?php echo $_SESSION['info']; unset($_SESSION['info']); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">💰</div>
                        <div class="stat-value"><?php echo formatCurrency($earnings_today); ?></div>
                        <div class="stat-label">Today's Earnings</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-icon">📈</div>
                        <div class="stat-value"><?php echo formatCurrency($earnings_week); ?></div>
                        <div class="stat-label">Week's Earnings</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-icon">🚑</div>
                        <div class="stat-value"><?php echo $today_rides; ?></div>
                        <div class="stat-label">Today's Rides</div>
                    </div>

                </div>

                <!-- Driver Hero Section -->
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-8">
                                <h3 style="margin-bottom: 1rem;">Ready to Serve!</h3>
                                <p style="color: var(--gray-600); margin-bottom: 1rem;">
                                    Vehicle: <strong><?php echo $ambulance ? $ambulance['vehicle_number'] . ' (' . $ambulance['ambulance_type'] . ')' : 'No ambulance assigned'; ?></strong>
                                </p>
                                <p style="color: var(--gray-600); margin-bottom: 1.5rem;">
                                    Total Completed Rides: <strong><?php echo $total_rides; ?></strong>
                                </p>
                                <div id="offline-banner" class="alert alert-warning" style="display: <?php echo $driver['is_online'] ? 'none' : 'block'; ?>;">
                                    ⚠️ You're currently offline. Toggle your status to start receiving ride requests.
                                </div>
                            </div>
                            <div class="col-4" style="display: flex; align-items: center; justify-content: center;">
                                <img src="../assets/images/illustrations/driver_hero.png" 
                                     alt="Driver" 
                                     style="max-width: 100%; height: auto; max-height: 250px;">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ride Requests -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Pending Ride Requests</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($driver['verification_status'] !== 'verified'): ?>
                            <div style="text-align: center; padding: 2rem; color: var(--gray-600);">
                                <p style="font-size: 3rem; margin-bottom: 1rem;">🔒</p>
                                <h4>Account Verification Pending</h4>
                                <p>You must be verified by an admin to receive ride requests.</p>
                                <a href="edit_profile.php" class="btn btn-primary" style="margin-top: 1rem;">Check Status</a>
                            </div>
                        <?php elseif (count($pending_requests) > 0 && $driver['is_online']): ?>
                            <?php foreach ($pending_requests as $request): ?>
                                <div class="card" style="margin-bottom: 1rem; border: 2px solid var(--primary);">
                                    <div class="card-body">
                                        <div class="d-flex justify-between align-center">
                                            <div>
                                                <h4><?php echo $request['ambulance_type']; ?> Ambulance</h4>
                                                <p style="color: var(--gray-600); margin: 0.5rem 0;">
                                                    <strong>Pickup:</strong> <?php echo htmlspecialchars($request['pickup_address']); ?>
                                                </p>
                                                <p style="color: var(--gray-600); margin: 0.5rem 0;">
                                                    <strong>Emergency:</strong> <?php echo $request['emergency_type']; ?>
                                                </p>
                                                <p style="color: var(--success); font-weight: 600; margin: 0.5rem 0;">
                                                    Fare: <?php echo formatCurrency($request['total_fare']); ?>
                                                </p>
                                            </div>
                                            <div style="display: flex; gap: 1rem;">
                                                <form method="POST" action="requests.php" style="display: inline;">
                                                    <input type="hidden" name="booking_id" value="<?php echo $request['id']; ?>">
                                                    <button type="submit" name="action" value="accept" class="btn btn-success">✓ Accept</button>
                                                </form>
                                                <form method="POST" action="requests.php" style="display: inline;">
                                                    <input type="hidden" name="booking_id" value="<?php echo $request['id']; ?>">
                                                    <button type="submit" name="action" value="reject" class="btn btn-outline">✗ Reject</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="padding: 3rem; text-align: center; color: var(--gray-600);">
                                <p style="font-size: 3rem; margin-bottom: 1rem;">📞</p>
                                <h4>No pending requests</h4>
                                <p id="status-text"><?php echo $driver['is_online'] ? 'Waiting for new ride requests...' : 'Go online to receive requests'; ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Verification Status -->
                <?php if ($driver['verification_status'] !== 'verified'): ?>
                    <div class="alert alert-warning" style="margin-top: 2rem;">
                        <strong>⚠️ Document Verification Pending</strong><br>
                        Your account status: <strong><?php echo ucfirst($driver['verification_status']); ?></strong>. 
                        Please upload required documents for verification.
                        <a href="edit_profile.php" style="margin-left: 1rem; text-decoration: underline;">Upload Documents</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Mobile menu toggle
        document.querySelector('.mobile-menu-btn')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Status toggle
        document.querySelector('.toggle-switch input')?.addEventListener('change', function() {
            const isOnline = this.checked;
            const statusLabel = this.closest('.header-right').querySelector('span[style*="font-weight: 600"]:last-child');
            const banner = document.getElementById('offline-banner');
            const statusText = document.getElementById('status-text');
            
            fetch('../api/update_driver_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ online: isOnline })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    statusLabel.textContent = isOnline ? 'Online' : 'Offline';
                    statusLabel.style.color = isOnline ? 'var(--success)' : 'var(--gray-500)';
                    
                    if (banner) {
                        banner.style.display = isOnline ? 'none' : 'block';
                    }
                    if (statusText) {
                        statusText.textContent = isOnline ? 'Waiting for new ride requests...' : 'Go online to receive requests';
                    }
                } else {
                    // Revert toggle if failed
                    this.checked = !isOnline;
                    alert('Failed to update status');
                }
            })
            .catch(error => {
                this.checked = !isOnline;
                console.error('Error:', error);
            });
        });
    </script>
</body>
</html>
