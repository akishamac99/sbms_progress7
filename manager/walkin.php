<?php
// manager/walkin.php - Add Walk-In Booking
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Walk-In Booking';
$system = new SalonSystem();
$conn = $system->getConnection();
$success = '';
$error = '';

$services = $system->getAllServices();
$staff = $system->getAllStaff();

$timeSlots = ['09:00:00', '10:00:00', '11:00:00', '13:00:00', '14:00:00', '15:00:00', '16:00:00', '17:00:00'];
$timeDisplay = ['9:00 AM', '10:00 AM', '11:00 AM', '1:00 PM', '2:00 PM', '3:00 PM', '4:00 PM', '5:00 PM'];

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $customerName = trim($_POST['customer_name']);
    $contactNumber = trim($_POST['contact_number']);
    $serviceID = $_POST['service_id'];
    $staffID = !empty($_POST['staff_id']) ? $_POST['staff_id'] : null;
    $bookingDate = $_POST['booking_date'];
    $bookingTime = $_POST['booking_time'];
    $totalAmount = $_POST['total_amount'];
    $downpayment = $totalAmount * 0.2;
    $paymentType = $_POST['payment_type'];
    
    if(empty($customerName)){
        $error = 'Customer name is required';
    } else {
        $stmt = $conn->prepare("SELECT customerID FROM customer WHERE contactNumber = :contact");
        $stmt->execute([':contact' => $contactNumber]);
        $customer = $stmt->fetch();
        
        if(!$customer){
            $stmt = $conn->prepare("
                INSERT INTO customer (firstName, lastName, email, password, contactNumber, accountStatus, is_verified) 
                VALUES (:first, :last, :email, :pass, :contact, 'active', 1)
            ");
            $stmt->execute([
                ':first' => $customerName,
                ':last' => '(Walk-in)',
                ':email' => 'walkin_' . time() . '@temp.com',
                ':pass' => 'walkin123',
                ':contact' => $contactNumber ?: '09170000000'
            ]);
            $customerID = $conn->lastInsertId();
        } else {
            $customerID = $customer['customerID'];
        }
        
        $bookingRef = 'BK' . time() . rand(100, 999);
        
        $stmt = $conn->prepare("
            INSERT INTO booking (bookingRef, customerID, serviceID, staffID, bookingDate, bookingTime, 
                                 bookingStatus, paymentStatus, total_amount, downpayment_amount, payment_type, created_at) 
            VALUES (:ref, :customer, :service, :staff, :date, :time, 'approved', 'paid', :total, :down, :type, NOW())
        ");
        $result = $stmt->execute([
            ':ref' => $bookingRef,
            ':customer' => $customerID,
            ':service' => $serviceID,
            ':staff' => $staffID,
            ':date' => $bookingDate,
            ':time' => $bookingTime,
            ':total' => $totalAmount,
            ':down' => $downpayment,
            ':type' => $paymentType
        ]);
        
        if($result){
            $success = "Walk-in booking added successfully!";
        } else {
            $error = "Failed to add walk-in booking.";
        }
    }
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-toolbar">
        <div class="page-header">
            <h1>Walk-In Booking</h1>
            <p>Create bookings quickly while keeping the desk view clean</p>
        </div>
        <div class="page-toolbar-actions">
            <button type="button" class="btn btn-primary" onclick="openModal('walkinBookingModal')">Add Walk-In Booking</button>
        </div>
    </div>
    
    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="summary-grid">
        <div class="summary-card">
            <span class="summary-label">Available Services</span>
            <div class="summary-value"><?php echo count($services); ?></div>
            <p class="summary-note">Current services ready for booking</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Available Staff</span>
            <div class="summary-value"><?php echo count($staff); ?></div>
            <p class="summary-note">Assignable team members</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Standard Slots</span>
            <div class="summary-value">8</div>
            <p class="summary-note">Time options available today</p>
        </div>
    </div>

    <div class="content-grid">
        <div class="panel-stack">
            <div class="info-panel">
                <h3>Front-Desk Guide</h3>
                <p>Use the booking modal only when you are ready to enter the appointment. The page stays lightweight, while the modal keeps the full workflow one click away.</p>
                <div class="callout-card" style="margin-top: 16px;">
                    <h4>Recommended flow</h4>
                    <ul>
                        <li>Ask the customer for their preferred service.</li>
                        <li>Confirm the date and time before assigning staff.</li>
                        <li>Use partial payment only when collecting the 20% reservation amount.</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="panel-stack">
            <div class="info-panel">
                <h3>Booking Preview</h3>
                <div class="read-only-grid">
                    <div class="info-item">
                        <span class="info-item-label">Selected Service</span>
                        <span class="info-item-value" id="previewService">None selected yet</span>
                    </div>
                    <div class="info-item">
                        <span class="info-item-label">Assigned Staff</span>
                        <span class="info-item-value" id="previewStaff">Any available staff</span>
                    </div>
                    <div class="info-item">
                        <span class="info-item-label">Schedule</span>
                        <span class="info-item-value" id="previewSchedule"><?php echo date('M d, Y'); ?> at 9:00 AM</span>
                    </div>
                    <div class="info-item">
                        <span class="info-item-label">Estimated Total</span>
                        <span class="info-item-value" id="previewTotal">&#8369;0.00</span>
                    </div>
                    <div class="info-item">
                        <span class="info-item-label">Downpayment Guide</span>
                        <span class="info-item-value" id="previewDownpayment">&#8369;0.00</span>
                    </div>
                </div>
            </div>
            <div class="muted-box">
                Walk-in bookings are saved as approved. Review the preview before submitting so the front desk can move quickly without backtracking.
            </div>
        </div>
    </div>
</main>

<div class="modal" id="walkinBookingModal">
    <div class="modal-overlay">
        <div class="modal-content modal-lg">
            <div class="modal-header">
                <h3>Add Walk-In Booking</h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <form method="POST" class="form-grid">
                <div class="form-group">
                    <label>Customer Name *</label>
                    <input type="text" name="customer_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="tel" name="contact_number" class="form-control" placeholder="Optional">
                </div>
                <div class="form-group">
                    <label>Service *</label>
                    <select name="service_id" id="serviceSelect" class="form-control" required onchange="updateWalkinSummary()">
                        <option value="">Select Service</option>
                        <?php foreach($services as $service): ?>
                        <option value="<?php echo $service['serviceID']; ?>" data-price="<?php echo $service['servicePrice']; ?>">
                            <?php echo htmlspecialchars($service['serviceName']); ?> - &#8369;<?php echo number_format($service['servicePrice'], 2); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assign Staff</label>
                    <select name="staff_id" id="staffSelect" class="form-control" onchange="updateWalkinSummary()">
                        <option value="">Any available staff</option>
                        <?php foreach($staff as $s): ?>
                        <option value="<?php echo $s['staffID']; ?>"><?php echo htmlspecialchars($s['fullname']); ?> (<?php echo htmlspecialchars($s['specialization'] ?? 'General'); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Date *</label>
                    <input type="date" name="booking_date" id="bookingDate" class="form-control beauty-date" value="<?php echo date('Y-m-d'); ?>" data-placeholder="Select walk-in date" required onchange="updateWalkinSummary()">
                </div>
                <div class="form-group">
                    <label>Time *</label>
                    <select name="booking_time" id="bookingTime" class="form-control beauty-time" required onchange="updateWalkinSummary()">
                        <?php for($i = 0; $i < count($timeSlots); $i++): ?>
                        <option value="<?php echo $timeSlots[$i]; ?>"><?php echo $timeDisplay[$i]; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Total Amount (&#8369;)</label>
                    <input type="number" step="0.01" name="total_amount" id="totalAmount" class="form-control" readonly>
                </div>
                <div class="form-group">
                    <label>Payment Type</label>
                    <select name="payment_type" id="paymentType" class="form-control" onchange="updateWalkinSummary()">
                        <option value="full">Full Payment</option>
                        <option value="partial">Partial (20% Downpayment)</option>
                    </select>
                </div>
                <div class="form-group full">
                    <div class="muted-box">
                        The selected service automatically sets the amount. The preview on the page updates as you choose the schedule and payment type.
                    </div>
                </div>
                <div class="modal-actions form-group full">
                    <button type="button" class="btn btn-outline close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Walk-In Booking</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateWalkinSummary() {
    const serviceSelect = document.getElementById('serviceSelect');
    const staffSelect = document.getElementById('staffSelect');
    const dateInput = document.getElementById('bookingDate');
    const timeSelect = document.getElementById('bookingTime');
    const totalInput = document.getElementById('totalAmount');
    const paymentType = document.getElementById('paymentType');

    if (!serviceSelect) {
        return;
    }

    const selectedService = serviceSelect.options[serviceSelect.selectedIndex];
    const selectedStaff = staffSelect.options[staffSelect.selectedIndex];
    const price = parseFloat(selectedService?.getAttribute('data-price') || 0);
    const downpayment = price * 0.2;
    const rawDate = dateInput.value;
    const rawTime = timeSelect.options[timeSelect.selectedIndex]?.text || '';

    totalInput.value = price ? price.toFixed(2) : '';

    document.getElementById('previewService').textContent = selectedService?.value ? selectedService.text.split(' - ')[0] : 'None selected yet';
    document.getElementById('previewStaff').textContent = selectedStaff?.value ? selectedStaff.text : 'Any available staff';
    document.getElementById('previewSchedule').textContent = rawDate ? new Date(rawDate + 'T00:00:00').toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) + ' at ' + rawTime : 'Pick a date and time';
    document.getElementById('previewTotal').innerHTML = '&#8369;' + price.toFixed(2);
    document.getElementById('previewDownpayment').innerHTML = paymentType.value === 'partial' ? '&#8369;' + downpayment.toFixed(2) : 'Not needed for full payment';
}

updateWalkinSummary();
</script>

<?php include 'footer.php'; ?>
