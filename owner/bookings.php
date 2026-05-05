<?php
// owner/bookings.php - Manage All Bookings (Full CRUD)
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'All Bookings';
$system = new SalonSystem();
$conn = $system->getConnection();
$success = '';
$error = '';

// Get all staff
$staff = $system->getAllStaff();

// Delete booking
if(isset($_GET['delete'])){
    $bookingID = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM booking WHERE bookingID = :id");
    $result = $stmt->execute([':id' => $bookingID]);
    
    if($result){
        $success = "Booking deleted successfully!";
    } else {
        $error = "Failed to delete booking.";
    }
}

// Approve booking with staff assignment
if(isset($_GET['approve'])){
    $bookingID = $_GET['approve'];
    $staffID = $_GET['staff_id'] ?? '';

    $stmt = $conn->prepare("SELECT staffID, customerID, bookingRef, bookingDate, bookingTime FROM booking WHERE bookingID = :id");
    $stmt->execute([':id' => $bookingID]);
    $currentBooking = $stmt->fetch(PDO::FETCH_ASSOC);

    $finalStaffID = !empty($staffID) ? $staffID : ($currentBooking['staffID'] ?? null);

    if($finalStaffID && $system->isStaffAvailable($finalStaffID, $currentBooking['bookingDate'], $currentBooking['bookingTime'])){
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
            $system->addNotification('customer', $currentBooking['customerID'], 'Booking Approved', "Your booking {$currentBooking['bookingRef']} has been approved.");
            $success = "Booking approved successfully!";
        }
    } else {
        $error = "Please select an available staff member to assign.";
    }
}

