<?php
// owner/customers.php - Manage Customers (Block/Unblock)
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Customers';
$system = new SalonSystem();
$conn = $system->getConnection();
$success = '';
$error = '';

if(isset($_GET['block'])){
    $customerID = $_GET['block'];
    $stmt = $conn->prepare("UPDATE customer SET accountStatus = 'blocked' WHERE customerID = :id");
    if($stmt->execute([':id' => $customerID])){
        $success = "Customer blocked successfully!";
    }
}

if(isset($_GET['unblock'])){
    $customerID = $_GET['unblock'];
    $stmt = $conn->prepare("UPDATE customer SET accountStatus = 'active' WHERE customerID = :id");
    if($stmt->execute([':id' => $customerID])){
        $success = "Customer unblocked successfully!";
    }
}

if(isset($_GET['delete'])){
    $customerID = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM customer WHERE customerID = :id");
    if($stmt->execute([':id' => $customerID])){
        $success = "Customer deleted successfully!";
    }
}

$stmt = $conn->prepare("
    SELECT c.*,
           COUNT(b.bookingID) as total_bookings,
           SUM(CASE WHEN b.bookingStatus = 'completed' THEN 1 ELSE 0 END) as completed,
           SUM(b.total_amount) as total_spent
    FROM customer c
    LEFT JOIN booking b ON c.customerID = b.customerID
    GROUP BY c.customerID
    ORDER BY c.firstName
");
$stmt->execute();
$customers = $stmt->fetchAll();
$activeCustomers = 0;
foreach($customers as $customer){
    if($customer['accountStatus'] == 'active'){
        $activeCustomers++;
    }
}
$blockedCustomers = count($customers) - $activeCustomers;

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-toolbar">
        <div class="page-header">
            <h1>Customer Records</h1>
            <p>View and manage all registered customers</p>
        </div>
        <div class="topbar-actions">
            <span class="badge"><i class="fas fa-user-check"></i> <?php echo $activeCustomers; ?> active</span>
            <span class="badge"><i class="fas fa-user-lock"></i> <?php echo $blockedCustomers; ?> blocked</span>
        </div>
    </div>

    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <div class="owner-toolbar">
                <div class="owner-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchCustomer" class="form-control" placeholder="Search name, email, or contact..." onkeyup="filterCustomers()">
                </div>
            </div>

            <div class="owner-table-wrap">
                <table class="table" id="customersTable">
                    <thead>
                        <tr><th>Customer</th><th>Contact</th><th>Email</th><th>Bookings</th><th>Completed</th><th>Total Spent</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($customers as $customer): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($customer['firstName'] . ' ' . $customer['lastName']); ?></strong></td>
                            <td><?php echo htmlspecialchars($customer['contactNumber']); ?></td>
                            <td><?php echo htmlspecialchars($customer['email']); ?></td>
                            <td><?php echo $customer['total_bookings'] ?? 0; ?></td>
                            <td><?php echo $customer['completed'] ?? 0; ?></td>
                            <td>PHP <?php echo number_format($customer['total_spent'] ?? 0); ?></td>
                            <td>
                                <?php if($customer['accountStatus'] == 'active'): ?>
                                <span class="pill p-conf">Active</span>
                                <?php else: ?>
                                <span class="pill p-cancel">Blocked</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-row">
                                    <?php if($customer['accountStatus'] == 'active'): ?>
                                    <a href="?block=<?php echo $customer['customerID']; ?>" class="btn btn-warning btn-sm" onclick="return confirm('Block this customer?')">Block</a>
                                    <?php else: ?>
                                    <a href="?unblock=<?php echo $customer['customerID']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Unblock this customer?')">Unblock</a>
                                    <?php endif; ?>
                                    <a href="?delete=<?php echo $customer['customerID']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this customer permanently? This will delete all their bookings!')">Delete</a>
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
