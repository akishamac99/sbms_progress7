<?php
// staff/profile.php - Staff Profile
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'My Profile';
$system = new SalonSystem();
$conn = $system->getConnection();
$staffID = $_SESSION['user_id'];
$error = '';
$success = '';

$stmt = $conn->prepare("
    SELECT *, CONCAT(firstName, ' ', lastName) as fullname 
    FROM salon_staff 
    WHERE staffID = :id
");
$stmt->execute([':id' => $staffID]);
$staff = $stmt->fetch();

$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_bookings,
        SUM(CASE WHEN bookingStatus = 'completed' THEN 1 ELSE 0 END) as completed
    FROM booking 
    WHERE staffID = :staff
");
$stmt->execute([':staff' => $staffID]);
$stats = $stmt->fetch();

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])){
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $contactNumber = trim($_POST['contact_number']);
    $email = trim($_POST['email']);
    $specialization = trim($_POST['specialization']);
    $emergencyContactName = trim($_POST['emergency_contact_name']);
    $emergencyContactNumber = trim($_POST['emergency_contact_number']);
    
    if(empty($firstName) || empty($lastName)){
        $error = 'First name and last name are required';
    } else {
        $sql = "UPDATE salon_staff SET firstName = :first, lastName = :last, contactNumber = :contact, email = :email, specialization = :spec, emergency_contact_name = :emergency_name, emergency_contact_number = :emergency_number WHERE staffID = :id";
        $params = [
            ':first' => $firstName,
            ':last' => $lastName,
            ':contact' => $contactNumber,
            ':email' => $email,
            ':spec' => $specialization,
            ':emergency_name' => $emergencyContactName,
            ':emergency_number' => $emergencyContactNumber,
            ':id' => $staffID
        ];
        
        $stmt = $conn->prepare($sql);
        $result = $stmt->execute($params);
        
        if($result){
            $_SESSION['user_name'] = $firstName . ' ' . $lastName;
            $_SESSION['email'] = $email;
            $success = 'Profile updated successfully!';
            $staff = $system->getStaffById($staffID);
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
        $stmt = $conn->prepare("UPDATE salon_staff SET password = :pass WHERE staffID = :id");
        $result = $stmt->execute([
            ':pass' => $newPassword,
            ':id' => $staffID
        ]);

        if($result){
            $success = 'Password updated successfully!';
        } else {
            $error = 'Failed to update password';
        }
    }
}

$initials = strtoupper(substr(($staff['firstName'] ?? 'S'), 0, 1) . substr(($staff['lastName'] ?? ''), 0, 1));

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-toolbar">
        <div class="page-header">
            <h1>My Profile</h1>
            <p>Keep your service profile readable and edit details in focused steps</p>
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
    
    <div class="metric-grid-2">
        <div class="stat-card">
            <div class="stat-num"><?php echo $stats['total_bookings'] ?? 0; ?></div>
            <div class="stat-lbl">Total Appointments</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color: var(--success);"><?php echo $stats['completed'] ?? 0; ?></div>
            <div class="stat-lbl">Completed Services</div>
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
                        <h2><?php echo htmlspecialchars($staff['fullname']); ?></h2>
                        <p><?php echo htmlspecialchars($staff['role']); ?> account for service delivery</p>
                    </div>
                </div>
                <div class="info-list">
                    <div class="info-item">
                        <span class="info-item-label">Email Login</span>
                        <span class="info-item-value"><?php echo htmlspecialchars($staff['email'] ?: 'Not set'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-item-label">Contact Number</span>
                        <span class="info-item-value"><?php echo htmlspecialchars($staff['contactNumber'] ?: 'Not set'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-item-label">Specialization</span>
                        <span class="info-item-value"><?php echo htmlspecialchars($staff['specialization'] ?: 'Not set'); ?></span>
                    </div>
                </div>
            </div>
            <div class="read-only-card">
                <div class="detail-list">
                    <div class="detail-row"><strong>Staff ID</strong><span><?php echo htmlspecialchars($staff['staffID']); ?></span></div>
                    <div class="detail-row"><strong>Member Since</strong><span><?php echo date('F d, Y', strtotime($staff['created_at'] ?? 'now')); ?></span></div>
                    <div class="detail-row"><strong>Emergency Contact</strong><span><?php echo htmlspecialchars($staff['emergency_contact_name'] ?: 'Not set'); ?></span></div>
                    <div class="detail-row"><strong>Emergency Number</strong><span><?php echo htmlspecialchars($staff['emergency_contact_number'] ?: 'Not set'); ?></span></div>
                </div>
            </div>
        </div>
        <div class="panel-stack">
            <div class="callout-card">
                <h4>Why this is simpler</h4>
                <p>The page now behaves like an account overview first, with editing moved into modals so the profile stays easier to scan between appointments.</p>
            </div>
            <div class="muted-box">
                Keep your specialization and emergency information current so scheduling and admin support stay accurate.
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
                    <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($staff['firstName']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($staff['lastName']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email (Login ID)</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($staff['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="tel" name="contact_number" class="form-control" value="<?php echo htmlspecialchars($staff['contactNumber']); ?>">
                </div>
                <div class="form-group full">
                    <label>Specialization</label>
                    <input type="text" name="specialization" class="form-control" value="<?php echo htmlspecialchars($staff['specialization'] ?? ''); ?>" placeholder="e.g., Hair Stylist, Makeup Artist">
                </div>
                <div class="form-group">
                    <label>Emergency Contact Name</label>
                    <input type="text" name="emergency_contact_name" class="form-control" value="<?php echo htmlspecialchars($staff['emergency_contact_name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Emergency Contact Number</label>
                    <input type="tel" name="emergency_contact_number" class="form-control" value="<?php echo htmlspecialchars($staff['emergency_contact_number'] ?? ''); ?>">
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
