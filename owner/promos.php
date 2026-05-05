<?php
// owner/promos.php - Manage Promotions and Discounts
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Promotions';
$system = new SalonSystem();
$conn = $system->getConnection();
$success = '';
$error = '';

// Add promo
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_promo'])){
    $promoCode = strtoupper(trim($_POST['promo_code']));
    $promoName = trim($_POST['promo_name']);
    $discountType = $_POST['discount_type'];
    $discountValue = $_POST['discount_value'];
    $minSpend = $_POST['min_spend'];
    $maxDiscount = $_POST['max_discount'] ?: null;
    $validFrom = $_POST['valid_from'];
    $validUntil = $_POST['valid_until'];
    $usageLimit = $_POST['usage_limit'] ?: null;
    
    $stmt = $conn->prepare("
        INSERT INTO promos (promo_code, promo_name, discount_type, discount_value, min_spend, max_discount, valid_from, valid_until, usage_limit, is_active) 
        VALUES (:code, :name, :type, :value, :min, :max, :from, :until, :limit, 1)
    ");
    $result = $stmt->execute([
        ':code' => $promoCode,
        ':name' => $promoName,
        ':type' => $discountType,
        ':value' => $discountValue,
        ':min' => $minSpend,
        ':max' => $maxDiscount,
        ':from' => $validFrom,
        ':until' => $validUntil,
        ':limit' => $usageLimit
    ]);
    
    if($result){
        $success = "Promo code added successfully!";
    } else {
        $error = "Failed to add promo code. Code may already exist.";
    }
}

// Toggle promo status
if(isset($_GET['toggle'])){
    $promoID = $_GET['toggle'];
    $stmt = $conn->prepare("UPDATE promos SET is_active = NOT is_active WHERE promoID = :id");
    $stmt->execute([':id' => $promoID]);
    $success = "Promo status updated!";
}

// Delete promo
if(isset($_GET['delete'])){
    $promoID = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM promos WHERE promoID = :id");
    $stmt->execute([':id' => $promoID]);
    $success = "Promo deleted successfully!";
}

// Get all promos
$stmt = $conn->prepare("SELECT * FROM promos ORDER BY created_at DESC");
$stmt->execute();
$promos = $stmt->fetchAll();

$activePromos = 0;
$expiredPromos = 0;
$totalRedemptions = 0;

