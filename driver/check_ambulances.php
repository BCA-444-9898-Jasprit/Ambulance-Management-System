<?php
require_once '../config/config.php';
require_once '../config/database.php';

try {
    // Check if ambulances exist
    $stmt = $pdo->query("SELECT COUNT(*) FROM ambulances");
    $count = $stmt->fetchColumn();
    
    echo "Current ambulances in database: $count<br><br>";
    
    if ($count == 0) {
        echo "No ambulances found! Creating 50 test ambulances...<br>";
        
        // Create 50 test ambulances with varied types
        $types = ['Basic', 'Advanced', 'ICU'];
        for ($i = 1; $i <= 50; $i++) {
            $type = $types[($i - 1) % 3]; // Cycle through types
            $vehicle_num = "PB-" . str_pad($i, 2, '0', STR_PAD_LEFT) . "-AB-" . rand(1000, 9999);
            
            $stmt = $pdo->prepare("INSERT INTO ambulances (vehicle_number, ambulance_type, status) VALUES (?, ?, 'available')");
            $stmt->execute([$vehicle_num, $type]);
            
            if ($i % 10 == 0) {
                echo "Created $i ambulances...<br>";
            }
        }
        
        echo "<br><strong>✅ Created 50 test ambulances successfully!</strong><br>";
    } else {
        echo "Ambulances already exist. Listing them:<br><br>";
        $stmt = $pdo->query("SELECT id, vehicle_number, ambulance_type, driver_id, status FROM ambulances");
        $ambulances = $stmt->fetchAll();
        
        echo "<table border='1' style='border-collapse: collapse; margin-top: 10px;'>";
        echo "<tr><th>ID</th><th>Vehicle Number</th><th>Type</th><th>Driver ID</th><th>Status</th></tr>";
        foreach ($ambulances as $amb) {
            echo "<tr>";
            echo "<td>{$amb['id']}</td>";
            echo "<td>{$amb['vehicle_number']}</td>";
            echo "<td>{$amb['ambulance_type']}</td>";
            echo "<td>" . ($amb['driver_id'] ?? 'Unassigned') . "</td>";
            echo "<td>{$amb['status']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<br><br><a href='dashboard.php'>Go to Driver Dashboard</a>";
    
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage();
}
?>
