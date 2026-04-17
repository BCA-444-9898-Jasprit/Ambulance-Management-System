<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('admin');

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_ambulance') {
        $vehicle_number = trim($_POST['vehicle_number']);
        $vehicle_model = trim($_POST['vehicle_model']);
        $vehicle_year = intval($_POST['vehicle_year']);
        $ambulance_type = $_POST['ambulance_type'];
        $driver_id = !empty($_POST['driver_id']) ? intval($_POST['driver_id']) : null;
        
        $has_oxygen = isset($_POST['has_oxygen']) ? 1 : 0;
        $has_ventilator = isset($_POST['has_ventilator']) ? 1 : 0;
        $has_defibrillator = isset($_POST['has_defibrillator']) ? 1 : 0;
        $has_cardiac_monitor = isset($_POST['has_cardiac_monitor']) ? 1 : 0;
        $has_paramedic = isset($_POST['has_paramedic']) ? 1 : 0;
        
        try {
            $stmt = $pdo->prepare("INSERT INTO ambulances (driver_id, vehicle_number, vehicle_model, vehicle_year, ambulance_type, has_oxygen, has_ventilator, has_defibrillator, has_cardiac_monitor, has_paramedic, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')");
            $stmt->execute([$driver_id, $vehicle_number, $vehicle_model, $vehicle_year, $ambulance_type, $has_oxygen, $has_ventilator, $has_defibrillator, $has_cardiac_monitor, $has_paramedic]);
            $success = 'Ambulance added successfully!';
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $error = 'Vehicle number already exists!';
            } else {
                $error = 'Error adding ambulance: ' . $e->getMessage();
            }
        }
    }
    
    if ($action === 'edit_ambulance') {
        $id = intval($_POST['ambulance_id']);
        $vehicle_number = trim($_POST['vehicle_number']);
        $vehicle_model = trim($_POST['vehicle_model']);
        $vehicle_year = intval($_POST['vehicle_year']);
        $ambulance_type = $_POST['ambulance_type'];
        $driver_id = !empty($_POST['driver_id']) ? intval($_POST['driver_id']) : null;
        $status = $_POST['status'];
        
        $has_oxygen = isset($_POST['has_oxygen']) ? 1 : 0;
        $has_ventilator = isset($_POST['has_ventilator']) ? 1 : 0;
        $has_defibrillator = isset($_POST['has_defibrillator']) ? 1 : 0;
        $has_cardiac_monitor = isset($_POST['has_cardiac_monitor']) ? 1 : 0;
        $has_paramedic = isset($_POST['has_paramedic']) ? 1 : 0;
        
        try {
            $stmt = $pdo->prepare("UPDATE ambulances SET driver_id = ?, vehicle_number = ?, vehicle_model = ?, vehicle_year = ?, ambulance_type = ?, has_oxygen = ?, has_ventilator = ?, has_defibrillator = ?, has_cardiac_monitor = ?, has_paramedic = ?, status = ? WHERE id = ?");
            $stmt->execute([$driver_id, $vehicle_number, $vehicle_model, $vehicle_year, $ambulance_type, $has_oxygen, $has_ventilator, $has_defibrillator, $has_cardiac_monitor, $has_paramedic, $status, $id]);
            $success = 'Ambulance updated successfully!';
        } catch (PDOException $e) {
            $error = 'Error updating ambulance: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete_ambulance') {
        $id = intval($_POST['ambulance_id']);
        try {
            $stmt = $pdo->prepare("DELETE FROM ambulances WHERE id = ?");
            $stmt->execute([$id]);
            $success = 'Ambulance deleted successfully!';
        } catch (PDOException $e) {
            $error = 'Error deleting ambulance: ' . $e->getMessage();
        }
    }
}

// Fetch all ambulances with driver info
$ambulances = $pdo->query("SELECT a.*, d.full_name as driver_name FROM ambulances a LEFT JOIN drivers d ON a.driver_id = d.id ORDER BY a.created_at DESC")->fetchAll();

