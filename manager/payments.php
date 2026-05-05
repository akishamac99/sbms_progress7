<?php
// manager/payments.php - View Payment Status
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Payments';
$system = new SalonSystem();
$conn = $system->getConnection();

// Get all payments
$stmt = $conn->prepare("
    SELECT p.*, b.bookingRef, CONCAT(c.firstName, ' ', c.lastName) as customerName, s.serviceName
    FROM payment p
    JOIN booking b ON p.bookingID = b.bookingID
    JOIN customer c ON b.customerID = c.customerID
    JOIN service s ON b.serviceID = s.serviceID
    ORDER BY p.payDate DESC
");
$stmt->execute();
$allPayments = $stmt->fetchAll();

// Get pending payments
$stmt = $conn->prepare("
    SELECT COUNT(*) as total FROM payment WHERE payStatus = 'proof-submitted'
");
$stmt->execute();
$pendingCount = $stmt->fetch()['total'];

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Payment Management</h1>
        <p>Monitor customer payments</p>
    </div>
    
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-num"><?php echo count($allPayments); ?></div>
            <div class="stat-lbl">Total Payments</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color: var(--warning);"><?php echo $pendingCount; ?></div>
            <div class="stat-lbl">Pending Verification</div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">Payment Records</div>
        <div class="card-body">
            <input type="text" id="searchPayments" class="form-control" placeholder="Search by customer..." style="width: 300px; margin-bottom: 15px;" onkeyup="filterPayments()">
            <table class="table" id="paymentsTable">
                <thead>
                    <tr><th>Date</th><th>Booking Ref</th><th>Customer</th><th>Service</th><th>Amount</th><th>Method</th><th>Status</th><th>Proof</th>
                </thead>
                <tbody>
                    <?php foreach($allPayments as $payment): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($payment['payDate'])); ?></td>
                        <td><?php echo $payment['bookingRef']; ?></td>
                        <td><?php echo htmlspecialchars($payment['customerName']); ?></td>
                        <td><?php echo htmlspecialchars($payment['serviceName']); ?></td>
                        <td>₱<?php echo number_format($payment['amount']); ?></td>
                        <td><?php echo ucfirst($payment['payType']); ?></td>
                        <td><?php echo statusBadge($payment['payStatus']); ?></td>
                        <td>
                            <?php if($payment['payment_proof']): ?>
                            <a href="<?php echo $payment['payment_proof']; ?>" target="_blank" class="btn-outline btn-sm">View</a>
                            <?php else: ?>
                            —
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
function filterPayments() {
    let input = document.getElementById('searchPayments').value.toLowerCase();
    let rows = document.querySelectorAll('#paymentsTable tbody tr');
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(input) ? '' : 'none';
    });
}
</script>

<?php include 'footer.php'; ?>