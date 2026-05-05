<?php
// manager/profile.php - Manager Profile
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

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])){
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $contactNumber = trim($_POST['contact_number']);
    $email = trim($_POST['email']);
    
    if(empty($firstName) || empty($lastName)){
        $error = 'First name and last name are required';
    } else {
        $sql = "UPDATE salon_staff SET firstName = :first, lastName = :last, contactNumber = :contact, email = :email WHERE staffID = :id";
        $params = [
            ':first' => $firstName,
            ':last' => $lastName,
            ':contact' => $contactNumber,
            ':email' => $email,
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

$initials = strtoupper(substr(($staff['firstName'] ?? 'M'), 0, 1) . substr(($staff['lastName'] ?? ''), 0, 1));

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-toolbar">
        <div class="page-header">
            <h1>My Profile</h1>
            <p>Review your account information without keeping a full edit form on the page</p>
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
                        <p>Manager account for day-to-day salon operations</p>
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
                        <span class="info-item-label">Role</span>
                        <span class="info-item-value"><?php echo htmlspecialchars($staff['role']); ?></span>
                    </div>
                </div>
            </div>
            <div class="read-only-card">
                <div class="detail-list">
                    <div class="detail-row"><strong>Member Since</strong><span><?php echo date('F d, Y', strtotime($staff['created_at'] ?? 'now')); ?></span></div>
                    <div class="detail-row"><strong>Account Status</strong><span><span class="pill p-conf">Active</span></span></div>
                    <div class="detail-row"><strong>Portal Access</strong><span>Manager dashboard and booking controls</span></div>
                </div>
            </div>
        </div>
        <div class="panel-stack">
            <div class="callout-card">
                <h4>Cleaner profile flow</h4>
                <p>Use the profile summary for quick reference, then open the modal only when information needs updating.</p>
            </div>
            <div class="muted-box">
                Password changes stay separate from general details so updates are easier to review and less visually noisy.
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
                    <div class="muted-box">Your email address is also your login ID for the manager portal.</div>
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
