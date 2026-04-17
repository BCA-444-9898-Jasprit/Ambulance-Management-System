<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('driver');

// Insert a test booking for the current logged-in driver to see
// We need a valid user ID first
$stmt = $pdo->query("SELECT id FROM users LIMIT 1");
$user_id = $stmt->fetchColumn();

if (!$user_id) {
    die("Error: No patients found in database to create booking for.");
}

try {
    // Determine random valid location (Patna)
    $lat = 25.5941 + (rand(-100, 100) / 10000);
    $lng = 85.1376 + (rand(-100, 100) / 10000);
    
    $stmt = $pdo->prepare("INSERT INTO bookings (
        booking_number, user_id, 
        pickup_address, dropoff_address, 
        pickup_lat, pickup_lng, 
        dropoff_lat, dropoff_lng, 
        ambulance_type, emergency_type, 
        distance_km, total_fare, 
        status, created_at
    ) VALUES (
        ?, ?, 
        'Test Pickup Location, Patna', 'IGIMS Hospital, Patna',
        ?, ?,
        25.61, 85.10,
        'Basic', 'Medical',
        5.5, 500.00,
        'pending', NOW()
    )");
    
    $booking_number = 'BK' . time();
    $stmt->execute([$booking_number, $user_id, $lat, $lng]);
    
    echo "<div style='font-family: sans-serif; padding: 20px; text-align: center;'>
            <h1 style='color: green;'>✅ Test Booking Created!</h1>
            <p>Booking #$booking_number has been added.</p>
            <p>Go to <a href='requests.php'>Ride Requests</a> to accept it.</p>
          </div>";
          
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
