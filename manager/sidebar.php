<?php
// manager/sidebar.php - Manager Portal Sidebar
$current_page = basename($_SERVER['PHP_SELF']);
$userName = $_SESSION['user_name'] ?? 'Manager';
?>
<div class="sidebar">
    <div class="brand">
        <div class="brand-name">Janet Angel's Beauty Salon</div>
        <div class="brand-role">Manager Portal</div>
    </div>
    <nav class="nav-menu">
        <a href="dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i> <span>Dashboard</span>
        </a>
        <a href="bookings.php" class="nav-item <?php echo $current_page == 'bookings.php' ? 'active' : ''; ?>">
            <i class="fas fa-calendar"></i> <span>Manage Bookings</span>
        </a>
        <a href="walkin.php" class="nav-item <?php echo $current_page == 'walkin.php' ? 'active' : ''; ?>">
            <i class="fas fa-user-plus"></i> <span>Walk-In Booking</span>
        </a>
        <a href="payments.php" class="nav-item <?php echo $current_page == 'payments.php' ? 'active' : ''; ?>">
            <i class="fas fa-credit-card"></i> <span>Payments</span>
        </a>
        <a href="reports.php" class="nav-item <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i> <span>Reports</span>
        </a>
        <a href="attendance.php" class="nav-item <?php echo $current_page == 'attendance.php' ? 'active' : ''; ?>">
            <i class="fas fa-check-circle"></i> <span>Attendance</span>
        </a>
        <a href="customers.php" class="nav-item <?php echo $current_page == 'customers.php' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i> <span>Customers</span>
        </a>
        <a href="services.php" class="nav-item <?php echo $current_page == 'services.php' ? 'active' : ''; ?>">
            <i class="fas fa-scissors"></i> <span>Services</span>
        </a>
        <a href="staff.php" class="nav-item <?php echo $current_page == 'staff.php' ? 'active' : ''; ?>">
            <i class="fas fa-id-card"></i> <span>Staff Directory</span>
        </a>
        <a href="profile.php" class="nav-item <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
            <i class="fas fa-user"></i> <span>My Profile</span>
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <span><?php echo htmlspecialchars($userName); ?></span>
            <small>Manager</small>
        </div>
        <a href="../auth/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>