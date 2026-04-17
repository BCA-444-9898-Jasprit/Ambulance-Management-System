<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('admin');

if (!isset($_GET['type'])) {
    die("Report type not specified.");
}

$type = $_GET['type'];
$filename = $type . '_report_' . date('Y-m-d_H-i-s') . '.csv';

// headers for download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

if ($type === 'revenue') {
    // Revenue Report
    fputcsv($output, ['Booking ID', 'Date', 'Driver Name', 'Patient Name', 'Total Fare', 'Commission (15%)', 'Driver Earning (85%)']);
    
    $stmt = $pdo->query("
        SELECT b.id, b.dropoff_time, d.full_name as driver, u.full_name as patient, 
               b.total_fare, b.commission_amount, b.driver_earning 
        FROM bookings b 
        LEFT JOIN drivers d ON b.driver_id = d.id 
        LEFT JOIN users u ON b.user_id = u.id 
        WHERE b.status = 'completed' 
        ORDER BY b.dropoff_time DESC
    ");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, $row);
    }

} elseif ($type === 'users') {
    // Users Report
    fputcsv($output, ['ID', 'Full Name', 'Email', 'Phone', 'Created At', 'Status', 'Is Deleted']);
    
    $stmt = $pdo->query("SELECT id, full_name, email, phone, created_at, status, is_deleted FROM users ORDER BY id DESC");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['is_deleted'] = $row['is_deleted'] ? 'Yes' : 'No';
        fputcsv($output, $row);
    }

} elseif ($type === 'drivers') {
    // Drivers Report
    fputcsv($output, ['ID', 'Full Name', 'Email', 'Phone', 'License', 'Total Rides', 'Total Earnings', 'Verification Status', 'Status']);
    
    $stmt = $pdo->query("SELECT id, full_name, email, phone, license_number, total_rides, total_earnings, verification_status, status FROM drivers ORDER BY id DESC");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, $row);
    }

} elseif ($type === 'bookings') {
    // All Bookings Report
    fputcsv($output, ['ID', 'Date', 'Patient', 'Driver', 'Pickup', 'Dropoff', 'Status', 'Fare']);
    
    $stmt = $pdo->query("
        SELECT b.id, b.created_at, u.full_name as patient, d.full_name as driver, 
               b.pickup_address, b.dropoff_address, b.status, b.total_fare 
        FROM bookings b 
        LEFT JOIN users u ON b.user_id = u.id 
        LEFT JOIN drivers d ON b.driver_id = d.id 
        ORDER BY b.created_at DESC
    ");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, $row);
    }

} elseif ($type === 'full') {
    // Master Full Report
    // SECTION 1: USERS
    fputcsv($output, ['--- PATIENTS/USERS REPORT ---']);
    fputcsv($output, ['ID', 'Full Name', 'Email', 'Phone', 'Created At', 'Status']);
    $users = $pdo->query("SELECT id, full_name, email, phone, created_at, status FROM users WHERE is_deleted = 0")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($users as $row) fputcsv($output, $row);
    
    fputcsv($output, []); // blank line
    
    // SECTION 2: DRIVERS
    fputcsv($output, ['--- DRIVERS REPORT ---']);
    fputcsv($output, ['ID', 'Full Name', 'Email', 'Phone', 'License', 'Total Rides', 'Total Earnings', 'Verification Status', 'Status']);
    $drivers = $pdo->query("SELECT id, full_name, email, phone, license_number, total_rides, total_earnings, verification_status, status FROM drivers WHERE is_deleted = 0")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($drivers as $row) fputcsv($output, $row);

    fputcsv($output, []); // blank line

    // SECTION 3: REVENUE
    fputcsv($output, ['--- REVENUE REPORT (COMPLETED TRIPS) ---']);
    fputcsv($output, ['Booking ID', 'Completion Date', 'Driver Name', 'Patient Name', 'Total Fare', 'Commission (15%)', 'Driver Earning (85%)']);
    $revenue = $pdo->query("
        SELECT b.id, b.dropoff_time, d.full_name as driver, u.full_name as patient, 
               b.total_fare, b.commission_amount, b.driver_earning 
        FROM bookings b 
        LEFT JOIN drivers d ON b.driver_id = d.id 
        LEFT JOIN users u ON b.user_id = u.id 
        WHERE b.status = 'completed' 
        ORDER BY b.dropoff_time DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($revenue as $row) fputcsv($output, $row);

} else {
    echo "Invalid report type.";
}

fclose($output);
exit;
?>
