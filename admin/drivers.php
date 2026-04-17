<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('admin');

// Get admin data
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([getUserId()]);
$admin = $stmt->fetch();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        try {
            if ($_POST['action'] === 'add_driver') {
                $fullname = sanitizeInput($_POST['full_name']);
                $email = sanitizeInput($_POST['email']);
                $phone = sanitizeInput($_POST['phone']);
                $license = sanitizeInput($_POST['license_number']);
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                
                // Check email/license
                $stmt = $pdo->prepare("SELECT id FROM drivers WHERE email = ? OR license_number = ?");
                $stmt->execute([$email, $license]);
                if ($stmt->fetch()) {
                    throw new Exception("Email or License Number already exists.");
                }

                $stmt = $pdo->prepare("INSERT INTO drivers (full_name, email, phone, license_number, password, status, verification_status) VALUES (?, ?, ?, ?, ?, 'active', 'verified')");
                if ($stmt->execute([$fullname, $email, $phone, $license, $password])) {
                    $_SESSION['success'] = "New driver added successfully.";
                }
            } elseif ($_POST['action'] === 'edit_driver') {
                $id = intval($_POST['driver_id']);
                $fullname = sanitizeInput($_POST['full_name']);
                $email = sanitizeInput($_POST['email']);
                $phone = sanitizeInput($_POST['phone']);
                $license = sanitizeInput($_POST['license_number']);
                $status = $_POST['status'];
                $verify = $_POST['verification_status'];

                $sql = "UPDATE drivers SET full_name = ?, email = ?, phone = ?, license_number = ?, status = ?, verification_status = ? WHERE id = ?";
                $params = [$fullname, $email, $phone, $license, $status, $verify, $id];

                if (!empty($_POST['password'])) {
                    $sql = "UPDATE drivers SET full_name = ?, email = ?, phone = ?, license_number = ?, status = ?, verification_status = ?, password = ? WHERE id = ?";
                    $params = [$fullname, $email, $phone, $license, $status, $verify, password_hash($_POST['password'], PASSWORD_DEFAULT), $id];
                }

                $stmt = $pdo->prepare($sql);
                if ($stmt->execute($params)) {
                    $_SESSION['success'] = "Driver details updated successfully.";
                }
            }
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        header("Location: drivers.php");
        exit;
    }
}

// Handle Delete/Verify
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    if ($action === 'delete') {
        $stmt = $pdo->prepare("UPDATE drivers SET is_deleted = 1, status = 'inactive' WHERE id = ?");
        if ($stmt->execute([$id])) $_SESSION['success'] = "Driver deleted successfully.";
    } elseif ($action === 'verify') {
        $stmt = $pdo->prepare("UPDATE drivers SET verification_status = 'verified', status = 'active' WHERE id = ?");
        if ($stmt->execute([$id])) $_SESSION['success'] = "Driver verified successfully.";
    }
    header("Location: drivers.php");
    exit;
}