// Fetch available drivers for dropdown
$available_drivers = $pdo->query("SELECT id, full_name FROM drivers WHERE verification_status = 'verified' AND status = 'active' ORDER BY full_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ambulance Management - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        :root {
            --primary: #dc2626;
            --primary-dark: #b91c1c;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
        }
        .header-card {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            color: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        .header-card h2 { margin: 0; font-size: 1.8rem; color: white; }
        .header-card p { margin: 5px 0 0; opacity: 0.8; }
        .header-card .hero-img {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            height: 140%;
            opacity: 0.7;
        }
        .btn-add {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            z-index: 10;
            position: relative;
        }
        .btn-add:hover { background: var(--primary-dark); }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        .data-table th {
            background: #f8fafc;
            font-weight: 600;
            color: #64748b;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .data-table tbody tr:hover { background: #f8fafc; }
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        .badge-info { background: #dbeafe; color: #1e40af; }
        .type-badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .type-Basic { background: #e0f2fe; color: #0369a1; }
        .type-Advanced { background: #fef3c7; color: #92400e; }
        .type-ICU { background: #fee2e2; color: #991b1b; }
        .action-btn {
            padding: 6px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 500;
            margin-right: 5px;
        }
        .btn-edit { background: #dbeafe; color: #1d4ed8; }
        .btn-delete { background: #fee2e2; color: #dc2626; }
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 30px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }
        .modal-content h2 { margin-bottom: 20px; color: #1e293b; }
        .close-modal {
            position: absolute;
            top: 15px;
            right: 20px;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #64748b;
        }
        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #374151;
        }
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
        }
        .checkbox-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 10px;
        }
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .checkbox-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
        }
        .equipment-icons { display: flex; gap: 8px; flex-wrap: wrap; }
        .equip-icon {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }
        .equip-yes { background: #d1fae5; }
        .equip-no { background: #f1f5f9; opacity: 0.5; }
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert-success { background: #d1fae5; color: #065f46; }
        .alert-danger { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-left">
                    <h1>Ambulance Management</h1>
                    <p>Manage your fleet of ambulances</p>
                </div>
            </header>

            <div class="dashboard-content">
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="header-card">
                    <div>
                        <h2>🚑 Fleet Overview</h2>
                        <p><?php echo count($ambulances); ?> ambulances in your fleet</p>
                    </div>
                    <button class="btn-add" onclick="openAddModal()">+ Add New Ambulance</button>
                </div>

                <div class="card">
                    <div class="card-body" style="padding: 0;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Vehicle</th>
                                    <th>Type</th>
                                    <th>Driver</th>
                                    <th>Equipment</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ambulances as $amb): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($amb['vehicle_number']); ?></strong>
                                            <div style="font-size: 0.8rem; color: #64748b;">
                                                <?php echo htmlspecialchars($amb['vehicle_model'] ?? 'N/A'); ?> 
                                                <?php echo $amb['vehicle_year'] ? "({$amb['vehicle_year']})" : ''; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="type-badge type-<?php echo $amb['ambulance_type']; ?>">
                                                <?php echo $amb['ambulance_type']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($amb['driver_name'] ?? 'Unassigned'); ?></td>
                                        <td>
                                            <div class="equipment-icons">
                                                <span class="equip-icon <?php echo $amb['has_oxygen'] ? 'equip-yes' : 'equip-no'; ?>" title="Oxygen">O₂</span>
                                                <span class="equip-icon <?php echo $amb['has_ventilator'] ? 'equip-yes' : 'equip-no'; ?>" title="Ventilator">🫁</span>
                                                <span class="equip-icon <?php echo $amb['has_defibrillator'] ? 'equip-yes' : 'equip-no'; ?>" title="Defibrillator">⚡</span>
                                                <span class="equip-icon <?php echo $amb['has_cardiac_monitor'] ? 'equip-yes' : 'equip-no'; ?>" title="Cardiac Monitor">💓</span>
                                                <span class="equip-icon <?php echo $amb['has_paramedic'] ? 'equip-yes' : 'equip-no'; ?>" title="Paramedic">👨‍⚕️</span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php
                                            $status_class = 'badge-info';
                                            if ($amb['status'] === 'available') $status_class = 'badge-success';
                                            elseif ($amb['status'] === 'on_ride') $status_class = 'badge-warning';
                                            elseif ($amb['status'] === 'maintenance') $status_class = 'badge-danger';
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $amb['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="action-btn btn-edit" onclick='openEditModal(<?php echo json_encode($amb); ?>)'>Edit</button>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this ambulance?');">
                                                <input type="hidden" name="action" value="delete_ambulance">
                                                <input type="hidden" name="ambulance_id" value="<?php echo $amb['id']; ?>">
                                                <button type="submit" class="action-btn btn-delete">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($ambulances)): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 40px; color: #64748b;">
                                            No ambulances found. Add your first ambulance!
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Ambulance Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeModal('addModal')">&times;</button>
            <h2>Add New Ambulance</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_ambulance">
                <div class="form-group">
                    <label>Vehicle Number *</label>
                    <input type="text" name="vehicle_number" class="form-control" placeholder="e.g., BR01AB1234" required>
                </div>
                <div class="form-group">
                    <label>Vehicle Model</label>
                    <input type="text" name="vehicle_model" class="form-control" placeholder="e.g., Force Traveller">
                </div>
                <div class="form-group">
                    <label>Year</label>
                    <input type="number" name="vehicle_year" class="form-control" min="2000" max="2030" placeholder="2024">
                </div>
                <div class="form-group">
                    <label>Ambulance Type *</label>
                    <select name="ambulance_type" class="form-control" required>
                        <option value="Basic">Basic</option>
                        <option value="Advanced">Advanced</option>
                        <option value="ICU">ICU</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assign Driver</label>
                    <select name="driver_id" class="form-control">
                        <option value="">-- Unassigned --</option>
                        <?php foreach ($available_drivers as $driver): ?>
                            <option value="<?php echo $driver['id']; ?>"><?php echo htmlspecialchars($driver['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Equipment Available</label>
                    <div class="checkbox-group">
                        <label class="checkbox-item"><input type="checkbox" name="has_oxygen" checked> Oxygen</label>
                        <label class="checkbox-item"><input type="checkbox" name="has_ventilator"> Ventilator</label>
                        <label class="checkbox-item"><input type="checkbox" name="has_defibrillator"> Defibrillator</label>
                        <label class="checkbox-item"><input type="checkbox" name="has_cardiac_monitor"> Cardiac Monitor</label>
                        <label class="checkbox-item"><input type="checkbox" name="has_paramedic" checked> Paramedic</label>
                    </div>
                </div>
                <button type="submit" class="btn-add" style="width: 100%; justify-content: center; margin-top: 20px;">Add Ambulance</button>
            </form>
        </div>
    </div>

    <!-- Edit Ambulance Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeModal('editModal')">&times;</button>
            <h2>Edit Ambulance</h2>
            <form method="POST">
                <input type="hidden" name="action" value="edit_ambulance">
                <input type="hidden" name="ambulance_id" id="edit_id">
                <div class="form-group">
                    <label>Vehicle Number *</label>
                    <input type="text" name="vehicle_number" id="edit_vehicle_number" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Vehicle Model</label>
                    <input type="text" name="vehicle_model" id="edit_vehicle_model" class="form-control">
                </div>
                <div class="form-group">
                    <label>Year</label>
                    <input type="number" name="vehicle_year" id="edit_vehicle_year" class="form-control" min="2000" max="2030">
                </div>
                <div class="form-group">
                    <label>Ambulance Type *</label>
                    <select name="ambulance_type" id="edit_ambulance_type" class="form-control" required>
                        <option value="Basic">Basic</option>
                        <option value="Advanced">Advanced</option>
                        <option value="ICU">ICU</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assign Driver</label>
                    <select name="driver_id" id="edit_driver_id" class="form-control">
                        <option value="">-- Unassigned --</option>
                        <?php foreach ($available_drivers as $driver): ?>
                            <option value="<?php echo $driver['id']; ?>"><?php echo htmlspecialchars($driver['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="available">Available</option>
                        <option value="on_ride">On Ride</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Equipment Available</label>
                    <div class="checkbox-group">
                        <label class="checkbox-item"><input type="checkbox" name="has_oxygen" id="edit_has_oxygen"> Oxygen</label>
                        <label class="checkbox-item"><input type="checkbox" name="has_ventilator" id="edit_has_ventilator"> Ventilator</label>
                        <label class="checkbox-item"><input type="checkbox" name="has_defibrillator" id="edit_has_defibrillator"> Defibrillator</label>
                        <label class="checkbox-item"><input type="checkbox" name="has_cardiac_monitor" id="edit_has_cardiac_monitor"> Cardiac Monitor</label>
                        <label class="checkbox-item"><input type="checkbox" name="has_paramedic" id="edit_has_paramedic"> Paramedic</label>
                    </div>
                </div>
                <button type="submit" class="btn-add" style="width: 100%; justify-content: center; margin-top: 20px;">Save Changes</button>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }
        
        function openEditModal(amb) {
            document.getElementById('edit_id').value = amb.id;
            document.getElementById('edit_vehicle_number').value = amb.vehicle_number;
            document.getElementById('edit_vehicle_model').value = amb.vehicle_model || '';
            document.getElementById('edit_vehicle_year').value = amb.vehicle_year || '';
            document.getElementById('edit_ambulance_type').value = amb.ambulance_type;
            document.getElementById('edit_driver_id').value = amb.driver_id || '';
            document.getElementById('edit_status').value = amb.status;
            
            document.getElementById('edit_has_oxygen').checked = amb.has_oxygen == 1;
            document.getElementById('edit_has_ventilator').checked = amb.has_ventilator == 1;
            document.getElementById('edit_has_defibrillator').checked = amb.has_defibrillator == 1;
            document.getElementById('edit_has_cardiac_monitor').checked = amb.has_cardiac_monitor == 1;
            document.getElementById('edit_has_paramedic').checked = amb.has_paramedic == 1;
            
            document.getElementById('editModal').classList.add('active');
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        
        window.onclick = function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('active');
            }
        }
        
        document.querySelector('.mobile-menu-btn')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>
