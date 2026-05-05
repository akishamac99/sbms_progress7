<?php
// owner/permissions.php - Assign Permissions to Manager
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Permissions';
$system = new SalonSystem();
$conn = $system->getConnection();
$success = '';

$permissionKeys = ['bookings', 'payments', 'reports', 'attendance', 'customers', 'staff', 'services', 'walkin'];
$permissionLabels = [
    'bookings' => ['label' => 'Bookings', 'icon' => 'fa-calendar-check'],
    'payments' => ['label' => 'Payments', 'icon' => 'fa-credit-card'],
    'reports' => ['label' => 'Reports', 'icon' => 'fa-chart-bar'],
    'attendance' => ['label' => 'Attendance', 'icon' => 'fa-clipboard-check'],
    'customers' => ['label' => 'Customers', 'icon' => 'fa-users'],
    'staff' => ['label' => 'Staff', 'icon' => 'fa-id-card'],
    'services' => ['label' => 'Services', 'icon' => 'fa-scissors'],
    'walkin' => ['label' => 'Walk-In', 'icon' => 'fa-user-plus']
];

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    foreach($permissionKeys as $perm){
        $view = isset($_POST['view_' . $perm]) ? 1 : 0;
        $create = isset($_POST['create_' . $perm]) ? 1 : 0;
        $edit = isset($_POST['edit_' . $perm]) ? 1 : 0;
        $delete = isset($_POST['delete_' . $perm]) ? 1 : 0;

        $stmt = $conn->prepare("
            INSERT INTO permissions (role_name, permission_key, can_view, can_create, can_edit, can_delete)
            VALUES ('Manager', :key, :view, :create, :edit, :delete)
            ON DUPLICATE KEY UPDATE
            can_view = :view, can_create = :create, can_edit = :edit, can_delete = :delete
        ");
        $stmt->execute([
            ':key' => $perm,
            ':view' => $view,
            ':create' => $create,
            ':edit' => $edit,
            ':delete' => $delete
        ]);
    }
    $success = "Permissions updated successfully!";
}

$permissions = [];
$stmt = $conn->prepare("SELECT * FROM permissions WHERE role_name = 'Manager'");
$stmt->execute();
$perms = $stmt->fetchAll();
foreach($perms as $p){
    $permissions[$p['permission_key']] = $p;
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content owner-stack">
    <div class="owner-hero-card">
        <div>
            <span class="badge"><i class="fas fa-shield-alt"></i> Access Control</span>
            <h2>Manager Permissions</h2>
            <p>Choose which parts of the system the manager role can view, create, edit, and delete.</p>
        </div>
        <span class="badge"><i class="fas fa-user-tie"></i> Manager Role</span>
    </div>

    <?php if($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST" class="permissions-panel">
        <div class="permissions-head">
            <div>
                <h3>Module Access</h3>
                <p>Use lighter access for operational users and reserve delete access for trusted workflows.</p>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Permissions</button>
        </div>

        <div class="permission-grid">
            <?php foreach($permissionKeys as $perm):
                $current = $permissions[$perm] ?? null;
                $meta = $permissionLabels[$perm];
            ?>
            <section class="permission-card">
                <div class="permission-card-title">
                    <span class="owner-metric-icon"><i class="fas <?php echo $meta['icon']; ?>"></i></span>
                    <div>
                        <h4><?php echo htmlspecialchars($meta['label']); ?></h4>
                        <p><?php echo ucfirst($perm); ?> module controls</p>
                    </div>
                </div>

                <div class="permission-options">
                    <label class="permission-check">
                        <input type="checkbox" name="view_<?php echo $perm; ?>" value="1" <?php echo ($current && $current['can_view']) ? 'checked' : ''; ?>>
                        <span>View</span>
                    </label>
                    <label class="permission-check">
                        <input type="checkbox" name="create_<?php echo $perm; ?>" value="1" <?php echo ($current && $current['can_create']) ? 'checked' : ''; ?>>
                        <span>Create</span>
                    </label>
                    <label class="permission-check">
                        <input type="checkbox" name="edit_<?php echo $perm; ?>" value="1" <?php echo ($current && $current['can_edit']) ? 'checked' : ''; ?>>
                        <span>Edit</span>
                    </label>
                    <label class="permission-check danger">
                        <input type="checkbox" name="delete_<?php echo $perm; ?>" value="1" <?php echo ($current && $current['can_delete']) ? 'checked' : ''; ?>>
                        <span>Delete</span>
                    </label>
                </div>
            </section>
            <?php endforeach; ?>
        </div>
    </form>
</main>

<style>
.permissions-panel {
    background: rgba(255, 255, 255, 0.94);
    border: 1px solid rgba(139, 58, 82, 0.13);
    border-radius: 12px;
    box-shadow: 0 18px 45px rgba(30, 16, 20, 0.08);
    overflow: hidden;
}

.permissions-head {
    padding: 18px;
    background: #fdf6f8;
    border-bottom: 1px solid rgba(139, 58, 82, 0.13);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}

.permissions-head h3 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 24px;
    color: var(--brown-dark);
}

.permissions-head p,
.permission-card-title p {
    color: var(--brown-medium);
    font-size: 12px;
    margin-top: 4px;
}

.permission-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 14px;
    padding: 16px;
}

.permission-card {
    border: 1px solid rgba(139, 58, 82, 0.11);
    border-radius: 12px;
    background: #fff;
    padding: 15px;
}

.permission-card-title {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 14px;
}

.permission-card-title h4 {
    color: var(--brown-dark);
    font-size: 15px;
}

.permission-options {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 9px;
}

.permission-check {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 9px 10px;
    border: 1px solid rgba(139, 58, 82, 0.12);
    border-radius: 10px;
    color: var(--brown-medium);
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.permission-check input {
    width: 15px;
    height: 15px;
    accent-color: var(--primary);
}

.permission-check:has(input:checked) {
    background: #fdf6f8;
    color: var(--primary);
    border-color: rgba(139, 58, 82, 0.24);
}

.permission-check.danger:has(input:checked) {
    background: #fdecec;
    color: var(--error);
    border-color: rgba(198, 40, 40, 0.22);
}

@media (max-width: 700px) {
    .permissions-head {
        align-items: stretch;
        flex-direction: column;
    }

    .permission-options {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include 'footer.php'; ?>
