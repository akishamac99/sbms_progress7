<?php

session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Manage Bookings';
$system = new SalonSystem();
$conn = $system->getConnection();
$success = '';
$error = '';

// Get all staff for assignment
$staff = $system->getAllStaff();

// Approve booking with staff assignment
if(isset($_GET['approve'])){
    $bookingID = $_GET['approve'];
    $staffID = $_GET['staff_id'] ?? '';

    $stmt = $conn->prepare("SELECT staffID, customerID, bookingRef FROM booking WHERE bookingID = :id");
    $stmt->execute([':id' => $bookingID]);
    $currentBooking = $stmt->fetch(PDO::FETCH_ASSOC);

    $finalStaffID = !empty($staffID) ? $staffID : $currentBooking['staffID'];

    if($finalStaffID){
        $stmt = $conn->prepare("
            UPDATE booking 
            SET bookingStatus = 'approved', staffID = :staff 
            WHERE bookingID = :id
        ");

        $result = $stmt->execute([
            ':staff' => $finalStaffID,
            ':id' => $bookingID
        ]);

        if($result){
            $system->addNotification(
                'customer',
                $currentBooking['customerID'],
                'Booking Approved',
                "Your booking {$currentBooking['bookingRef']} has been approved."
            );

            $success = "Booking approved successfully!";
        }
    } else {
        $error = "Please select a staff member to assign.";
    }
}

// Decline booking
if(isset($_GET['decline'])){
    $bookingID = $_GET['decline'];
    $stmt = $conn->prepare("UPDATE booking SET bookingStatus = 'declined' WHERE bookingID = :id");
    $result = $stmt->execute([':id' => $bookingID]);
    
    if($result){
        $stmt = $conn->prepare("SELECT customerID, bookingRef FROM booking WHERE bookingID = :id");
        $stmt->execute([':id' => $bookingID]);
        $booking = $stmt->fetch();
        
        $system->addNotification('customer', $booking['customerID'], 'Booking Declined', "Your booking {$booking['bookingRef']} has been declined.");
        $success = "Booking declined successfully!";
    }
}

// Cancel approved booking
if(isset($_GET['cancel'])){
    $bookingID = $_GET['cancel'];
    $stmt = $conn->prepare("UPDATE booking SET bookingStatus = 'cancelled', cancellation_reason = 'Cancelled by manager' WHERE bookingID = :id");
    $result = $stmt->execute([':id' => $bookingID]);
    
    if($result){
        $stmt = $conn->prepare("SELECT customerID, bookingRef FROM booking WHERE bookingID = :id");
        $stmt->execute([':id' => $bookingID]);
        $booking = $stmt->fetch();
        
        $system->addNotification('customer', $booking['customerID'], 'Booking Cancelled', "Your booking {$booking['bookingRef']} has been cancelled by management.");
        $success = "Booking cancelled successfully!";
    }
}

// Get ALL bookings (no filtering)
$stmt = $conn->prepare("
   SELECT b.*, COALESCE(NULLIF(b.service, ''), s.serviceName) as serviceName, s.duration,
       CONCAT(c.firstName, ' ', c.lastName) as customerName,
       c.contactNumber,
       CONCAT(st.firstName, ' ', st.lastName) as staffName
        FROM booking b
        JOIN service s ON b.serviceID = s.serviceID
        JOIN customer c ON b.customerID = c.customerID
        LEFT JOIN salon_staff st ON b.staffID = st.staffID
    ORDER BY b.created_at DESC
");
$stmt->execute();
$allBookings = $stmt->fetchAll();

// Get pending bookings only
$stmt = $conn->prepare("
    SELECT b.*, COALESCE(NULLIF(b.service, ''), s.serviceName) as serviceName, s.duration,
           CONCAT(c.firstName, ' ', c.lastName) as customerName,
           c.contactNumber
    FROM booking b
    JOIN service s ON b.serviceID = s.serviceID
    JOIN customer c ON b.customerID = c.customerID
    WHERE b.bookingStatus = 'pending'
    ORDER BY b.created_at ASC
");
$stmt->execute();
$pendingBookings = $stmt->fetchAll();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Manage Bookings</h1>
        <p>Review, approve, and manage customer bookings</p>
    </div>
    
    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <!-- Pending Bookings Section -->
    <div class="card">
        <div class="card-header" style="background: rgba(230, 81, 0, 0.1);">
            <span>📋 Pending Approval (<?php echo count($pendingBookings); ?>)</span>
        </div>
        <div class="card-body">
            <?php if(count($pendingBookings) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Customer</th><th>Service</th><th>Date</th><th>Time</th><th>Contact</th><th>Assign Staff</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($pendingBookings as $booking): ?>
                    <tr style="background: rgba(230, 81, 0, 0.05);">
                        <td><?php echo htmlspecialchars($booking['customerName']); ?></td>
                        <td><?php echo htmlspecialchars($booking['serviceName']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?></td>
                        <td><?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></td>
                        <td><?php echo htmlspecialchars($booking['contactNumber']); ?></td>
                        <td>
                           <select id="staff_<?php echo $booking['bookingID']; ?>" class="form-control" style="width: 170px;">
                                <option value="">
                                    <?php echo !empty($booking['staffID']) ? 'Keep Preferred Staff' : 'Select Staff'; ?>
                                </option>

                                <?php foreach($staff as $s): ?>
                                    <option value="<?php echo $s['staffID']; ?>" <?php echo ($booking['staffID'] == $s['staffID']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($s['fullname']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <?php if(!empty($booking['staffName'])): ?>
                                <small>Preferred: <?php echo htmlspecialchars($booking['staffName']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-menu">
                                <button class="btn-menu" onclick="toggleMenu(this)">⋮</button>
                                <div class="menu-dropdown">
                                    <a href="booking_details.php?id=<?php echo $booking['bookingID']; ?>">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                    <button class="menu-success" onclick="approveBooking(<?php echo $booking['bookingID']; ?>)">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                    <a href="?decline=<?php echo $booking['bookingID']; ?>" class="menu-danger" onclick="return confirm('Are you sure you want to decline this booking?')">
                                        <i class="fas fa-times"></i> Decline
                                    </a>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>No pending bookings.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- All Bookings Section -->
    <div class="card">
        <div class="card-header">📅 All Bookings (<?php echo count($allBookings); ?>)</div>
        <div class="card-body">
            <input type="text" id="searchBookings" class="form-control" placeholder="Search by customer or service..." style="width: 300px; margin-bottom: 15px;" onkeyup="filterBookings()">
            <table class="table" id="bookingsTable">
                <thead>
                    <tr>
                        <th>Ref</th><th>Customer</th><th>Service</th><th>Date</th><th>Time</th><th>Staff</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($allBookings as $booking): ?>
                    <tr>
                        <td><?php echo $booking['bookingRef']; ?></td>
                        <td><?php echo htmlspecialchars($booking['customerName']); ?></td>
                        <td><?php echo htmlspecialchars($booking['serviceName']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?></td>
                        <td><?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></td>
                        <td><?php echo htmlspecialchars($booking['staffName'] ?? 'Unassigned'); ?></td>
                        <td>
                            <?php 
                            if($booking['bookingStatus'] == 'pending') echo '<span class="pill p-pend">Pending</span>';
                            elseif($booking['bookingStatus'] == 'approved') echo '<span class="pill p-conf">Approved</span>';
                            elseif($booking['bookingStatus'] == 'completed') echo '<span class="pill p-comp">Completed</span>';
                            elseif($booking['bookingStatus'] == 'cancelled') echo '<span class="pill p-cancel">Cancelled</span>';
                            else echo '<span class="pill">'.$booking['bookingStatus'].'</span>';
                            ?>
                        </td>
                        <td>
                            <div class="action-menu">
                                <button class="btn-menu" onclick="toggleMenu(this)">⋮</button>
                                <div class="menu-dropdown">
                                    <a href="booking_details.php?id=<?php echo $booking['bookingID']; ?>">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                    <?php if($booking['bookingStatus'] == 'approved'): ?>
                                    <a href="?cancel=<?php echo $booking['bookingID']; ?>" class="menu-danger" onclick="return confirm('Are you sure you want to cancel this booking?')">
                                        <i class="fas fa-times"></i> Cancel Booking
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
</main>

<script>
function approveBooking(bookingId){
    let staffSelect = document.getElementById('staff_' + bookingId);
    let staffId = staffSelect.value;

    window.location.href = '?approve=' + bookingId + '&staff_id=' + staffId;
}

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
