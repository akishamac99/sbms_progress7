<?php
// owner/staff.php - Manage Staff (Add/Archive/Restore/Delete)
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Staff Management';
$system = new SalonSystem();
$conn = $system->getConnection();
$success = '';
$error = '';

// Add staff
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_staff'])){
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $contactNumber = trim($_POST['contact_number']);
    $email = trim($_POST['email']);
    $specialization = trim($_POST['specialization']);
    $schedule = trim($_POST['schedule']);
    $emergencyContactName = trim($_POST['emergency_contact_name']);
    $emergencyContactNumber = trim($_POST['emergency_contact_number']);
    
    $result = $system->addStaff($firstName, $lastName, $username, $password, $role, $contactNumber, $email, $specialization, $schedule, $emergencyContactName, $emergencyContactNumber);
    
    if($result){
        $success = "Staff added successfully!";
    } else {
        $error = "Failed to add staff.";
    }
}

// Archive staff
if(isset($_GET['archive'])){
    $staffID = $_GET['archive'];
    $result = $system->archiveStaff($staffID);
    
    if($result){
        $success = "Staff archived successfully!";
    }
}

// Restore staff
if(isset($_GET['restore'])){
    $staffID = $_GET['restore'];
    $result = $system->restoreStaff($staffID);
    
    if($result){
        $success = "Staff restored successfully!";
    }
}

// Delete staff
if(isset($_GET['delete'])){
    $staffID = $_GET['delete'];
    $result = $system->deleteStaff($staffID);
    
    if($result){
        $success = "Staff deleted permanently!";
    }
}

$staff = $system->getAllStaff();
$archivedStaff = $system->getArchivedStaff();
$managerCount = 0;
$staffCount = 0;

