<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('driver');

// Get driver data
$stmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
$stmt->execute([getUserId()]);
$driver = $stmt->fetch();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle File Uploads
    $uploadDir = '../uploads/documents/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $updates = [];
    $params = [];

    // Function to handle single file upload
    function handleUpload($fileInput, $dbColumn, &$updates, &$params, $uploadDir) {
        if (isset($_FILES[$fileInput]) && $_FILES[$fileInput]['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES[$fileInput]['name'], PATHINFO_EXTENSION);
            $filename = uniqid('doc_') . '_' . time() . '.' . $ext;
            $targetPath = $uploadDir . $filename;
            
            if (move_uploaded_file($_FILES[$fileInput]['tmp_name'], $targetPath)) {
                // Save path relative to project root (remove ../)
                $dbPath = 'uploads/documents/' . $filename;
                $updates[] = "$dbColumn = ?";
                $params[] = $dbPath;
            }
        }
    }

    // Process License (prefer Front if both, or handle logic)
    // Currently DB likely has license_photo, so we use license_front
    handleUpload('license_front', 'license_photo', $updates, $params, $uploadDir);
    handleUpload('license_back', 'license_back_photo', $updates, $params, $uploadDir);
    handleUpload('aadhar', 'aadhar_photo', $updates, $params, $uploadDir);

    // Initialize variables to avoid undefined index warnings
    $fullName = $_POST['full_name'] ?? $driver['full_name'];
    $phone = $_POST['phone'] ?? $driver['phone'];

    // Update Profile Info
    $updates[] = "full_name = ?";
    $params[] = $fullName;
    $updates[] = "phone = ?";
    $params[] = $phone;
    
    // Always set status to pending on update
    $updates[] = "verification_status = 'pending'";

    if (!empty($updates)) {
        $sql = "UPDATE drivers SET " . implode(', ', $updates) . " WHERE id = ?";
        $params[] = getUserId();
        
        $stmt = $pdo->prepare($sql);
        try {
            if ($stmt->execute($params)) {
                 $success = 'Profile and documents updated successfully! Admin will verify them shortly.';
            } else {
                 $error = 'Failed to update profile.';
            }
        } catch (PDOException $e) {
            $error = "Error updating profile: " . $e->getMessage();
        }
    } else {
         $success = 'No changes made.';
    }
    
    // Refresh data
    $stmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
    $stmt->execute([getUserId()]);
    $driver = $stmt->fetch();
}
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
        <?php include '../includes/driver_sidebar.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-left">
                    <h1>Edit Profile & Documents</h1>
                    <p>Update your details and verification documents</p>
                </div>
            </header>

            <div class="dashboard-content">
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <div class="row">
                    <!-- Personal Info -->
                    <div class="col-6">
                        <div class="card">
                            <div class="card-header">
                                <h3>Personal Information</h3>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="form-group" style="margin-bottom: 1rem;">
                                        <label>Full Name</label>
                                        <input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($driver['full_name']); ?>" required>
                                    </div>
                                    <div class="form-group" style="margin-bottom: 1rem;">
                                        <label>Email</label>
                                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($driver['email']); ?>" disabled>
                                    </div>
                                    <div class="form-group" style="margin-bottom: 1rem;">
                                        <label>Phone</label>
                                        <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($driver['phone']); ?>" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Update Profile</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Document Upload -->
                    <div class="col-6">
                        <div class="card">
                            <div class="card-header">
                                <h3>Document Verification</h3>
                                <div class="badge badge-<?php 
                                    echo $driver['verification_status'] == 'verified' ? 'success' : 
                                        ($driver['verification_status'] == 'pending' ? 'warning' : 'danger'); 
                                ?>">
                                    <?php echo ucfirst($driver['verification_status']); ?>
                                </div>
                            </div>
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data">
                                    <!-- Hidden Inputs to prevent NULL errors -->
                                    <input type="hidden" name="full_name" value="<?php echo htmlspecialchars($driver['full_name']); ?>">
                                    <input type="hidden" name="phone" value="<?php echo htmlspecialchars($driver['phone']); ?>">

                                    <div class="form-group" style="margin-bottom: 1rem;">
                                        <label>Driving License (Front)</label>
                                        <input type="file" class="form-control" name="license_front" accept="image/*">
                                    </div>
                                    <div class="form-group" style="margin-bottom: 1rem;">
                                        <label>Driving License (Back)</label>
                                        <input type="file" class="form-control" name="license_back" accept="image/*">
                                    </div>
                                    <div class="form-group" style="margin-bottom: 1rem;">
                                        <label>Aadhar Card</label>
                                        <input type="file" class="form-control" name="aadhar" accept="image/*">
                                    </div>
                                    
                                    <?php if ($driver['verification_status'] !== 'verified'): ?>
                                        <button type="submit" class="btn btn-warning" style="width: 100%;">
                                            📤 Upload & Request Verification
                                        </button>
                                        <p style="font-size: 0.8rem; color: var(--gray-600); margin-top: 1rem;">
                                            Note: Once you upload, an admin will review your documents.
                                        </p>
                                    <?php else: ?>
                                        <div class="alert alert-success">
                                            ✅ You are a verified driver.
                                        </div>
                                    <?php endif; ?>
                                </form>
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
