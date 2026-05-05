<?php
// manager/dashboard.php - Manager Dashboard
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

$stmt = $conn->prepare("SELECT SUM(total_amount) as revenue FROM booking WHERE bookingStatus = 'completed'");
$stmt->execute();
$revenue = $stmt->fetch()['revenue'] ?? 0;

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

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM payment WHERE payStatus = 'proof-submitted'");
$stmt->execute();
$pendingPayments = $stmt->fetch()['total'];

$pendingApprovals = $pendingBookings;

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content owner-stack">
    <div class="owner-hero-card">
        <div>
            <span class="badge"><i class="fas fa-chart-line"></i> Manager Overview</span>
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h2>
            <p>Track daily bookings, approvals, payments, and operational work from one calm view.</p>
        </div>
        <a href="bookings.php?filter=pending" class="btn btn-primary"><i class="fas fa-clipboard-check"></i> Review Queue</a>
    </div>

    <div class="owner-metric-grid">
        <div class="owner-metric">
            <span class="owner-metric-icon"><i class="fas fa-calendar-check"></i></span>
            <strong class="owner-metric-value"><?php echo $totalBookings; ?></strong>
            <span class="owner-metric-label">Total Bookings</span>
        </div>
        <div class="owner-metric">
            <span class="owner-metric-icon"><i class="fas fa-hourglass-half"></i></span>
            <strong class="owner-metric-value" style="color: var(--warning);"><?php echo $pendingBookings; ?></strong>
            <span class="owner-metric-label">Pending Approval</span>
        </div>
        <div class="owner-metric">
            <span class="owner-metric-icon"><i class="fas fa-thumbs-up"></i></span>
            <strong class="owner-metric-value"><?php echo $approvedBookings; ?></strong>
            <span class="owner-metric-label">Approved</span>
        </div>
        <div class="owner-metric">
            <span class="owner-metric-icon"><i class="fas fa-check-circle"></i></span>
            <strong class="owner-metric-value" style="color: var(--success);"><?php echo $completedBookings; ?></strong>
            <span class="owner-metric-label">Completed</span>
        </div>
        <div class="owner-metric">
            <span class="owner-metric-icon"><i class="fas fa-peso-sign"></i></span>
            <strong class="owner-metric-value">PHP <?php echo number_format($revenue); ?></strong>
            <span class="owner-metric-label">Completed Revenue</span>
        </div>
        <div class="owner-metric">
            <span class="owner-metric-icon"><i class="fas fa-receipt"></i></span>
            <strong class="owner-metric-value" style="color: var(--rose-gold);"><?php echo $pendingPayments; ?></strong>
            <span class="owner-metric-label">Pending Payments</span>
        </div>
    </div>

    <div class="owner-content-grid">
        <section class="card">
            <div class="card-header">
                <span>Recent Bookings</span>
                <a href="bookings.php" class="btn btn-outline btn-sm">View All</a>
            </div>
            <div class="card-body">
                <div class="owner-table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Date</th><th>Customer</th><th>Service</th><th>Status</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($recentBookings as $booking): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?></td>
                                <td><?php echo htmlspecialchars($booking['customerName']); ?></td>
                                <td><?php echo htmlspecialchars($booking['serviceName']); ?></td>
                                <td><?php echo statusBadge($booking['bookingStatus']); ?></td>
                                <td>
                                    <div class="action-menu">
                                        <button class="btn-menu" onclick="toggleMenu(this)" aria-label="Open actions"><i class="fas fa-ellipsis-v"></i></button>
                                        <div class="menu-dropdown">
                                            <a href="booking_details.php?id=<?php echo $booking['bookingID']; ?>">
                                                <i class="fas fa-eye"></i> View Details
                                            </a>
                                            <?php if($booking['bookingStatus'] == 'pending'): ?>
                                            <a href="bookings.php?approve=<?php echo $booking['bookingID']; ?>" class="menu-success">
                                                <i class="fas fa-check"></i> Approve
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <aside class="owner-stack">
            <div class="card">
                <div class="card-header">Priority Work</div>
                <div class="card-body">
                    <div class="owner-list">
                        <div class="owner-list-item">
                            <div class="owner-list-main"><strong>Booking approvals</strong><span>Appointments waiting for manager review</span></div>
                            <span class="badge"><?php echo $pendingApprovals; ?></span>
                        </div>
                        <div class="owner-list-item">
                            <div class="owner-list-main"><strong>Payment proofs</strong><span>Submitted receipts that need checking</span></div>
                            <span class="badge"><?php echo $pendingPayments; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Quick Actions</div>
                <div class="card-body">
                    <div class="owner-action-grid">
                        <a href="bookings.php" class="owner-action-link"><i class="fas fa-clipboard-list"></i> Manage Bookings</a>
                        <a href="walkin.php" class="owner-action-link"><i class="fas fa-user-plus"></i> Add Walk-In</a>
                        <a href="payments.php" class="owner-action-link"><i class="fas fa-receipt"></i> Review Payments</a>
                        <a href="reports.php" class="owner-action-link"><i class="fas fa-chart-bar"></i> View Reports</a>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</main>

<?php include 'footer.php'; ?>
