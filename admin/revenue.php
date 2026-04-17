<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('admin');

// Get admin data
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([getUserId()]);
$admin = $stmt->fetch();

// Calculate Totals
$total_revenue = $pdo->query("SELECT SUM(commission_amount) FROM bookings WHERE status = 'completed'")->fetchColumn() ?? 0;
$total_driver_earnings = $pdo->query("SELECT SUM(driver_earning) FROM bookings WHERE status = 'completed'")->fetchColumn() ?? 0;
$total_volume = $pdo->query("SELECT SUM(total_fare) FROM bookings WHERE status = 'completed'")->fetchColumn() ?? 0;

// Fetch Recent Transactions
$transactions = $pdo->query("
    SELECT b.*, d.full_name as driver_name, u.full_name as patient_name, u.id as user_id, d.id as driver_id 
    FROM bookings b
    JOIN drivers d ON b.driver_id = d.id
    JOIN users u ON b.user_id = u.id
    WHERE b.status = 'completed'
    ORDER BY b.dropoff_time DESC
    LIMIT 50
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revenue & Finance - <?php echo SITE_NAME; ?></title>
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
            height: 140%;
            opacity: 0.9;
        }
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .summary-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.02);
            transition: transform 0.2s;
        }
        .summary-card:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        .summary-label { color: #64748b; font-size: 0.9rem; margin-bottom: 5px; }
        .summary-amount { font-size: 2rem; font-weight: 700; color: #1e293b; }
        .text-success { color: #10b981; }
        .text-primary { color: #3b82f6; }
        .text-purple { color: #8b5cf6; }
        .btn-download {
            background-color: #f3f4f6;
            color: #374151;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }
        .btn-download:hover { background-color: #e5e7eb; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-btn">☰</button>
                <div class="header-title"><h1>Financial Overview</h1></div>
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
                        <h1>Revenue Reports</h1>
                        <p style="color: #64748b; margin-top: 10px; margin-bottom: 20px;">Track commission, driver payouts, and transaction volume.</p>
                        <a href="download_report.php?type=revenue" class="btn-download">
                            <span>📄</span> Download Excel/CSV Report
                        </a>
                    </div>
                    <img src="../assets/images/admin/revenue_hero.png" class="header-illustration" alt="Revenue">
                </div>

                <div class="summary-cards">
                    <div class="summary-card">
                        <div class="summary-label">Total Commission (Net Revenue)</div>
                        <div class="summary-amount text-success">₹<?php echo number_format($total_revenue, 2); ?></div>
                    </div>
                    <div class="summary-card">
                        <div class="summary-label">Total Driver Payouts</div>
                        <div class="summary-amount text-primary">₹<?php echo number_format($total_driver_earnings, 2); ?></div>
                    </div>
                    <div class="summary-card">
                        <div class="summary-label">Total Transaction Volume</div>
                        <div class="summary-amount text-purple">₹<?php echo number_format($total_volume, 2); ?></div>
                    </div>
                </div>

                <div class="table-container card">
                    <div class="card-header" style="padding: 20px; border-bottom: 1px solid #e2e8f0;">
                        <h3 style="margin: 0;">Recent Transactions</h3>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Booking #</th>
                                <th>Date</th>
                                <th>Patient</th>
                                <th>Driver</th>
                                <th>Total Fare</th>
                                <th>Commission (15%)</th>
                                <th>Driver Earning</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $txn): ?>
                             <tr>
                                <td>#<?php echo $txn['id']; ?></td>
                                <td style="color: #64748b;"><?php echo date('M d, Y', strtotime($txn['dropoff_time'])); ?></td>
                                <td>
                                    <a href="users.php?view_id=<?php echo $txn['user_id']; ?>" style="color: var(--primary); text-decoration: none; font-weight: 500;">
                                        <?php echo htmlspecialchars($txn['patient_name']); ?>
                                    </a>
                                </td>
                                <td>
                                    <a href="drivers.php?view_id=<?php echo $txn['driver_id']; ?>" style="color: var(--primary); text-decoration: none; font-weight: 500;">
                                        <?php echo htmlspecialchars($txn['driver_name']); ?>
                                    </a>
                                </td>
                                <td style="font-family: monospace;">₹<?php echo number_format($txn['total_fare'], 2); ?></td>
                                <td style="color: #10b981; font-weight: 600;">+₹<?php echo number_format($txn['commission_amount'], 2); ?></td>
                                <td style="color: #3b82f6; font-weight: 600;">+₹<?php echo number_format($txn['driver_earning'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
