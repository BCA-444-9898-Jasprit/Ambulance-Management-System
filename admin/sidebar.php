<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">QuickMed Admin</div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-item">
            <a href="dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <span class="nav-icon">📊</span>
                <span>Dashboard</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="users.php" class="nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                <span class="nav-icon">👥</span>
                <span>User Management</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="drivers.php" class="nav-link <?php echo $current_page == 'drivers.php' ? 'active' : ''; ?>">
                <span class="nav-icon">🚗</span>
                <span>Driver Management</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="bookings.php" class="nav-link <?php echo $current_page == 'bookings.php' ? 'active' : ''; ?>">
                <span class="nav-icon">📋</span>
                <span>All Bookings</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="ambulances.php" class="nav-link <?php echo $current_page == 'ambulances.php' ? 'active' : ''; ?>">
                <span class="nav-icon">🚑</span>
                <span>Ambulances</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="revenue.php" class="nav-link <?php echo $current_page == 'revenue.php' ? 'active' : ''; ?>">
                <span class="nav-icon">💰</span>
                <span>Revenue</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="reports.php" class="nav-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                <span class="nav-icon">📄</span>
                <span>Reports</span>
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
