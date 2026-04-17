<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('patient');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickup_address = sanitize($_POST['pickup_address'] ?? '');
    $hospital_id = intval($_POST['hospital_id'] ?? 0);
    $ambulance_type = sanitize($_POST['ambulance_type'] ?? '');
    $emergency_type = sanitize($_POST['emergency_type'] ?? '');
    $patient_condition = sanitize($_POST['patient_condition'] ?? '');
    $need_oxygen = isset($_POST['need_oxygen']) ? 1 : 0;
    $need_paramedic = isset($_POST['need_paramedic']) ? 1 : 0;
    $need_medicines = isset($_POST['need_medicines']) ? 1 : 0;
    
    // Get selected hospital details
    $dropoff_address = '';
    if ($hospital_id > 0) {
        $stmt = $pdo->prepare("SELECT hospital_name, address FROM hospitals WHERE id = ?");
        $stmt->execute([$hospital_id]);
        $hospital = $stmt->fetch();
        if ($hospital) {
            $dropoff_address = $hospital['hospital_name'] . ', ' . $hospital['address'];
        }
    }
    
    if (empty($pickup_address) || empty($dropoff_address) || empty($ambulance_type)) {
        $error = "Please fill all required fields.";
    } else {
        // Calculate fare (simplified)
        $distance_km = rand(3, 15); // Simulated distance
        $base_fare = BASE_FARE;
        $distance_fare = $distance_km * PER_KM_RATE;
        
        $type_multiplier = MULTIPLIER_BASIC;
        if ($ambulance_type === 'Advanced') $type_multiplier = MULTIPLIER_ADVANCED;
        if ($ambulance_type === 'ICU') $type_multiplier = MULTIPLIER_ICU;
        
        $total_fare = ($base_fare + $distance_fare) * $type_multiplier;
        $commission = $total_fare * COMMISSION_RATE;
        $driver_earning = $total_fare - $commission;
        
        $booking_number = generateBookingNumber();
        
        try {
            $stmt = $pdo->prepare("INSERT INTO bookings (booking_number, user_id, pickup_address, dropoff_address, 
                                    ambulance_type, emergency_type, patient_condition, need_oxygen, need_paramedic, 
                                    need_medicines, distance_km, base_fare, distance_fare, type_multiplier, total_fare, 
                                    commission_amount, driver_earning) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $booking_number, getUserId(), $pickup_address, $dropoff_address, $ambulance_type,
                $emergency_type, $patient_condition, $need_oxygen, $need_paramedic, $need_medicines,
                $distance_km, $base_fare, $distance_fare, $type_multiplier, $total_fare,
                $commission, $driver_earning
            ]);
            
            $booking_id = $pdo->lastInsertId();
            $success = "Booking confirmed! Your booking ID is: <strong>{$booking_number}</strong>. Redirecting to dashboard...";
            $redirect_url = "dashboard.php";
        } catch (PDOException $e) {
            $error = "Booking failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Ambulance - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/patient_nav.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-left">
                    <h1>Book Ambulance</h1>
                    <p>Get emergency medical transport instantly</p>
                </div>
            </header>

            <div class="dashboard-content">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success" style="position: relative;">
                        ✅ <?php echo $success; ?>
                        <script>
                            setTimeout(function() {
                                window.location.href = '<?php echo $redirect_url; ?>';
                            }, 3000);
                        </script>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-8">
                        <div class="card">
                            <div class="card-header">
                                <h3>Booking Details</h3>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="form-group">
                                        <label class="form-label">Pickup Location *</label>
                                        <input type="text" name="pickup_address" class="form-control" 
                                               placeholder="Enter pickup address" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Hospital Destination *</label>
                                        <select name="hospital_id" class="form-control form-select" required>
                                            <option value="">Select Hospital</option>
                                            <?php
                                            $stmt = $pdo->query("SELECT id, hospital_name, address FROM hospitals ORDER BY hospital_name");
                                            while ($h = $stmt->fetch()) {
                                                echo '<option value="' . $h['id'] . '">' . htmlspecialchars($h['hospital_name']) . '</option>';
                                            }
                                            ?>
                                        </select>
                                        <small style="color: var(--gray-600); margin-top: 0.5rem; display: block;">Select the hospital where the patient needs to be taken</small>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Ambulance Type *</label>
                                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem;">
                                            <label class="card" style="cursor: pointer; padding: 1rem; text-align: center;">
                                                <input type="radio" name="ambulance_type" value="Basic" required style="margin-bottom: 0.5rem;">
                                                <div style="font-size: 2rem;">🚑</div>
                                                <strong>Basic</strong>
                                                <p style="font-size: 0.813rem; color: var(--gray-600); margin: 0.5rem 0;">
                                                    1.0x • ₹150 base
                                                </p>
                                            </label>
                                            <label class="card" style="cursor: pointer; padding: 1rem; text-align: center;">
                                                <input type="radio" name="ambulance_type" value="Advanced" style="margin-bottom: 0.5rem;">
                                                <div style="font-size: 2rem;">🚑</div>
                                                <strong>Advanced</strong>
                                                <p style="font-size: 0.813rem; color: var(--gray-600); margin: 0.5rem 0;">
                                                    1.4x • With equipment
                                                </p>
                                            </label>
                                            <label class="card" style="cursor: pointer; padding: 1rem; text-align: center;">
                                                <input type="radio" name="ambulance_type" value="ICU" style="margin-bottom: 0.5rem;">
                                                <div style="font-size: 2rem;">🚑</div>
                                                <strong>ICU Ambulance</strong>
                                                <p style="font-size: 0.813rem; color: var(--gray-600); margin: 0.5rem 0;">
                                                    1.6x • Full ICU setup
                                                </p>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Emergency Type *</label>
                                        <select name="emergency_type" class="form-control form-select" required>
                                            <option value="">Select emergency type</option>
                                            <option value="Accident">Accident</option>
                                            <option value="Cardiac">Cardiac Emergency</option>
                                            <option value="Stroke">Stroke</option>
                                            <option value="Respiratory">Respiratory Distress</option>
                                            <option value="Trauma">Trauma</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Patient Condition</label>
                                        <textarea name="patient_condition" class="form-control" rows="3" 
                                                  placeholder="Describe patient's current condition..."></textarea>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Medical Requirements</label>
                                        <div class="form-check">
                                            <input type="checkbox" id="oxygen" name="need_oxygen" class="form-check-input">
                                            <label for="oxygen">Oxygen Support</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" id="paramedic" name="need_paramedic" class="form-check-input" checked>
                                            <label for="paramedic">Paramedic Assistance</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" id="medicines" name="need_medicines" class="form-check-input">
                                            <label for="medicines">Emergency Medicines</label>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-lg btn-block">
                                        🚑 Confirm Booking
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-4">
                        <div class="card">
                            <div class="card-header">
                                <h3>Estimated Fare</h3>
                            </div>
                            <div class="card-body">
                                <div style="text-align: center; padding: 2rem;">
                                    <div style="font-size: 3rem; color: var(--primary); font-weight: 700;">₹150+</div>
                                    <p style="color: var(--gray-600);">Base fare</p>
                                    <p style="font-size: 0.813rem; color: var(--gray-500); margin-top: 1rem;">
                                        Final fare will be calculated based on distance and ambulance type
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="card" style="margin-top: 1rem;">
                            <div class="card-body">
                                <h4 style="margin-bottom: 1rem;">💡 Tips</h4>
                                <ul style="font-size: 0.875rem; color: var(--gray-700); line-height: 1.8;">
                                    <li>Have patient details ready</li>
                                    <li>Ensure pickup location is accessible</li>
                                    <li>Keep phone nearby for driver contact</li>
                                    <li>Prepare necessary documents</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.querySelector('.mobile-menu-btn')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>
