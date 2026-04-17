<?php
require_once '../config/config.php';
require_once '../config/session.php';
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">QuickMed</div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-item">
            <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <span class="nav-icon">🏠</span>
                <span>Dashboard</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="requests.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'requests.php' ? 'active' : ''; ?>">
                <span class="nav-icon">📞</span>
                <span>Ride Requests</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="active_rides.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'active_rides.php' ? 'active' : ''; ?>">
                <span class="nav-icon">🚑</span>
                <span>Active Rides</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="ride_history.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'ride_history.php' ? 'active' : ''; ?>">
                <span class="nav-icon">📋</span>
                <span>Ride History</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="earnings.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'earnings.php' ? 'active' : ''; ?>">
                <span class="nav-icon">💰</span>
                <span>Earnings</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="profile.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
                <span class="nav-icon">👤</span>
                <span>My Profile</span>
            </a>
        </div>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php" class="nav-link">
            <span class="nav-icon">🚪</span>
            <span>Logout</span>
        </a>
    </div>
</aside>
