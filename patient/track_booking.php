<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('patient');

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([getUserId()]);
$user = $stmt->fetch();

// Get booking ID
$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($booking_id == 0) {
    // Get latest active booking
    $stmt = $pdo->prepare("SELECT id FROM bookings WHERE user_id = ? AND status NOT IN ('completed', 'cancelled') ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([getUserId()]);
    $booking_id = $stmt->fetchColumn();
}

$booking = null;
if ($booking_id) {
    $stmt = $pdo->prepare("SELECT b.*, d.full_name as driver_name, d.phone as driver_phone, a.vehicle_number 
                           FROM bookings b 
                           LEFT JOIN drivers d ON b.driver_id = d.id 
                           LEFT JOIN ambulances a ON b.ambulance_id = a.id
                           WHERE b.id = ? AND b.user_id = ?");
    $stmt->execute([$booking_id, getUserId()]);
    $booking = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Booking - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
    <style>
        .tracking-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            height: calc(100vh - 140px);
        }
        #map {
            width: 100%;
            height: 100%;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .status-panel {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow-y: auto;
        }
        .driver-card {
            background: #f8fafc;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .driver-avatar {
            width: 50px;
            height: 50px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        .timeline {
            position: relative;
            padding-left: 2rem;
            margin-top: 1.5rem;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 7px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e2e8f0;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 1.5rem;
            opacity: 0.5;
            transition: all 0.3s ease;
        }
        .timeline-item.active {
            opacity: 1;
        }
        .timeline-item.completed {
            opacity: 1;
        }
        .timeline-dot {
            position: absolute;
            left: -2.35rem;
            width: 16px;
            height: 16px;
            background: #fff;
            border: 3px solid #cbd5e1;
            border-radius: 50%;
            z-index: 1;
        }
        .timeline-item.active .timeline-dot {
            border-color: var(--primary);
            background: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.2);
        }
        .timeline-item.completed .timeline-dot {
            border-color: var(--success);
            background: var(--success);
        }
        .timeline-content h4 {
            margin: 0 0 0.25rem 0;
            font-size: 1rem;
        }
        .timeline-content p {
            margin: 0;
            font-size: 0.875rem;
            color: var(--gray-600);
        }
        .otp-display {
            background: #eff6ff;
            border: 1px dashed var(--primary);
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .otp-code {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            letter-spacing: 5px;
        }
        @media (max-width: 992px) {
            .tracking-container {
                grid-template-columns: 1fr;
                height: auto;
            }
            #map {
                height: 400px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/patient_nav.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-left">
                    <h1>Track Booking</h1>
                    <p>Real-time updates for your ambulance request</p>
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

            <div class="dashboard-content">
                <?php if ($booking): ?>
                    <div class="tracking-container">
                        <!-- Map Section -->
                        <div id="map"></div>

                        <!-- Status Panel -->
                        <div class="status-panel">
                            <div class="otp-display">
                                <small>Share OTP with Driver</small>
                                <div class="otp-code">1234</div> <!-- Static for demo, dynamic in real -->
                            </div>

                            <div class="driver-card">
                                <div class="driver-avatar">
                                    <span id="driver-avatar-text">?</span>
                                </div>
                                <div>
                                    <h4 style="margin:0;" id="driver-name">Searching for driver...</h4>
                                    <p style="margin:0; color:var(--gray-600); font-size:0.9rem;" id="driver-vehicle">--</p>
                                    <p style="margin:0; color:var(--primary); font-size:0.9rem;" id="driver-phone">--</p>
                                </div>
                            </div>

                            <h4 style="margin-bottom:1rem;">Ride Status</h4>
                            <div class="timeline">
                                <div class="timeline-item" id="step-1">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <h4>Booking Confirmed</h4>
                                        <p>Searching for nearby ambulance</p>
                                    </div>
                                </div>
                                <div class="timeline-item" id="step-2">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <h4>Driver Assigned</h4>
                                        <p>Driver has accepted your request</p>
                                    </div>
                                </div>
                                <div class="timeline-item" id="step-3">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <h4>Driver Arrived</h4>
                                        <p>Ambulance has reached your location</p>
                                    </div>
                                </div>
                                <div class="timeline-item" id="step-4">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <h4>On The Way</h4>
                                        <p>Heading to hospital</p>
                                    </div>
                                </div>
                                <div class="timeline-item" id="step-5">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <h4>Ride Completed</h4>
                                        <p>You have reached the destination</p>
                                    </div>
                                </div>
                            </div>

                            <a href="tel:108" class="btn btn-danger btn-block" style="margin-top: 2rem;">
                                🆘 Call Emergency
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card" style="text-align: center; padding: 3rem;">
                        <div style="font-size: 4rem; margin-bottom: 1rem;">📍</div>
                        <h3>No Active Booking</h3>
                        <p style="color: var(--gray-600);">You don't have any ongoing ambulance bookings to track.</p>
                        <a href="book_ambulance.php" class="btn btn-primary" style="margin-top: 1rem;">Book Ambulance</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        document.querySelector('.mobile-menu-btn')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        <?php if ($booking): ?>
            // Initialize Map
            const map = L.map('map').setView([25.5941, 85.1376], 13); // Patna view
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Icons
            const ambulanceIcon = L.icon({
                iconUrl: 'https://cdn-icons-png.flaticon.com/512/2625/2625732.png', // Free ambulance icon
                iconSize: [40, 40],
                iconAnchor: [20, 20],
                popupAnchor: [0, -20]
            });

            const userIcon = L.icon({
                iconUrl: 'https://cdn-icons-png.flaticon.com/512/3177/3177440.png', // User/Marker icon
                iconSize: [35, 35],
                iconAnchor: [17, 35],
                popupAnchor: [0, -35]
            });

            // Markers
            let driverMarker = L.marker([25.5941, 85.1376], {icon: ambulanceIcon}).addTo(map);
            let userMarker = L.marker([25.6041, 85.1476], {icon: userIcon}).addTo(map).bindPopup("Your Location");

            // Fit bounds
            const group = new L.featureGroup([driverMarker, userMarker]);
            map.fitBounds(group.getBounds().pad(0.1));

            // Polling function
            function updateStatus() {
                fetch('../api/get_booking_status.php?id=<?php echo $booking_id; ?>')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const info = data.data;

                            // Update Driver Info
                            document.getElementById('driver-name').textContent = info.driver.name;
                            document.getElementById('driver-vehicle').textContent = info.driver.vehicle;
                            document.getElementById('driver-phone').textContent = info.driver.phone;
                            if(info.driver.name !== 'Searching...') {
                                document.getElementById('driver-avatar-text').textContent = info.driver.name.charAt(0).toUpperCase();
                            }

                            // Update Map Marker
                            const newLat = info.location.lat;
                            const newLng = info.location.lng;
                            driverMarker.setLatLng([newLat, newLng]);
                            
                            // Update Timeline
                            for (let i = 1; i <= 5; i++) {
                                const el = document.getElementById('step-' + i);
                                if (i < info.step) {
                                    el.classList.add('completed');
                                    el.classList.remove('active');
                                } else if (i === info.step) {
                                    el.classList.add('active');
                                    el.classList.remove('completed');
                                } else {
                                    el.classList.remove('active', 'completed');
                                }
                            }
                        }
                    });
            }

            // Initial call and interval
            updateStatus();
            setInterval(updateStatus, 5000); // Poll every 5 seconds
        <?php endif; ?>
    </script>
</body>
</html>
