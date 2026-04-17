<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('driver');

// Get active ride
$stmt = $pdo->prepare("
    SELECT b.*, u.full_name as patient_name, u.phone as patient_phone, u.blood_group
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    WHERE b.driver_id = ? AND b.status IN ('accepted', 'driver_arrived', 'patient_picked', 'en_route')
    LIMIT 1
");
$stmt->execute([getUserId()]);
$active_ride = $stmt->fetch();

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $active_ride) {
    $status = $_POST['status'];
    $allowed_statuses = ['driver_arrived', 'patient_picked', 'en_route', 'completed'];
    
    if (in_array($status, $allowed_statuses)) {
        // If completing, calculate driver earning first
        if ($status === 'completed') {
            $commission_rate = 0.15; // 15% commission
            $driver_earning = $active_ride['total_fare'] * (1 - $commission_rate);
            $commission = $active_ride['total_fare'] * $commission_rate;
            
            // Update booking with earnings
            $stmt = $pdo->prepare("UPDATE bookings SET status = 'completed', dropoff_time = NOW(), driver_earning = ?, commission_amount = ? WHERE id = ?");
            if ($stmt->execute([$driver_earning, $commission, $active_ride['id']])) {
                // Update driver's total stats
                $stmt = $pdo->prepare("UPDATE drivers SET total_rides = total_rides + 1, total_earnings = total_earnings + ? WHERE id = ?");
                $stmt->execute([$driver_earning, getUserId()]);
                
                // Reset ambulance status to available
                $stmt = $pdo->prepare("UPDATE ambulances SET status = 'available' WHERE driver_id = ?");
                $stmt->execute([getUserId()]);
                
                $_SESSION['success'] = 'Ride completed successfully! Earned: ₹' . number_format($driver_earning, 2);
            }
        } else {
            // Update status and timestamp for other statuses
            $column_map = [
                'driver_arrived' => 'pickup_time',
                'patient_picked' => 'pickup_time'
            ];
            
            $sql = "UPDATE bookings SET status = ?";
            if (isset($column_map[$status])) {
                $sql .= ", {$column_map[$status]} = NOW()";
            }
            $sql .= " WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$status, $active_ride['id']]);
        }
        
        header('Location: active_rides.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Active Ride - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <style>
        .timeline-steps {
            display: flex;
            justify-content: space-between;
            margin: 2rem 0;
            position: relative;
        }
        .timeline-steps::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 0;
            right: 0;
            height: 3px;
            background: #e5e7eb;
            z-index: 0;
        }
        .step {
            position: relative;
            z-index: 1;
            background: white;
            padding: 0 1rem;
            text-align: center;
            opacity: 0.5;
        }
        .step.active {
            opacity: 1;
            font-weight: bold;
            color: var(--primary);
        }
        .step.completed {
            opacity: 1;
            color: var(--success);
        }
        .step-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #e5e7eb;
            margin: 0 auto 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
        }
        .step.active .step-circle {
            background: var(--primary);
        }
        .step.completed .step-circle {
            background: var(--success);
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
                    <h1>Active Ride</h1>
                    <p>Current booking status</p>
                </div>
            </header>

            <div class="dashboard-content">
                <?php if ($active_ride): ?>
                    <div class="row">
                        <div class="col-8">
                            <div class="card">
                                <div class="card-header">
                                    <h3>Booking #<?php echo $active_ride['booking_number']; ?></h3>
                                    <span class="badge badge-success">Live</span>
                                </div>
                                <div class="card-body">
                                    <!-- Timeline -->
                                    <div class="timeline-steps">
                                        <div class="step completed">
                                            <div class="step-circle">✓</div>
                                            <span>Accepted</span>
                                        </div>
                                        <div class="step <?php echo in_array($active_ride['status'], ['driver_arrived', 'patient_picked', 'en_route', 'completed']) ? 'completed' : 'active'; ?>">
                                            <div class="step-circle">2</div>
                                            <span>Arrived</span>
                                        </div>
                                        <div class="step <?php echo in_array($active_ride['status'], ['patient_picked', 'en_route', 'completed']) ? 'completed' : ($active_ride['status'] == 'driver_arrived' ? 'active' : ''); ?>">
                                            <div class="step-circle">3</div>
                                            <span>Picked Up</span>
                                        </div>
                                        <div class="step <?php echo $active_ride['status'] == 'completed' ? 'completed' : ($active_ride['status'] == 'en_route' ? 'active' : ''); ?>">
                                            <div class="step-circle">4</div>
                                            <span>Completed</span>
                                        </div>
                                    </div>

                                    <!-- Patient Details -->
                                    <div class="info-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
                                        <div style="background: #f8fafc; padding: 1rem; border-radius: 8px;">
                                            <small style="color: var(--gray-600);">Patient Name</small>
                                            <div style="font-weight: 600; font-size: 1.1rem;"><?php echo htmlspecialchars($active_ride['patient_name']); ?></div>
                                            <a href="tel:<?php echo $active_ride['patient_phone']; ?>" class="btn btn-sm btn-outline" style="margin-top: 0.5rem;">📞 Call Patient</a>
                                        </div>
                                        <div style="background: #f8fafc; padding: 1rem; border-radius: 8px;">
                                            <small style="color: var(--gray-600);">Emergency Type</small>
                                            <div style="font-weight: 600; color: var(--danger);"><?php echo $active_ride['emergency_type']; ?></div>
                                        </div>
                                    </div>

                                    <!-- Locations -->
                                    <div style="margin-bottom: 2rem;">
                                        <div style="display: flex; gap: 1rem; margin-bottom: 1rem;">
                                            <div style="width: 20px; text-align: center;">🟢</div>
                                            <div>
                                                <small style="color: var(--gray-600);">Pickup Location</small>
                                                <div><?php echo htmlspecialchars($active_ride['pickup_address']); ?></div>
                                            </div>
                                        </div>
                                        <div style="display: flex; gap: 1rem;">
                                            <div style="width: 20px; text-align: center;">🔴</div>
                                            <div>
                                                <small style="color: var(--gray-600);">Drop Location</small>
                                                <div><?php echo htmlspecialchars($active_ride['dropoff_address']); ?></div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Actions -->
                                    <div class="actions" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($active_ride['pickup_address']); ?>" target="_blank" class="btn btn-outline" style="text-align: center;">
                                            🗺️ Navigate
                                        </a>
                                        
                                        <form method="POST" style="display: grid;">
                                            <?php if ($active_ride['status'] == 'accepted'): ?>
                                                <button type="submit" name="status" value="driver_arrived" class="btn btn-primary">Arrived at Pickup</button>
                                            <?php elseif ($active_ride['status'] == 'driver_arrived'): ?>
                                                <button type="submit" name="status" value="patient_picked" class="btn btn-primary">Patient Picked Up</button>
                                            <?php elseif ($active_ride['status'] == 'patient_picked'): ?>
                                                <button type="submit" name="status" value="en_route" class="btn btn-warning">Start Ride to Hospital</button>
                                            <?php elseif ($active_ride['status'] == 'en_route'): ?>
                                                <button type="submit" name="status" value="completed" class="btn btn-success">Complete Ride</button>
                                            <?php endif; ?>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-4">
                            <div class="card">
                                <div class="card-header">
                                    <h3>Navigation</h3>
                                </div>
                                <div class="card-body" style="padding: 0;">
                                    <div id="map" style="height: 400px; width: 100%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 4rem;">
                        <span style="font-size: 4rem;">🤷‍♂️</span>
                        <h3>No Active Ride</h3>
                        <p style="color: var(--gray-600);">You don't have any ongoing rides.</p>
                        <a href="requests.php" class="btn btn-primary" style="margin-top: 1rem;">Check New Requests</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.querySelector('.mobile-menu-btn')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        <?php if ($active_ride): ?>
            // Parse coordinates (defaulting to Patna if missing)
            const pickupLat = <?php echo $active_ride['pickup_lat'] ?? 25.5941; ?>;
            const pickupLng = <?php echo $active_ride['pickup_lng'] ?? 85.1376; ?>;
            
            const map = L.map('map').setView([pickupLat, pickupLng], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
            
            L.marker([pickupLat, pickupLng]).addTo(map)
                .bindPopup('Pickup Location')
                .openPopup();
        <?php endif; ?>
    </script>
</body>
</html>
