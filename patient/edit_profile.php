<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('patient');

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([getUserId()]);
$user = $stmt->fetch();

// Handle photo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_photo'])) {
    $file = $_FILES['profile_photo'];
    if ($file['size'] > 0) {
        $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
        if (in_array($file['type'], $allowed) && $file['size'] <= MAX_FILE_SIZE) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'user_' . getUserId() . '_' . time() . '.' . $ext;
            $destination = PROFILE_PATH . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $stmt = $pdo->prepare("UPDATE users SET profile_photo = ? WHERE id = ?");
                $stmt->execute([$filename, getUserId()]);
                $user['profile_photo'] = $filename;
                setFlash('success', 'Profile photo updated successfully!');
            }
        } else {
            setFlash('error', 'Invalid file type or size too large (max 5MB)');
        }
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['photo_upload'])) {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $state = sanitize($_POST['state'] ?? '');
    $pincode = sanitize($_POST['pincode'] ?? '');
    $blood_group = sanitize($_POST['blood_group'] ?? '');
    $allergies = sanitize($_POST['allergies'] ?? '');
    $chronic_conditions = sanitize($_POST['chronic_conditions'] ?? '');
    $emergency_contact_1 = sanitize($_POST['emergency_contact_1'] ?? '');
    $emergency_contact_2 = sanitize($_POST['emergency_contact_2'] ?? '');
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET full_name=?, phone=?, address=?, city=?, state=?, pincode=?, 
                               blood_group=?, allergies=?, chronic_conditions=?, emergency_contact_1=?, emergency_contact_2=?
                               WHERE id=?");
        $stmt->execute([$full_name, $phone, $address, $city, $state, $pincode, $blood_group,
                        $allergies, $chronic_conditions, $emergency_contact_1, $emergency_contact_2, getUserId()]);
        
        $success = 'Profile updated successfully!';
        // Refresh user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([getUserId()]);
        $user = $stmt->fetch();
    } catch (PDOException $e) {
        $error = "Update failed. Please try again.";
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - <?php echo SITE_NAME; ?></title>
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
                    <h1>Edit Profile</h1>
                    <p>Update your personal and medical information</p>
                </div>
            </header>

            <div class="dashboard-content">
                <?php if ($flash): ?>
                    <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
                        <?php echo $flash['message']; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-4">
                        <div class="card">
                            <div class="card-body" style="text-align: center;">
                                <img src="../assets/uploads/profiles/<?php echo $user['profile_photo']; ?>" 
                                     alt="Profile" 
                                     style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; margin-bottom: 1rem;"
                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22150%22 height=%22150%22%3E%3Crect fill=%22%232563eb%22 width=%22150%22 height=%22150%22/%3E%3Ctext x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-size=%2260%22 fill=%22white%22%3E<?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>%3C/text%3E%3C/svg%3E'">
                                
                                <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                                <p style="color: var(--gray-600);"><?php echo htmlspecialchars($user['email']); ?></p>
                                
                                <form method="POST" enctype="multipart/form-data" style="margin-top: 1.5rem;">
                                    <input type="file" name="profile_photo" accept="image/*" id="photoInput" style="display: none;">
                                    <label for="photoInput" class="btn btn-outline btn-block" style="cursor: pointer;">
                                        📷 Change Photo
                                    </label>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-8">
                        <form method="POST">
                            <div class="card" style="margin-bottom: 1.5rem;">
                                <div class="card-header">
                                    <h3>Personal Information</h3>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label class="form-label">Full Name *</label>
                                        <input type="text" name="full_name" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label class="form-label">Email</label>
                                                <input type="email" class="form-control" 
                                                       value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label class="form-label">Phone *</label>
                                                <input type="tel" name="phone" class="form-control" 
                                                       value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Address</label>
                                        <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-4">
                                            <div class="form-group">
                                                <label class="form-label">City</label>
                                                <input type="text" name="city" class="form-control" 
                                                       value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="form-group">
                                                <label class="form-label">State</label>
                                                <input type="text" name="state" class="form-control" 
                                                       value="<?php echo htmlspecialchars($user['state'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="form-group">
                                                <label class="form-label">Pincode</label>
                                                <input type="text" name="pincode" class="form-control" 
                                                       value="<?php echo htmlspecialchars($user['pincode'] ?? ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card" style="margin-bottom: 1.5rem;">
                                <div class="card-header">
                                    <h3>Medical Information</h3>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label class="form-label">Blood Group</label>
                                        <select name="blood_group" class="form-control form-select">
                                            <option value="">Select blood group</option>
                                            <?php
                                            $blood_groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                                            foreach ($blood_groups as $bg) {
                                                $selected = ($user['blood_group'] === $bg) ? 'selected' : '';
                                                echo "<option value='$bg' $selected>$bg</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Allergies</label>
                                        <textarea name="allergies" class="form-control" rows="2" 
                                                  placeholder="List any allergies..."><?php echo htmlspecialchars($user['allergies'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Chronic Conditions</label>
                                        <textarea name="chronic_conditions" class="form-control" rows="2" 
                                                  placeholder="List any chronic conditions..."><?php echo htmlspecialchars($user['chronic_conditions'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="card" style="margin-bottom: 1.5rem;">
                                <div class="card-header">
                                    <h3>Emergency Contacts</h3>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label class="form-label">Emergency Contact 1</label>
                                        <input type="tel" name="emergency_contact_1" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['emergency_contact_1'] ?? ''); ?>"
                                               placeholder="10-digit phone number">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Emergency Contact 2</label>
                                        <input type="tel" name="emergency_contact_2" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['emergency_contact_2'] ?? ''); ?>"
                                               placeholder="10-digit phone number">
                                    </div>
                                </div>
                            </div>

                            <div style="display: flex; gap: 1rem;">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    ✓ Save Changes
                                </button>
                                <a href="profile.php" class="btn btn-outline btn-lg">
                                    Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.querySelector('.mobile-menu-btn')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Auto-submit photo upload
        document.getElementById('photoInput')?.addEventListener('change', function() {
            if (this.files.length > 0) {
                this.closest('form').submit();
            }
        });
    </script>
</body>
</html>
