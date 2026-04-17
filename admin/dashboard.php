<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('admin');

// Get admin data
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([getUserId()]);
$admin = $stmt->fetch();

// Get KPIs
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_drivers = $pdo->query("SELECT COUNT(*) FROM drivers")->fetchColumn();
$total_hospitals = $pdo->query("SELECT COUNT(*) FROM hospitals")->fetchColumn();
$total_ambulances = $pdo->query("SELECT COUNT(*) FROM ambulances")->fetchColumn();

$total_bookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$today_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$active_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('pending', 'accepted', 'driver_arrived', 'patient_picked', 'en_route')")->fetchColumn();

$total_revenue = $pdo->query("SELECT SUM(commission_amount) FROM bookings WHERE status = 'completed'")->fetchColumn() ?? 0;
$today_revenue = $pdo->query("SELECT SUM(commission_amount) FROM bookings WHERE status = 'completed' AND DATE(created_at) = CURDATE()")->fetchColumn() ?? 0;

// Get recent activity
$stmt = $pdo->query("SELECT b.*, u.full_name as patient_name, d.full_name as driver_name 
                     FROM bookings b
                     LEFT JOIN users u ON b.user_id = u.id
                     LEFT JOIN drivers d ON b.driver_id = d.id
                     ORDER BY b.created_at DESC LIMIT 5");
$recent_activity = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-left">
                    <h1>Admin Command Center</h1>
                    <p><?php echo date('l, F j, Y'); ?></p>
                </div>
                <div class="header-right">
                    <div class="user-profile">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($admin['full_name'], 0, 1)); ?>
                        </div>
                        <div class="user-info">
                            <div class="user-name"><?php echo htmlspecialchars($admin['full_name']); ?></div>
                            <div class="user-role"><?php echo ucfirst($admin['role']); ?></div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <style>
                    .welcome-card {
                        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
                        color: white;
                        border-radius: 20px;
                        padding: 40px;
                        margin-bottom: 30px;
                        position: relative;
                        overflow: hidden;
                        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.2);
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                    }
                    .welcome-text { z-index: 2; position: relative; max-width: 60%; }
                    .welcome-text h2 { font-size: 2rem; margin-bottom: 10px; color: white;}
                    .welcome-text p { font-size: 1.1rem; opacity: 0.8; }
                    .hero-img {
                        position: absolute;   
                        right: 0; top: 50%;
                        transform: translateY(-50%);
                        height: 120%;
                        opacity: 0.8;
                    }
                </style>

                <div class="welcome-card">
                    <div class="welcome-text">
                        <h2>Welcome back, <?php echo htmlspecialchars($admin['full_name']); ?>! 👋</h2>
                        <p>Here's what's happening in your ambulance network today.</p>
                    </div>
                    <img src="../assets/images/admin/dashboard_hero.png" class="hero-img" alt="Dashboard">
                </div>
                <!-- Top KPI Row -->
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div class="stat-card">
                        <div class="stat-icon">👥</div>
                        <div class="stat-value"><?php echo number_format($total_users); ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-icon">🚗</div>
                        <div class="stat-value"><?php echo number_format($total_drivers); ?></div>
                        <div class="stat-label">Active Drivers</div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-icon">🚑</div>
                        <div class="stat-value"><?php echo number_format($total_ambulances); ?></div>
                        <div class="stat-label">Fleet Size</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
                        <div class="stat-icon">📋</div>
                        <div class="stat-value"><?php echo number_format($total_bookings); ?></div>
                        <div class="stat-label">Total Bookings</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                        <div class="stat-icon">💰</div>
                        <div class="stat-value"><?php echo formatCurrency($total_revenue); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                </div>

                <!-- Analytics Hero -->
                <div class="card" style="margin: 2rem 0;">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-8">
                                <h3 style="margin-bottom: 1rem;">System Analytics & Control</h3>
                                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
                                    <div>
                                        <p style="color: var(--gray-600); margin-bottom: 0.25rem;">Today's Bookings</p>
                                        <p style="font-size: 1.5rem; font-weight: 700; color: var(--primary);"><?php echo $today_bookings; ?></p>
                                    </div>
                                    <div>
                                        <p style="color: var(--gray-600); margin-bottom: 0.25rem;">Active Rides</p>
                                        <p style="font-size: 1.5rem; font-weight: 700; color: var(--success);"><?php echo $active_bookings; ?></p>
                                    </div>
                                    <div>
                                        <p style="color: var(--gray-600); margin-bottom: 0.25rem;">Today's Revenue</p>
                                        <p style="font-size: 1.5rem; font-weight: 700; color: var(--warning);"><?php echo formatCurrency($today_revenue); ?></p>
                                    </div>
                                    <div>
                                        <p style="color: var(--gray-600); margin-bottom: 0.25rem;">System Status</p>
                                        <p style="font-size: 1.5rem; font-weight: 700; color: var(--success);">✓ Online</p>
                                    </div>
                                </div>
                                
                                <a href="reports.php" class="btn btn-outline" style="margin-left: 1rem;">
                                    📄 Generate Reports
                                </a>
                                <a href="download_report.php?type=full" class="btn btn-success" style="margin-left: 1rem;">
                                    📥 Download Master CSV
                                </a>
                            </div>
                            <div class="col-4" style="display: flex; align-items: center; justify-content: center;">
                                <img src="../assets/images/illustrations/admin_analytics.png" 
                                     alt="Analytics" 
                                     style="max-width: 100%; height: auto; max-height: 280px;">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Activity Feed</h3>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Patient</th>
                                    <th>Driver</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Commission</th>
                                    <th>Status</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_activity as $activity): ?>
                                    <tr>
                                        <td><strong><?php echo $activity['booking_number']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($activity['patient_name']); ?></td>
                                        <td><?php echo htmlspecialchars($activity['driver_name'] ?? 'Pending'); ?></td>
                                        <td><span class="badge badge-info"><?php echo $activity['ambulance_type']; ?></span></td>
                                        <td><?php echo formatCurrency($activity['total_fare']); ?></td>
                                        <td style="color: var(--success); font-weight: 600;">
                                            <?php echo formatCurrency($activity['commission_amount']); ?>
                                        </td>
                                        <td>
                                            <?php
                                            $status_class = 'badge-secondary';
                                            if ($activity['status'] === 'completed') $status_class = 'badge-success';
                                            elseif ($activity['status'] === 'cancelled') $status_class = 'badge-danger';
                                            elseif (in_array($activity['status'], ['accepted', 'en_route'])) $status_class = 'badge-warning';
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $activity['status'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo timeAgo($activity['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions" style="margin-top: 2rem;">
                    <a href="users.php" class="quick-action-btn" style="text-decoration: none; color: inherit;">
                        <div class="icon">👥</div>
                        <div class="label">Manage Users</div>
                    </a>
                    <a href="drivers.php" class="quick-action-btn" style="text-decoration: none; color: inherit;">
                        <div class="icon">🚗</div>
                        <div class="label">Verify Drivers</div>
                    </a>
                    <a href="ambulances.php" class="quick-action-btn" style="text-decoration: none; color: inherit;">
                        <div class="icon">🚑</div>
                        <div class="label">Add Ambulance</div>
                    </a>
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
