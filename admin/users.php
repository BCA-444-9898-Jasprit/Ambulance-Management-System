<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('admin');

// Get admin data
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([getUserId()]);
$admin = $stmt->fetch();

// Handle Form Submissions (Add/Edit/Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        try {
            if ($_POST['action'] === 'add_user') {
                $fullname = sanitizeInput($_POST['full_name']);
                $email = sanitizeInput($_POST['email']);
                $phone = sanitizeInput($_POST['phone']);
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                
                // Check if email exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    throw new Exception("Email already exists.");
                }

                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password, status) VALUES (?, ?, ?, ?, 'active')");
                if ($stmt->execute([$fullname, $email, $phone, $password])) {
                    $_SESSION['success'] = "New user added successfully.";
                }
            } elseif ($_POST['action'] === 'edit_user') {
                $id = intval($_POST['user_id']);
                $fullname = sanitizeInput($_POST['full_name']);
                $email = sanitizeInput($_POST['email']);
                $phone = sanitizeInput($_POST['phone']);
                $status = $_POST['status'];

                $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, status = ? WHERE id = ?";
                $params = [$fullname, $email, $phone, $status, $id];

                // Update password if provided
                if (!empty($_POST['password'])) {
                    $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, status = ?, password = ? WHERE id = ?";
                    $params = [$fullname, $email, $phone, $status, password_hash($_POST['password'], PASSWORD_DEFAULT), $id];
                }

                $stmt = $pdo->prepare($sql);
                if ($stmt->execute($params)) {
                    $_SESSION['success'] = "User details updated successfully.";
                }
            }
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        header("Location: users.php");
        exit;
    }
}

// Handle Delete
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    $stmt = $pdo->prepare("UPDATE users SET is_deleted = 1, status = 'blocked' WHERE id = ?");
    if ($stmt->execute([$id])) {
        $_SESSION['success'] = "User deleted successfully (soft delete).";
    }
    header("Location: users.php");
    exit;
}

