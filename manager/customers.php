<?php
// manager/customers.php - View Customer Records
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Customers';
$system = new SalonSystem();
$conn = $system->getConnection();

$stmt = $conn->prepare("
    SELECT c.*, 
           COUNT(b.bookingID) as total_bookings,
           SUM(CASE WHEN b.bookingStatus = 'completed' THEN 1 ELSE 0 END) as completed,
           SUM(b.total_amount) as total_spent
    FROM customer c
    LEFT JOIN booking b ON c.customerID = b.customerID
    WHERE c.accountStatus = 'active'
    GROUP BY c.customerID
    ORDER BY c.firstName
");
$stmt->execute();
$customers = $stmt->fetchAll();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Customer Records</h1>
        <p>View all registered customers</p>
    </div>
    
    <div class="card">
        <div class="card-body">
            <input type="text" id="searchCustomer" class="form-control" placeholder="Search by name, email, or contact..." style="width: 300px; margin-bottom: 15px;" onkeyup="filterCustomers()">
            <table class="table" id="customersTable">
                <thead>
                    <tr><th>Name</th><th>Contact</th><th>Email</th><th>Total Bookings</th><th>Completed</th><th>Total Spent</th><th>Registered</th>
                </thead>
                <tbody>
                    <?php foreach($customers as $customer): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($customer['firstName'] . ' ' . $customer['lastName']); ?></td>
                        <td><?php echo htmlspecialchars($customer['contactNumber']); ?></td>
                        <td><?php echo htmlspecialchars($customer['email']); ?></td>
                        <td><?php echo $customer['total_bookings'] ?? 0; ?></td>
                        <td><?php echo $customer['completed'] ?? 0; ?></td>
                        <td>₱<?php echo number_format($customer['total_spent'] ?? 0); ?></td>
                        <td><?php echo date('M d, Y', strtotime($customer['createdAt'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
function filterCustomers() {
    let input = document.getElementById('searchCustomer').value.toLowerCase();
    let rows = document.querySelectorAll('#customersTable tbody tr');
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(input) ? '' : 'none';
    });
}
</script>

<?php include 'footer.php'; ?>