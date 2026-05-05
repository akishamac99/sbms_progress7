<?php
// customer/sidebar.php - Customer Portal Sidebar
$current_page = basename($_SERVER['PHP_SELF']);
$userName = $_SESSION['user_name'] ?? 'Customer';
$staffName = $_SESSION['user_name'] ?? 'Staff';
$staffSpecialization = $_SESSION['staff_specialization'] ?? 'Staff';
?>
<div class="sidebar">
    <div class="brand">
        <div class="brand-name">Janet Angel's Beauty Salon</div>
        <div class="brand-role">Customer Portal</div>
    </div>
    <nav class="nav-menu">
        <a href="services.php" class="nav-item <?php echo $current_page == 'services.php' ? 'active' : ''; ?>">
            <i class="fas fa-spa"></i> <span>Book Services</span>
        </a>
        <a href="bookings.php" class="nav-item <?php echo $current_page == 'bookings.php' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-check"></i> <span>My Bookings</span>
        </a>
        <a href="notifications.php" class="nav-item <?php echo $current_page == 'notifications.php' ? 'active' : ''; ?>">
            <i class="fas fa-bell"></i> <span>Notifications</span>
        </a>
        <a href="feedback.php" class="nav-item <?php echo $current_page == 'feedback.php' ? 'active' : ''; ?>">
            <i class="fas fa-star"></i> <span>My Feedback</span>
        </a>
        <a href="profile.php" class="nav-item <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
            <i class="fas fa-user"></i> <span>My Profile</span>
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <span><?php echo htmlspecialchars($userName); ?></span>
            <small>Customer</small>
        </div>
        <a href="../auth/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>