<?php
// owner/logs.php - View System Logs
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'System Logs';
$system = new SalonSystem();
$conn = $system->getConnection();

// Get filter parameters
$actionFilter = $_GET['action'] ?? '';
$dateFilter = $_GET['date'] ?? '';

$sql = "SELECT l.*, 
               CASE 
                   WHEN l.user_type = 'customer' THEN CONCAT(c.firstName, ' ', c.lastName)
                   ELSE CONCAT(s.firstName, ' ', s.lastName)
               END as userName
        FROM system_logs l
        LEFT JOIN customer c ON l.user_type = 'customer' AND l.userID = c.customerID
        LEFT JOIN salon_staff s ON l.user_type = 'staff' AND l.userID = s.staffID
        WHERE 1=1";
$params = [];

if($actionFilter){
    $sql .= " AND l.action = :action";
    $params[':action'] = $actionFilter;
}
if($dateFilter){
    $sql .= " AND DATE(l.created_at) = :date";
    $params[':date'] = $dateFilter;
}

$sql .= " ORDER BY l.created_at DESC LIMIT 500";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Get unique actions for filter
$stmt = $conn->prepare("SELECT DISTINCT action FROM system_logs ORDER BY action");
$stmt->execute();
$actions = $stmt->fetchAll();

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>System Logs</h1>
        <p>Monitor all user activities and system events</p>
    </div>
    
    <div class="card picker-card">
        <div class="card-header">Filter Logs</div>
        <div class="card-body">
            <form method="GET" class="filter-row">
                <div class="form-group">
                    <label>Action</label>
                    <select name="action" class="form-control">
                        <option value="">All Actions</option>
                        <?php foreach($actions as $act): ?>
                        <option value="<?php echo htmlspecialchars($act['action']); ?>" <?php echo $actionFilter == $act['action'] ? 'selected' : ''; ?>>
                            <?php echo ucfirst($act['action']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="date" class="form-control beauty-date" value="<?php echo $dateFilter; ?>" data-placeholder="Select log date">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="logs.php" class="btn btn-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">Activity Logs</div>
        <div class="card-body">
            <?php if(count($logs) > 0): ?>
            <div class="owner-table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Date & Time</th><th>User</th><th>Type</th><th>Action</th><th>Details</th>
                    </thead>
                    <tbody>
                        <?php foreach($logs as $log): ?>
                        <tr>
                            <td><?php echo date('M d, Y g:i:s A', strtotime($log['created_at'])); ?> </td>
                            <td><?php echo htmlspecialchars($log['userName'] ?? 'Unknown'); ?> </td>
                            <td>
                                <?php if($log['user_type'] == 'customer'): ?>
                                <span class="pill p-conf">Customer</span>
                                <?php else: ?>
                                <span class="pill p-comp">Staff</span>
                                <?php endif; ?>
                             </td>
                            <td>
                                <?php 
                                $badgeClass = '';
                                if(strpos($log['action'], 'login') !== false) $badgeClass = 'p-conf';
                                elseif(strpos($log['action'], 'delete') !== false) $badgeClass = 'p-cancel';
                                elseif(strpos($log['action'], 'create') !== false) $badgeClass = 'p-comp';
                                else $badgeClass = 'p-pend';
                                ?>
                                <span class="pill <?php echo $badgeClass; ?>"><?php echo ucfirst($log['action']); ?></span>
                             </td>
                            <td><?php echo htmlspecialchars($log['details'] ?? '-'); ?> </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="owner-empty">No logs found for the selected filters.</div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
