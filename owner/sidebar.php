<?php
// owner/sidebar.php - Owner Portal Sidebar
$current_page = basename($_SERVER['PHP_SELF']);
$userName = $_SESSION['user_name'] ?? 'Owner';
?>
<div class="sidebar">
    <div class="brand">
        <div class="brand-name">Janet Angel's Beauty Salon</div>
        <div class="brand-role">Owner Portal</div>
    </div>
    <nav class="nav-menu">
        <a href="dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i> <span>Dashboard</span>
        </a>
        <a href="bookings.php" class="nav-item <?php echo $current_page == 'bookings.php' ? 'active' : ''; ?>">
            <i class="fas fa-calendar"></i> <span>All Bookings</span>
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
            <i class="fas fa-id-card"></i> <span>Staff Management</span>
        </a>
        <a href="staff_availability.php" class="nav-item <?php echo $current_page == 'staff_availability.php' ? 'active' : ''; ?>">
            <i class="fas fa-clock"></i> <span>Staff Availability</span>
        </a>
        <a href="permissions.php" class="nav-item <?php echo $current_page == 'permissions.php' ? 'active' : ''; ?>">
            <i class="fas fa-lock"></i> <span>Permissions</span>
        </a>
        <a href="policies.php" class="nav-item <?php echo $current_page == 'policies.php' ? 'active' : ''; ?>">
            <i class="fas fa-shield-alt"></i> <span>Policies</span>
        </a>
        <a href="promos.php" class="nav-item <?php echo $current_page == 'promos.php' ? 'active' : ''; ?>">
            <i class="fas fa-tags"></i> <span>Promos</span>
        </a>
        <a href="logs.php" class="nav-item <?php echo $current_page == 'logs.php' ? 'active' : ''; ?>">
            <i class="fas fa-history"></i> <span>System Logs</span>
        </a>
        <a href="profile.php" class="nav-item <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
            <i class="fas fa-user"></i> <span>My Profile</span>
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <span><?php echo htmlspecialchars($userName); ?></span>
            <small>Owner</small>
        </div>
        <a href="../auth/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>