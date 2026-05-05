<?php
// owner/policies.php - Configure System Policies
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'System Policies';
$system = new SalonSystem();
$conn = $system->getConnection();
$success = '';

// Get current policies
$stmt = $conn->prepare("SELECT * FROM system_policies");
$stmt->execute();
$policies = [];
while($row = $stmt->fetch()){
    $policies[$row['policy_key']] = $row['policy_value'];
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $downpaymentPercent = $_POST['downpayment_percent'];
    $cancellationWindow = $_POST['cancellation_window_hours'];
    $maxReschedule = $_POST['max_reschedule_count'];
    $maxBookingsPerSlot = $_POST['max_bookings_per_slot'];
    $walkinsAllowed = isset($_POST['walkins_allowed']) ? 1 : 0;
    
    $stmt = $conn->prepare("REPLACE INTO system_policies (policy_key, policy_value) VALUES (:key, :value)");
    $stmt->execute([':key' => 'downpayment_percent', ':value' => $downpaymentPercent]);
    $stmt->execute([':key' => 'cancellation_window_hours', ':value' => $cancellationWindow]);
    $stmt->execute([':key' => 'max_reschedule_count', ':value' => $maxReschedule]);
    $stmt->execute([':key' => 'max_bookings_per_slot', ':value' => $maxBookingsPerSlot]);
    $stmt->execute([':key' => 'walkins_allowed', ':value' => $walkinsAllowed]);
    
    $success = "Policies updated successfully!";
    
    // Refresh policies
    $stmt = $conn->prepare("SELECT * FROM system_policies");
    $stmt->execute();
    $policies = [];
    while($row = $stmt->fetch()){
        $policies[$row['policy_key']] = $row['policy_value'];
    }
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>System Policies</h1>
        <p>Configure business rules and policies</p>
    </div>
    
    <?php if($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">Booking Policies</div>
        <div class="card-body">
            <form method="POST">
                <div class="form-group">
                    <label>Downpayment Percentage (%)</label>
                    <input type="number" name="downpayment_percent" class="form-control" value="<?php echo $policies['downpayment_percent'] ?? 20; ?>" required>
                    <small>Percentage of total amount required as downpayment</small>
                </div>
                
                <div class="form-group">
                    <label>Cancellation Window (hours)</label>
                    <input type="number" name="cancellation_window_hours" class="form-control" value="<?php echo $policies['cancellation_window_hours'] ?? 24; ?>" required>
                    <small>Hours before appointment that cancellation is allowed without penalty</small>
                </div>
                
                <div class="form-group">
                    <label>Maximum Reschedule Attempts</label>
                    <input type="number" name="max_reschedule_count" class="form-control" value="<?php echo $policies['max_reschedule_count'] ?? 2; ?>" required>
                    <small>Number of times a customer can reschedule a booking</small>
                </div>
                
                <div class="form-group">
                    <label>Maximum Bookings Per Time Slot</label>
                    <input type="number" name="max_bookings_per_slot" class="form-control" value="<?php echo $policies['max_bookings_per_slot'] ?? 10; ?>" required>
                    <small>Maximum number of concurrent bookings for the same time slot</small>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="walkins_allowed" value="1" <?php echo ($policies['walkins_allowed'] ?? 1) ? 'checked' : ''; ?>>
                        Allow Walk-in Customers
                    </label>
                </div>
                
                <div class="form-group">
                    <label>Cancellation/Refund Policy</label>
                    <textarea name="refund_policy" class="form-control" rows="4" readonly style="background: #f5f5f5;">Downpayment is non-refundable if cancelled within 24 hours of appointment. For cancellations made more than 24 hours in advance, a full refund of downpayment will be issued.</textarea>
                    <small>This policy is displayed to customers during booking</small>
                </div>
                
                <button type="submit" class="btn-primary">Save Policies</button>
            </form>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>