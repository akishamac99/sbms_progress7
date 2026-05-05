<?php
// staff/bookings.php - All My Assigned Bookings
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'My Bookings';
$system = new SalonSystem();
$conn = $system->getConnection();
$staffID = $_SESSION['user_id'];

$error = '';
$success = '';

// Approve booking assigned to this staff
if(isset($_GET['approve'])){
    $bookingID = $_GET['approve'];

    $stmt = $conn->prepare("
        UPDATE booking 
        SET bookingStatus = 'approved'
        WHERE bookingID = :bookingID
        AND staffID = :staffID
        AND bookingStatus = 'pending'
    ");

    $result = $stmt->execute([
        ':bookingID' => $bookingID,
        ':staffID' => $staffID
    ]);

    if($result && $stmt->rowCount() > 0){
        $success = "Booking approved successfully.";
    } else {
        $error = "Unable to approve booking.";
    }
}

// Decline booking assigned to this staff
if(isset($_GET['decline'])){
    $bookingID = $_GET['decline'];

    $stmt = $conn->prepare("
        UPDATE booking 
        SET bookingStatus = 'declined'
        WHERE bookingID = :bookingID
        AND staffID = :staffID
        AND bookingStatus = 'pending'
    ");

    $result = $stmt->execute([
        ':bookingID' => $bookingID,
        ':staffID' => $staffID
    ]);

    if($result && $stmt->rowCount() > 0){
        $success = "Booking declined successfully.";
    } else {
        $error = "Unable to decline booking.";
    }
}

// Get all assigned bookings, including pending bookings chosen by customer
$stmt = $conn->prepare("
    SELECT b.*, s.serviceName, 
           CONCAT(c.firstName, ' ', c.lastName) as customerName,
           c.contactNumber
    FROM booking b
    JOIN service s ON b.serviceID = s.serviceID
    JOIN customer c ON b.customerID = c.customerID
    WHERE b.staffID = :staff 
    AND b.bookingStatus IN ('pending', 'approved', 'completed', 'no-show', 'declined')
    ORDER BY b.bookingDate DESC, b.bookingTime DESC
");
$stmt->execute([':staff' => $staffID]);
$bookings = $stmt->fetchAll();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>My Assigned Bookings</h1>
        <p>View, approve, or decline customer appointments assigned to you</p>
    </div>

    <?php if($error): ?>
        <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if($success): ?>
        <div class="success-msg"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-body">
            <input 
                type="text" 
                id="searchBookings" 
                class="form-control" 
                placeholder="Search by customer or service..." 
                style="width: 300px; margin-bottom: 15px;" 
                onkeyup="filterBookings()"
            >

            <table class="table" id="bookingsTable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Status</th>
                        <th>Attendance</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach($bookings as $booking): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?></td>
                        <td><?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></td>

                        <td>
                            <?php echo htmlspecialchars($booking['customerName']); ?><br>
                            <small><?php echo htmlspecialchars($booking['contactNumber']); ?></small>
                        </td>

                        <td><?php echo htmlspecialchars($booking['serviceName']); ?></td>

                        <td><?php echo statusBadge($booking['bookingStatus']); ?></td>

                        <td>
                            <?php if($booking['attendance_status'] == 'present'): ?>
                                <span class="pill p-conf">Present</span>
                            <?php elseif($booking['attendance_status'] == 'no-show'): ?>
                                <span class="pill p-cancel">No-Show</span>
                            <?php else: ?>
                                <span class="pill p-pend">Pending</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <a href="booking_details.php?id=<?php echo $booking['bookingID']; ?>" class="btn-outline btn-sm">View</a>

                            <?php if($booking['bookingStatus'] == 'pending'): ?>
                                <a 
                                    href="?approve=<?php echo $booking['bookingID']; ?>" 
                                    class="btn-success btn-sm"
                                    onclick="return confirm('Approve this booking?');"
                                >
                                    Approve
                                </a>

                                <a 
                                    href="?decline=<?php echo $booking['bookingID']; ?>" 
                                    class="btn-danger btn-sm"
                                    onclick="return confirm('Decline this booking?');"
                                >
                                    Decline
                                </a>
                            <?php endif; ?>

                            <?php if($booking['bookingStatus'] == 'approved' && $booking['attendance_status'] == 'pending'): ?>
                                <a href="attendance.php?booking=<?php echo $booking['bookingID']; ?>" class="btn-primary btn-sm">Mark</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if(count($bookings) == 0): ?>
                <p style="text-align: center; padding: 40px;">No bookings assigned to you yet.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
function filterBookings() {
    let input = document.getElementById('searchBookings').value.toLowerCase();
    let rows = document.querySelectorAll('#bookingsTable tbody tr');

    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(input) ? '' : 'none';
    });
}
</script>

<?php include 'footer.php'; ?>