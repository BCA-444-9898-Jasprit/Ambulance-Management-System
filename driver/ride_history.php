<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('driver');

// Get bookings
$stmt = $pdo->prepare("
    SELECT b.*, u.full_name as patient_name 
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    WHERE b.driver_id = ? AND b.status = 'completed' 
    ORDER BY b.created_at DESC
");
$stmt->execute([getUserId()]);
$history = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ride History - <?php echo SITE_NAME; ?></title>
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
                    <h1>Ride History</h1>
                    <p>All your completed rides</p>
                </div>
            </header>

    <style>
        .neu-card {
            background: #ffffff;
            border-radius: 20px;
            /* Neuromorphic soft shadow */
            box-shadow: 10px 10px 20px #d1d9e6, -10px -10px 20px #ffffff;
            padding: 25px;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.6);
        }

        .neu-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 15px; /* Spacing between rows */
            margin-top: -15px;
        }

        .neu-table thead th {
            color: #64748b;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 0 20px 10px 20px;
            text-align: left;
            border: none;
        }

        .neu-table tbody tr {
            background: #ffffff;
            box-shadow: 5px 5px 10px #f1f5f9, -5px -5px 10px #ffffff;
            transition: transform 0.2s, box-shadow 0.2s;
            border-radius: 15px; /* Rounded rows */
        }

        .neu-table tbody tr:hover {
            transform: translateY(-2px);
            box-shadow: 8px 8px 15px #e2e8f0;
        }

        .neu-table td {
            padding: 20px;
            color: #334155;
            font-weight: 500;
            border: none;
            background: #fff; /* Ensure row background for radius */
        }

        /* First and Last cells rounded corners for the ROW effect */
        .neu-table td:first-child {
            border-top-left-radius: 15px;
            border-bottom-left-radius: 15px;
        }
        .neu-table td:last-child {
            border-top-right-radius: 15px;
            border-bottom-right-radius: 15px;
        }

        /* Specific Column Alignments */
        .col-fare {
            text-align: right !important;
            font-family: 'Courier New', monospace;
            font-weight: 700 !important;
            color: #10b981 !important;
        }
        .col-status {
            text-align: center !important;
        }
        .text-muted {
            font-size: 0.85rem;
            color: #94a3b8;
        }
        
        .neu-badge {
            background: #e0f2fe;
            color: #0284c7;
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            box-shadow: inset 2px 2px 5px rgba(0,0,0,0.05);
        }
        .neu-badge.completed {
            background: #dcfce7;
            color: #16a34a;
        }
    </style>

    <div class="dashboard-content">
        <?php if (empty($history)): ?>
            <div style="text-align: center; padding: 4rem;">
                <span style="font-size: 3rem; display: block; margin-bottom: 20px; opacity: 0.5;">📋</span>
                <h3 style="color: #475569;">No Completed Rides</h3>
                <p style="color: #94a3b8;">You haven't completed any rides yet.</p>
            </div>
        <?php else: ?>
            <div class="neu-card">
                <table class="neu-table">
                    <thead>
                        <tr>
                            <th width="15%">Date</th>
                            <th width="20%">Passenger</th>
                            <th width="25%">Pickup</th>
                            <th width="25%">Drop</th>
                            <th width="10%" style="text-align: right;">Fare</th>
                            <th width="5%" style="text-align: center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $ride): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 700; color: #1e293b;"><?php echo date('M d', strtotime($ride['created_at'])); ?></div>
                                    <div class="text-muted"><?php echo date('H:i', strtotime($ride['created_at'])); ?></div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div style="width: 30px; height: 30px; background: #fee2e2; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #dc2626; font-size: 0.8rem; font-weight: bold;">
                                            <?php echo strtoupper(substr($ride['patient_name'], 0, 1)); ?>
                                        </div>
                                        <span><?php echo htmlspecialchars($ride['patient_name']); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div title="<?php echo htmlspecialchars($ride['pickup_address']); ?>" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 200px;">
                                        📍 <?php echo htmlspecialchars($ride['pickup_address']); ?>
                                    </div>
                                </td>
                                <td>
                                    <div title="<?php echo htmlspecialchars($ride['dropoff_address']); ?>" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 200px;">
                                        🏥 <?php echo htmlspecialchars($ride['dropoff_address']); ?>
                                    </div>
                                </td>
                                <td class="col-fare">₹<?php echo number_format($ride['total_fare'], 2); ?></td>
                                <td class="col-status">
                                    <span class="neu-badge completed">Completed</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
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
