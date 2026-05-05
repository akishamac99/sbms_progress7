<?php
session_start();
include '../config/database.php';
include '../includes/functions.php';

requireRole('customer');

$page_title = 'Checkout';
$system = new SalonSystem();
$conn = $system->getConnection();
$customerID = $_SESSION['user_id'];
$error = '';

$cartItems = $system->getCartItems($customerID);

if(empty($cartItems)){
    header("Location: services.php");
    exit();
}

if($system->hasUnpaidBookings($customerID)){
    $_SESSION['flash_message'] = ['text' => 'Please settle your unpaid booking before creating another booking.', 'type' => 'error'];
    header("Location: services.php");
    exit();
}

$cartTotal = 0;
$downpaymentTotal = 0;
$downpaymentPercent = (float)$system->getPolicyValue('downpayment_percent', 20);
foreach($cartItems as $item){
    $cartTotal += $item['servicePrice'];
    $downpaymentTotal += $item['servicePrice'] * ($downpaymentPercent / 100);
}

$customer = $system->getCustomerById($customerID);

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $paymentType = $_POST['payment_type'] ?? 'full';
    $paymentMethod = $_POST['payment_method'] ?? 'gcash';
    $homeAddress = $_POST['home_address'] ?? null;
    $specialRequest = $_POST['special_request'] ?? null;
    $promoCode = trim($_POST['promo_code'] ?? '');

    // Filter cart to only selected items
    $selectedCartIDs = array_map('intval', $_POST['selected_items'] ?? []);
    if(empty($selectedCartIDs)){
        $error = 'Please select at least one service to check out.';
    } else {
        $cartItems = array_filter($cartItems, function($item) use ($selectedCartIDs){
            return in_array((int)$item['cartID'], $selectedCartIDs);
        });
        $cartItems = array_values($cartItems);
        // Recalculate totals for selected items only
        $cartTotal = 0;
        $downpaymentTotal = 0;
        foreach($cartItems as $item){
            $cartTotal += $item['servicePrice'];
            $downpaymentTotal += $item['servicePrice'] * ($downpaymentPercent / 100);
        }
    }

    if(empty($error)){
    $maxBookings = (int)$system->getPolicyValue('max_bookings_per_slot', 10);
    foreach($cartItems as $item){
        if(empty($item['bookingDate']) || empty($item['bookingTime'])){
            $error = 'Every service in your cart must have a selected date and time.';
            break;
        }

        if($system->getSlotBookingCount($item['bookingDate'], $item['bookingTime']) >= $maxBookings){
            $error = 'One selected time slot has reached the booking limit. Please update your cart.';
            break;
        }

        if(!empty($item['staffID']) && !$system->isStaffAvailable($item['staffID'], $item['bookingDate'], $item['bookingTime'])){
            $error = 'One selected staff member is no longer available. Please update your cart.';
            break;
        }
    }
    } // end if(empty($error)) for selected items check

    if(empty($error) && $paymentMethod !== 'cash' && empty($_FILES['payment_proof']['name'])){
        $error = 'Please upload proof of payment, or choose cash payment.';
    }
    
    $bookingRef = 'BK' . time() . rand(100, 999);
    $serviceType = $homeAddress ? 'home_service' : 'salon';
    
    $firstItem = $cartItems[0];
    $serviceID = $firstItem['serviceID'];
    $staffID = !empty($firstItem['staffID']) ? $firstItem['staffID'] : null;
    $bookingDate = $firstItem['bookingDate'] ?? date('Y-m-d');
    $bookingTime = $firstItem['bookingTime'] ?? '09:00:00';
    
    $servicesList = [];
    foreach($cartItems as $item){
        $servicesList[] = $item['serviceName'];
    }
    $servicesStr = implode(', ', $servicesList);
    
    $discount = 0;
    $discountReason = null;
    if(empty($error) && $promoCode !== ''){
        $promo = $system->validatePromo($promoCode, $cartTotal);
        if($promo['valid']){
            $discount = $promo['discount'];
            $discountReason = $promoCode;
            $cartTotal -= $discount;
            $downpaymentTotal = $cartTotal * ($downpaymentPercent / 100);
            $system->applyPromo($promoCode);
        } else {
            $error = 'Promo code is invalid, expired, or does not meet the minimum spend.';
        }
    }

    if(empty($error)){
    $stmt = $conn->prepare("
        INSERT INTO booking (
            bookingRef, customerID, serviceID, service, staffID, bookingDate, bookingTime, 
            bookingStatus, paymentStatus, payment_type, total_amount, downpayment_amount, discount_amount,
            discount_reason, service_type, home_address, special_request, created_at
        ) VALUES (
            :ref, :customer, :service_id, :service_names, :staff, :date, :time, 
            'pending', 'pending', :payment_type, :total, :down, :discount,
            :discount_reason, :type, :address, :special, NOW()
        )
    ");
    
    $result = $stmt->execute([
        ':ref' => $bookingRef,
        ':customer' => $customerID,
        ':service_id' => $serviceID,
        ':service_names' => $servicesStr,
        ':staff' => $staffID,
        ':date' => $bookingDate,
        ':time' => $bookingTime,
        ':payment_type' => $paymentType,
        ':total' => $cartTotal,
        ':down' => $downpaymentTotal,
        ':discount' => $discount,
        ':discount_reason' => $discountReason,
        ':type' => $serviceType,
        ':address' => $homeAddress,
        ':special' => $specialRequest
    ]);
    
    if($result){
        $bookingID = $conn->lastInsertId();
        $amountDue = $paymentType == 'partial' ? $downpaymentTotal : $cartTotal;

        if(!empty($_FILES['payment_proof']['name']) && $_FILES['payment_proof']['error'] == 0){
            $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $_FILES['payment_proof']['name']);
            $fileName = time() . '_' . $safeName;
            $uploadDir = '../uploads/payments/';

            if(!is_dir($uploadDir)){
                mkdir($uploadDir, 0777, true);
            }

            $uploadPath = $uploadDir . $fileName;

            if(move_uploaded_file($_FILES['payment_proof']['tmp_name'], $uploadPath)){
                $stmt = $conn->prepare("UPDATE booking SET payment_proof = :proof, payment_proof_name = :name, paymentStatus = 'proof-submitted' WHERE bookingID = :id");
                $stmt->execute([':proof' => $uploadPath, ':name' => $fileName, ':id' => $bookingID]);

                $stmt = $conn->prepare("
                    INSERT INTO payment (bookingID, payType, amount, payStatus, referenceNo, payment_proof)
                    VALUES (:booking, :type, :amount, 'proof-submitted', :ref, :proof)
                ");
                $stmt->execute([
                    ':booking' => $bookingID,
                    ':type' => $paymentMethod,
                    ':amount' => $amountDue,
                    ':ref' => 'REF' . time(),
                    ':proof' => $uploadPath
                ]);
            }
        } elseif($paymentMethod == 'cash'){
            $stmt = $conn->prepare("
                INSERT INTO payment (bookingID, payType, amount, payStatus, referenceNo)
                VALUES (:booking, 'cash', :amount, 'pending', :ref)
            ");
            $stmt->execute([
                ':booking' => $bookingID,
                ':amount' => $amountDue,
                ':ref' => 'CASH' . time()
            ]);
        }
        
        $system->clearCart($customerID);
        
        $system->addNotification('customer', $customerID, 'Booking Submitted', 'Your booking has been submitted for approval.');
        
        $ownerStmt = $conn->prepare("SELECT staffID FROM salon_staff WHERE role = 'Owner' LIMIT 1");
        $ownerStmt->execute();
        $owner = $ownerStmt->fetch();
        if($owner){
            $system->addNotification('staff', $owner['staffID'], 'New Booking', "New booking #{$bookingRef} from {$customer['fullname']} needs approval.");
        }
        
        $managerStmt = $conn->prepare("SELECT staffID FROM salon_staff WHERE role = 'Manager' LIMIT 1");
        $managerStmt->execute();
        $manager = $managerStmt->fetch();
        if($manager){
            $system->addNotification('staff', $manager['staffID'], 'New Booking', "New booking #{$bookingRef} from {$customer['fullname']} needs approval.");
        }
        
        header("Location: bookings.php");
        exit();
    } else {
        $error = "Failed to create booking. Please try again.";
    }
    }
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Checkout</h1>
        <p>Review your booking and make payment</p>
    </div>
    
    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">Order Summary</div>
        <div class="card-body">
            <p style="margin-bottom:10px; color:var(--brown-medium); font-size:14px;"><i class="fas fa-info-circle"></i> Select the services you want to check out. Uncheck any you want to save for later.</p>
            <table class="table">
                <thead>
                    <tr><th style="width:36px;"></th><th>Service</th><th>Staff</th><th>Date</th><th>Time</th><th>Price</th>
                </thead>
                <tbody>
                    <?php foreach($cartItems as $item): ?>
                    <tr>
                        <td><input type="checkbox" name="selected_items[]" value="<?php echo $item['cartID']; ?>" form="checkoutForm" checked style="width:16px;height:16px;cursor:pointer;" onchange="recalcTotal()"></td>
                        <td><?php echo htmlspecialchars($item['serviceName']); ?></td>
                        <td>
                            <?php 
                            if($item['staffID']){
                                $staff = $system->getStaffById($item['staffID']);
                                echo htmlspecialchars($staff['fullname'] ?? 'Selected');
                            } else {
                                echo 'To be assigned';
                            }
                            ?>
                        </td>
                        <td><?php echo $item['bookingDate'] ? date('M d, Y', strtotime($item['bookingDate'])) : 'TBD'; ?></td>
                        <td><?php echo $item['bookingTime'] ? date('g:i A', strtotime($item['bookingTime'])) : 'TBD'; ?></td>
                        <td data-price="<?php echo $item['servicePrice']; ?>">₱<?php echo number_format($item['servicePrice']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr style="font-weight: bold; background: var(--pink-light);">
                        <td colspan="5" style="text-align: right;">Subtotal:</td>
                        <td id="subtotalDisplay">₱<?php echo number_format($cartTotal); ?></td>
                    </tr>
                    <tr style="font-weight: bold; background: var(--pink-light);">
                        <td colspan="5" style="text-align: right;">Downpayment (<?php echo number_format($downpaymentPercent); ?>%):</td>
                        <td id="downpaymentDisplay" style="color: var(--primary);">₱<?php echo number_format($downpaymentTotal); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">Payment Information</div>
        <div class="card-body">
            <form id="checkoutForm" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Payment Type</label>
                    <select name="payment_type" class="form-control" required>
                        <option value="full">Full Payment</option>
                        <option value="partial">Partial Payment (<?php echo number_format($downpaymentPercent); ?>% Downpayment)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment_method" class="form-control" required>
                        <option value="gcash">GCash / E-wallet</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="cash">Cash on Arrival</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Promo Code</label>
                    <input type="text" name="promo_code" class="form-control" placeholder="Optional discount code">
                </div>
                <div class="form-group">
                    <label>Home Address (for home service)</label>
                    <textarea name="home_address" class="form-control" rows="2" placeholder="Enter your address if this is a home service"><?php echo htmlspecialchars($customer['home_address'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Special Requests</label>
                    <textarea name="special_request" class="form-control" rows="2" placeholder="Any special requests?"></textarea>
                </div>
                <div style="background: rgba(197, 161, 91, 0.1); padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 3px solid var(--rose-gold);">
                    <p><strong>How to pay your downpayment:</strong></p>
                    <p>1. Send at least <strong>₱<?php echo number_format($downpaymentTotal); ?></strong> for downpayment, or <strong>₱<?php echo number_format($cartTotal); ?></strong> for full payment, to GCash: <strong>0917-123-4567</strong></p>
                    <p>2. Take a screenshot of your payment</p>
                    <p>3. Upload the proof below before placing your booking</p>
                </div>
                <div class="form-group">
                    <label>Upload Proof of Payment</label>
                    <input type="file" name="payment_proof" accept="image/*" class="form-control">
                    <small>Required for GCash or bank transfer. Cash payments can skip this.</small>
                </div>
                <button type="submit" class="btn-primary">Place Booking</button>
                <a href="services.php" class="btn-secondary">Back to Services</a>
            </form>
        </div>
    </div>
</main>

<script>
const downpaymentPercent = <?php echo $downpaymentPercent; ?>;

function recalcTotal(){
    let subtotal = 0;
    document.querySelectorAll('input[name="selected_items[]"]').forEach(cb => {
        if(cb.checked){
            const row = cb.closest('tr');
            const priceCell = row.querySelector('td[data-price]');
            if(priceCell) subtotal += parseFloat(priceCell.dataset.price);
        }
    });
    const downpayment = subtotal * (downpaymentPercent / 100);
    document.getElementById('subtotalDisplay').textContent = '₱' + subtotal.toLocaleString('en-PH', {minimumFractionDigits: 0, maximumFractionDigits: 0});
    document.getElementById('downpaymentDisplay').textContent = '₱' + downpayment.toLocaleString('en-PH', {minimumFractionDigits: 0, maximumFractionDigits: 0});
}
</script>

<?php include 'footer.php'; ?>