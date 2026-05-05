<?php
// staff/sidebar.php - Staff Portal Sidebar
$current_page = basename($_SERVER['PHP_SELF']);
$userName = $_SESSION['user_name'] ?? 'Staff';
$userRole = $_SESSION['staff_role'] ?? 'Staff';
?>
<div class="sidebar">
    <div class="brand">
        <div class="brand-name">Janet Angel's Beauty Salon</div>
        <div class="brand-role">Staff Portal</div>
    </div>
    <nav class="nav-menu">
        <a href="dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-check"></i> <span>My Appointments</span>
        </a>
        <a href="bookings.php" class="nav-item <?php echo $current_page == 'bookings.php' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-alt"></i> <span>All My Bookings</span>
        </a>
        <a href="attendance.php" class="nav-item <?php echo $current_page == 'attendance.php' ? 'active' : ''; ?>">
            <i class="fas fa-check-circle"></i> <span>Mark Attendance</span>
        </a>
        <a href="availability.php" class="nav-item <?php echo $current_page == 'availability.php' ? 'active' : ''; ?>">
            <i class="fas fa-clock"></i> <span>My Availability</span>
        </a>
        <a href="profile.php" class="nav-item <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
            <i class="fas fa-user"></i> <span>My Profile</span>
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <span><?php echo htmlspecialchars($userName); ?></span>
            <small><?php echo htmlspecialchars($userRole); ?></small>
        </div>
        <a href="../auth/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>