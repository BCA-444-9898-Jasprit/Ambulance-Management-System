<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('driver');

// Get pending requests
$stmt = $pdo->prepare("
    SELECT b.*, u.full_name as patient_name, u.phone as patient_phone 
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    WHERE b.status = 'pending' 
    ORDER BY b.created_at DESC
");
$stmt->execute();
$requests = $stmt->fetchAll();

// Get driver details
$stmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
$stmt->execute([getUserId()]);
$driver = $stmt->fetch();

// Handle Accept/Reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = intval($_POST['booking_id']);
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $driver_id = getUserId();
    
    // Debug logging
    error_log("POST received - Booking ID: $booking_id, Action: $action, Driver: $driver_id");
    
    // Get driver details
    $stmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
    $stmt->execute([$driver_id]);
    $driver = $stmt->fetch();
    
    if (!$driver) {
        $_SESSION['error'] = "Driver not found.";
        header('Location: dashboard.php');
        exit;
    }
    
    if (!$driver['is_online']) {
        $_SESSION['error'] = "You must be online to accept rides.";
        header('Location: dashboard.php');
        exit;
    }
    
    if ($action === 'accept') {
        // Check if driver already has an active ride
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE driver_id = ? AND status IN ('accepted', 'driver_arrived', 'patient_picked', 'en_route')");
        $stmt->execute([$driver_id]);
        $active_rides = $stmt->fetchColumn();
        
        if ($active_rides > 0) {
            $_SESSION['error'] = "You already have an active ride. Please complete it before accepting new requests.";
            header('Location: active_rides.php');
            exit;
        }
        
        // Find assigned ambulance (don't check status for already assigned ones)
        $stmt = $pdo->prepare("SELECT id, status FROM ambulances WHERE driver_id = ? LIMIT 1");
        $stmt->execute([$driver_id]);
        $amb_row = $stmt->fetch();
        $ambulance_id = $amb_row ? $amb_row['id'] : null;
        
        error_log("Ambulance check - Driver ID: $driver_id, Found ambulance: " . ($ambulance_id ?: 'none') . ", Status: " . ($amb_row['status'] ?? 'N/A'));
        
        // If no ambulance assigned, auto-assign one
        if (!$ambulance_id) {
            $stmt = $pdo->prepare("SELECT id FROM ambulances WHERE driver_id IS NULL AND status = 'available' LIMIT 1");
            $stmt->execute();
            $ambulance_id = $stmt->fetchColumn();
            
            error_log("Auto-assign check - Available unassigned ambulance: " . ($ambulance_id ?: 'none'));
            
            if ($ambulance_id) {
                // Assign this ambulance to driver
                $stmt = $pdo->prepare("UPDATE ambulances SET driver_id = ? WHERE id = ?");
                $stmt->execute([$driver_id, $ambulance_id]);
                error_log("Assigned ambulance $ambulance_id to driver $driver_id");
            } else {
                // No unassigned ambulances - check total count for better error message
                $stmt = $pdo->query("SELECT COUNT(*) FROM ambulances");
                $total_ambulances = $stmt->fetchColumn();
                
                $_SESSION['error'] = "No ambulances available (Total in system: $total_ambulances). Please contact admin. Driver ID: $driver_id";
                error_log("ERROR: No ambulances available for driver $driver_id. Total ambulances in DB: $total_ambulances");
                header('Location: dashboard.php');
                exit;
            }
        }
        
        // Accept the booking
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'accepted', driver_id = ?, ambulance_id = ?, accepted_time = NOW() WHERE id = ? AND status = 'pending'");
        $result = $stmt->execute([$driver_id, $ambulance_id, $booking_id]);
        $affected = $stmt->rowCount();
        
        error_log("Booking update - Result: " . ($result ? 'true' : 'false') . ", Rows affected: $affected");
        
        if ($result && $affected > 0) {
            // Update ambulance status to on_ride
            $stmt = $pdo->prepare("UPDATE ambulances SET status = 'on_ride' WHERE id = ?");
            $stmt->execute([$ambulance_id]);
            
            $_SESSION['success'] = "Ride accepted successfully! Please proceed to pickup location.";
            header('Location: active_rides.php');
            exit;
        } else {
            $_SESSION['error'] = "Failed to accept ride. It may have been taken by another driver.";
            header('Location: dashboard.php');
            exit;
        }
    } elseif ($action === 'reject') {
        // For now, just redirect back - rejection doesn't need special handling
        $_SESSION['info'] = "Ride request rejected.";
        header('Location: dashboard.php');
        exit;
    } else {
        $_SESSION['error'] = "Invalid action: $action";
        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ride Requests - <?php echo SITE_NAME; ?></title>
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
                    <h1>Ride Requests</h1>
                    <p>Select a ride to start your journey</p>
                </div>
            </header>

            <div class="dashboard-content">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if ($driver['verification_status'] !== 'verified'): ?>
                    <div style="text-align: center; padding: 4rem; color: var(--gray-600);">
                        <p style="font-size: 4rem; margin-bottom: 1rem;">🔒</p>
                        <h4>Account Verification Pending</h4>
                        <p>You must be verified by an admin to accept ride requests.</p>
                        <a href="edit_profile.php" class="btn btn-primary" style="margin-top: 1rem;">Check Status</a>
                    </div>
                <?php elseif (empty($requests)): ?>
                    <div style="text-align: center; padding: 4rem;">
                        <span style="font-size: 4rem;">💤</span>
                        <h3>No pending requests</h3>
                        <p style="color: var(--gray-600);">Waiting for patients to book ambulances...</p>
                    </div>
                <?php else: ?>
                    <div class="requests-grid">
                        <?php foreach ($requests as $request): ?>
                            <div class="card request-card">
                                <div class="card-body">
                                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                                        <div class="badge badge-<?php echo $request['emergency_type'] === 'Accident' ? 'danger' : 'warning'; ?>">
                                            <?php echo $request['emergency_type']; ?>
                                        </div>
                                        <span style="font-size: 0.9rem; color: var(--gray-600);">
                                            <?php echo date('h:i A', strtotime($request['created_at'])); ?>
                                        </span>
                                    </div>
                                    
                                    <h3 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($request['ambulance_type']); ?> Ambulance</h3>
                                    
                                    <div style="margin-bottom: 1rem;">
                                        <p style="margin: 0.25rem 0;"><strong>Pickup:</strong> <?php echo htmlspecialchars($request['pickup_address']); ?></p>
                                        <p style="margin: 0.25rem 0;"><strong>Drop:</strong> <?php echo htmlspecialchars($request['dropoff_address']); ?></p>
                                        <p style="margin: 0.25rem 0;"><strong>Distance:</strong> <?php echo $request['distance_km']; ?> km</p>
                                    </div>
                                    
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eee;">
                                        <div style="font-size: 1.25rem; font-weight: 700; color: var(--success);">
                                            ₹<?php echo number_format($request['total_fare'], 2); ?>
                                        </div>
                                        <form method="POST">
                                            <input type="hidden" name="booking_id" value="<?php echo $request['id']; ?>">
                                            <button type="submit" name="action" value="accept" class="btn btn-primary">Accept Ride</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
        document.querySelector('.mobile-menu-btn')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });
        
        // Auto-refresh every 10 seconds
        setTimeout(function() {
            location.reload();
        }, 10000);
    </script>
</body>
</html>
