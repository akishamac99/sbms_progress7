<?php
// owner/attendance.php - View All Attendance
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Attendance';
$system = new SalonSystem();
$conn = $system->getConnection();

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
    <div class="page-toolbar">
        <div class="page-header">
            <h1>Attendance Records</h1>
            <p>Monitor customer attendance for all appointments</p>
        </div>
        <span class="badge"><i class="fas fa-clipboard-check"></i> <?php echo count($attendances); ?> records</span>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="owner-toolbar">
                <div class="owner-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchAttendance" class="form-control" placeholder="Search customer, service, or staff..." onkeyup="filterAttendance()">
                </div>
            </div>

            <div class="owner-table-wrap">
                <table class="table" id="attendanceTable">
                    <thead>
                        <tr><th>Date</th><th>Customer</th><th>Service</th><th>Staff</th><th>Attendance</th></tr>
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
                                <span class="pill p-conf"><i class="fas fa-check"></i> Present</span>
                                <?php elseif($att['attendance_status'] == 'no-show'): ?>
                                <span class="pill p-cancel"><i class="fas fa-times"></i> No-Show</span>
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
