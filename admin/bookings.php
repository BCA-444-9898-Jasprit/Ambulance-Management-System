<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('admin');

// Get admin data
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([getUserId()]);
$admin = $stmt->fetch();

// Fetch Bookings with User and Driver details
$query = "
    SELECT b.*, 
           u.full_name as patient_name, 
           d.full_name as driver_name 
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.id
    LEFT JOIN drivers d ON b.driver_id = d.id
    ORDER BY b.created_at DESC
";
$bookings = $pdo->query($query)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Bookings - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .page-header-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }
        .header-content { z-index: 2; position: relative; }
        .header-illustration {
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            height: 140%;
            opacity: 0.9;
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
        }
        .btn-download {
            background-color: #f3f4f6;
            color: #374151;
        }
        .btn-download:hover {
            background-color: #e5e7eb;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-title">
                    <h1>All Bookings</h1>
                </div>
                <div class="header-user">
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

            <div class="content-wrapper">
                <div class="page-header-card">
                    <div class="header-content">
                        <h1>Booking History</h1>
                        <p style="color: #64748b; margin-top: 10px; margin-bottom: 20px;">Monitor all ambulance requests and trip statuses.</p>
                        <a href="download_report.php?type=bookings" class="btn-action btn-download">
                            <span>📥</span> Export to CSV
                        </a>
                    </div>
                    <img src="../assets/images/admin/bookings_hero.png" class="header-illustration" alt="Bookings">
                </div>

                <div class="table-container card">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Patient</th>
                                <th>Driver</th>
                                <th>Locations</th>
                                <th>Fare</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td><strong>#<?php echo $booking['id']; ?></strong></td>
                                <td>
                                    <div style="font-weight: 500;"><?php echo htmlspecialchars($booking['patient_name'] ?? 'Unknown'); ?></div>
                                </td>
                                <td>
                                    <?php if ($booking['driver_name']): ?>
                                        <div style="font-weight: 500;"><?php echo htmlspecialchars($booking['driver_name']); ?></div>
                                    <?php else: ?>
                                        <span style="color: #94a3b8;">-- Not Assigned --</span>
                                    <?php endif; ?>
                                </td>
                                <td style="max-width: 300px;">
                                    <div style="font-size: 0.9em; margin-bottom: 4px;">
                                        <span style="color: #22c55e;">●</span> <?php echo htmlspecialchars(substr($booking['pickup_address'], 0, 30)) . '...'; ?>
                                    </div>
                                    <div style="font-size: 0.9em;">
                                        <span style="color: #ef4444;">●</span> <?php echo htmlspecialchars(substr($booking['dropoff_address'], 0, 30)) . '...'; ?>
                                    </div>
                                </td>
                                <td style="font-family: monospace; font-weight: 600;">₹<?php echo number_format($booking['total_fare'], 2); ?></td>
                                <td style="color: #64748b; font-size: 0.9em;"><?php echo date('M d, H:i', strtotime($booking['created_at'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $booking['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $booking['status'])); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($bookings)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">No bookings found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
