<?php
// staff/dashboard.php - Show bookings assigned to this staff
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Dashboard';
$system = new SalonSystem();
$conn = $system->getConnection();
$staffID = $_SESSION['user_id'];

// Get bookings assigned to this staff
$stmt = $conn->prepare("
    SELECT b.*, s.serviceName, 
           CONCAT(c.firstName, ' ', c.lastName) as customerName,
           c.contactNumber
    FROM booking b
    JOIN service s ON b.serviceID = s.serviceID
    JOIN customer c ON b.customerID = c.customerID
    WHERE b.staffID = :staff AND b.bookingStatus = 'approved'
    ORDER BY b.bookingDate ASC, b.bookingTime ASC
");
$stmt->execute([':staff' => $staffID]);
$myBookings = $stmt->fetchAll();

// Get today's bookings for this staff
$stmt = $conn->prepare("
    SELECT b.*, s.serviceName, 
           CONCAT(c.firstName, ' ', c.lastName) as customerName,
           c.contactNumber
    FROM booking b
    JOIN service s ON b.serviceID = s.serviceID
    JOIN customer c ON b.customerID = c.customerID
    WHERE b.staffID = :staff AND b.bookingDate = CURDATE() AND b.bookingStatus = 'approved'
    ORDER BY b.bookingTime ASC
");
$stmt->execute([':staff' => $staffID]);
$todayBookings = $stmt->fetchAll();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>My Appointments</h1>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
    </div>
    
    <!-- Today's Appointments -->
    <div class="card">
        <div class="card-header">
            <span><i class="fas fa-sun"></i> Today's Appointments - <?php echo date('F d, Y'); ?></span>
        </div>
        <div class="card-body">
            <?php if(count($todayBookings) > 0): ?>
            <table class="table">
                <thead>
                    <tr><th>Time</th><th>Customer</th><th>Service</th><th>Contact</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach($todayBookings as $booking): ?>
                    <tr>
                        <td><?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></td>
                        <td><?php echo htmlspecialchars($booking['customerName']); ?></td>
                        <td><?php echo htmlspecialchars($booking['serviceName']); ?></td>
                        <td><?php echo htmlspecialchars($booking['contactNumber']); ?></td>
                        <td class="action-cell">
                            <a href="attendance.php?booking=<?php echo $booking['bookingID']; ?>" class="btn-primary btn-sm"><i class="fas fa-check-circle"></i> Mark Attendance</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>No appointments scheduled for today.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- All Upcoming Appointments -->
    <div class="card">
        <div class="card-header">
            <span><i class="fas fa-calendar-alt"></i> All Upcoming Appointments</span>
        </div>
        <div class="card-body">
            <?php if(count($myBookings) > 0): ?>
            <table class="table">
                <thead>
                    <tr><th>Date</th><th>Time</th><th>Customer</th><th>Service</th><th>Contact</th></tr>
                </thead>
                <tbody>
                    <?php foreach($myBookings as $booking): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?></td>
                        <td><?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></td>
                        <td><?php echo htmlspecialchars($booking['customerName']); ?></td>
                        <td><?php echo htmlspecialchars($booking['serviceName']); ?></td>
                        <td><?php echo htmlspecialchars($booking['contactNumber']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>No upcoming appointments assigned to you.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>