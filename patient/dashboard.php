<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('patient');

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([getUserId()]);
$user = $stmt->fetch();

// Get stats
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings WHERE user_id = ?");
$stmt->execute([getUserId()]);
$total_bookings = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) as active FROM bookings WHERE user_id = ? AND status IN ('pending', 'accepted', 'driver_arrived', 'patient_picked', 'en_route')");
$stmt->execute([getUserId()]);
$active_bookings = $stmt->fetchColumn();

// Get recent bookings
$stmt = $pdo->prepare("SELECT b.*, d.full_name as driver_name, d.phone as driver_phone 
                       FROM bookings b 
                       LEFT JOIN drivers d ON b.driver_id = d.id 
                       WHERE b.user_id = ? 
                       ORDER BY b.created_at DESC LIMIT 5");
$stmt->execute([getUserId()]);
$recent_bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">QuickMed</div>
            </div>
            <nav class="sidebar-nav">
                <div class="nav-item">
                    <a href="dashboard.php" class="nav-link active">
                        <span class="nav-icon">🏠</span>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="book_ambulance.php" class="nav-link">
                        <span class="nav-icon">🚑</span>
                        <span>Book Ambulance</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="track_booking.php" class="nav-link">
                        <span class="nav-icon">📍</span>
                        <span>Track Booking</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="booking_history.php" class="nav-link">
                        <span class="nav-icon">📋</span>
                        <span>Booking History</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="profile.php" class="nav-link">
                        <span class="nav-icon">👤</span>
                        <span>My Profile</span>
                    </a>
                </div>
            </nav>
            <div class="sidebar-footer">
                <a href="../logout.php" class="nav-link">
                    <span class="nav-icon">🚪</span>
                    <span>Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-left">
                    <h1>Welcome, <?php echo htmlspecialchars($user['full_name']); ?>!</h1>
                    <p>Quick access to emergency ambulance services</p>
                </div>
                <div class="header-right">
                   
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
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">🚑</div>
                        <div class="stat-value"><?php echo $active_bookings; ?></div>
                        <div class="stat-label">Active Bookings</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-icon">✅</div>
                        <div class="stat-value"><?php echo $total_bookings; ?></div>
                        <div class="stat-label">Total Rides</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-icon">⭐</div>
                        <div class="stat-value">4.8</div>
                        <div class="stat-label">Your Rating</div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-icon">🆘</div>
                        <div class="stat-value">3-5 min</div>
                        <div class="stat-label">Response Time</div>
                    </div>
                </div>

                <!-- Quick Book Section -->
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-8">
                                <h3 style="margin-bottom: 1rem;">Need an Ambulance?</h3>
                                <p style="color: var(--gray-600); margin-bottom: 1.5rem;">
                                    Book an ambulance in just a few clicks. Our nearest ambulance will reach you within 5-10 minutes.
                                </p>
                                <a href="book_ambulance.php" class="btn btn-primary btn-lg">
                                    🚑 Book Ambulance Now
                                </a>
                                <a href="track_booking.php" class="btn btn-outline" style="margin-left: 1rem;">
                                    📍 Track Active Booking
                                </a>
                            </div>
                            <div class="col-4" style="display: flex; align-items: center; justify-content: center;">
                                <img src="../assets/images/illustrations/patient_mobile.png" 
                                     alt="Book Ambulance" 
                                     style="max-width: 100%; height: auto; max-height: 200px;">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Bookings -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Bookings</h3>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php if (count($recent_bookings) > 0): ?>
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Driver</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_bookings as $booking): ?>
                                        <tr>
                                            <td><strong><?php echo $booking['booking_number']; ?></strong></td>
                                            <td><?php echo date('d M Y', strtotime($booking['created_at'])); ?></td>
                                            <td><span class="badge badge-info"><?php echo $booking['ambulance_type']; ?></span></td>
                                            <td><?php echo $booking['driver_name'] ?? 'Pending'; ?></td>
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
                                <p style="font-size: 3rem; margin-bottom: 1rem;">🚑</p>
                                <h4>No bookings yet</h4>
                                <p>Book your first ambulance to see it here</p>
                                <a href="book_ambulance.php" class="btn btn-primary" style="margin-top: 1rem;">Book Now</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Medical Info Reminder -->
                <?php if (empty($user['blood_group']) || empty($user['emergency_contact_1'])): ?>
                    <div class="alert alert-warning" style="margin-top: 2rem;">
                        <strong>⚠️ Complete your medical profile</strong><br>
                        Add your blood group, allergies, and emergency contacts for better service during emergencies.
                        <a href="edit_profile.php" style="margin-left: 1rem; text-decoration: underline;">Update Now</a>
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
    </script>
</body>
</html>
