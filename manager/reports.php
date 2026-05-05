<?php
// manager/reports.php - View Reports
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Reports';
$system = new SalonSystem();
$conn = $system->getConnection();

$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');

$stmt = $conn->prepare("
    SELECT
        DATE(bookingDate) as date,
        COUNT(*) as total_bookings,
        SUM(CASE WHEN bookingStatus = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN bookingStatus = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN bookingStatus = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN bookingStatus = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(total_amount) as revenue
    FROM booking
    WHERE bookingDate BETWEEN :start AND :end
    GROUP BY DATE(bookingDate)
    ORDER BY date DESC
");
$stmt->execute([':start' => $startDate, ':end' => $endDate]);
$bookingReport = $stmt->fetchAll();

$stmt = $conn->prepare("
    SELECT s.serviceName, COUNT(b.bookingID) as bookings_count, SUM(b.total_amount) as revenue
    FROM service s
    JOIN booking b ON s.serviceID = b.serviceID
    WHERE b.bookingDate BETWEEN :start AND :end AND b.bookingStatus NOT IN ('cancelled')
    GROUP BY s.serviceID
    ORDER BY revenue DESC
");
$stmt->execute([':start' => $startDate, ':end' => $endDate]);
$serviceReport = $stmt->fetchAll();

$stmt = $conn->prepare("
    SELECT
        COUNT(*) as total_bookings,
        SUM(CASE WHEN bookingStatus = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(total_amount) as total_revenue
    FROM booking
    WHERE bookingDate BETWEEN :start AND :end
");
$stmt->execute([':start' => $startDate, ':end' => $endDate]);
$totals = $stmt->fetch();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content owner-stack">
    <div class="page-toolbar">
        <div class="page-header">
            <h1>Reports</h1>
            <p>View booking and revenue performance for the selected date range.</p>
        </div>
        <span class="badge"><i class="fas fa-calendar-alt"></i> <?php echo date('M d, Y', strtotime($startDate)); ?> - <?php echo date('M d, Y', strtotime($endDate)); ?></span>
    </div>

    <div class="card picker-card">
        <div class="card-header">Filter Reports</div>
        <div class="card-body">
            <form method="GET" class="filter-row">
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="form-control beauty-date" value="<?php echo $startDate; ?>" data-placeholder="Select start date">
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="form-control beauty-date" value="<?php echo $endDate; ?>" data-placeholder="Select end date">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Apply Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="owner-metric-grid">
        <div class="owner-metric">
            <span class="owner-metric-icon"><i class="fas fa-calendar-check"></i></span>
            <strong class="owner-metric-value"><?php echo $totals['total_bookings'] ?? 0; ?></strong>
            <span class="owner-metric-label">Total Bookings</span>
        </div>
        <div class="owner-metric">
            <span class="owner-metric-icon"><i class="fas fa-check-circle"></i></span>
            <strong class="owner-metric-value" style="color: var(--success);"><?php echo $totals['completed'] ?? 0; ?></strong>
            <span class="owner-metric-label">Completed</span>
        </div>
        <div class="owner-metric">
            <span class="owner-metric-icon"><i class="fas fa-peso-sign"></i></span>
            <strong class="owner-metric-value">PHP <?php echo number_format($totals['total_revenue'] ?? 0); ?></strong>
            <span class="owner-metric-label">Total Revenue</span>
        </div>
    </div>

    <div class="owner-content-grid">
        <section class="card">
            <div class="card-header">Booking Summary</div>
            <div class="card-body">
                <div class="owner-table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Date</th><th>Total</th><th>Pending</th><th>Approved</th><th>Completed</th><th>Cancelled</th><th>Revenue</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($bookingReport as $report): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($report['date'])); ?></td>
                                <td><?php echo $report['total_bookings']; ?></td>
                                <td><?php echo $report['pending']; ?></td>
                                <td><?php echo $report['approved']; ?></td>
                                <td><?php echo $report['completed']; ?></td>
                                <td><?php echo $report['cancelled']; ?></td>
                                <td>PHP <?php echo number_format($report['revenue']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <aside class="card">
            <div class="card-header">Popular Services</div>
            <div class="card-body">
                <?php if(count($serviceReport) > 0): ?>
                <div class="owner-list">
                    <?php foreach($serviceReport as $service): ?>
                    <div class="owner-list-item">
                        <div class="owner-list-main">
                            <strong><?php echo htmlspecialchars($service['serviceName']); ?></strong>
                            <span><?php echo $service['bookings_count']; ?> bookings</span>
                        </div>
                        <span class="badge">PHP <?php echo number_format($service['revenue']); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="owner-empty">No service activity for this date range.</div>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</main>

<?php include 'footer.php'; ?>