// Reassign approved booking
if(isset($_GET['reassign'])){
    $bookingID = $_GET['reassign'];
    $staffID = $_GET['staff_id'] ?? '';

    $stmt = $conn->prepare("SELECT customerID, bookingRef, bookingDate, bookingTime FROM booking WHERE bookingID = :id");
    $stmt->execute([':id' => $bookingID]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if($staffID && $system->isStaffAvailable($staffID, $booking['bookingDate'], $booking['bookingTime'])){
        $stmt = $conn->prepare("UPDATE booking SET staffID = :staff WHERE bookingID = :id");
        $result = $stmt->execute([':staff' => $staffID, ':id' => $bookingID]);

        if($result){
            $system->addNotification('customer', $booking['customerID'], 'Staff Updated', "The assigned staff for booking {$booking['bookingRef']} has been updated.");
            $success = "Staff reassigned successfully!";
        }
    } else {
        $error = "Please select an available staff member.";
    }
}

// Cancel booking
if(isset($_GET['cancel'])){
    $bookingID = $_GET['cancel'];
    $reason = $_GET['reason'] ?? 'Cancelled by owner';
    $stmt = $conn->prepare("UPDATE booking SET bookingStatus = 'cancelled', cancellation_reason = :reason WHERE bookingID = :id");
    $result = $stmt->execute([':reason' => $reason, ':id' => $bookingID]);
    
    if($result){
        $stmt = $conn->prepare("SELECT customerID FROM booking WHERE bookingID = :id");
        $stmt->execute([':id' => $bookingID]);
        $booking = $stmt->fetch();
        
        $system->addNotification('customer', $booking['customerID'], 'Booking Cancelled', 'Your booking has been cancelled by management.');
        $success = "Booking cancelled successfully!";
    }
}

// Get filter
$filter = $_GET['filter'] ?? 'all';

// Get all bookings with filters
$sql = "
    SELECT b.*, COALESCE(NULLIF(b.service, ''), s.serviceName) as serviceName, 
           CONCAT(c.firstName, ' ', c.lastName) as customerName,
           c.contactNumber,
           CONCAT(st.firstName, ' ', st.lastName) as staffName
    FROM booking b
    JOIN service s ON b.serviceID = s.serviceID
    JOIN customer c ON b.customerID = c.customerID
    LEFT JOIN salon_staff st ON b.staffID = st.staffID
    WHERE 1=1
";

if($filter == 'pending'){
    $sql .= " AND b.bookingStatus = 'pending'";
} elseif($filter == 'approved'){
    $sql .= " AND b.bookingStatus = 'approved'";
} elseif($filter == 'completed'){
    $sql .= " AND b.bookingStatus = 'completed'";
} elseif($filter == 'cancelled'){
    $sql .= " AND b.bookingStatus = 'cancelled'";
}

$sql .= " ORDER BY b.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$allBookings = $stmt->fetchAll();

// Get pending bookings for quick approval section
$stmt = $conn->prepare("
    SELECT b.*, COALESCE(NULLIF(b.service, ''), s.serviceName) as serviceName, CONCAT(c.firstName, ' ', c.lastName) as customerName, c.contactNumber,
           CONCAT(st.firstName, ' ', st.lastName) as staffName
    FROM booking b
    JOIN service s ON b.serviceID = s.serviceID
    JOIN customer c ON b.customerID = c.customerID
    LEFT JOIN salon_staff st ON b.staffID = st.staffID
    WHERE b.bookingStatus = 'pending'
    ORDER BY b.created_at ASC
");
$stmt->execute();
$pendingBookings = $stmt->fetchAll();

$statusCounts = [
    'pending' => 0,
    'approved' => 0,
    'completed' => 0,
    'cancelled' => 0
];

foreach ($allBookings as $booking) {
    $status = $booking['bookingStatus'] ?? '';
    if (isset($statusCounts[$status])) {
        $statusCounts[$status]++;
    }
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-toolbar">
        <div class="page-header">
            <h1>All Bookings</h1>
            <p>View, approve, and manage all customer bookings</p>
        </div>
        <div class="page-toolbar-actions">
            <div class="action-menu">
                <button type="button" class="btn-menu" onclick="toggleMenu(this)">...</button>
                <div class="menu-dropdown">
                    <button type="button" onclick="exportToExcel()">
                        <i class="fas fa-file-export"></i> Export to Excel
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="summary-grid">
        <div class="summary-card">
            <span class="summary-label">Visible Bookings</span>
            <div class="summary-value"><?php echo count($allBookings); ?></div>
            <p class="summary-note">Current list based on the selected filter</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Pending</span>
            <div class="summary-value"><?php echo $statusCounts['pending']; ?></div>
            <p class="summary-note">Needs staff assignment or approval</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Approved</span>
            <div class="summary-value"><?php echo $statusCounts['approved']; ?></div>
            <p class="summary-note">Ready for service delivery</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Completed</span>
            <div class="summary-value"><?php echo $statusCounts['completed']; ?></div>
            <p class="summary-note">Finished appointments on record</p>
        </div>
    </div>
    
    <?php if(count($pendingBookings) > 0 && $filter != 'pending'): ?>
    <div class="card">
        <div class="card-header">
            <span>Pending Approval</span>
            <span class="badge"><?php echo count($pendingBookings); ?> waiting</span>
        </div>
        <div class="card-body">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Customer</th><th>Service</th><th>Schedule</th><th>Contact</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($pendingBookings as $booking): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($booking['customerName']); ?></td>
                            <td><?php echo htmlspecialchars($booking['serviceName']); ?></td>
                            <td>
                                <?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?><br>
                                <span class="muted-text"><?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($booking['contactNumber']); ?></td>
                            <td>
                                <div class="action-menu">
                                    <button type="button" class="btn-menu" onclick="toggleMenu(this)">...</button>
                                    <div class="menu-dropdown">
                                        <a href="booking_details.php?id=<?php echo $booking['bookingID']; ?>">
                                            <i class="fas fa-eye"></i> View Details
                                        </a>
                                        <button type="button" class="menu-success" onclick="openModal('approveBookingModal_<?php echo $booking['bookingID']; ?>')">
                                            <i class="fas fa-check"></i> Assign & Approve
                                        </button>
                                        <a href="?cancel=<?php echo $booking['bookingID']; ?>&reason=Cancelled by owner" class="menu-danger" onclick="return confirm('Are you sure you want to decline this booking?')">
                                            <i class="fas fa-times"></i> Decline
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <span>Filter Bookings</span>
        </div>
        <div class="card-body">
            <div class="filter-row">
                <a href="?filter=all" class="btn <?php echo $filter == 'all' ? 'btn-primary' : 'btn-outline'; ?>">All</a>
                <a href="?filter=pending" class="btn <?php echo $filter == 'pending' ? 'btn-primary' : 'btn-outline'; ?>">Pending</a>
                <a href="?filter=approved" class="btn <?php echo $filter == 'approved' ? 'btn-primary' : 'btn-outline'; ?>">Approved</a>
                <a href="?filter=completed" class="btn <?php echo $filter == 'completed' ? 'btn-primary' : 'btn-outline'; ?>">Completed</a>
                <a href="?filter=cancelled" class="btn <?php echo $filter == 'cancelled' ? 'btn-primary' : 'btn-outline'; ?>">Cancelled</a>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <span>Bookings List</span>
            <div class="card-toolbar">
                <input type="text" id="searchBookings" class="form-control search-control" placeholder="Search by customer or service" onkeyup="filterBookings()">
            </div>
        </div>
        <div class="card-body">
            <div class="table-wrap">
                <table class="table" id="bookingsTable">
                    <thead>
                        <tr><th>Ref</th><th>Customer</th><th>Service</th><th>Schedule</th><th>Staff</th><th>Status</th><th>Payment</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($allBookings as $booking): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($booking['bookingRef']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($booking['customerName']); ?><br>
                                <span class="muted-text"><?php echo htmlspecialchars($booking['contactNumber']); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($booking['serviceName']); ?></td>
                            <td>
                                <?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?><br>
                                <span class="muted-text"><?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($booking['staffName'] ?? 'Unassigned'); ?></td>
                            <td><?php echo statusBadge($booking['bookingStatus']); ?></td>
                            <td><?php echo statusBadge($booking['paymentStatus']); ?></td>
                            <td>
                                <div class="action-menu">
                                    <button type="button" class="btn-menu" onclick="toggleMenu(this)">...</button>
                                    <div class="menu-dropdown">
                                        <a href="booking_details.php?id=<?php echo $booking['bookingID']; ?>">
                                            <i class="fas fa-eye"></i> View Details
                                        </a>
                                        <?php if($booking['bookingStatus'] == 'pending'): ?>
                                        <button type="button" class="menu-success" onclick="openModal('approveBookingModal_<?php echo $booking['bookingID']; ?>')">
                                            <i class="fas fa-check"></i> Assign & Approve
                                        </button>
                                        <a href="?cancel=<?php echo $booking['bookingID']; ?>&reason=Cancelled by owner" class="menu-danger" onclick="return confirm('Are you sure you want to decline this booking?')">
                                            <i class="fas fa-times"></i> Decline
                                        </a>
                                        <?php endif; ?>
                                        <?php if($booking['bookingStatus'] == 'approved'): ?>
                                        <button type="button" class="menu-success" onclick="openModal('reassignBookingModal_<?php echo $booking['bookingID']; ?>')">
                                            <i class="fas fa-user-pen"></i> Reassign Staff
                                        </button>
                                        <a href="?cancel=<?php echo $booking['bookingID']; ?>&reason=Cancelled by owner" class="menu-danger" onclick="return confirm('Are you sure you want to cancel this approved booking?')">
                                            <i class="fas fa-times"></i> Cancel
                                        </a>
                                        <?php endif; ?>
                                        <a href="?delete=<?php echo $booking['bookingID']; ?>" class="menu-danger" onclick="return confirm('Delete this booking permanently? This cannot be undone.')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php foreach($allBookings as $booking): ?>
    <?php if($booking['bookingStatus'] == 'pending'): ?>
    <div class="modal" id="approveBookingModal_<?php echo $booking['bookingID']; ?>">
        <div class="modal-overlay">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Assign Staff & Approve</h3>
                    <button type="button" class="close-modal">&times;</button>
                </div>
                <form method="GET" class="compact-list">
                    <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                    <input type="hidden" name="approve" value="<?php echo $booking['bookingID']; ?>">
                    <div class="detail-list">
                        <div class="detail-row"><strong>Booking Ref</strong><span><?php echo htmlspecialchars($booking['bookingRef']); ?></span></div>
                        <div class="detail-row"><strong>Customer</strong><span><?php echo htmlspecialchars($booking['customerName']); ?></span></div>
                        <div class="detail-row"><strong>Service</strong><span><?php echo htmlspecialchars($booking['serviceName']); ?></span></div>
                        <div class="detail-row"><strong>Schedule</strong><span><?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?> at <?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></span></div>
                    </div>
                    <div class="form-group">
                        <label>Assign Staff *</label>
                        <select name="staff_id" class="form-control" required>
                            <option value="">Select Staff</option>
                            <?php foreach($staff as $s): ?>
                            <option value="<?php echo $s['staffID']; ?>"><?php echo htmlspecialchars($s['fullname']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-outline close-modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Approve Booking</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if($booking['bookingStatus'] == 'approved'): ?>
    <div class="modal" id="reassignBookingModal_<?php echo $booking['bookingID']; ?>">
        <div class="modal-overlay">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Reassign Staff</h3>
                    <button type="button" class="close-modal">&times;</button>
                </div>
                <form method="GET" class="compact-list">
                    <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                    <input type="hidden" name="reassign" value="<?php echo $booking['bookingID']; ?>">
                    <div class="detail-list">
                        <div class="detail-row"><strong>Booking Ref</strong><span><?php echo htmlspecialchars($booking['bookingRef']); ?></span></div>
                        <div class="detail-row"><strong>Customer</strong><span><?php echo htmlspecialchars($booking['customerName']); ?></span></div>
                        <div class="detail-row"><strong>Current Staff</strong><span><?php echo htmlspecialchars($booking['staffName'] ?? 'Unassigned'); ?></span></div>
                        <div class="detail-row"><strong>Schedule</strong><span><?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?> at <?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></span></div>
                    </div>
                    <div class="form-group">
                        <label>Choose Replacement Staff *</label>
                        <select name="staff_id" class="form-control" required>
                            <option value="">Select Staff</option>
                            <?php foreach($staff as $s): ?>
                            <option value="<?php echo $s['staffID']; ?>"><?php echo htmlspecialchars($s['fullname']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-outline close-modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Assignment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
<?php endforeach; ?>

<script>
function filterBookings() {
    let input = document.getElementById('searchBookings').value.toLowerCase();
    let rows = document.querySelectorAll('#bookingsTable tbody tr');
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(input) ? '' : 'none';
    });
}

function exportToExcel() {
    let table = document.getElementById('bookingsTable');
    let html = table.outerHTML;
    let url = 'data:application/vnd.ms-excel,' + encodeURIComponent(html);
    let link = document.createElement('a');
    link.download = 'bookings.xls';
    link.href = url;
    link.click();
}
</script>

<?php include 'footer.php'; ?>