foreach ($promos as $promo) {
    $totalRedemptions += (int) ($promo['used_count'] ?? 0);

    if (!empty($promo['is_active']) && $promo['valid_until'] >= date('Y-m-d')) {
        $activePromos++;
    } else {
        $expiredPromos++;
    }
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-toolbar">
        <div class="page-header">
            <h1>Promotions & Discounts</h1>
            <p>Manage promo codes and special offers</p>
        </div>
        <div class="page-toolbar-actions">
            <button type="button" class="btn btn-primary" onclick="openModal('addPromoModal')">Add Promo</button>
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
            <span class="summary-label">Total Promos</span>
            <div class="summary-value"><?php echo count($promos); ?></div>
            <p class="summary-note">Codes stored in the system</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Active Now</span>
            <div class="summary-value"><?php echo $activePromos; ?></div>
            <p class="summary-note">Ready for customers to use</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Inactive or Expired</span>
            <div class="summary-value"><?php echo $expiredPromos; ?></div>
            <p class="summary-note">No longer redeemable</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Total Redemptions</span>
            <div class="summary-value"><?php echo $totalRedemptions; ?></div>
            <p class="summary-note">Combined customer usage count</p>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <span>Promo Directory</span>
        </div>
        <div class="card-body">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Code</th><th>Offer</th><th>Spend Rule</th><th>Valid Period</th><th>Usage</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($promos as $promo): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($promo['promo_code']); ?></strong></td>
                            <td>
                                <strong><?php echo htmlspecialchars($promo['promo_name']); ?></strong><br>
                                <span class="muted-text">
                                    <?php if($promo['discount_type'] == 'percentage'): ?>
                                    <?php echo number_format((float) $promo['discount_value'], 0); ?>% off
                                    <?php else: ?>
                                    &#8369;<?php echo number_format((float) $promo['discount_value'], 2); ?> off
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td>
                                Min. &#8369;<?php echo number_format((float) $promo['min_spend'], 2); ?><br>
                                <span class="muted-text">
                                    Max discount:
                                    <?php echo $promo['max_discount'] ? '&#8369;' . number_format((float) $promo['max_discount'], 2) : 'None'; ?>
                                </span>
                            </td>
                            <td>
                                <?php echo date('M d, Y', strtotime($promo['valid_from'])); ?><br>
                                <span class="muted-text">to <?php echo date('M d, Y', strtotime($promo['valid_until'])); ?></span>
                            </td>
                            <td><?php echo (int) $promo['used_count']; ?> / <?php echo $promo['usage_limit'] ?? 'Unlimited'; ?></td>
                            <td>
                                <?php if($promo['is_active'] && $promo['valid_until'] >= date('Y-m-d')): ?>
                                <span class="pill p-conf">Active</span>
                                <?php else: ?>
                                <span class="pill p-cancel">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-menu">
                                    <button type="button" class="btn-menu" onclick="toggleMenu(this)">...</button>
                                    <div class="menu-dropdown">
                                        <button type="button" onclick="openModal('promoDetailsModal_<?php echo $promo['promoID']; ?>')">
                                            <i class="fas fa-eye"></i> View Details
                                        </button>
                                        <a href="?toggle=<?php echo $promo['promoID']; ?>">
                                            <i class="fas fa-toggle-on"></i> Toggle Status
                                        </a>
                                        <a href="?delete=<?php echo $promo['promoID']; ?>" class="menu-danger" onclick="return confirm('Delete this promo?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<div class="modal" id="addPromoModal">
    <div class="modal-overlay">
        <div class="modal-content modal-lg">
            <div class="modal-header">
                <h3>Add New Promo Code</h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <form method="POST" class="form-grid">
                <div class="form-group">
                    <label>Promo Code *</label>
                    <input type="text" name="promo_code" class="form-control" placeholder="e.g., WELCOME10" required>
                </div>
                <div class="form-group">
                    <label>Promo Name *</label>
                    <input type="text" name="promo_name" class="form-control" placeholder="e.g., Welcome 10% Off" required>
                </div>
                <div class="form-group">
                    <label>Discount Type *</label>
                    <select name="discount_type" class="form-control" required>
                        <option value="percentage">Percentage (%)</option>
                        <option value="fixed">Fixed Amount (&#8369;)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Discount Value *</label>
                    <input type="number" step="0.01" name="discount_value" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Minimum Spend (&#8369;)</label>
                    <input type="number" step="0.01" name="min_spend" class="form-control" value="0">
                </div>
                <div class="form-group">
                    <label>Maximum Discount (&#8369;)</label>
                    <input type="number" step="0.01" name="max_discount" class="form-control" placeholder="Optional">
                </div>
                <div class="form-group">
                    <label>Valid From *</label>
                    <input type="date" name="valid_from" class="form-control beauty-date" value="<?php echo date('Y-m-d'); ?>" data-placeholder="Select start date" required>
                </div>
                <div class="form-group">
                    <label>Valid Until *</label>
                    <input type="date" name="valid_until" class="form-control beauty-date" value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>" data-placeholder="Select end date" required>
                </div>
                <div class="form-group full">
                    <label>Usage Limit</label>
                    <input type="number" name="usage_limit" class="form-control" placeholder="Unlimited if empty">
                </div>
                <div class="modal-actions form-group full">
                    <button type="button" class="btn btn-outline close-modal">Cancel</button>
                    <button type="submit" name="add_promo" class="btn btn-primary">Save Promo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php foreach($promos as $promo): ?>
<div class="modal" id="promoDetailsModal_<?php echo $promo['promoID']; ?>">
    <div class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3><?php echo htmlspecialchars($promo['promo_name']); ?></h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <div class="detail-list">
                <div class="detail-row"><strong>Promo Code</strong><span><?php echo htmlspecialchars($promo['promo_code']); ?></span></div>
                <div class="detail-row"><strong>Discount</strong><span><?php echo $promo['discount_type'] === 'percentage' ? number_format((float) $promo['discount_value'], 0) . '% off' : '&#8369;' . number_format((float) $promo['discount_value'], 2) . ' off'; ?></span></div>
                <div class="detail-row"><strong>Minimum Spend</strong><span>&#8369;<?php echo number_format((float) $promo['min_spend'], 2); ?></span></div>
                <div class="detail-row"><strong>Maximum Discount</strong><span><?php echo $promo['max_discount'] ? '&#8369;' . number_format((float) $promo['max_discount'], 2) : 'No limit'; ?></span></div>
                <div class="detail-row"><strong>Valid From</strong><span><?php echo date('M d, Y', strtotime($promo['valid_from'])); ?></span></div>
                <div class="detail-row"><strong>Valid Until</strong><span><?php echo date('M d, Y', strtotime($promo['valid_until'])); ?></span></div>
                <div class="detail-row"><strong>Usage</strong><span><?php echo (int) $promo['used_count']; ?> / <?php echo $promo['usage_limit'] ?? 'Unlimited'; ?></span></div>
                <div class="detail-row"><strong>Status</strong><span><?php echo ($promo['is_active'] && $promo['valid_until'] >= date('Y-m-d')) ? 'Active' : 'Inactive'; ?></span></div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include 'footer.php'; ?>
