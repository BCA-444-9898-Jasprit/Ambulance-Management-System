<?php
require_once '../config/config.php';
require_once '../config/database.php';

// Set JSON header
header('Content-Type: application/json');

// Get booking ID
$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($booking_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit;
}

try {
    // Fetch booking details with driver info
    $stmt = $pdo->prepare("SELECT b.*, d.full_name as driver_name, d.phone as driver_phone, a.vehicle_number 
                           FROM bookings b 
                           LEFT JOIN drivers d ON b.driver_id = d.id 
                           LEFT JOIN ambulances a ON b.ambulance_id = a.id
                           WHERE b.id = ?");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
        exit;
    }

    // Determine progress step based on status
    $steps = [
        'pending' => 1,
        'accepted' => 2,
        'driver_arrived' => 3,
        'patient_picked' => 4,
        'completed' => 5
    ];
    
    $current_step = isset($steps[$booking['status']]) ? $steps[$booking['status']] : 1;
    if ($booking['status'] == 'cancelled') $current_step = 0;

    // Simulate driver location (in real app this comes from DB)
    // Randomize slightly around a center point for "live" feel if active
    $lat = 25.5941; // Patna
    $lng = 85.1376;

    if (in_array($booking['status'], ['accepted', 'driver_arrived', 'patient_picked', 'en_route'])) {
        // Add small random movement
        $lat += (rand(-100, 100) / 10000); 
        $lng += (rand(-100, 100) / 10000);
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'status' => $booking['status'],
            'step' => $current_step,
            'driver' => [
                'name' => $booking['driver_name'] ?? 'Searching...',
                'phone' => $booking['driver_phone'] ?? '--',
                'vehicle' => $booking['vehicle_number'] ?? '--',
                'rating' => '4.8' // Static for now
            ],
            'location' => [
                'lat' => $lat,
                'lng' => $lng
            ],
            'eta' => '5-10 mins',
            'otp' => '1234' // In production generate real OTP
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