foreach ($staff as $member) {
    if (($member['role'] ?? '') === 'Manager') {
        $managerCount++;
    } else {
        $staffCount++;
    }
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-toolbar">
        <div class="page-header">
            <h1>Staff Management</h1>
            <p>Add, archive, restore, or remove staff accounts</p>
        </div>
        <div class="page-toolbar-actions">
            <button type="button" class="btn btn-primary" onclick="openModal('addStaffModal')">Add Staff</button>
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
            <span class="summary-label">Active Team</span>
            <div class="summary-value"><?php echo count($staff); ?></div>
            <p class="summary-note">Staff currently available in the system</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Managers</span>
            <div class="summary-value"><?php echo $managerCount; ?></div>
            <p class="summary-note">Supervisory accounts with elevated access</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Staff Members</span>
            <div class="summary-value"><?php echo $staffCount; ?></div>
            <p class="summary-note">Service staff and specialists</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Archived</span>
            <div class="summary-value"><?php echo count($archivedStaff); ?></div>
            <p class="summary-note">Accounts retained for history</p>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <span>Active Staff</span>
            <span class="badge"><?php echo count($staff); ?> active</span>
        </div>
        <div class="card-body">
            <?php if(count($staff) > 0): ?>
            <div class="staff-directory-grid">
                <?php foreach($staff as $s): 
                    $initials = strtoupper(substr($s['firstName'] ?? $s['fullname'], 0, 1) . substr($s['lastName'] ?? '', 0, 1));
                    $roleClass = ($s['role'] ?? '') === 'Manager' ? 'p-proof' : 'p-conf';
                ?>
                <article class="staff-directory-card">
                    <div class="staff-directory-head">
                        <div class="profile-avatar"><?php echo htmlspecialchars($initials ?: 'S'); ?></div>
                        <div class="staff-directory-title">
                            <h3><?php echo htmlspecialchars($s['fullname']); ?></h3>
                            <span class="muted-text">@<?php echo htmlspecialchars($s['username']); ?></span>
                        </div>
                        <div class="action-menu">
                            <button type="button" class="btn-menu" onclick="toggleMenu(this)" aria-label="Open actions"><i class="fas fa-ellipsis-v"></i></button>
                            <div class="menu-dropdown">
                                <button type="button" onclick="openModal('staffDetailsModal_<?php echo $s['staffID']; ?>')">
                                    <i class="fas fa-eye"></i> View Details
                                </button>
                                <a href="?archive=<?php echo $s['staffID']; ?>" onclick="return confirm('Archive this staff account?')">
                                    <i class="fas fa-box-archive"></i> Archive
                                </a>
                                <a href="?delete=<?php echo $s['staffID']; ?>" class="menu-danger" onclick="return confirm('Permanently delete this staff account?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="staff-directory-meta">
                        <span class="pill <?php echo $roleClass; ?>"><?php echo htmlspecialchars($s['role']); ?></span>
                        <span class="badge"><i class="fas fa-scissors"></i> <?php echo htmlspecialchars($s['specialization'] ?: 'General'); ?></span>
                    </div>

                    <div class="staff-contact-list">
                        <div><i class="fas fa-envelope"></i><span><?php echo htmlspecialchars($s['email'] ?: 'No email set'); ?></span></div>
                        <div><i class="fas fa-phone"></i><span><?php echo htmlspecialchars($s['contactNumber'] ?: 'No contact set'); ?></span></div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="owner-empty">No active staff accounts found.</div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if(count($archivedStaff) > 0): ?>
    <div class="card">
        <div class="card-header">
            <span>Archived Staff</span>
            <span class="badge"><?php echo count($archivedStaff); ?> archived</span>
        </div>
        <div class="card-body">
            <div class="staff-directory-grid archived">
                <?php foreach($archivedStaff as $s): 
                    $initials = strtoupper(substr($s['firstName'] ?? $s['fullname'], 0, 1) . substr($s['lastName'] ?? '', 0, 1));
                ?>
                <article class="staff-directory-card archived">
                    <div class="staff-directory-head">
                        <div class="profile-avatar"><?php echo htmlspecialchars($initials ?: 'S'); ?></div>
                        <div class="staff-directory-title">
                            <h3><?php echo htmlspecialchars($s['fullname']); ?></h3>
                            <span class="muted-text">@<?php echo htmlspecialchars($s['username']); ?></span>
                        </div>
                        <div class="action-menu">
                            <button type="button" class="btn-menu" onclick="toggleMenu(this)" aria-label="Open actions"><i class="fas fa-ellipsis-v"></i></button>
                            <div class="menu-dropdown">
                                <button type="button" onclick="openModal('archivedStaffDetailsModal_<?php echo $s['staffID']; ?>')">
                                    <i class="fas fa-eye"></i> View Details
                                </button>
                                <a href="?restore=<?php echo $s['staffID']; ?>">
                                    <i class="fas fa-rotate-left"></i> Restore
                                </a>
                                <a href="?delete=<?php echo $s['staffID']; ?>" class="menu-danger" onclick="return confirm('Permanently delete this staff account?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="staff-directory-meta">
                        <span class="pill p-pend"><?php echo htmlspecialchars($s['role']); ?></span>
                        <span class="badge"><i class="fas fa-box-archive"></i> Archived</span>
                    </div>
                    <div class="staff-contact-list">
                        <div><i class="fas fa-scissors"></i><span><?php echo htmlspecialchars($s['specialization'] ?: 'General'); ?></span></div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</main>

<div class="modal" id="addStaffModal">
    <div class="modal-overlay">
        <div class="modal-content modal-lg">
            <div class="modal-header">
                <h3>Add New Staff</h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <form method="POST" class="form-grid">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" class="form-control" required>
                        <option value="Staff">Staff</option>
                        <option value="Manager">Manager</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Email (Login)</label>
                    <input type="email" name="email" class="form-control" placeholder="staff@salon.com">
                </div>
                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="tel" name="contact_number" class="form-control">
                </div>
                <div class="form-group">
                    <label>Specialization</label>
                    <input type="text" name="specialization" class="form-control" placeholder="e.g., Hair Stylist">
                </div>
                <div class="form-group full">
                    <label>Schedule</label>
                    <input type="text" name="schedule" class="form-control" placeholder="e.g., Mon-Fri 9AM-6PM">
                </div>
                <div class="form-group">
                    <label>Emergency Contact Name</label>
                    <input type="text" name="emergency_contact_name" class="form-control">
                </div>
                <div class="form-group">
                    <label>Emergency Contact Number</label>
                    <input type="tel" name="emergency_contact_number" class="form-control">
                </div>
                <div class="modal-actions form-group full">
                    <button type="button" class="btn btn-outline close-modal">Cancel</button>
                    <button type="submit" name="add_staff" class="btn btn-primary">Add Staff</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php foreach($staff as $s): ?>
<div class="modal" id="staffDetailsModal_<?php echo $s['staffID']; ?>">
    <div class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3><?php echo htmlspecialchars($s['fullname']); ?></h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <div class="detail-list">
                <div class="detail-row"><strong>Username</strong><span><?php echo htmlspecialchars($s['username']); ?></span></div>
                <div class="detail-row"><strong>Role</strong><span><?php echo htmlspecialchars($s['role']); ?></span></div>
                <div class="detail-row"><strong>Email</strong><span><?php echo htmlspecialchars($s['email'] ?? 'Not set'); ?></span></div>
                <div class="detail-row"><strong>Contact</strong><span><?php echo htmlspecialchars($s['contactNumber'] ?? 'Not set'); ?></span></div>
                <div class="detail-row"><strong>Specialization</strong><span><?php echo htmlspecialchars($s['specialization'] ?? 'Not set'); ?></span></div>
                <div class="detail-row"><strong>Schedule</strong><span><?php echo htmlspecialchars($s['schedule'] ?? 'Not set'); ?></span></div>
                <div class="detail-row"><strong>Emergency Contact</strong><span><?php echo htmlspecialchars($s['emergency_contact_name'] ?? 'Not set'); ?></span></div>
                <div class="detail-row"><strong>Emergency Number</strong><span><?php echo htmlspecialchars($s['emergency_contact_number'] ?? 'Not set'); ?></span></div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php foreach($archivedStaff as $s): ?>
<div class="modal" id="archivedStaffDetailsModal_<?php echo $s['staffID']; ?>">
    <div class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3><?php echo htmlspecialchars($s['fullname']); ?></h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <div class="detail-list">
                <div class="detail-row"><strong>Username</strong><span><?php echo htmlspecialchars($s['username']); ?></span></div>
                <div class="detail-row"><strong>Role</strong><span><?php echo htmlspecialchars($s['role']); ?></span></div>
                <div class="detail-row"><strong>Email</strong><span><?php echo htmlspecialchars($s['email'] ?? 'Not set'); ?></span></div>
                <div class="detail-row"><strong>Contact</strong><span><?php echo htmlspecialchars($s['contactNumber'] ?? 'Not set'); ?></span></div>
                <div class="detail-row"><strong>Specialization</strong><span><?php echo htmlspecialchars($s['specialization'] ?? 'Not set'); ?></span></div>
                <div class="detail-row"><strong>Schedule</strong><span><?php echo htmlspecialchars($s['schedule'] ?? 'Not set'); ?></span></div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<style>
.staff-directory-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 14px;
}

