<?php
// owner/booking_details.php - View Single Booking Details
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Booking Details';
$system = new SalonSystem();
$conn = $system->getConnection();
$bookingID = $_GET['id'] ?? 0;

$stmt = $conn->prepare("
    SELECT b.*, COALESCE(NULLIF(b.service, ''), s.serviceName) as serviceName, s.duration,
           CONCAT(c.firstName, ' ', c.lastName) as customerName,
           c.contactNumber, c.email, c.home_address as customer_address,
           CONCAT(st.firstName, ' ', st.lastName) as staffName
    FROM booking b
    JOIN service s ON b.serviceID = s.serviceID
    JOIN customer c ON b.customerID = c.customerID
    LEFT JOIN salon_staff st ON b.staffID = st.staffID
    WHERE b.bookingID = :id
");
$stmt->execute([':id' => $bookingID]);
$booking = $stmt->fetch();

if(!$booking){
    header("Location: bookings.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM payment WHERE bookingID = :id ORDER BY payDate DESC");
$stmt->execute([':id' => $bookingID]);
$payments = $stmt->fetchAll();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content owner-stack">
    <div class="page-toolbar">
        <div class="page-header">
            <h1>Booking Details</h1>
            <p>Reference: <?php echo htmlspecialchars($booking['bookingRef']); ?></p>
        </div>
        <div class="topbar-actions">
            <?php echo statusBadge($booking['bookingStatus']); ?>
            <?php echo statusBadge($booking['paymentStatus']); ?>
        </div>
    </div>

    <div class="owner-detail-grid">
        <section class="owner-detail-card">
            <h3>Customer Information</h3>
            <div class="owner-detail-list">
                <div class="owner-detail-row"><span>Name</span><strong><?php echo htmlspecialchars($booking['customerName']); ?></strong></div>
                <div class="owner-detail-row"><span>Contact</span><strong><?php echo htmlspecialchars($booking['contactNumber']); ?></strong></div>
                <div class="owner-detail-row"><span>Email</span><strong><?php echo htmlspecialchars($booking['email']); ?></strong></div>
                <?php if($booking['customer_address']): ?>
                <div class="owner-detail-row"><span>Address</span><div><?php echo nl2br(htmlspecialchars($booking['customer_address'])); ?></div></div>
                <?php endif; ?>
            </div>
        </section>

        <section class="owner-detail-card">
            <h3>Appointment</h3>
            <div class="owner-detail-list">
                <div class="owner-detail-row"><span>Service</span><strong><?php echo htmlspecialchars($booking['serviceName']); ?></strong></div>
                <div class="owner-detail-row"><span>Duration</span><strong><?php echo date('g:i', strtotime($booking['duration'])); ?> minutes</strong></div>
                <div class="owner-detail-row"><span>Date</span><strong><?php echo date('F j, Y', strtotime($booking['bookingDate'])); ?></strong></div>
                <div class="owner-detail-row"><span>Time</span><strong><?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></strong></div>
                <div class="owner-detail-row"><span>Assigned Staff</span><strong><?php echo htmlspecialchars($booking['staffName'] ?? 'Not assigned'); ?></strong></div>
                <?php if($booking['special_request']): ?>
                <div class="owner-detail-row"><span>Special Request</span><div><?php echo nl2br(htmlspecialchars($booking['special_request'])); ?></div></div>
                <?php endif; ?>
                <?php if($booking['cancellation_reason']): ?>
                <div class="owner-detail-row"><span>Cancellation Reason</span><div><?php echo htmlspecialchars($booking['cancellation_reason']); ?></div></div>
                <?php endif; ?>
            </div>
        </section>

        <section class="owner-detail-card">
            <h3>Payment</h3>
            <div class="owner-detail-list">
                <div class="owner-detail-row"><span>Total Amount</span><strong>PHP <?php echo number_format($booking['total_amount']); ?></strong></div>
                <div class="owner-detail-row"><span>Downpayment Paid</span><strong>PHP <?php echo number_format($booking['downpayment_amount']); ?></strong></div>
                <div class="owner-detail-row"><span>Payment Status</span><div><?php echo statusBadge($booking['paymentStatus']); ?></div></div>
                <?php if($booking['payment_proof']): ?>
                <div class="owner-detail-row"><span>Payment Proof</span><div><a href="<?php echo $booking['payment_proof']; ?>" target="_blank" class="btn btn-outline btn-sm">View Proof</a></div></div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <?php if(count($payments) > 0): ?>
    <div class="card">
        <div class="card-header">Payment History</div>
        <div class="card-body">
            <div class="owner-table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Date</th><th>Amount</th><th>Method</th><th>Status</th><th>Reference</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($payments as $payment): ?>
                        <tr>
                            <td><?php echo date('M d, Y g:i A', strtotime($payment['payDate'])); ?></td>
                            <td>PHP <?php echo number_format($payment['amount']); ?></td>
                            <td><?php echo ucfirst($payment['payType']); ?></td>
                            <td><?php echo statusBadge($payment['payStatus']); ?></td>
                            <td><?php echo htmlspecialchars($payment['referenceNo'] ?? '-'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <div class="topbar-actions">
                <a href="bookings.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Bookings</a>
                <?php if($booking['bookingStatus'] == 'pending'): ?>
                <a href="bookings.php?approve=<?php echo $booking['bookingID']; ?>" class="btn btn-success">Approve</a>
                <a href="bookings.php?cancel=<?php echo $booking['bookingID']; ?>" class="btn btn-danger" onclick="return confirm('Decline this booking?')">Decline</a>
                <?php endif; ?>
                <?php if($booking['bookingStatus'] == 'approved'): ?>
                <a href="bookings.php?cancel=<?php echo $booking['bookingID']; ?>" class="btn btn-danger" onclick="return confirm('Cancel this approved booking?')">Cancel Booking</a>
                <?php endif; ?>
                <a href="bookings.php?delete=<?php echo $booking['bookingID']; ?>" class="btn btn-danger" onclick="return confirm('Delete this booking permanently?')">Delete Booking</a>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
