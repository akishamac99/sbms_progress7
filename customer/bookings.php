<?php
// customer/bookings.php - View My Bookings
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'My Bookings';
$system = new SalonSystem();
$conn = $system->getConnection();
$customerID = $_SESSION['user_id'];

// Cancel pending booking
if(isset($_GET['cancel'])){
    $bookingID = $_GET['cancel'];
    $result = $system->cancelBookingByCustomer($bookingID);
    if($result){
        $system->addNotification('customer', $customerID, 'Booking Cancelled', 'Your pending booking has been cancelled.');
        header("Location: bookings.php");
        exit();
    }
}

$bookings = $system->getCustomerBookings($customerID);

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>My Bookings</h1>
        <p>View all your appointment history</p>
    </div>
    
    <div class="card">
        <div class="card-body">
            <input type="text" id="searchBookings" class="form-control" placeholder="Search by service..." style="width: 300px; margin-bottom: 15px;" onkeyup="filterTable('searchBookings', 'bookingsTable', 1)">
            <table class="table" id="bookingsTable">
                <thead>
                    <tr><th>Service</th><th>Date</th><th>Time</th><th>Status</th><th>Payment</th><th>Amount</th><th></th>
                </thead>
                <tbody>
                    <?php foreach($bookings as $booking): ?>
                    <tr>
                        <td><?php echo htmlspecialchars(substr($booking['serviceName'], 0, 40)); ?></td>
                        <td><?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?></td>
                        <td><?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></td>
                        <td><?php echo statusBadge($booking['bookingStatus']); ?></td>
                        <td><?php echo statusBadge($booking['paymentStatus']); ?></td>
                        <td>₱<?php echo number_format($booking['total_amount']); ?></td>
                        <td class="action-cell">
                            <div class="action-menu">
                                <button class="btn-menu" onclick="toggleMenu(this)">⋮</button>
                                <div class="menu-dropdown">
                                    <?php if($booking['bookingStatus'] == 'pending'): ?>
                                    <a href="booking_details.php?id=<?php echo $booking['bookingID']; ?>" title="View booking details">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                    <a href="?cancel=<?php echo $booking['bookingID']; ?>" class="menu-danger" onclick="return confirm('Are you sure you want to cancel this booking?')">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                    <?php elseif($booking['bookingStatus'] == 'approved' && $booking['paymentStatus'] != 'confirmed'): ?>
                                    <a href="booking_details.php?id=<?php echo $booking['bookingID']; ?>">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                    <a href="upload_payment.php?booking_id=<?php echo $booking['bookingID']; ?>" class="menu-success">
                                        <i class="fas fa-credit-card"></i> Pay Now
                                    </a>
                                    <?php elseif($booking['bookingStatus'] == 'completed'): ?>
                                    <a href="booking_details.php?id=<?php echo $booking['bookingID']; ?>">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                    <a href="feedback.php?booking=<?php echo $booking['bookingID']; ?>">
                                        <i class="fas fa-star"></i> Rate Service
                                    </a>
                                    <?php else: ?>
                                    <a href="booking_details.php?id=<?php echo $booking['bookingID']; ?>">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if(count($bookings) == 0): ?>
            <p style="text-align: center; padding: 40px;">No bookings yet. <a href="services.php">Book a service now!</a></p>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
function filterTable(inputId, tableId, columnIndex) {
    let input = document.getElementById(inputId);
    let filter = input.value.toLowerCase();
    let table = document.getElementById(tableId);
    let rows = table.getElementsByTagName('tr');
    
    for (let i = 1; i < rows.length; i++) {
        let cells = rows[i].getElementsByTagName('td');
        if (cells.length > columnIndex) {
            let cellValue = cells[columnIndex].textContent || cells[columnIndex].innerText;
            if (cellValue.toLowerCase().indexOf(filter) > -1) {
                rows[i].style.display = '';
            } else {
                rows[i].style.display = 'none';
            }
        }
    }
}
</script>

<?php include 'footer.php'; ?>