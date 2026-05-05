<?php
// manager/staff.php - View Staff Directory
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Staff Directory';
$system = new SalonSystem();
$staff = $system->getAllStaff();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Staff Directory</h1>
        <p>View all salon staff (read-only)</p>
    </div>
    
    <div class="card">
        <div class="card-body">
            <input type="text" id="searchStaff" class="form-control" placeholder="Search by name or role..." style="width: 300px; margin-bottom: 15px;" onkeyup="filterStaff()">
            <table class="table" id="staffTable">
                <thead>
                    <tr><th>Name</th><th>Role</th><th>Specialization</th><th>Contact</th><th>Schedule</th>
                </thead>
                <tbody>
                    <?php foreach($staff as $s): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($s['fullname']); ?> (<?php echo htmlspecialchars($s['username']); ?>)</td>
                        <td><?php echo htmlspecialchars($s['role']); ?></td>
                        <td><?php echo htmlspecialchars($s['specialization'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($s['contactNumber'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($s['schedule'] ?? '-'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
function filterStaff() {
    let input = document.getElementById('searchStaff').value.toLowerCase();
    let rows = document.querySelectorAll('#staffTable tbody tr');
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(input) ? '' : 'none';
    });
}
</script>

<?php include 'footer.php'; ?>