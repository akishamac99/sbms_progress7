<?php
// owner/payments.php - Confirm and Reject Payments
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Payment Management';
$system = new SalonSystem();
$conn = $system->getConnection();
$success = '';
$error = '';

// Confirm payment
if(isset($_GET['confirm'])){
    $paymentID = $_GET['confirm'];
    $bookingID = $_GET['booking_id'] ?? 0;
    
    $stmt = $conn->prepare("UPDATE payment SET payStatus = 'confirmed' WHERE payID = :id");
    $result = $stmt->execute([':id' => $paymentID]);
    
    if($result){
        $stmt = $conn->prepare("UPDATE booking SET paymentStatus = 'confirmed' WHERE bookingID = :id");
        $stmt->execute([':id' => $bookingID]);
        
        $stmt = $conn->prepare("SELECT customerID FROM booking WHERE bookingID = :id");
        $stmt->execute([':id' => $bookingID]);
        $booking = $stmt->fetch();
        
        $system->addNotification('customer', $booking['customerID'], 'Payment Confirmed', 'Your payment has been confirmed!');
        $success = "Payment confirmed successfully!";
    }
}

// Reject payment
if(isset($_GET['reject'])){
    $paymentID = $_GET['reject'];
    $bookingID = $_GET['booking_id'] ?? 0;
    
    $stmt = $conn->prepare("UPDATE payment SET payStatus = 'failed' WHERE payID = :id");
    $result = $stmt->execute([':id' => $paymentID]);
    
    if($result){
        $stmt = $conn->prepare("UPDATE booking SET paymentStatus = 'rejected' WHERE bookingID = :id");
        $stmt->execute([':id' => $bookingID]);
        
        $stmt = $conn->prepare("SELECT customerID FROM booking WHERE bookingID = :id");
        $stmt->execute([':id' => $bookingID]);
        $booking = $stmt->fetch();
        
        $system->addNotification('customer', $booking['customerID'], 'Payment Rejected', 'Your payment proof was rejected. Please upload a clear screenshot.');
        $success = "Payment rejected!";
    }
}

// Get all payments
$stmt = $conn->prepare("
    SELECT p.*, b.bookingRef, CONCAT(c.firstName, ' ', c.lastName) as customerName, s.serviceName, b.customerID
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
    SELECT p.*, b.bookingRef, CONCAT(c.firstName, ' ', c.lastName) as customerName, s.serviceName, b.customerID
    FROM payment p
    JOIN booking b ON p.bookingID = b.bookingID
    JOIN customer c ON b.customerID = c.customerID
    JOIN service s ON b.serviceID = s.serviceID
    WHERE p.payStatus = 'proof-submitted'
    ORDER BY p.payDate ASC
");
$stmt->execute();
$pendingPayments = $stmt->fetchAll();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Payment Management</h1>
        <p>Review, confirm, and manage customer payments</p>
    </div>
    
    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <!-- Pending Payments Section -->
    <div class="card">
        <div class="card-header" style="background: rgba(230, 81, 0, 0.1);">
            <span>💰 Pending Payment Verification (<?php echo count($pendingPayments); ?>)</span>
        </div>
        <div class="card-body">
            <?php if(count($pendingPayments) > 0): ?>
            <table class="table">
                <thead>
                    <tr><th>Date</th><th>Booking Ref</th><th>Customer</th><th>Service</th><th>Amount</th><th>Method</th><th>Proof</th><th>Action</th>
                </thead>
                <tbody>
                    <?php foreach($pendingPayments as $payment): ?>
                    <tr style="background: rgba(230, 81, 0, 0.05);">
                        <td><?php echo date('M d, Y g:i A', strtotime($payment['payDate'])); ?></td>
                        <td><?php echo $payment['bookingRef']; ?></td>
                        <td><?php echo htmlspecialchars($payment['customerName']); ?></td>
                        <td><?php echo htmlspecialchars($payment['serviceName']); ?></td>
                        <td>₱<?php echo number_format($payment['amount']); ?></td>
                        <td><?php echo ucfirst($payment['payType']); ?></td>
                        <td>
                            <?php if($payment['payment_proof']): ?>
                            <a href="<?php echo $payment['payment_proof']; ?>" target="_blank" class="btn-outline btn-sm">View</a>
                            <?php else: ?>
                            No proof
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 5px;">
                                <a href="?confirm=<?php echo $payment['payID']; ?>&booking_id=<?php echo $payment['bookingID']; ?>" class="btn-success btn-sm" onclick="return confirm('Confirm this payment?')">Confirm</a>
                                <a href="?reject=<?php echo $payment['payID']; ?>&booking_id=<?php echo $payment['bookingID']; ?>" class="btn-danger btn-sm" onclick="return confirm('Reject this payment?')">Reject</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>No pending payment verifications.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- All Payments Section -->
    <div class="card">
        <div class="card-header">📋 All Payment History</div>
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