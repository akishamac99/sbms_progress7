<?php
session_start();
include '../config/database.php';
include '../includes/functions.php';

requireRole('owner');

$page_title = 'Reports';
$system = new SalonSystem();
$conn = $system->getConnection();
// owner/reports.php - Generate and Download Reports

// Date filtering
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$reportType = $_GET['report_type'] ?? 'booking';

// Get booking report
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

// Get service report
$stmt = $conn->prepare("
    SELECT s.serviceName, COUNT(b.bookingID) as bookings_count, SUM(b.total_amount) as revenue,
           AVG(f.rating) as avg_rating
    FROM service s
    JOIN booking b ON s.serviceID = b.serviceID
    LEFT JOIN feedback f ON b.bookingID = f.bookingID
    WHERE b.bookingDate BETWEEN :start AND :end AND b.bookingStatus NOT IN ('cancelled')
    GROUP BY s.serviceID
    ORDER BY revenue DESC
");
$stmt->execute([':start' => $startDate, ':end' => $endDate]);
$serviceReport = $stmt->fetchAll();

// Get staff report
$stmt = $conn->prepare("
    SELECT 
        CONCAT(st.firstName, ' ', st.lastName) as staffName,
        st.role,
        COUNT(b.bookingID) as total_bookings,
        SUM(CASE WHEN b.bookingStatus = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(b.total_amount) as revenue,
        AVG(f.rating) as avg_rating
    FROM salon_staff st
    LEFT JOIN booking b ON st.staffID = b.staffID AND b.bookingDate BETWEEN :start AND :end
    LEFT JOIN feedback f ON st.staffID = f.staffID
    WHERE st.is_active = 1
    GROUP BY st.staffID
    ORDER BY revenue DESC
");
$stmt->execute([':start' => $startDate, ':end' => $endDate]);
$staffReport = $stmt->fetchAll();

// Get financial summary
$stmt = $conn->prepare("
    SELECT 
        SUM(CASE WHEN bookingStatus = 'completed' THEN total_amount ELSE 0 END) as total_revenue,
        COUNT(CASE WHEN bookingStatus = 'completed' THEN 1 END) as completed_bookings,
        COUNT(CASE WHEN bookingStatus = 'cancelled' THEN 1 END) as cancelled_bookings
    FROM booking
    WHERE bookingDate BETWEEN :start AND :end
");
$stmt->execute([':start' => $startDate, ':end' => $endDate]);
$financialSummary = $stmt->fetch();

// Get totals
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_bookings,
        SUM(total_amount) as total_revenue
    FROM booking
    WHERE bookingDate BETWEEN :start AND :end
");
$stmt->execute([':start' => $startDate, ':end' => $endDate]);
$totals = $stmt->fetch();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Reports & Analytics</h1>
        <p>Generate and download business reports</p>
    </div>
    
    <!-- Date Filter -->
    <div class="card picker-card">
        <div class="card-header">Filter by Date</div>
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
                    <label>Report Type</label>
                    <select name="report_type" class="form-control">
                        <option value="booking" <?php echo $reportType == 'booking' ? 'selected' : ''; ?>>Booking Report</option>
                        <option value="service" <?php echo $reportType == 'service' ? 'selected' : ''; ?>>Service Report</option>
                        <option value="staff" <?php echo $reportType == 'staff' ? 'selected' : ''; ?>>Staff Report</option>
                        <option value="financial" <?php echo $reportType == 'financial' ? 'selected' : ''; ?>>Financial Report</option>
                    </select>
                </div>
                <div class="form-group">
                    <div class="topbar-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Apply Filter</button>
                        <button type="button" onclick="exportToExcel()" class="btn btn-success"><i class="fas fa-file-excel"></i> Export Excel</button>
                        <button type="button" onclick="window.print()" class="btn btn-secondary"><i class="fas fa-print"></i> Print Report</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Financial Summary Cards -->
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-num"><?php echo $totals['total_bookings'] ?? 0; ?></div>
            <div class="stat-lbl">Total Bookings</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color: var(--success);"><?php echo $financialSummary['completed_bookings'] ?? 0; ?></div>
            <div class="stat-lbl">Completed</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color: var(--error);"><?php echo $financialSummary['cancelled_bookings'] ?? 0; ?></div>
            <div class="stat-lbl">Cancelled</div>
        </div>
        <div class="stat-card">
            <div class="stat-num">₱<?php echo number_format($financialSummary['total_revenue'] ?? 0); ?></div>
            <div class="stat-lbl">Total Revenue</div>
        </div>
    </div>
    
    <!-- Booking Report -->
    <?php if($reportType == 'booking'): ?>
    <div class="card">
        <div class="card-header">Booking Summary Report</div>
        <div class="card-body">
            <table class="table" id="reportTable">
                <thead>
                    <tr><th>Date</th><th>Total</th><th>Pending</th><th>Approved</th><th>Completed</th><th>Cancelled</th><th>Revenue</th>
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
                        <td>₱<?php echo number_format($report['revenue']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><th>Total</th><th><?php echo array_sum(array_column($bookingReport, 'total_bookings')); ?></th>
                    <th><?php echo array_sum(array_column($bookingReport, 'pending')); ?></th>
                    <th><?php echo array_sum(array_column($bookingReport, 'approved')); ?></th>
                    <th><?php echo array_sum(array_column($bookingReport, 'completed')); ?></th>
                    <th><?php echo array_sum(array_column($bookingReport, 'cancelled')); ?></th>
                    <th>₱<?php echo number_format(array_sum(array_column($bookingReport, 'revenue'))); ?></th>
                </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Service Report -->
    <?php if($reportType == 'service'): ?>
    <div class="card">
        <div class="card-header">Service Performance Report</div>
        <div class="card-body">
            <table class="table" id="reportTable">
                <thead>
                    <tr><th>Service</th><th>Bookings</th><th>Revenue</th><th>Average Rating</th>
                </thead>
                <tbody>
                    <?php foreach($serviceReport as $service): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($service['serviceName']); ?></td>
                        <td><?php echo $service['bookings_count']; ?></td>
                        <td>₱<?php echo number_format($service['revenue']); ?></td>
                        <td><?php echo number_format($service['avg_rating'] ?? 0, 1); ?> ★</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Staff Report -->
    <?php if($reportType == 'staff'): ?>
    <div class="card">
        <div class="card-header">Staff Performance Report</div>
        <div class="card-body">
            <table class="table" id="reportTable">
                <thead>
                    <tr><th>Staff</th><th>Role</th><th>Total Bookings</th><th>Completed</th><th>Revenue</th><th>Rating</th>
                </thead>
                <tbody>
                    <?php foreach($staffReport as $staff): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($staff['staffName']); ?></td>
                        <td><?php echo htmlspecialchars($staff['role']); ?></td>
                        <td><?php echo $staff['total_bookings']; ?></td>
                        <td><?php echo $staff['completed']; ?></td>
                        <td>₱<?php echo number_format($staff['revenue']); ?></td>
                        <td><?php echo number_format($staff['avg_rating'] ?? 0, 1); ?> ★</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Financial Report -->
    <?php if($reportType == 'financial'): ?>
    <div class="card">
        <div class="card-header">Financial Summary Report</div>
        <div class="card-body">
            <table class="table" id="reportTable">
                <thead>
                    <tr><th>Metric</th><th>Value</th>
                </thead>
                <tbody>
                    <tr><td>Total Revenue</td><td>₱<?php echo number_format($financialSummary['total_revenue'] ?? 0); ?></td></tr>
                    <tr><td>Completed Bookings</td><td><?php echo $financialSummary['completed_bookings'] ?? 0; ?></td></tr>
                    <tr><td>Cancelled Bookings</td><td><?php echo $financialSummary['cancelled_bookings'] ?? 0; ?></td></tr>
                    <tr><td>Average Booking Value</td><td>₱<?php echo number_format(($totals['total_revenue'] ?? 0) / max(1, $totals['total_bookings'] ?? 1)); ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</main>

<script>
function exportToExcel() {
    let table = document.getElementById('reportTable');
    let html = table.outerHTML;
    let url = 'data:application/vnd.ms-excel,' + encodeURIComponent(html);
    let link = document.createElement('a');
    link.download = 'report_' + new Date().toISOString().slice(0,10) + '.xls';
    link.href = url;
    link.click();
}
</script>

<?php include 'footer.php'; ?>
