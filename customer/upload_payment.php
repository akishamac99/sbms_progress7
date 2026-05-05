<?php
// customer/upload_payment.php - Upload Payment Proof
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Upload Payment Proof';
$system = new SalonSystem();
$conn = $system->getConnection();
$customerID = $_SESSION['user_id'];
$bookingID = $_GET['booking_id'] ?? 0;

// Get booking details
$stmt = $conn->prepare("
    SELECT b.*, COALESCE(NULLIF(b.service, ''), s.serviceName) as serviceName 
    FROM booking b 
    JOIN service s ON b.serviceID = s.serviceID 
    WHERE b.bookingID = :id AND b.customerID = :customer
");
$stmt->execute([':id' => $bookingID, ':customer' => $customerID]);
$booking = $stmt->fetch();

if(!$booking){
    header("Location: bookings.php");
    exit();
}

$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['payment_proof'])){
    $file = $_FILES['payment_proof'];
    
    if($file['error'] == 0){
        $fileName = time() . '_' . $file['name'];
        $uploadDir = '../uploads/payments/';
        
        if(!is_dir($uploadDir)){
            mkdir($uploadDir, 0777, true);
        }
        
        $uploadPath = $uploadDir . $fileName;
        
        if(move_uploaded_file($file['tmp_name'], $uploadPath)){
            // Update booking with payment proof
            $stmt = $conn->prepare("UPDATE booking SET payment_proof = :proof, payment_proof_name = :name, paymentStatus = 'proof-submitted' WHERE bookingID = :id");
            $stmt->execute([':proof' => $uploadPath, ':name' => $fileName, ':id' => $bookingID]);
            
            // Add payment record
            $stmt = $conn->prepare("
                INSERT INTO payment (bookingID, payType, amount, payStatus, referenceNo, payment_proof) 
                VALUES (:booking, 'gcash', :amount, 'proof-submitted', :ref, :proof)
            ");
            $stmt->execute([
                ':booking' => $bookingID,
                ':amount' => $booking['downpayment_amount'],
                ':ref' => 'REF' . time(),
                ':proof' => $uploadPath
            ]);
            
            // Add notification
            $system->addNotification('customer', $customerID, 'Payment Proof Uploaded', 'Your payment proof has been uploaded. Our team will verify it shortly.');
            
            $success = "Payment proof uploaded successfully! Our team will verify your payment.";
        } else {
            $error = "Failed to upload file.";
        }
    } else {
        $error = "Please select a valid image file.";
    }
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Upload Payment Proof</h1>
        <p>Booking: <?php echo htmlspecialchars($booking['serviceName']); ?> on <?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?></p>
    </div>
    
    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
        <div style="margin-top: 20px;">
            <a href="bookings.php" class="btn-primary">View My Bookings</a>
        </div>
    <?php endif; ?>
    
    <?php if(!$success): ?>
    <div class="card">
        <div class="card-body">
            <div style="background: rgba(139, 58, 82, 0.08); padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 3px solid var(--primary);">
                <p><strong>💰 Payment Details:</strong></p>
                <p>Amount to pay: <strong>₱<?php echo number_format($booking['downpayment_amount']); ?></strong></p>
                <p>GCash Number: <strong>0917-123-4567</strong></p>
                <p>Account Name: <strong>Janet Angel Salon</strong></p>
                <p>Booking Date: <strong><?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?> at <?php echo date('g:i A', strtotime($booking['bookingTime'])); ?></strong></p>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Upload Screenshot/Proof of Payment</label>
                    <input type="file" name="payment_proof" accept="image/*" class="form-control" required>
                    <small>Please upload a clear screenshot of your GCash or bank transfer transaction</small>
                </div>
                <button type="submit" class="btn-primary">Upload Proof</button>
                <a href="bookings.php" class="btn-secondary">Skip for Now</a>
            </form>
        </div>
    </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>
