<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('admin');

// Get admin data
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([getUserId()]);
$admin = $stmt->fetch();

// Booking Status Breakdown
$status_counts = $pdo->query("SELECT status, COUNT(*) as count FROM bookings GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

// Top 5 Drivers by Revenue
// NOTE: We changed the query to include soft-deleted drivers so historical data isn't lost from reports.
// We select from drivers irrespective of is_deleted status.
$top_drivers = $pdo->query("SELECT d.full_name, d.total_earnings, d.total_rides, d.is_deleted FROM drivers d ORDER BY total_earnings DESC LIMIT 5")->fetchAll();

// Recent Registrations (Active only)
$recent_users = $pdo->query("SELECT full_name, created_at FROM users WHERE is_deleted = 0 ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo SITE_NAME; ?></title>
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
            /* Neuromorphic Shadow */
            box-shadow: 10px 10px 20px #e0e5ec, -10px -10px 20px #ffffff;
            border: 1px solid rgba(255,255,255,0.8);
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        .page-header-card:hover {
            transform: translateY(-5px);
            box-shadow: 15px 15px 30px #d1d9e6, -15px -15px 30px #ffffff;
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
        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px; /* Increased gap */
        }
        .text-deleted {
            color: #94a3b8;
            font-style: italic;
        }

        /* Stats Badge - Neuromorphic */
        .neu-stat-box {
            background: #ffffff;
            border-radius: 15px;
            padding: 15px 25px;
            text-align: center;
            box-shadow: inset 4px 4px 8px #d1d9e6, inset -4px -4px 8px #ffffff;
            border: 1px solid rgba(255,255,255,0.5);
            min-width: 100px;
        }

        /* Enhanced Table Style */
        .neu-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 10px;
        }
        .neu-table thead th {
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
            padding: 10px 15px;
            border: none;
        }
        .neu-table tbody tr {
            background: #ffffff;
            box-shadow: 3px 3px 6px #e2e8f0, -3px -3px 6px #ffffff;
            border-radius: 10px;
            transition: all 0.2s ease;
        }
        .neu-table tbody tr:hover {
            transform: scale(1.01);
            box-shadow: 5px 5px 10px #dce3eb, -5px -5px 10px #ffffff;
        }
        .neu-table td {
            padding: 15px;
            color: #334155;
            border: none;
            background: #fff;
        }
        .neu-table td:first-child { border-top-left-radius: 10px; border-bottom-left-radius: 10px; }
        .neu-table td:last-child { border-top-right-radius: 10px; border-bottom-right-radius: 10px; }
        
        /* Progress Bar - Neuromorphic */
        .neu-progress-bg {
            height: 8px;
            background: #e0e5ec;
            border-radius: 10px;
            width: 100%;
            box-shadow: inset 2px 2px 4px #c8d0e7, inset -2px -2px 4px #ffffff;
            overflow: hidden;
        }
        .neu-progress-fill {
            height: 100%;
            background: var(--primary);
            border-radius: 10px;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-title">
                    <h1>System Analytics</h1>
                </div>
                <!-- ... existing header user code ... -->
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

            <div class="content-wrapper" style="padding: 30px;">
                <div class="page-header-card">
                    <div class="header-content">
                        <h1 style="font-size: 2rem; margin-bottom: 10px; color: #1e293b;">System Reports</h1>
                        <p style="color: #64748b; font-size: 1.05rem;">Deep dive into platform usage, driver performance, and operational efficiency.</p>
                    </div>
                    <!-- Assuming hero image is correct, keeping it -->
                    <img src="../assets/images/admin/reports_hero.png" class="header-illustration" alt="Reports" onerror="this.style.display='none'">
                </div>

                <div class="report-grid">
                    <!-- Booking Stats -->
                    <div class="card" style="padding: 25px;">
                        <h3 style="margin-bottom: 25px; color: #334155; font-size: 1.2rem;">Booking Status Breakdown</h3>
                        <div style="display: flex; justify-content: center; margin-bottom: 30px;">
                            <!-- Neuromorphic Stats -->
                            <div style="display: flex; gap: 20px;">
                                <div class="neu-stat-box">
                                    <div style="font-size: 1.8rem; font-weight: 800; color: #10b981; margin-bottom: 5px;"><?php echo $status_counts['completed'] ?? 0; ?></div>
                                    <div style="font-size: 0.85rem; color: #64748b; font-weight: 500;">Completed</div>
                                </div>
                                <div class="neu-stat-box">
                                    <div style="font-size: 1.8rem; font-weight: 800; color: #ef4444; margin-bottom: 5px;"><?php echo $status_counts['cancelled'] ?? 0; ?></div>
                                    <div style="font-size: 0.85rem; color: #64748b; font-weight: 500;">Cancelled</div>
                                </div>
                            </div>
                        </div>
                        
                        <table class="neu-table">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th>Count</th>
                                    <th>% Share</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $statuses = ['pending', 'accepted', 'completed', 'cancelled'];
                                $total_bookings = array_sum($status_counts);
                                foreach ($statuses as $status): 
                                    $count = $status_counts[$status] ?? 0;
                                    $percent = $total_bookings > 0 ? round(($count / $total_bookings) * 100, 1) : 0;
                                    
                                    // Status colors
                                    $status_color = '#64748b'; // default
                                    if($status == 'completed') $status_color = '#10b981';
                                    if($status == 'cancelled') $status_color = '#ef4444';
                                    if($status == 'pending') $status_color = '#f59e0b';
                                    if($status == 'accepted') $status_color = '#3b82f6';
                                ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div style="width: 10px; height: 10px; border-radius: 50%; background: <?php echo $status_color; ?>; box-shadow: 0 0 5px <?php echo $status_color; ?>;"></div>
                                            <span style="font-weight: 500; text-transform: capitalize; color: #334155;"><?php echo ucfirst($status); ?></span>
                                        </div>
                                    </td>
                                    <td><strong><?php echo $count; ?></strong></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 15px;">
                                            <div class="neu-progress-bg" style="width: 80px;">
                                                <div class="neu-progress-fill" style="width: <?php echo $percent; ?>%; background: <?php echo $status_color; ?>;"></div>
                                            </div>
                                            <span style="font-size: 0.85rem; color: #64748b; min-width: 40px;"><?php echo $percent; ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Top Drivers -->
                    <div class="card" style="padding: 25px;">
                        <h3 style="margin-bottom: 25px; color: #334155; font-size: 1.2rem;">Top Performing Drivers (All Time)</h3>
                        <table class="neu-table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Name</th>
                                    <th>Rides</th>
                                    <th>Earnings</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_drivers as $index => $driver): ?>
                                <tr>
                                    <td>
                                        <?php 
                                        if ($index == 0) echo '<span style="font-size: 1.5rem;">🥇</span>'; 
                                        elseif ($index == 1) echo '<span style="font-size: 1.5rem;">🥈</span>'; 
                                        elseif ($index == 2) echo '<span style="font-size: 1.5rem;">🥉</span>'; 
                                        else echo '<span style="font-weight: 700; color: #94a3b8; margin-left: 5px;">#' . ($index + 1) . '</span>'; 
                                        ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                                            <?php echo htmlspecialchars($driver['full_name']); ?>
                                            <?php if ($driver['is_deleted']): ?>
                                                <span style="font-size: 0.65em; background: #fee2e2; color: #ef4444; padding: 2px 6px; border-radius: 4px; border: 1px solid #fecaca;">Deleted</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span style="background: #f1f5f9; padding: 5px 10px; border-radius: 8px; color: #475569; font-weight: 500; font-size: 0.9rem;">
                                            <?php echo $driver['total_rides']; ?> rides
                                        </span>
                                    </td>
                                    <td style="font-weight: 700; color: #10b981; font-family: monospace; font-size: 1.05rem;">
                                        ₹<?php echo number_format($driver['total_earnings'], 2); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