.staff-directory-card {
    border: 1px solid rgba(139, 58, 82, 0.13);
    border-radius: 12px;
    background: #fff;
    padding: 15px;
    display: grid;
    gap: 14px;
    transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s;
}

.staff-directory-card:hover {
    transform: translateY(-2px);
    border-color: rgba(139, 58, 82, 0.28);
    box-shadow: 0 14px 32px rgba(30, 16, 20, 0.08);
}

.staff-directory-card.archived {
    background: #fbf7f8;
}

.staff-directory-head {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    gap: 12px;
    align-items: center;
}

.staff-directory-title {
    min-width: 0;
}

.staff-directory-title h3 {
    color: var(--brown-dark);
    font-size: 16px;
    line-height: 1.2;
    overflow-wrap: anywhere;
}

.staff-directory-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.staff-contact-list {
    display: grid;
    gap: 8px;
    border-top: 1px solid rgba(139, 58, 82, 0.1);
    padding-top: 12px;
}

.staff-contact-list div {
    display: flex;
    align-items: center;
    gap: 9px;
    min-width: 0;
    color: var(--brown-medium);
    font-size: 12px;
}

.staff-contact-list i {
    width: 16px;
    color: var(--primary);
    flex-shrink: 0;
}

.staff-contact-list span {
    overflow-wrap: anywhere;
}

@media (max-width: 700px) {
    .staff-directory-head {
        grid-template-columns: auto minmax(0, 1fr);
    }

    .staff-directory-head .action-menu {
        grid-column: 1 / -1;
        justify-self: start;
    }
}
</style>

<?php include 'footer.php'; ?>
