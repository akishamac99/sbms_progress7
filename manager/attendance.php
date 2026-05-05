<?php
// manager/attendance.php - Monitor Attendance
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Attendance';
$system = new SalonSystem();
$conn = $system->getConnection();

// Get all bookings with attendance status
$stmt = $conn->prepare("
    SELECT b.*, s.serviceName, 
           CONCAT(c.firstName, ' ', c.lastName) as customerName,
           CONCAT(st.firstName, ' ', st.lastName) as staffName
    FROM booking b
    JOIN service s ON b.serviceID = s.serviceID
    JOIN customer c ON b.customerID = c.customerID
    LEFT JOIN salon_staff st ON b.staffID = st.staffID
    WHERE b.bookingDate <= CURDATE()
    ORDER BY b.bookingDate DESC
");
$stmt->execute();
$attendances = $stmt->fetchAll();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Customer Attendance Records</h1>
        <p>Monitor customer attendance for appointments</p>
    </div>
    
    <div class="card">
        <div class="card-body">
            <input type="text" id="searchAttendance" class="form-control" placeholder="Search by customer or staff..." style="width: 300px; margin-bottom: 15px;" onkeyup="filterAttendance()">
            <table class="table" id="attendanceTable">
                <thead>
                    <tr><th>Date</th><th>Customer</th><th>Service</th><th>Staff</th><th>Attendance</th>
                </thead>
                <tbody>
                    <?php foreach($attendances as $att): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($att['bookingDate'])); ?></td>
                        <td><?php echo htmlspecialchars($att['customerName']); ?></td>
                        <td><?php echo htmlspecialchars($att['serviceName']); ?></td>
                        <td><?php echo htmlspecialchars($att['staffName'] ?? 'Unassigned'); ?></td>
                        <td>
                            <?php if($att['attendance_status'] == 'present'): ?>
                            <span class="pill p-conf">✓ Present</span>
                            <?php elseif($att['attendance_status'] == 'no-show'): ?>
                            <span class="pill p-cancel">✗ No-Show</span>
                            <?php else: ?>
                            <span class="pill p-pend">Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
function filterAttendance() {
    let input = document.getElementById('searchAttendance').value.toLowerCase();
    let rows = document.querySelectorAll('#attendanceTable tbody tr');
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(input) ? '' : 'none';
    });
}
</script>

<?php include 'footer.php'; ?>
