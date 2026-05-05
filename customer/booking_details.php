<?php
// customer/booking_details.php - View Single Booking Details
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Booking Details';
$system = new SalonSystem();
$conn = $system->getConnection();
$customerID = $_SESSION['user_id'];
$bookingID = $_GET['id'] ?? 0;

$booking = $system->getBookingById($bookingID);

if(!$booking || $booking['customerID'] != $customerID){
    header("Location: bookings.php");
    exit();
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Booking Details</h1>
        <p><?php echo date('F j, Y', strtotime($booking['bookingDate'])); ?> at <?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></p>
    </div>
    
    <div class="card">
        <div class="card-header">Appointment Information</div>
        <div class="card-body">
            <table style="width: 100%;">
                <tr><td style="width: 180px; font-weight: 600;">Service:</td><td><?php echo htmlspecialchars($booking['serviceName']); ?></td></tr>
                <tr><td style="font-weight: 600;">Staff:</td><td><?php echo htmlspecialchars($booking['staffName'] ?? 'Not assigned yet'); ?></td></tr>
                <tr><td style="font-weight: 600;">Date:</td><td><?php echo date('F j, Y', strtotime($booking['bookingDate'])); ?></td></tr>
                <tr><td style="font-weight: 600;">Time:</td><td><?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></td></tr>
                <tr><td style="font-weight: 600;">Status:</td><td><?php echo statusBadge($booking['bookingStatus']); ?></td></tr>
                <tr><td style="font-weight: 600;">Payment Status:</td><td><?php echo statusBadge($booking['paymentStatus']); ?></td></tr>
                <?php if($booking['home_address']): ?>
                <tr><td style="font-weight: 600;">Home Address:</td><td><?php echo nl2br(htmlspecialchars($booking['home_address'])); ?></td></tr>
                <?php endif; ?>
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
                <tr><td style="width: 180px; font-weight: 600;">Total Amount:</td><td>₱<?php echo number_format($booking['total_amount']); ?></td></tr>
                <tr><td style="font-weight: 600;">Downpayment Paid:</td><td>₱<?php echo number_format($booking['downpayment_amount']); ?></td></tr>
                <?php if($booking['discount_amount'] > 0): ?>
                <tr><td style="font-weight: 600;">Discount Applied:</td><td>₱<?php echo number_format($booking['discount_amount']); ?></td></tr>
                <?php endif; ?>
                <tr><td style="font-weight: 600;">Remaining Balance:</td><td>₱<?php echo number_format($booking['total_amount'] - $booking['downpayment_amount']); ?></td></tr>
            </table>
        </div>
    </div>
    
    <div style="margin-top: 20px;">
        <a href="bookings.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Back to Bookings</a>
        <?php if($booking['bookingStatus'] == 'pending'): ?>
        <a href="?cancel=<?php echo $booking['bookingID']; ?>" class="btn-danger" onclick="return confirm('Cancel this booking?')">Cancel Booking</a>
        <?php endif; ?>
        <?php if($booking['bookingStatus'] == 'approved' && $booking['paymentStatus'] != 'confirmed'): ?>
        <a href="upload_payment.php?booking_id=<?php echo $booking['bookingID']; ?>" class="btn-primary">Upload Payment</a>
        <?php endif; ?>
    </div>
</main>

<?php include 'footer.php'; ?>