// Fetch Users
$stmt = $pdo->query("SELECT * FROM users WHERE is_deleted = 0 ORDER BY created_at DESC");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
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
            height: 120%;
            opacity: 0.9;
        }
        .img-fluid { max-height: 200px; }
        .btn-add {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            padding: 12px 24px;
            border-radius: 50px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
            transition: transform 0.2s;
            border: none;
            cursor: pointer;
        }
        .btn-add:hover { transform: translateY(-2px); }
        
        /* Modal Styles */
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
        }
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .close-modal {
            position: absolute;
            top: 20px; right: 20px;
            background: none; border: none;
            font-size: 1.5rem; cursor: pointer;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-title"><h1>User Management</h1></div>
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
                        <h1>Manage Patients</h1>
                        <h2 style="font-size: 2.5rem; margin-bottom: 1.5rem; color: #1e293b !important; font-weight: 800; background: none !important; -webkit-text-fill-color: initial !important;">Ready to Save Lives Together?</h2>
                        <button class="btn-add" onclick="openAddModal()">
                            <span>+</span> Add New User
                        </button>
                    </div>
                    <img src="../assets/images/admin/user_hero.png" class="header-illustration" alt="Users">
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
                                <th>#</th>
                                <th>Name</th>
                                <th>Contact</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
                                        <div>
                                            <a href="javascript:void(0)" onclick='viewUser(<?php echo json_encode($user); ?>)' style="color: var(--primary); text-decoration: none; font-weight: 600;">
                                                <?php echo htmlspecialchars($user['full_name']); ?>
                                            </a>
                                            <small style="color: #94a3b8; display: block;">Joined <?php echo date('M d, Y', strtotime($user['created_at'])); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($user['email']); ?></div>
                                    <small style="color: #64748b;"><?php echo htmlspecialchars($user['phone']); ?></small>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $user['status']; ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn-sm btn-primary" onclick='openEditModal(<?php echo json_encode($user); ?>)'>Edit</button>
                                    <a href="users.php?delete_id=<?php echo $user['id']; ?>" class="btn-sm btn-danger" onclick="return confirm('Confirm soft delete?')">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Add User Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeModal('addModal')">&times;</button>
            <h2>Add New User</h2>
            <form method="POST" style="margin-top: 20px;">
                <input type="hidden" name="action" value="add_user">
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
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn-add" style="width: 100%; justify-content: center; margin-top: 20px;">Create User</button>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeModal('editModal')">&times;</button>
            <h2>Edit User</h2>
            <form method="POST" style="margin-top: 20px;">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" name="user_id" id="edit_user_id">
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
                    <label>Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="active">Active</option>
                        <option value="blocked">Blocked</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>New Password (leave blank to keep current)</label>
                    <input type="password" name="password" class="form-control">
                </div>
                <button type="submit" class="btn-add" style="width: 100%; justify-content: center; margin-top: 20px;">Save Changes</button>
            </form>
        </div>
    </div>

    <!-- User Detail Modal (Quick View) -->
    <div id="userDetailModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <button class="close-modal" onclick="closeModal('userDetailModal')">&times;</button>
            <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px solid #e2e8f0;">
                <div id="user_detail_avatar" style="width: 70px; height: 70px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; font-weight: 700;"></div>
                <div>
                    <h2 id="user_detail_name" style="margin: 0; color: #1e293b;"></h2>
                    <p id="user_detail_role" style="margin: 5px 0 0; color: #64748b; font-weight: 500;">Registered Patient</p>
                </div>
                <div style="margin-left: auto; text-align: right;">
                    <span id="user_detail_status_badge" class="badge"></span>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="info-group">
                    <label style="display: block; font-size: 0.8rem; color: #64748b; margin-bottom: 4px;">Email Address</label>
                    <div id="user_detail_email" style="font-weight: 500; color: #1e293b;"></div>
                </div>
                <div class="info-group">
                    <label style="display: block; font-size: 0.8rem; color: #64748b; margin-bottom: 4px;">Phone Number</label>
                    <div id="user_detail_phone" style="font-weight: 500; color: #1e293b;"></div>
                </div>
                <div class="info-group" style="grid-column: span 2;">
                    <label style="display: block; font-size: 0.8rem; color: #64748b; margin-bottom: 4px;">Medical Information</label>
                    <div style="background: #f8fafc; padding: 15px; border-radius: 10px; border: 1px solid #e2e8f0;">
                        <div style="display: flex; gap: 20px; margin-bottom: 10px;">
                            <div>
                                <small style="color: #64748b; display: block;">Blood Group</small>
                                <span id="user_detail_blood" style="font-weight: 600; color: #dc2626;"></span>
                            </div>
                        </div>
                        <div style="margin-bottom: 10px;">
                            <small style="color: #64748b; display: block;">Chronic Conditions</small>
                            <span id="user_detail_conditions" style="font-size: 0.9rem;"></span>
                        </div>
                        <div>
                            <small style="color: #64748b; display: block;">Allergies</small>
                            <span id="user_detail_allergies" style="font-size: 0.9rem;"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top: 30px; display: flex; gap: 10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('userDetailModal')" style="flex: 1; border: none; background: #f1f5f9; color: #1e293b; padding: 12px; border-radius: 8px; cursor: pointer;">Close View</button>
                <button id="user_detail_edit_btn" type="button" class="btn btn-primary" style="flex: 1; background: var(--primary); color: white; border: none; padding: 12px; border-radius: 8px; cursor: pointer;">Edit Patient</button>
            </div>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }
        function openEditModal(user) {
            document.getElementById('edit_user_id').value = user.id;
            document.getElementById('edit_full_name').value = user.full_name;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_phone').value = user.phone;
            document.getElementById('edit_status').value = user.status;
            document.getElementById('editModal').classList.add('active');
        }

        function viewUser(user) {
            // Avatar & Name
            document.getElementById('user_detail_avatar').innerText = user.full_name.charAt(0).toUpperCase();
            document.getElementById('user_detail_name').innerText = user.full_name;
            
            // Basic Info
            document.getElementById('user_detail_email').innerText = user.email;
            document.getElementById('user_detail_phone').innerText = user.phone;
            
            // Medical Info (assuming these fields exist in the user object)
            document.getElementById('user_detail_blood').innerText = user.blood_group || 'Not Specified';
            document.getElementById('user_detail_conditions').innerText = user.chronic_conditions || 'None Reported';
            document.getElementById('user_detail_allergies').innerText = user.allergies || 'None Reported';

            // Status Badge
            const sBadge = document.getElementById('user_detail_status_badge');
            sBadge.innerText = user.status.toUpperCase();
            sBadge.className = 'status-badge status-' + user.status;

            // Edit Link
            document.getElementById('user_detail_edit_btn').onclick = () => {
                closeModal('userDetailModal');
                openEditModal(user);
            };

            document.getElementById('userDetailModal').classList.add('active');
        }

        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }

        <?php if (isset($_GET['view_id'])): ?>
        window.addEventListener('DOMContentLoaded', () => {
            const viewId = <?php echo intval($_GET['view_id']); ?>;
            const users = <?php echo json_encode($users); ?>;
            const target = users.find(u => u.id == viewId);
            if (target) viewUser(target);
        });
        <?php endif; ?>
        // Close on click outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }
    </script>
</body>
</html>