$drivers = $pdo->query("SELECT * FROM drivers WHERE is_deleted = 0 ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Management - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        /* Reuse styles from users.php, slightly adjusted */
        .page-header-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }
        .header-content { z-index: 2; position: relative; }
        .header-illustration {
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            height: 140%;
            opacity: 0.9;
        }
        .btn-add {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            padding: 12px 24px;
            border-radius: 50px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: transform 0.2s;
        }
        .btn-add:hover { transform: translateY(-2px); }
        
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            position: relative;
            animation: slideUp 0.3s ease;
            max-height: 90vh;
            overflow-y: auto;
        }
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .close-modal {
            position: absolute;
            top: 20px; right: 20px;
            background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #64748b;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-title"><h1>Driver Management</h1></div>
                <div class="header-user">
                    <div class="user-profile">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($admin['full_name'], 0, 1)); ?>
                        </div>
                        <div class="user-info">
                            <div class="user-name"><?php echo htmlspecialchars($admin['full_name']); ?></div>
                            <div class="user-role"><?php echo ucfirst($admin['role']); ?></div>
                        </div>
                    </div>
                </div>
            </header>

            <div class="content-wrapper">
                <div class="page-header-card">
                    <div class="header-content">
                        <h1>Manage Fleet</h1>
                        <p style="color: #64748b; margin-top: 10px;">Oversee ambulance drivers, verifications, and earnings.</p>
                        <button class="btn-add" onclick="openAddModal()">
                            <span>+</span> Add New Driver
                        </button>
                    </div>
                    <img src="../assets/images/admin/driver_hero.png" class="header-illustration" alt="Drivers">
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <div class="table-container card">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Driver Details</th>
                                <th>License Info</th>
                                <th>Status</th>
                                <th>Earnings</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($drivers as $driver): ?>
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar" style="background: #ef4444;"><?php echo strtoupper(substr($driver['full_name'], 0, 1)); ?></div>
                                        <div>
                                            <div style="font-weight: 600;">
                                                <a href="javascript:void(0)" onclick='viewDriver(<?php echo json_encode($driver); ?>)' style="color: #1e293b; text-decoration: none; cursor: pointer;" onmouseover="this.style.color='#dc2626'" onmouseout="this.style.color='#1e293b'">
                                                    <?php echo htmlspecialchars($driver['full_name']); ?>
                                                </a>
                                            </div>
                                            <small style="color: #64748b;"><?php echo htmlspecialchars($driver['phone']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 500; font-family: monospace;"><?php echo htmlspecialchars($driver['license_number']); ?></div>
                                    <small><?php echo htmlspecialchars($driver['email']); ?></small>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $driver['verification_status']; ?>" style="margin-bottom: 5px; display: inline-block;">
                                        <?php echo ucfirst($driver['verification_status']); ?>
                                    </span><br>
                                    <small class="status-<?php echo $driver['status']; ?>"><?php echo ucfirst($driver['status']); ?></small>
                                </td>
                                <td style="font-weight: 600; color: #16a34a;">₹<?php echo number_format($driver['total_earnings'], 2); ?></td>
                                <td>
                                    <?php if ($driver['verification_status'] === 'pending'): ?>
                                        <a href="drivers.php?action=verify&id=<?php echo $driver['id']; ?>" class="btn-sm btn-success">Verify</a>
                                    <?php endif; ?>
                                    <button class="btn-sm btn-primary" onclick='openEditModal(<?php echo json_encode($driver); ?>)'>Edit</button>
                                    <a href="drivers.php?action=delete&id=<?php echo $driver['id']; ?>" class="btn-sm btn-danger" onclick="return confirm('Soft delete?')">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Driver Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeModal('addModal')">&times;</button>
            <h2>Add New Driver</h2>
            <form method="POST" style="margin-top: 20px;">
                <input type="hidden" name="action" value="add_driver">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>License Number</label>
                    <input type="text" name="license_number" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn-add" style="width: 100%; justify-content: center; margin-top: 20px;">Create Driver</button>
            </form>
        </div>
    </div>

    <!-- Edit Driver Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeModal('editModal')">&times;</button>
            <h2>Edit Driver</h2>
            <form method="POST" style="margin-top: 20px;">
                <input type="hidden" name="action" value="edit_driver">
                <input type="hidden" name="driver_id" id="edit_driver_id">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" id="edit_phone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>License Number</label>
                    <input type="text" name="license_number" id="edit_license" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Verification Status</label>
                    <select name="verification_status" id="edit_verification" class="form-control">
                        <option value="pending">Pending</option>
                        <option value="verified">Verified</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Account Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>New Password (leave blank to keep current)</label>
                    <input type="password" name="password" class="form-control">
                </div>
                <div class="form-group" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                    <label style="font-weight: 700; color: #1e293b;">Verification Documents</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-top: 10px;">
                        <div id="license_preview_container">
                            <label style="font-size: 0.8rem; color: #64748b;">License (Front)</label>
                            <div id="license_photo_display" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; height: 120px; background: #f8fafc; display: flex; align-items: center; justify-content: center; cursor: pointer;" onclick="viewFullImage('license')">
                                <span style="color: #94a3b8; font-size: 0.8rem;">No Photo</span>
                            </div>
                        </div>
                        <div id="license_back_preview_container">
                            <label style="font-size: 0.8rem; color: #64748b;">License (Back)</label>
                            <div id="license_back_photo_display" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; height: 120px; background: #f8fafc; display: flex; align-items: center; justify-content: center; cursor: pointer;" onclick="viewFullImage('license_back')">
                                <span style="color: #94a3b8; font-size: 0.8rem;">No Photo</span>
                            </div>
                        </div>
                        <div id="aadhar_preview_container">
                            <label style="font-size: 0.8rem; color: #64748b;">Aadhar Card</label>
                            <div id="aadhar_photo_display" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; height: 120px; background: #f8fafc; display: flex; align-items: center; justify-content: center; cursor: pointer;" onclick="viewFullImage('aadhar')">
                                <span style="color: #94a3b8; font-size: 0.8rem;">No Photo</span>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn-add" style="width: 100%; justify-content: center; margin-top: 20px;">Save Changes</button>
            </form>
        </div>
    </div>

    <!-- Full Image Viewer Modal -->
    <div id="imageViewer" class="modal" style="background: rgba(0,0,0,0.9);">
        <div style="max-width: 90%; max-height: 90%;">
            <button class="close-modal" onclick="closeModal('imageViewer')" style="color: white; top: 10px; right: 10px;">&times;</button>
            <img id="fullSizeImage" src="" style="width: 100%; height: auto; border-radius: 10px; box-shadow: 0 0 50px rgba(0,0,0,0.5);">
        </div>
    </div>

    <!-- Driver Detail Modal (Quick View) -->
    <div id="detailModal" class="modal">
        <div class="modal-content" style="max-width: 700px;">
            <button class="close-modal" onclick="closeModal('detailModal')">&times;</button>
            <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px solid #e2e8f0;">
                <div id="detail_avatar" style="width: 80px; height: 80px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 700;"></div>
                <div>
                    <h2 id="detail_name" style="margin: 0; color: #1e293b;"></h2>
                    <p id="detail_role" style="margin: 5px 0 0; color: #64748b; font-weight: 500;">Ambulance Driver</p>
                </div>
                <div style="margin-left: auto; text-align: right;">
                    <span id="detail_verification_badge" class="badge"></span>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
                <div class="info-section">
                    <h3 style="font-size: 0.9rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px;">Contact Information</h3>
                    <div style="margin-bottom: 12px;">
                        <label style="display: block; font-size: 0.8rem; color: #64748b;">Email Address</label>
                        <span id="detail_email" style="font-weight: 500; color: #1e293b;"></span>
                    </div>
                    <div style="margin-bottom: 12px;">
                        <label style="display: block; font-size: 0.8rem; color: #64748b;">Phone Number</label>
                        <span id="detail_phone" style="font-weight: 500; color: #1e293b;"></span>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: #64748b;">License Number</label>
                        <span id="detail_license" style="font-weight: 500; color: #1e293b;"></span>
                    </div>
                </div>

                <div class="info-section">
                    <h3 style="font-size: 0.9rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px;">Performance Summary</h3>
                    <div style="display: flex; gap: 15px; margin-bottom: 15px;">
                        <div style="flex: 1; background: #f8fafc; padding: 10px; border-radius: 10px; text-align: center;">
                            <label style="display: block; font-size: 0.7rem; color: #64748b;">Total Rides</label>
                            <span id="detail_rides" style="font-weight: 700; color: #1e293b; font-size: 1.2rem;"></span>
                        </div>
                        <div style="flex: 1; background: #f8fafc; padding: 10px; border-radius: 10px; text-align: center;">
                            <label style="display: block; font-size: 0.7rem; color: #64748b;">Earnings</label>
                            <span id="detail_earnings" style="font-weight: 700; color: var(--primary); font-size: 1.2rem;"></span>
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: #64748b;">Account Status</label>
                        <span id="detail_status_badge" class="badge"></span>
                    </div>
                </div>
            </div>

            <div style="margin-top: 25px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                <h3 style="font-size: 0.9rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px;">Verification Documents</h3>
                <div style="display: flex; gap: 15px;">
                    <div onclick="viewFullImage('license')" style="flex: 1; cursor: pointer;">
                        <label style="display: block; font-size: 0.75rem; color: #64748b; margin-bottom: 5px;">License (Front)</label>
                        <div id="detail_license_preview" style="height: 100px; background: #f1f5f9; border-radius: 8px; overflow: hidden; display: flex; align-items: center; justify-content: center;"></div>
                    </div>
                    <div onclick="viewFullImage('license_back')" style="flex: 1; cursor: pointer;">
                        <label style="display: block; font-size: 0.75rem; color: #64748b; margin-bottom: 5px;">License (Back)</label>
                        <div id="detail_license_back_preview" style="height: 100px; background: #f1f5f9; border-radius: 8px; overflow: hidden; display: flex; align-items: center; justify-content: center;"></div>
                    </div>
                    <div onclick="viewFullImage('aadhar')" style="flex: 1; cursor: pointer;">
                        <label style="display: block; font-size: 0.75rem; color: #64748b; margin-bottom: 5px;">Aadhar Card</label>
                        <div id="detail_aadhar_preview" style="height: 100px; background: #f1f5f9; border-radius: 8px; overflow: hidden; display: flex; align-items: center; justify-content: center;"></div>
                    </div>
                </div>
            </div>
            
            <div style="margin-top: 30px; display: flex; gap: 10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('detailModal')" style="flex: 1; justify-content: center; background: #f1f5f9; color: #1e293b; border: none; padding: 12px; border-radius: 8px; cursor: pointer;">Close View</button>
                <button id="detail_edit_btn" type="button" class="btn btn-primary" style="flex: 1; justify-content: center; background: var(--primary); color: white; border: none; padding: 12px; border-radius: 8px; cursor: pointer;">Edit Driver Profile</button>
            </div>
        </div>
    </div>

    <script>
        let currentDriverDocs = {};

        function openAddModal() { document.getElementById('addModal').classList.add('active'); }
        
        function viewDriver(driver) {
            currentDriverDocs = {
                license: driver.license_photo,
                license_back: driver.license_back_photo,
                aadhar: driver.aadhar_photo
            };

            // Avatar & Basic Info
            document.getElementById('detail_avatar').innerText = driver.full_name.charAt(0).toUpperCase();
            document.getElementById('detail_name').innerText = driver.full_name;
            document.getElementById('detail_email').innerText = driver.email;
            document.getElementById('detail_phone').innerText = driver.phone;
            document.getElementById('detail_license').innerText = driver.license_number;
            document.getElementById('detail_rides').innerText = driver.total_rides || 0;
            document.getElementById('detail_earnings').innerText = '₹' + parseFloat(driver.total_earnings || 0).toLocaleString();

            // Status Badges
            const vBadge = document.getElementById('detail_verification_badge');
            vBadge.innerText = driver.verification_status.toUpperCase();
            vBadge.className = 'badge badge-' + (driver.verification_status === 'verified' ? 'success' : (driver.verification_status === 'pending' ? 'warning' : 'danger'));

            const sBadge = document.getElementById('detail_status_badge');
            sBadge.innerText = driver.status.toUpperCase();
            sBadge.className = 'badge badge-' + (driver.status === 'active' ? 'success' : 'danger');

            // Previews
            updateDetailPreview('license', driver.license_photo);
            updateDetailPreview('license_back', driver.license_back_photo);
            updateDetailPreview('aadhar', driver.aadhar_photo);

            // Action Button
            document.getElementById('detail_edit_btn').onclick = () => {
                closeModal('detailModal');
                openEditModal(driver);
            };

            document.getElementById('detailModal').classList.add('active');
        }

        function updateDetailPreview(type, path) {
            const display = document.getElementById('detail_' + type + '_preview');
            if (path) {
                display.innerHTML = `<img src="../${path}" style="width: 100%; height: 100%; object-fit: cover;">`;
            } else {
                display.innerHTML = '<span style="color: #94a3b8; font-size: 0.7rem;">No Document</span>';
            }
        }
        
        function openEditModal(driver) {
            currentDriverDocs = {
                license: driver.license_photo,
                license_back: driver.license_back_photo,
                aadhar: driver.aadhar_photo
            };

            document.getElementById('edit_driver_id').value = driver.id;
            document.getElementById('edit_full_name').value = driver.full_name;
            document.getElementById('edit_email').value = driver.email;
            document.getElementById('edit_phone').value = driver.phone;
            document.getElementById('edit_license').value = driver.license_number;
            document.getElementById('edit_verification').value = driver.verification_status;
            document.getElementById('edit_status').value = driver.status;

            // Previews
            updateDocPreview('license', driver.license_photo);
            updateDocPreview('license_back', driver.license_back_photo);
            updateDocPreview('aadhar', driver.aadhar_photo);

            document.getElementById('editModal').classList.add('active');
        }

        function updateDocPreview(type, path) {
            const display = document.getElementById(type + '_photo_display');
            if (path) {
                // Assuming path is relative to root or in uploads folder
                const fullPath = '../' + path; 
                display.innerHTML = `<img src="${fullPath}" style="width: 100%; height: 100%; object-fit: cover;">`;
            } else {
                display.innerHTML = '<span style="color: #94a3b8; font-size: 0.8rem;">No Photo</span>';
            }
        }

        function viewFullImage(type) {
            const path = currentDriverDocs[type];
            if (path) {
                document.getElementById('fullSizeImage').src = '../' + path;
                document.getElementById('imageViewer').classList.add('active');
            }
        }

        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }

        <?php if (isset($_GET['view_id'])): ?>
        window.addEventListener('DOMContentLoaded', () => {
            const viewId = <?php echo intval($_GET['view_id']); ?>;
            const drivers = <?php echo json_encode($drivers); ?>;
            const target = drivers.find(d => d.id == viewId);
            if (target) viewDriver(target);
        });
        <?php endif; ?>
        window.onclick = function(e) { if(e.target.classList.contains('modal')) e.target.classList.remove('active'); }
    </script>
</body>
</html>
