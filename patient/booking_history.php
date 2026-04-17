<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('patient');

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([getUserId()]);
$user = $stmt->fetch();

// Get all bookings
$stmt = $pdo->prepare("SELECT b.*, d.full_name as driver_name, d.phone as driver_phone, a.vehicle_number
                       FROM bookings b 
                       LEFT JOIN drivers d ON b.driver_id = d.id 
                       LEFT JOIN ambulances a ON b.ambulance_id = a.id
                       WHERE b.user_id = ? 
                       ORDER BY b.created_at DESC");
$stmt->execute([getUserId()]);
$bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking History - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <?php include '../includes/patient_nav.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-left">
                    <h1>Booking History</h1>
                    <p>View all your past and current ambulance bookings</p>
                </div>
                <div class="header-right">
                    <button class="notification-btn">
                        🔔
                        <span class="notification-badge">3</span>
                    </button>
                    <div class="user-profile">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                        </div>
                        <div class="user-info">
                            <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                            <div class="user-role">Patient</div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">All Bookings</h3>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php if (count($bookings) > 0): ?>
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Driver</th>
                                        <th>Vehicle</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                        <tr>
                                            <td><strong><?php echo $booking['booking_number']; ?></strong></td>
                                            <td><?php echo date('d M Y, h:i A', strtotime($booking['created_at'])); ?></td>
                                            <td><span class="badge badge-info"><?php echo $booking['ambulance_type']; ?></span></td>
                                            <td><?php echo $booking['driver_name'] ?? 'Not Assigned'; ?></td>
                                            <td><?php echo $booking['vehicle_number'] ?? '--'; ?></td>
                                            <td><?php echo formatCurrency($booking['total_fare']); ?></td>
                                            <td>
                                                <?php
                                                $status_class = 'badge-secondary';
                                                if ($booking['status'] === 'completed') $status_class = 'badge-success';
                                                elseif ($booking['status'] === 'cancelled') $status_class = 'badge-danger';
                                                elseif (in_array($booking['status'], ['accepted', 'driver_arrived', 'patient_picked', 'en_route'])) $status_class = 'badge-warning';
                                                ?>
                                                <span class="badge <?php echo $status_class; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $booking['status'])); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div style="padding: 3rem; text-align: center; color: var(--gray-600);">
                                <p style="font-size: 3rem; margin-bottom: 1rem;">📋</p>
                                <h4>No bookings found</h4>
                                <p>You haven't made any ambulance bookings yet.</p>
                                <a href="book_ambulance.php" class="btn btn-primary" style="margin-top: 1rem;">Book Your First Ride</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Mobile menu toggle
        document.querySelector('.mobile-menu-btn')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>
