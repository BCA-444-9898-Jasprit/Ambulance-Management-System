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
            <a href="book_ambulance.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'book_ambulance.php' ? 'active' : ''; ?>">
                <span class="nav-icon">🚑</span>
                <span>Book Ambulance</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="track_booking.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'track_booking.php' ? 'active' : ''; ?>">
                <span class="nav-icon">📍</span>
                <span>Track Booking</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="booking_history.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'booking_history.php' ? 'active' : ''; ?>">
                <span class="nav-icon">📋</span>
                <span>Booking History</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="profile.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' || basename($_SERVER['PHP_SELF']) == 'edit_profile.php' ? 'active' : ''; ?>">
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
