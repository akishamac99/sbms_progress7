<?php
// staff/attendance.php - Mark Customer Attendance
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Mark Attendance';
$system = new SalonSystem();
$conn = $system->getConnection();
$staffID = $_SESSION['user_id'];
$error = '';
$success = '';

// Get specific booking if passed
$bookingID = $_GET['booking'] ?? 0;

// Mark attendance
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mark_attendance'])){
    $bookingID = $_POST['booking_id'];
    $attendance = $_POST['attendance_status'];
    
    // Update attendance
    $stmt = $conn->prepare("UPDATE booking SET attendance_status = :attendance WHERE bookingID = :id AND staffID = :staff");
    $result = $stmt->execute([':attendance' => $attendance, ':id' => $bookingID, ':staff' => $staffID]);
    
    // If marked present, also update booking status to completed
    if($attendance == 'present'){
        $stmt = $conn->prepare("UPDATE booking SET bookingStatus = 'completed' WHERE bookingID = :id");
        $stmt->execute([':id' => $bookingID]);
        
        // Add notification to customer
        $stmt = $conn->prepare("SELECT customerID FROM booking WHERE bookingID = :id");
        $stmt->execute([':id' => $bookingID]);
        $booking = $stmt->fetch();
        
        $system->addNotification('customer', $booking['customerID'], 'Service Completed', 'Your service has been completed. Thank you for visiting!');
    }
    
    if($result){
        $success = "Attendance marked successfully!";
    } else {
        $error = "Failed to mark attendance.";
    }
}

// Get today's appointments for this staff
$stmt = $conn->prepare("
    SELECT b.*, s.serviceName, 
           CONCAT(c.firstName, ' ', c.lastName) as customerName,
           c.contactNumber
    FROM booking b
    JOIN service s ON b.serviceID = s.serviceID
    JOIN customer c ON b.customerID = c.customerID
    WHERE b.staffID = :staff AND b.bookingDate = CURDATE() 
    AND b.bookingStatus = 'approved'
    ORDER BY b.bookingTime ASC
");
$stmt->execute([':staff' => $staffID]);
$todayAppointments = $stmt->fetchAll();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Mark Customer Attendance</h1>
        <p>Update attendance status for today's appointments</p>
    </div>
    
    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">Today's Appointments</div>
        <div class="card-body">
            <?php if(count($todayAppointments) > 0): ?>
            <table class="table">
                <thead>
                    <tr><th>Time</th><th>Customer</th><th>Service</th><th>Contact</th><th>Current Status</th><th>Action</th>
                </thead>
                <tbody>
                    <?php foreach($todayAppointments as $appt): ?>
                    <tr>
                        <td><?php echo date('g:i A', strtotime($appt['bookingTime'])); ?></td>
                        <td><?php echo htmlspecialchars($appt['customerName']); ?></td>
                        <td><?php echo htmlspecialchars($appt['serviceName']); ?></td>
                        <td><?php echo htmlspecialchars($appt['contactNumber']); ?></td>
                        <td>
                            <?php if($appt['attendance_status'] == 'present'): ?>
                            <span class="pill p-conf">Present</span>
                            <?php elseif($appt['attendance_status'] == 'no-show'): ?>
                            <span class="pill p-cancel">No-Show</span>
                            <?php else: ?>
                            <span class="pill p-pend">Pending</span>
                            <?php endif; ?>
                         </td>
                        <td>
                            <?php if($appt['attendance_status'] == 'pending'): ?>
                            <form method="POST" style="display: inline-block;">
                                <input type="hidden" name="booking_id" value="<?php echo $appt['bookingID']; ?>">
                                <button type="submit" name="mark_attendance" value="present" class="btn-success btn-sm" onclick="this.form.attendance_status.value='present'">✓ Present</button>
                                <button type="submit" name="mark_attendance" value="no-show" class="btn-danger btn-sm" onclick="this.form.attendance_status.value='no-show'">✗ No-Show</button>
                                <input type="hidden" name="attendance_status" value="">
                            </form>
                            <?php else: ?>
                            <span class="pill p-conf">Completed</span>
                            <?php endif; ?>
                         </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p style="text-align: center; padding: 40px;">No appointments scheduled for today.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>