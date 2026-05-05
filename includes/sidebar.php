<?php
// includes/sidebar.php - Dynamic Sidebar (unchanged, just reference)
// Note: $_SESSION['email'] is now set for all users after login
$current_page = basename($_SERVER['PHP_SELF']);
$userEmail = $_SESSION['email'] ?? 'user@example.com';
$userName = $_SESSION['user_name'] ?? 'User';
$userRole = $_SESSION['user_role'] ?? 'customer';

// Determine portal
$portal = $userRole;
if($portal == 'staff') $portal = 'staff';
if($portal == 'manager') $portal = 'manager';
if($portal == 'owner') $portal = 'owner';
if($portal == 'customer') $portal = 'customer';

// Portal specific menu items (different content, SAME color theme)
$portalMenus = [
    'owner' => [
        'title' => 'Owner Portal',
        'menu' => [
            ['url' => 'dashboard.php', 'icon' => 'fa-chart-line', 'label' => 'Dashboard'],
            ['url' => 'bookings.php', 'icon' => 'fa-calendar', 'label' => 'All Bookings'],
            ['url' => 'walkin.php', 'icon' => 'fa-user-plus', 'label' => 'Walk-In Booking'],
            ['url' => 'payments.php', 'icon' => 'fa-credit-card', 'label' => 'Payments'],
            ['url' => 'reports.php', 'icon' => 'fa-chart-bar', 'label' => 'Reports'],
            ['url' => 'attendance.php', 'icon' => 'fa-check-circle', 'label' => 'Attendance'],
            ['url' => 'customers.php', 'icon' => 'fa-users', 'label' => 'Customers'],
            ['url' => 'services.php', 'icon' => 'fa-scissors', 'label' => 'Services'],
            ['url' => 'staff.php', 'icon' => 'fa-id-card', 'label' => 'Staff Management'],
            ['url' => 'staff_availability.php', 'icon' => 'fa-clock', 'label' => 'Staff Availability'],
            ['url' => 'permissions.php', 'icon' => 'fa-lock', 'label' => 'Permissions'],
            ['url' => 'policies.php', 'icon' => 'fa-shield-alt', 'label' => 'Policies'],
            ['url' => 'promos.php', 'icon' => 'fa-tags', 'label' => 'Promos'],
            ['url' => 'logs.php', 'icon' => 'fa-history', 'label' => 'System Logs'],
            ['url' => 'profile.php', 'icon' => 'fa-user', 'label' => 'My Profile']
        ]
    ],
    'manager' => [
        'title' => 'Manager Portal',
        'menu' => [
            ['url' => 'dashboard.php', 'icon' => 'fa-chart-line', 'label' => 'Dashboard'],
            ['url' => 'bookings.php', 'icon' => 'fa-calendar', 'label' => 'Manage Bookings'],
            ['url' => 'walkin.php', 'icon' => 'fa-user-plus', 'label' => 'Walk-In Booking'],
            ['url' => 'payments.php', 'icon' => 'fa-credit-card', 'label' => 'Payments'],
            ['url' => 'reports.php', 'icon' => 'fa-chart-bar', 'label' => 'Reports'],
            ['url' => 'attendance.php', 'icon' => 'fa-check-circle', 'label' => 'Attendance'],
            ['url' => 'customers.php', 'icon' => 'fa-users', 'label' => 'Customers'],
            ['url' => 'services.php', 'icon' => 'fa-scissors', 'label' => 'Services'],
            ['url' => 'staff.php', 'icon' => 'fa-id-card', 'label' => 'Staff Directory'],
            ['url' => 'profile.php', 'icon' => 'fa-user', 'label' => 'My Profile']
        ]
    ],
    'staff' => [
        'title' => 'Staff Portal',
        'menu' => [
            ['url' => 'dashboard.php', 'icon' => 'fa-calendar-check', 'label' => 'My Appointments'],
            ['url' => 'attendance.php', 'icon' => 'fa-check-circle', 'label' => 'Mark Attendance'],
            ['url' => 'availability.php', 'icon' => 'fa-clock', 'label' => 'My Availability'],
            ['url' => 'profile.php', 'icon' => 'fa-user', 'label' => 'My Profile']
        ]
    ],
    'customer' => [
        'title' => 'Customer Portal',
        'menu' => [
            ['url' => 'services.php', 'icon' => 'fa-spa', 'label' => 'Book Services'],
            ['url' => 'bookings.php', 'icon' => 'fa-calendar-check', 'label' => 'My Bookings'],
            ['url' => 'notifications.php', 'icon' => 'fa-bell', 'label' => 'Notifications'],
            ['url' => 'feedback.php', 'icon' => 'fa-star', 'label' => 'My Feedback'],
            ['url' => 'profile.php', 'icon' => 'fa-user', 'label' => 'My Profile']
        ]
    ]
];

$menuConfig = $portalMenus[$portal];
?>

<div class="sidebar">
    <div class="brand">
        <div class="brand-name">Janet Angel's Beauty Salon</div>
        <div class="brand-role"><?php echo $menuConfig['title']; ?></div>
    </div>
    <nav class="nav-menu">
        <?php foreach($menuConfig['menu'] as $item): ?>
        <a href="<?php echo $item['url']; ?>" class="nav-item <?php echo $current_page == $item['url'] ? 'active' : ''; ?>">
            <i class="fas <?php echo $item['icon']; ?>"></i> <span><?php echo $item['label']; ?></span>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <span><?php echo htmlspecialchars($userName); ?></span>
            <small><?php echo ucfirst($userRole); ?></small>
        </div>
        <a href="../auth/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>