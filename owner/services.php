<?php
// owner/services.php - Add/Edit/Delete Services
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Services';
$system = new SalonSystem();
$conn = $system->getConnection();
$success = '';
$error = '';

$durationOptions = [
    '00:15:00' => '15 minutes',
    '00:30:00' => '30 minutes',
    '00:45:00' => '45 minutes',
    '01:00:00' => '1 hour',
    '01:15:00' => '1 hour 15 min',
    '01:30:00' => '1.5 hours',
    '02:00:00' => '2 hours',
    '02:30:00' => '2.5 hours',
    '03:00:00' => '3 hours',
    '04:00:00' => '4 hours',
    '05:00:00' => '5 hours',
    '06:00:00' => '6 hours',
    '08:00:00' => '8 hours'
];

// Get categories
$stmt = $conn->prepare("SELECT * FROM service_categories ORDER BY category_name");
$stmt->execute();
$categories = $stmt->fetchAll();

// Add service category or custom service type
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])){
    $categoryName = trim($_POST['category_name']);
    $categoryDescription = trim($_POST['category_description']);
    $isEventType = isset($_POST['is_event_type']) ? 1 : 0;

    if($categoryName){
        $stmt = $conn->prepare("
            INSERT INTO service_categories (category_name, description, is_event_type)
            VALUES (:name, :description, :event)
        ");
        $result = $stmt->execute([
            ':name' => $categoryName,
            ':description' => $categoryDescription,
            ':event' => $isEventType
        ]);

        if($result){
            $success = "Service category added successfully!";
            $stmt = $conn->prepare("SELECT * FROM service_categories ORDER BY category_name");
            $stmt->execute();
            $categories = $stmt->fetchAll();
        } else {
            $error = "Failed to add service category.";
        }
    }
}

// Add service
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_service'])){
    $serviceName = trim($_POST['service_name']);
    $servicePrice = $_POST['service_price'];
    $duration = $_POST['duration'];
    $description = trim($_POST['description']);
    $catID = $_POST['category_id'];
    $isHomeService = isset($_POST['is_home_service']) ? 1 : 0;
    
    $result = $system->addService($serviceName, $servicePrice, $duration, $description, $catID, null, $isHomeService);
    
    if($result){
        $success = "Service added successfully!";
    } else {
        $error = "Failed to add service.";
    }
}

// Update service
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_service'])){
    $serviceID = $_POST['service_id'];
    $serviceName = trim($_POST['service_name']);
    $servicePrice = $_POST['service_price'];
    $duration = $_POST['duration'];
    $description = trim($_POST['description']);
    $catID = $_POST['category_id'];
    $isHomeService = isset($_POST['is_home_service']) ? 1 : 0;
    
    $result = $system->updateService($serviceID, $serviceName, $servicePrice, $duration, $description, $catID, null, $isHomeService);
    
    if($result){
        $success = "Service updated successfully!";
    } else {
        $error = "Failed to update service.";
    }
}

// Delete service
if(isset($_GET['delete'])){
    $serviceID = $_GET['delete'];
    $result = $system->deleteService($serviceID);
    
    if($result){
        $success = "Service deleted successfully!";
    } else {
        $error = "Failed to delete service.";
    }
}

