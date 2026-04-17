<?php
require_once '../config/config.php';
require_once '../config/database.php';

try {
    // Fix all completed rides that don't have earnings set
    $stmt = $pdo->prepare("
        UPDATE bookings 
        SET 
            driver_earning = total_fare * 0.85,
            commission_amount = total_fare * 0.15
        WHERE 
            status = 'completed' 
            AND (driver_earning IS NULL OR driver_earning = 0 OR driver_earning < 1)
    ");
    
    $stmt->execute();
    $affected = $stmt->rowCount();
    
    echo "<h2>✅ Earnings Fix Complete!</h2>";
    echo "<p>Updated $affected completed rides with proper earnings calculation.</p>";
    echo "<p>Commission Rate: 15% to platform, 85% to driver</p>";
    
    // Show summary
    $stmt = $pdo->query("
        SELECT 
            driver_id,
            COUNT(*) as rides,
            SUM(driver_earning) as total_earnings,
            SUM(total_fare) as total_fares
        FROM bookings 
        WHERE status = 'completed'
        GROUP BY driver_id
    ");
    
    $summary = $stmt->fetchAll();
    
    if (count($summary) > 0) {
        echo "<h3>Driver Earnings Summary:</h3>";
        echo "<table border='1' style='border-collapse: collapse; margin-top: 10px;'>";
        echo "<tr><th>Driver ID</th><th>Completed Rides</th><th>Total Fares</th><th>Driver Earnings</th><th>Platform Commission</th></tr>";
        
        foreach ($summary as $row) {
            $commission = $row['total_fares'] - $row['total_earnings'];
            echo "<tr>";
            echo "<td>Driver #{$row['driver_id']}</td>";
            echo "<td>{$row['rides']}</td>";
            echo "<td>₹" . number_format($row['total_fares'], 2) . "</td>";
            echo "<td><strong>₹" . number_format($row['total_earnings'], 2) . "</strong></td>";
            echo "<td>₹" . number_format($commission, 2) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<br><br><a href='dashboard.php' class='btn btn-primary'>Go to Dashboard</a>";
    echo "<p style='color: green; margin-top: 20px;'><strong>Note:</strong> All future rides will automatically calculate earnings when you click 'Complete Ride'!</p>";
    
} catch (PDOException $e) {
    echo "<h2>Error:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>
