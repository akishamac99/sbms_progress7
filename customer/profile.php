<?php
// customer/profile.php - Update Profile
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'My Profile';
$system = new SalonSystem();
$conn = $system->getConnection();
$customerID = $_SESSION['user_id'];
$error = '';
$success = '';

$customer = $system->getCustomerById($customerID);

$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_bookings,
        SUM(CASE WHEN bookingStatus = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(total_amount) as total_spent
    FROM booking 
    WHERE customerID = :customer
");
$stmt->execute([':customer' => $customerID]);
$stats = $stmt->fetch();

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])){
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $contactNumber = trim($_POST['contact_number']);
    $homeAddress = trim($_POST['home_address']);
    
    if(empty($firstName) || empty($lastName)){
        $error = 'First name and last name are required';
    } else {
        $result = $system->updateCustomerProfile($customerID, $firstName, $lastName, $contactNumber, $homeAddress);
        
        if($result){
            $_SESSION['user_name'] = $firstName . ' ' . $lastName;
            $success = 'Profile updated successfully!';
            $customer = $system->getCustomerById($customerID);
        } else {
            $error = 'Failed to update profile';
        }
    }
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])){
    $newPassword = trim($_POST['new_password']);
    $confirmPassword = trim($_POST['confirm_password']);

    if($newPassword === ''){
        $error = 'New password is required';
    } elseif($newPassword !== $confirmPassword){
        $error = 'Passwords do not match';
    } elseif(strlen($newPassword) < 6){
        $error = 'Password must be at least 6 characters';
    } else {
        $system->updatePassword('customer', $customerID, $newPassword);
        $success = 'Password updated successfully!';
    }
}

$initials = strtoupper(substr(($customer['firstName'] ?? 'C'), 0, 1) . substr(($customer['lastName'] ?? ''), 0, 1));

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-toolbar">
        <div class="page-header">
            <h1>My Profile</h1>
            <p>Keep your account easy to review and only open editing when something changes</p>
        </div>
        <div class="page-toolbar-actions">
            <button type="button" class="btn btn-primary" onclick="openModal('editProfileModal')">Edit Profile</button>
            <div class="action-menu">
                <button type="button" class="btn-menu" onclick="toggleMenu(this)">...</button>
                <div class="menu-dropdown">
                    <button type="button" onclick="openModal('changePasswordModal')">
                        <i class="fas fa-key"></i> Change Password
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="metric-grid-3">
        <div class="stat-card">
            <div class="stat-num"><?php echo $stats['total_bookings'] ?? 0; ?></div>
            <div class="stat-lbl">Total Bookings</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color: var(--success);"><?php echo $stats['completed'] ?? 0; ?></div>
            <div class="stat-lbl">Completed</div>
        </div>
        <div class="stat-card">
            <div class="stat-num">&#8369;<?php echo number_format($stats['total_spent'] ?? 0, 0); ?></div>
            <div class="stat-lbl">Total Spent</div>
        </div>
    </div>
    
    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="content-grid">
        <div class="panel-stack">
            <div class="info-panel">
                <div class="profile-hero">
                    <div class="profile-avatar"><?php echo htmlspecialchars($initials); ?></div>
                    <div class="profile-meta">
                        <h2><?php echo htmlspecialchars(trim(($customer['firstName'] ?? '') . ' ' . ($customer['lastName'] ?? ''))); ?></h2>
                        <p>Customer account for bookings, payments, and appointment history</p>
                    </div>
                </div>
                <div class="info-list">
                    <div class="info-item">
                        <span class="info-item-label">Email Address</span>
                        <span class="info-item-value"><?php echo htmlspecialchars($customer['email'] ?? 'Not set'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-item-label">Contact Number</span>
                        <span class="info-item-value"><?php echo htmlspecialchars($customer['contactNumber'] ?: 'Not set'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-item-label">Home Address</span>
                        <span class="info-item-value"><?php echo htmlspecialchars($customer['home_address'] ?: 'Not set'); ?></span>
                    </div>
                </div>
            </div>
            <div class="read-only-card">
                <div class="detail-list">
                    <div class="detail-row"><strong>Member Since</strong><span><?php echo date('F d, Y', strtotime($customer['createdAt'] ?? 'now')); ?></span></div>
                    <div class="detail-row"><strong>Account Status</strong><span><span class="pill p-conf">Active</span></span></div>
                    <div class="detail-row"><strong>Verification</strong><span><span class="pill p-conf">Verified</span></span></div>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal" id="editProfileModal">
    <div class="modal-overlay">
        <div class="modal-content modal-lg">
            <div class="modal-header">
                <h3>Edit Profile</h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <form method="POST" class="form-grid">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($customer['firstName'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($customer['lastName'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($customer['email'] ?? ''); ?>" disabled>
                </div>
                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="tel" name="contact_number" class="form-control" value="<?php echo htmlspecialchars($customer['contactNumber'] ?? ''); ?>">
                </div>
                <div class="form-group full">
                    <label>Home Address</label>
                    <textarea name="home_address" class="form-control" rows="3"><?php echo htmlspecialchars($customer['home_address'] ?? ''); ?></textarea>
                </div>
                <div class="form-group full">
                    <div class="muted-box">Email cannot be changed from this page.</div>
                </div>
                <div class="modal-actions form-group full">
                    <button type="button" class="btn btn-outline close-modal">Cancel</button>
                    <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal" id="changePasswordModal">
    <div class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Change Password</h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <form method="POST" class="compact-list">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline close-modal">Cancel</button>
                    <button type="submit" name="change_password" class="btn btn-primary">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
