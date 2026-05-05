<?php
// customer/dashboard.php - Customer Dashboard
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Dashboard';
$system = new SalonSystem();
$conn = $system->getConnection();
$customerID = $_SESSION['user_id'];

// Get customer bookings
$bookings = $system->getCustomerBookings($customerID);

// Get counts
$totalBookings = count($bookings);
$pendingBookings = 0;
$approvedBookings = 0;
$completedBookings = 0;

foreach($bookings as $b){
    if($b['bookingStatus'] == 'pending') $pendingBookings++;
    if($b['bookingStatus'] == 'approved') $approvedBookings++;
    if($b['bookingStatus'] == 'completed') $completedBookings++;
}

// Get recent notifications
$notifications = $system->getCustomerNotifications($customerID);
$recentNotifs = array_slice($notifications, 0, 5);

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>
        <p>Manage your appointments and bookings</p>
    </div>
    
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-num"><?php echo $totalBookings; ?></div>
            <div class="stat-lbl">Total Bookings</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color: var(--warning);"><?php echo $pendingBookings; ?></div>
            <div class="stat-lbl">Pending</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color: var(--success);"><?php echo $completedBookings; ?></div>
            <div class="stat-lbl">Completed</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color: var(--primary);"><?php echo $approvedBookings; ?></div>
            <div class="stat-lbl">Approved</div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <span>Recent Bookings</span>
            <a href="bookings.php" class="btn-outline btn-sm">View All</a>
        </div>
        <div class="card-body">
            <?php if(count($bookings) > 0): ?>
            <table class="table">
                <thead>
                    <tr><th>Service</th><th>Date</th><th>Time</th><th>Status</th><th></th>
                </thead>
                <tbody>
                    <?php foreach(array_slice($bookings, 0, 5) as $booking): ?>
                    <tr>
                        <td><?php echo htmlspecialchars(substr($booking['serviceName'], 0, 30)); ?></td>
                        <td><?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?></td>
                        <td><?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></td>
                        <td><?php echo statusBadge($booking['bookingStatus']); ?></td>
                        <td class="action-cell">
                            <div class="action-menu">
                                <button class="btn-menu" onclick="toggleMenu(this)">⋮</button>
                                <div class="menu-dropdown">
                                    <a href="booking_details.php?id=<?php echo $booking['bookingID']; ?>">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                    <?php if($booking['bookingStatus'] == 'pending'): ?>
                                    <a href="bookings.php?cancel=<?php echo $booking['bookingID']; ?>" class="menu-danger" onclick="return confirm('Cancel this booking?')">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                    <?php elseif($booking['bookingStatus'] == 'approved' && $booking['paymentStatus'] != 'confirmed'): ?>
                                    <a href="upload_payment.php?booking_id=<?php echo $booking['bookingID']; ?>" class="menu-success">
                                        <i class="fas fa-credit-card"></i> Pay Now
                                    </a>
                                    <?php elseif($booking['bookingStatus'] == 'completed'): ?>
                                    <a href="feedback.php?booking=<?php echo $booking['bookingID']; ?>">
                                        <i class="fas fa-star"></i> Rate
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p style="text-align: center; padding: 20px;">No bookings yet. <a href="services.php">Book a service now!</a></p>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <span>Recent Notifications</span>
            <a href="notifications.php" class="btn-outline btn-sm">View All</a>
        </div>
        <div class="card-body">
            <?php if(count($recentNotifs) > 0): ?>
                <?php foreach($recentNotifs as $notif): ?>
                <div style="padding: 10px; border-bottom: 1px solid var(--primary-light); background: <?php echo $notif['is_read'] ? 'transparent' : 'rgba(139,58,82,0.05)'; ?>;">
                    <div style="display: flex; justify-content: space-between;">
                        <div>
                            <strong><?php echo htmlspecialchars($notif['title']); ?></strong>
                            <p style="font-size: 12px; margin-top: 5px;"><?php echo htmlspecialchars($notif['message']); ?></p>
                            <small style="color: var(--brown-light);"><?php echo date('M d, Y g:i A', strtotime($notif['created_at'])); ?></small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <p style="text-align: center; padding: 20px;">No notifications yet.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
