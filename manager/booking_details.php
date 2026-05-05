<?php
// manager/booking_details.php - View Booking Details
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
           c.contactNumber, c.email, c.home_address,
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

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Booking Details</h1>
        <p>Reference: <?php echo $booking['bookingRef']; ?></p>
    </div>
    
    <div class="card">
        <div class="card-header">Customer Information</div>
        <div class="card-body">
            <table style="width: 100%;">
                <tr><td style="width: 150px; font-weight: 600;">Name:</td><td><?php echo htmlspecialchars($booking['customerName']); ?></td></tr>
                <tr><td style="font-weight: 600;">Contact:</td><td><?php echo htmlspecialchars($booking['contactNumber']); ?></td></tr>
                <tr><td style="font-weight: 600;">Email:</td><td><?php echo htmlspecialchars($booking['email']); ?></td></tr>
                <?php if($booking['home_address']): ?>
                <tr><td style="font-weight: 600;">Address:</td><td><?php echo nl2br(htmlspecialchars($booking['home_address'])); ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">Appointment Details</div>
        <div class="card-body">
            <table style="width: 100%;">
                <tr><td style="width: 150px; font-weight: 600;">Service:</td><td><?php echo htmlspecialchars($booking['serviceName']); ?></td></tr>
                <tr><td style="font-weight: 600;">Duration:</td><td><?php echo date('g:i', strtotime($booking['duration'])); ?> minutes</td></tr>
                <tr><td style="font-weight: 600;">Date:</td><td><?php echo date('F j, Y', strtotime($booking['bookingDate'])); ?></td></tr>
                <tr><td style="font-weight: 600;">Time:</td><td><?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></td></tr>
                <tr><td style="font-weight: 600;">Assigned Staff:</td><td><?php echo htmlspecialchars($booking['staffName'] ?? 'Not assigned'); ?></td></tr>
                <tr><td style="font-weight: 600;">Status:</td><td><?php echo statusBadge($booking['bookingStatus']); ?></td></tr>
                <?php if($booking['special_request']): ?>
                <tr><td style="font-weight: 600;">Special Request:</td><td><?php echo nl2br(htmlspecialchars($booking['special_request'])); ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">Payment Information</div>
        <div class="card-body">
            <table style="width: 100%;">
                <tr><td style="width: 150px; font-weight: 600;">Total Amount:</td><td>₱<?php echo number_format($booking['total_amount']); ?></td></tr>
                <tr><td style="font-weight: 600;">Downpayment Paid:</td><td>₱<?php echo number_format($booking['downpayment_amount']); ?></td></tr>
                <tr><td style="font-weight: 600;">Payment Status:</td><td><?php echo statusBadge($booking['paymentStatus']); ?></td></tr>
                <?php if($booking['payment_proof']): ?>
                <tr><td style="font-weight: 600;">Payment Proof:</td><td><a href="<?php echo $booking['payment_proof']; ?>" target="_blank" class="btn-outline btn-sm">View Proof</a></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
    
    <div style="margin-top: 20px;">
        <a href="bookings.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Back to Bookings</a>
        <?php if($booking['bookingStatus'] == 'pending'): ?>
        <a href="bookings.php?approve=<?php echo $booking['bookingID']; ?>" class="btn-success">Approve</a>
        <a href="bookings.php?decline=<?php echo $booking['bookingID']; ?>" class="btn-danger" onclick="return confirm('Decline this booking?')">Decline</a>
        <?php endif; ?>
        <?php if($booking['bookingStatus'] == 'approved'): ?>
        <a href="bookings.php?cancel=<?php echo $booking['bookingID']; ?>" class="btn-danger" onclick="return confirm('Cancel this approved booking?')">Cancel Booking</a>
        <?php endif; ?>
    </div>
</main>

<?php include 'footer.php'; ?>
