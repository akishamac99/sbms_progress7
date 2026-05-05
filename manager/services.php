<?php
// manager/services.php - View Services (Read-only)
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Services';
$system = new SalonSystem();
$services = $system->getAllServices();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Service List</h1>
        <p>View all available services (read-only)</p>
    </div>
    
    <div class="card">
        <div class="card-body">
            <input type="text" id="searchService" class="form-control" placeholder="Search by service name..." style="width: 300px; margin-bottom: 15px;" onkeyup="filterServices()">
            <table class="table" id="servicesTable">
                <thead>
                    <tr><th>Service Name</th><th>Category</th><th>Price</th><th>Duration</th><th>Description</th>
                </thead>
                <tbody>
                    <?php foreach($services as $service): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($service['serviceName']); ?></td>
                        <td><?php echo htmlspecialchars($service['category'] ?? 'General'); ?></td>
                        <td>₱<?php echo number_format($service['servicePrice']); ?></td>
                        <td><?php echo date('g:i', strtotime($service['duration'])); ?> mins</td>
                        <td><?php echo htmlspecialchars($service['description'] ?? ''); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
function filterServices() {
    let input = document.getElementById('searchService').value.toLowerCase();
    let rows = document.querySelectorAll('#servicesTable tbody tr');
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(input) ? '' : 'none';
    });
}
</script>

<?php include 'footer.php'; ?>