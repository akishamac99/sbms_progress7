<?php
// customer/notifications.php - View Notifications
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Notifications';
$system = new SalonSystem();
$conn = $system->getConnection();
$customerID = $_SESSION['user_id'];

if(isset($_GET['read'])){
    $system->markNotificationRead($_GET['read'], 'customer', $customerID);
    header("Location: notifications.php");
    exit();
}

if(isset($_GET['read_all'])){
    $system->markAllNotificationsRead('customer', $customerID);
    header("Location: notifications.php");
    exit();
}

$notifications = $system->getCustomerNotifications($customerID);
$unreadCount = 0;
foreach($notifications as $n){
    if(!$n['is_read']) $unreadCount++;
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Notifications</h1>
        <p>Stay updated on your booking status</p>
    </div>
    
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <span>All Notifications <?php if($unreadCount > 0): ?><span class="nav-badge"><?php echo $unreadCount; ?> new</span><?php endif; ?></span>
            <?php if(count($notifications) > 0): ?>
            <a href="?read_all=1" class="btn-outline btn-sm">Mark All Read</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if(count($notifications) > 0): ?>
                <?php foreach($notifications as $notif): ?>
                <div style="padding: 15px; border-bottom: 1px solid var(--primary-light); background: <?php echo $notif['is_read'] ? 'transparent' : 'rgba(139,58,82,0.05)'; ?>;">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div style="flex: 1;">
                            <strong><?php echo htmlspecialchars($notif['title']); ?></strong>
                            <p style="margin-top: 5px; font-size: 13px;"><?php echo htmlspecialchars($notif['message']); ?></p>
                            <small style="color: var(--brown-light);"><?php echo date('M d, Y g:i A', strtotime($notif['created_at'])); ?></small>
                        </div>
                        <?php if(!$notif['is_read']): ?>
                        <a href="?read=<?php echo $notif['notifID']; ?>" class="btn-outline btn-sm">Mark Read</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; padding: 40px;">No notifications yet.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>