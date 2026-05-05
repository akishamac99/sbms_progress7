<?php
// owner/dashboard.php - Owner Dashboard with Full Stats
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Dashboard';
$system = new SalonSystem();
$conn = $system->getConnection();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM booking");
$stmt->execute();
$totalBookings = $stmt->fetch()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM booking WHERE bookingStatus = 'pending'");
$stmt->execute();
$pendingBookings = $stmt->fetch()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM booking WHERE bookingStatus = 'approved'");
$stmt->execute();
$approvedBookings = $stmt->fetch()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM booking WHERE bookingStatus = 'completed'");
$stmt->execute();
$completedBookings = $stmt->fetch()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM booking WHERE bookingStatus = 'cancelled'");
$stmt->execute();
$cancelledBookings = $stmt->fetch()['total'];

$stmt = $conn->prepare("SELECT SUM(total_amount) as revenue FROM booking WHERE bookingStatus = 'completed'");
$stmt->execute();
$revenue = $stmt->fetch()['revenue'] ?? 0;

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM customer WHERE accountStatus = 'active'");
$stmt->execute();
$totalCustomers = $stmt->fetch()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM salon_staff WHERE is_active = 1");
$stmt->execute();
$totalStaff = $stmt->fetch()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM payment WHERE payStatus = 'proof-submitted'");
$stmt->execute();
$pendingPayments = $stmt->fetch()['total'];

$stmt = $conn->prepare("
    SELECT b.*, s.serviceName, CONCAT(c.firstName, ' ', c.lastName) as customerName
    FROM booking b
    JOIN service s ON b.serviceID = s.serviceID
    JOIN customer c ON b.customerID = c.customerID
    ORDER BY b.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recentBookings = $stmt->fetchAll();

$stmt = $conn->prepare("
    SELECT s.serviceName, COUNT(b.bookingID) as count, SUM(b.total_amount) as revenue
    FROM service s
    JOIN booking b ON s.serviceID = b.serviceID
    WHERE b.bookingStatus NOT IN ('cancelled')
    GROUP BY s.serviceID
    ORDER BY count DESC
    LIMIT 5
");
$stmt->execute();
$popularServices = $stmt->fetchAll();

$dailyRevenue = [];
for($i = 6; $i >= 0; $i--){
    $date = date('Y-m-d', strtotime("-$i days"));
    $stmt = $conn->prepare("SELECT SUM(total_amount) as total FROM booking WHERE bookingDate = :date AND bookingStatus = 'completed'");
    $stmt->execute([':date' => $date]);
    $dailyRevenue[] = ['date' => date('M d', strtotime($date)), 'amount' => $stmt->fetch()['total'] ?? 0];
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content owner-stack">
    <div class="owner-hero-card">
        <div>
            <span class="badge"><i class="fas fa-crown"></i> Owner Overview</span>
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h2>
            <p>Monitor bookings, revenue, clients, payments, and day-to-day salon activity.</p>
        </div>
        <a href="reports.php" class="btn btn-primary"><i class="fas fa-chart-line"></i> Open Reports</a>
    </div>

    <div class="owner-metric-grid">
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-calendar-check"></i></span><strong class="owner-metric-value"><?php echo $totalBookings; ?></strong><span class="owner-metric-label">Total Bookings</span></div>
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-hourglass-half"></i></span><strong class="owner-metric-value" style="color: var(--warning);"><?php echo $pendingBookings; ?></strong><span class="owner-metric-label">Pending Approval</span></div>
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-check-circle"></i></span><strong class="owner-metric-value" style="color: var(--success);"><?php echo $completedBookings; ?></strong><span class="owner-metric-label">Completed</span></div>
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-peso-sign"></i></span><strong class="owner-metric-value">PHP <?php echo number_format($revenue); ?></strong><span class="owner-metric-label">Total Revenue</span></div>
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-thumbs-up"></i></span><strong class="owner-metric-value"><?php echo $approvedBookings; ?></strong><span class="owner-metric-label">Approved</span></div>
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-ban"></i></span><strong class="owner-metric-value" style="color: var(--error);"><?php echo $cancelledBookings; ?></strong><span class="owner-metric-label">Cancelled</span></div>
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-users"></i></span><strong class="owner-metric-value"><?php echo $totalCustomers; ?></strong><span class="owner-metric-label">Active Customers</span></div>
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-user-tie"></i></span><strong class="owner-metric-value"><?php echo $totalStaff; ?></strong><span class="owner-metric-label">Active Staff</span></div>
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-receipt"></i></span><strong class="owner-metric-value" style="color: var(--rose-gold);"><?php echo $pendingPayments; ?></strong><span class="owner-metric-label">Pending Payments</span></div>
    </div>

    <div class="owner-content-grid">
        <div class="owner-stack">
            <div class="card">
                <div class="card-header">Last 7 Days Revenue</div>
                <div class="card-body">
                    <div class="revenue-bars">
                        <?php
                        $maxRevenue = max(array_column($dailyRevenue, 'amount')) ?: 1;
                        foreach($dailyRevenue as $day):
                            $height = min(180, ($day['amount'] / $maxRevenue) * 180);
                        ?>
                        <div class="revenue-bar">
                            <div class="revenue-bar-fill" style="height: <?php echo $height; ?>px;"></div>
                            <small><?php echo $day['date']; ?></small>
                            <strong>PHP <?php echo number_format($day['amount']); ?></strong>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <span>Recent Bookings</span>
                    <a href="bookings.php" class="btn btn-outline btn-sm">View All</a>
                </div>
                <div class="card-body">
                    <div class="owner-table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>Date</th><th>Customer</th><th>Service</th><th>Status</th><th>Payment</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($recentBookings as $booking): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?></td>
                                    <td><?php echo htmlspecialchars($booking['customerName']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['serviceName']); ?></td>
                                    <td><?php echo statusBadge($booking['bookingStatus']); ?></td>
                                    <td><?php echo statusBadge($booking['paymentStatus']); ?></td>
                                    <td><a href="booking_details.php?id=<?php echo $booking['bookingID']; ?>" class="btn btn-outline btn-sm">View</a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <aside class="owner-stack">
            <div class="card">
                <div class="card-header">Most Popular Services</div>
                <div class="card-body">
                    <div class="owner-list">
                        <?php foreach($popularServices as $service): ?>
                        <div class="owner-list-item">
                            <div class="owner-list-main">
                                <strong><?php echo htmlspecialchars($service['serviceName']); ?></strong>
                                <span><?php echo $service['count']; ?> bookings</span>
                            </div>
                            <span class="badge">PHP <?php echo number_format($service['revenue']); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Quick Actions</div>
                <div class="card-body">
                    <div class="owner-action-grid">
                        <a href="staff.php" class="owner-action-link"><i class="fas fa-user-plus"></i> Add Staff</a>
                        <a href="services.php" class="owner-action-link"><i class="fas fa-scissors"></i> Add Service</a>
                        <a href="promos.php" class="owner-action-link"><i class="fas fa-tags"></i> Create Promo</a>
                        <a href="payments.php" class="owner-action-link"><i class="fas fa-receipt"></i> Review Payments</a>
                        <a href="bookings.php?filter=pending" class="owner-action-link"><i class="fas fa-clipboard-list"></i> Review Bookings</a>
                        <a href="reports.php" class="owner-action-link"><i class="fas fa-chart-bar"></i> Generate Reports</a>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</main>

<?php include 'footer.php'; ?>