$stmt = $conn->prepare("
    SELECT s.*, sc.category_name, sc.is_event_type
    FROM service s
    LEFT JOIN service_categories sc ON s.catID = sc.catID
    WHERE s.is_active = 1
    ORDER BY s.serviceName
");
$stmt->execute();
$services = $stmt->fetchAll();
$serviceCount = count($services);
$categoryCount = count($categories);
$homeServiceCount = 0;
$eventServiceCount = 0;

foreach ($services as $service) {
    if (!empty($service['is_home_service'])) {
        $homeServiceCount++;
    }
}

foreach ($categories as $category) {
    if (!empty($category['is_event_type'])) {
        $eventServiceCount++;
    }
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-toolbar">
        <div class="page-header">
            <h1>Service Management</h1>
            <p>Add, edit, or remove salon services</p>
        </div>
        <div class="page-toolbar-actions">
            <button type="button" class="btn btn-primary" onclick="openModal('addServiceModal')">Add Service</button>
            <div class="action-menu">
                <button type="button" class="btn-menu" onclick="toggleMenu(this)">...</button>
                <div class="menu-dropdown">
                    <button type="button" onclick="openModal('addCategoryModal')">
                        <i class="fas fa-layer-group"></i> Add Category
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

    <div class="summary-grid">
        <div class="summary-card">
            <span class="summary-label">Total Services</span>
            <div class="summary-value"><?php echo $serviceCount; ?></div>
            <p class="summary-note">All active salon offerings</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Categories</span>
            <div class="summary-value"><?php echo $categoryCount; ?></div>
            <p class="summary-note"><?php echo $eventServiceCount; ?> event-based categories</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">Home Services</span>
            <div class="summary-value"><?php echo $homeServiceCount; ?></div>
            <p class="summary-note">Services available off-site</p>
        </div>
        <div class="summary-card">
            <span class="summary-label">In-Salon Only</span>
            <div class="summary-value"><?php echo $serviceCount - $homeServiceCount; ?></div>
            <p class="summary-note">Services handled on location</p>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <span>Service Directory</span>
            <div class="card-toolbar">
                <input type="text" id="searchService" class="form-control search-control" placeholder="Search by service or category" onkeyup="filterServices()">
            </div>
        </div>
        <div class="card-body">
            <div class="table-wrap">
                <table class="table" id="servicesTable">
                    <thead>
                        <tr><th>ID</th><th>Service</th><th>Category</th><th>Price</th><th>Duration</th><th>Availability</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($services as $service): ?>
                        <tr>
                            <td><?php echo $service['serviceID']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($service['serviceName']); ?></strong><br>
                                <span class="muted-text"><?php echo htmlspecialchars($service['description'] ?: 'No description provided.'); ?></span>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($service['category_name'] ?? 'Uncategorized'); ?>
                                <?php if(!empty($service['is_event_type'])): ?>
                                <br><span class="badge">Event</span>
                                <?php endif; ?>
                            </td>
                            <td>&#8369;<?php echo number_format((float) $service['servicePrice'], 2); ?></td>
                            <td><?php echo $durationOptions[$service['duration']] ?? $service['duration']; ?></td>
                            <td>
                                <?php if(!empty($service['is_home_service'])): ?>
                                <span class="pill p-conf">Home Service</span>
                                <?php else: ?>
                                <span class="pill p-pend">In Salon</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-menu">
                                    <button type="button" class="btn-menu" onclick="toggleMenu(this)">...</button>
                                    <div class="menu-dropdown">
                                        <button type="button" onclick="openModal('serviceViewModal_<?php echo $service['serviceID']; ?>')">
                                            <i class="fas fa-eye"></i> View Details
                                        </button>
                                        <button type="button" onclick="openModal('serviceEditModal_<?php echo $service['serviceID']; ?>')">
                                            <i class="fas fa-pen"></i> Edit
                                        </button>
                                        <a href="?delete=<?php echo $service['serviceID']; ?>" class="menu-danger" onclick="return confirm('Delete this service?')">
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

<div class="modal" id="addCategoryModal">
    <div class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add Service Category</h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <form method="POST" class="compact-list">
                <div class="form-group">
                    <label>Category Name *</label>
                    <input type="text" name="category_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="category_description" class="form-control" rows="3"></textarea>
                </div>
                <label class="inline-check">
                    <input type="checkbox" name="is_event_type" value="1">
                    <span>Event-based service type</span>
                </label>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline close-modal">Cancel</button>
                    <button type="submit" name="add_category" class="btn btn-primary">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal" id="addServiceModal">
    <div class="modal-overlay">
        <div class="modal-content modal-lg">
            <div class="modal-header">
                <h3>Add New Service</h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <form method="POST" class="form-grid">
                <div class="form-group">
                    <label>Service Name *</label>
                    <input type="text" name="service_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Price (&#8369;) *</label>
                    <input type="number" step="0.01" name="service_price" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" class="form-control" required>
                        <option value="">Select Category</option>
                        <?php foreach($categories as $cat): ?>
                        <option value="<?php echo $cat['catID']; ?>">
                            <?php echo htmlspecialchars($cat['category_name']); ?><?php echo $cat['is_event_type'] ? ' (Event)' : ''; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Duration *</label>
                    <select name="duration" class="form-control" required>
                        <?php foreach ($durationOptions as $durationValue => $durationLabel): ?>
                        <option value="<?php echo $durationValue; ?>"><?php echo $durationLabel; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group full">
                    <label class="inline-check">
                        <input type="checkbox" name="is_home_service" value="1">
                        <span>Home service available</span>
                    </label>
                </div>
                <div class="modal-actions form-group full">
                    <button type="button" class="btn btn-outline close-modal">Cancel</button>
                    <button type="submit" name="add_service" class="btn btn-primary">Add Service</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php foreach($services as $service): ?>
<div class="modal" id="serviceViewModal_<?php echo $service['serviceID']; ?>">
    <div class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3><?php echo htmlspecialchars($service['serviceName']); ?></h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <div class="detail-list">
                <div class="detail-row"><strong>Category</strong><span><?php echo htmlspecialchars($service['category_name'] ?? 'Uncategorized'); ?></span></div>
                <div class="detail-row"><strong>Price</strong><span>&#8369;<?php echo number_format((float) $service['servicePrice'], 2); ?></span></div>
                <div class="detail-row"><strong>Duration</strong><span><?php echo $durationOptions[$service['duration']] ?? $service['duration']; ?></span></div>
                <div class="detail-row"><strong>Availability</strong><span><?php echo !empty($service['is_home_service']) ? 'Home service available' : 'In-salon service'; ?></span></div>
                <div class="detail-row"><strong>Description</strong><span><?php echo htmlspecialchars($service['description'] ?: 'No description provided.'); ?></span></div>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="serviceEditModal_<?php echo $service['serviceID']; ?>">
    <div class="modal-overlay">
        <div class="modal-content modal-lg">
            <div class="modal-header">
                <h3>Edit Service</h3>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <form method="POST" class="form-grid">
                <input type="hidden" name="service_id" value="<?php echo $service['serviceID']; ?>">
                <div class="form-group">
                    <label>Service Name *</label>
                    <input type="text" name="service_name" value="<?php echo htmlspecialchars($service['serviceName']); ?>" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Price (&#8369;) *</label>
                    <input type="number" step="0.01" name="service_price" value="<?php echo htmlspecialchars($service['servicePrice']); ?>" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" class="form-control" required>
                        <?php foreach($categories as $cat): ?>
                        <option value="<?php echo $cat['catID']; ?>" <?php echo ($service['catID'] == $cat['catID']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category_name']); ?><?php echo $cat['is_event_type'] ? ' (Event)' : ''; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Duration *</label>
                    <select name="duration" class="form-control" required>
                        <?php foreach ($durationOptions as $durationValue => $durationLabel): ?>
                        <option value="<?php echo $durationValue; ?>" <?php echo $service['duration'] === $durationValue ? 'selected' : ''; ?>>
                            <?php echo $durationLabel; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($service['description']); ?></textarea>
                </div>
                <div class="form-group full">
                    <label class="inline-check">
                        <input type="checkbox" name="is_home_service" value="1" <?php echo !empty($service['is_home_service']) ? 'checked' : ''; ?>>
                        <span>Home service available</span>
                    </label>
                </div>
                <div class="modal-actions form-group full">
                    <button type="button" class="btn btn-outline close-modal">Cancel</button>
                    <button type="submit" name="update_service" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
function filterServices() {
    let input = document.getElementById('searchService').value.toLowerCase();
    let rows = document.querySelectorAll('#servicesTable tbody tr');
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(input) ? '' : 'none';
    });
}
</script>

<?php include 'footer.php'; ?>
