<?php
// customer/services.php - Updated to show services by category
session_start();
include '../config/database.php';
include '../includes/functions.php';

requireRole('customer');

$page_title = 'Book Services';
$system = new SalonSystem();
$conn = $system->getConnection();
$customerID = $_SESSION['user_id'];

// Get cart count
$cartItems = $system->getCartItems($customerID);
$cartCount = count($cartItems);

// Get all categories with their services
$stmt = $conn->prepare("
    SELECT c.catID, c.category_name, c.is_event_type,
           (SELECT COUNT(*) FROM service s WHERE s.catID = c.catID AND s.is_active = 1) as service_count
    FROM service_categories c
    ORDER BY c.catID
");
$stmt->execute();
$categories = $stmt->fetchAll();

// Get all staff
$staff = $system->getAllStaff();
$staffCount = count($staff);
$categoryCount = 0;
$eventCategoryCount = 0;
$totalServices = 0;

foreach($categories as $category){
    if((int)$category['service_count'] > 0){
        $categoryCount++;
        $totalServices += (int)$category['service_count'];
    }
    if(!empty($category['is_event_type'])){
        $eventCategoryCount++;
    }
}

$timeSlots = ['09:00:00', '10:00:00', '11:00:00', '13:00:00', '14:00:00', '15:00:00', '16:00:00', '17:00:00', '18:00:00','19:00:00','20:00:00','21:00:00'];
$timeDisplay = ['9:00 AM', '10:00 AM', '11:00 AM', '1:00 PM', '2:00 PM', '3:00 PM', '4:00 PM', '5:00 PM', '6:00 PM', '7:00 PM', '8:00 PM', '9:00 PM'];
$minDate = date('Y-m-d');
$maxDate = date('Y-m-d', strtotime('+30 days'));

// Add to cart
if(isset($_POST['add_to_cart'])){
    $serviceID = $_POST['service_id'];
    $staffID = !empty($_POST['staff_id']) ? $_POST['staff_id'] : null;
    $bookingDate = $_POST['booking_date'] ?? null;
    $bookingTime = $_POST['booking_time'] ?? null;
    $notes = $_POST['notes'] ?? '';
    $specialRequest = $_POST['special_request'] ?? '';

    if($system->hasUnpaidBookings($customerID)){
        $error = 'Please settle your unpaid booking before adding new services.';
    } elseif(empty($bookingDate) || empty($bookingTime)){
        $error = 'Please select a booking date and time.';
    } else {
        $maxBookings = (int)$system->getPolicyValue('max_bookings_per_slot', 10);

        if($system->getSlotBookingCount($bookingDate, $bookingTime) >= $maxBookings){
            $error = 'This time slot has reached the booking limit. Please choose another time.';
        } elseif($staffID && !$system->isStaffAvailable($staffID, $bookingDate, $bookingTime)){
            $error = 'The selected staff member is not available for that date and time.';
        } else {
            $system->addToCart($customerID, session_id(), $serviceID, $staffID, $bookingDate, $bookingTime, $notes, $specialRequest);
            header("Location: services.php");
            exit();
        }
    }
}

// Update cart schedule
if(isset($_POST['update_cart'])){
    $cartID = $_POST['cart_id'];
    $staffID = !empty($_POST['staff_id']) ? $_POST['staff_id'] : null;
    $bookingDate = $_POST['booking_date'] ?? null;
    $bookingTime = $_POST['booking_time'] ?? null;
    $notes = $_POST['notes'] ?? '';
    $specialRequest = $_POST['special_request'] ?? '';

    if(empty($bookingDate) || empty($bookingTime)){
        $error = 'Please select a booking date and time.';
    } else {
        $maxBookings = (int)$system->getPolicyValue('max_bookings_per_slot', 10);

        if($system->getSlotBookingCount($bookingDate, $bookingTime) >= $maxBookings){
            $error = 'This time slot has reached the booking limit. Please choose another time.';
        } elseif($staffID && !$system->isStaffAvailable($staffID, $bookingDate, $bookingTime)){
            $error = 'The selected staff member is not available for that date and time.';
        } else {
            $system->updateCartItem($cartID, $customerID, $staffID, $bookingDate, $bookingTime, $notes, $specialRequest);
            header("Location: services.php?updated=1");
            exit();
        }
    }
}

// Remove from cart after confirmation
if(isset($_POST['delete_cart'])){
    $system->removeCartItem($_POST['cart_id'], $customerID);
    header("Location: services.php?deleted=1");
    exit();
}

// Remove from cart
if(isset($_GET['remove'])){
    $system->removeCartItem($_GET['remove'], $customerID);
    header("Location: services.php");
    exit();
}

// Refresh cart
$cartItems = $system->getCartItems($customerID);
$cartTotal = 0;
foreach($cartItems as $item){
    $cartTotal += $item['servicePrice'];
}
$cartJson = json_encode(array_map(function($item){
    return [
        'cartID' => $item['cartID'],
        'serviceID' => $item['serviceID'],
        'serviceName' => $item['serviceName'],
        'servicePrice' => $item['servicePrice'],
        'staffID' => $item['staffID'],
        'bookingDate' => $item['bookingDate'],
        'bookingTime' => $item['bookingTime'],
        'notes' => $item['notes'] ?? '',
        'special_request' => $item['special_request'] ?? ''
    ];
}, $cartItems));

// Check for unpaid bookings
$hasUnpaid = $system->hasUnpaidBookings($customerID);

include 'header.php';
include 'sidebar.php';
?>

<main class="main main-content">
    <div class="topbar">
        <div>
            <span class="badge"><i class="fas fa-spa"></i> Customer Booking</span>
            <h1>Book Your Appointment</h1>
            <p>Select services, schedule a slot, and manage your cart before checkout.</p>
        </div>
        <div class="topbar-actions">
            <button type="button" class="btn btn-outline" onclick="document.getElementById('bookingCart').scrollIntoView({behavior:'smooth', block:'start'})"><i class="fas fa-shopping-cart"></i> View Cart</button>
            <a href="bookings.php" class="btn btn-secondary"><i class="fas fa-calendar-check"></i> My Bookings</a>
        </div>
    </div>
    
    <?php if($hasUnpaid): ?>
    <div class="warning-msg">
        <i class="fas fa-exclamation-triangle"></i> You have pending unpaid bookings. Please complete payment before booking new services.
    </div>
    <?php endif; ?>

    <?php if(isset($error)): ?>
    <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="owner-metric-grid">
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-spa"></i></span><strong class="owner-metric-value"><?php echo $totalServices; ?></strong><span class="owner-metric-label">Available Services</span></div>
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-layer-group"></i></span><strong class="owner-metric-value" style="color: var(--rose-gold);"><?php echo $categoryCount; ?></strong><span class="owner-metric-label">Service Categories</span></div>
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-user-check"></i></span><strong class="owner-metric-value" style="color: var(--success);"><?php echo $staffCount; ?></strong><span class="owner-metric-label">Active Specialists</span></div>
        <div class="owner-metric"><span class="owner-metric-icon"><i class="fas fa-shopping-cart"></i></span><strong class="owner-metric-value"><?php echo count($cartItems); ?></strong><span class="owner-metric-label">Cart Items</span></div>
    </div>

    <div class="dashboard-grid">
        <section class="card">
            <div class="card-header">
                <span>Service Catalog</span>
                <span class="pill p-conf"><?php echo $eventCategoryCount; ?> event categories</span>
            </div>
            <div class="card-body">
                <div class="service-filter-panel">
                    <div class="owner-search">
                        <i class="fas fa-search"></i>
                        <input type="text" id="serviceSearch" class="form-control" placeholder="Search services..." oninput="filterServices()">
                    </div>
                    <div class="service-filter-chips" id="categoryFilters">
                        <button type="button" class="service-filter-chip active" data-category="all" onclick="setServiceCategory('all', this)">All</button>
                        <?php foreach($categories as $filterCategory): ?>
                            <?php if((int)$filterCategory['service_count'] > 0): ?>
                            <button type="button" class="service-filter-chip" data-category="<?php echo (int)$filterCategory['catID']; ?>" onclick="setServiceCategory('<?php echo (int)$filterCategory['catID']; ?>', this)">
                                <?php echo htmlspecialchars($filterCategory['category_name']); ?>
                            </button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div><!-- 
                    <label class="inline-check">
                        <input type="checkbox" id="homeOnlyFilter" onchange="filterServices()"> Home service only
                    </label> -->
                </div>
                <div id="serviceEmptyState" class="owner-empty" style="display:none;">No services match your filters.</div>
    
    <?php foreach($categories as $category): 
        // Get services for this category
        $stmt = $conn->prepare("
            SELECT * FROM service 
            WHERE catID = :cat AND is_active = 1 
            ORDER BY servicePrice ASC
        ");
        $stmt->execute([':cat' => $category['catID']]);
        $services = $stmt->fetchAll();
        
        if(count($services) == 0) continue;
    ?>
    <div class="category-section service-category-group" data-category="<?php echo (int)$category['catID']; ?>">
        <h2 class="category-title">
            <?php 
            $icon = '';
            switch($category['category_name']){
                case 'Hair Services': $icon = 'fa-cut'; break;
                case 'Massage Services': $icon = 'fa-hand-holding-heart'; break;
                case 'Makeup Services': $icon = 'fa-paint-brush'; break;
                case 'Wedding Makeup': $icon = 'fa-ring'; break;
                case 'Facial Services': $icon = 'fa-face-smile'; break;
                case 'Eyelash Services': $icon = 'fa-eye'; break;
                case 'Brow Services': $icon = 'fa-archway'; break;
                case 'Waxing Services': $icon = 'fa-feather'; break;
                case 'Hand & Foot Spa': $icon = 'fa-hand-peace'; break;
                case 'Nail Services': $icon = 'fa-paint-roller'; break;
                default: $icon = 'fa-spa';
            }
            ?>
            <i class="fas <?php echo $icon; ?>"></i> <?php echo htmlspecialchars($category['category_name']); ?>
            <?php if($category['is_event_type']): ?>
            <span class="event-badge">Event Service</span>
            <?php endif; ?>
        </h2>
        <div class="services-grid">
            <?php foreach($services as $service): ?>
            <div class="service-card service-catalog-card" data-category="<?php echo (int)$category['catID']; ?>" data-name="<?php echo htmlspecialchars(strtolower($service['serviceName'] . ' ' . ($service['description'] ?? '') . ' ' . $category['category_name'])); ?>" data-home="<?php echo (int)$service['is_home_service']; ?>">
                <button type="button" class="service-card-action" onclick="openBookingModal(<?php echo $service['serviceID']; ?>, '<?php echo addslashes($service['serviceName']); ?>', <?php echo $service['servicePrice']; ?>, '<?php echo formatDuration($service['duration']); ?>', <?php echo $service['is_home_service']; ?>)" aria-label="Book <?php echo htmlspecialchars($service['serviceName']); ?>"><i class="fas fa-plus"></i></button>
                <div class="service-img" style="background-image: url('<?php echo $service['image'] ?? 'https://via.placeholder.com/300x200?text=' . urlencode($service['serviceName']); ?>');"></div>
                <div class="service-info">
                    <h3><?php echo htmlspecialchars($service['serviceName']); ?></h3>
                    <p><?php echo htmlspecialchars(substr($service['description'] ?? '', 0, 80)); ?></p>
                    <div class="service-card-footer">
                        <span class="service-price">PHP <?php echo number_format($service['servicePrice']); ?></span>
                        <span class="service-duration"><i class="far fa-clock"></i> <?php echo formatDuration($service['duration']); ?></span>
                    </div>
                    <?php if($service['is_home_service']): ?>
                    <span class="home-service-badge"><i class="fas fa-home"></i> Home Service Available</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
            </div>
        </section>

        <aside>
            <div class="card" id="bookingCart">
                <div class="card-header">
                    <span>Booking Cart</span>
                    <span class="badge">&#8369;<?php echo number_format($cartTotal); ?></span>
                </div>
                <div class="card-body">
                    <?php if(count($cartItems) > 0): ?>
                    <table class="tbl">
                        <thead>
                            <tr><th>Service</th><th>Schedule</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($cartItems as $item): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($item['serviceName']); ?></strong>
                                    <div class="muted-text">&#8369;<?php echo number_format($item['servicePrice']); ?></div>
                                </td>
                                <td>
                                    <?php if($item['bookingDate']): ?>
                                    <span class="pill p-conf"><?php echo date('M d', strtotime($item['bookingDate'])); ?>, <?php echo date('g:i A', strtotime($item['bookingTime'])); ?></span>
                                    <?php else: ?>
                                    <span class="pill p-pend">Needs schedule</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-row">
                                        <button type="button" class="btn btn-outline btn-sm" onclick="openEditCartModal(<?php echo $item['cartID']; ?>)"><i class="fas fa-pen"></i> Edit</button>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="openDeleteModal(<?php echo $item['cartID']; ?>, '<?php echo addslashes($item['serviceName']); ?>')"><i class="fas fa-trash"></i> Delete</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="management-card" style="margin-top: 14px;">
                        <div class="action-row" style="justify-content: space-between;">
                            <div>
                                <strong>Total</strong>
                                <div class="muted-text">Downpayment: &#8369;<?php echo number_format($cartTotal * 0.2); ?></div>
                            </div>
                            <?php if(!$hasUnpaid): ?>
                            <a href="checkout.php" class="btn btn-primary">Checkout</a>
                            <?php else: ?>
                            <button type="button" class="btn btn-secondary" disabled>Payment Pending</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="management-card">
                        <span class="pill p-pend">Empty cart</span>
                        <p class="muted-text" style="margin-top: 8px;">Choose a service card to open the add modal.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <span>Booking Flow</span>
                    <span class="badge">30-day window</span>
                </div>
                <div class="card-body">
                    <div class="section-grid">
                        <div class="management-card">
                            <span class="pill p-conf">1</span>
                            <h3 style="margin-top: 10px;">Select Service</h3>
                            <p class="muted-text">Cards open the add modal with service details.</p>
                        </div>
                        <div class="management-card">
                            <span class="pill p-pend">2</span>
                            <h3 style="margin-top: 10px;">Schedule Slot</h3>
                            <p class="muted-text">Staff availability updates after date and time selection.</p>
                        </div>
                        <div class="management-card">
                            <span class="pill p-proof">3</span>
                            <h3 style="margin-top: 10px;">Checkout</h3>
                            <p class="muted-text">Review cart total and submit payment details.</p>
                        </div>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</main>

<!-- Booking Modal -->
<div class="modal" id="bookingModal">
    <div class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Book Service</h3>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="service_id" id="serviceID">
            <div class="form-group">
                <label>Service</label>
                <input type="text" id="serviceName" class="form-control" disabled>
            </div>
            <div class="form-group" id="homeServiceWarning" style="display:none; background: #FFF3E0; padding: 10px; border-radius: 8px; margin-bottom: 15px;">
                <i class="fas fa-info-circle"></i> <span id="homeServiceMsg"></span>
            </div>
            <div class="form-group">
                <label>Select Staff</label>
                <select name="staff_id" id="staffSelect" class="form-control">
                    <option value="">Choose date and time first</option>
                </select>
                <small id="staffAvailabilityHint">Available staff will appear after selecting a date and time.</small>
            </div>
            <div class="form-group">
                <label>Select Date</label>
                <input type="date" name="booking_date" id="bookingDate" class="form-control beauty-date" min="<?php echo $minDate; ?>" max="<?php echo $maxDate; ?>" data-placeholder="Select booking date">
            </div>
            <div class="form-group">
                <label>Select Time</label>
                <select name="booking_time" id="bookingTime" class="form-control beauty-time">
                    <option value="">Select time</option>
                    <?php for($i = 0; $i < count($timeSlots); $i++): ?>
                    <option value="<?php echo $timeSlots[$i]; ?>"><?php echo $timeDisplay[$i]; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Special Requests</label>
                <textarea name="special_request" class="form-control" rows="2" placeholder="Allergies, preferred style, custom service details, or other requests"></textarea>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Additional notes..."></textarea>
            </div>
            <div style="display: flex; gap: 10px; margin-top: 15px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" name="add_to_cart" class="btn btn-primary">Add to Cart</button>
            </div>
        </form>
    </div>
    </div>
</div>

<!-- Edit Cart Modal -->
<div class="modal" id="editCartModal">
    <div class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit Cart Item</h3>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="cart_id" id="editCartID">
            <div class="form-group">
                <label>Service</label>
                <input type="text" id="editServiceName" class="form-control" disabled>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Select Date</label>
                    <input type="date" name="booking_date" id="editBookingDate" class="form-control beauty-date" min="<?php echo $minDate; ?>" max="<?php echo $maxDate; ?>" data-placeholder="Select booking date">
                </div>
                <div class="form-group">
                    <label>Select Time</label>
                    <select name="booking_time" id="editBookingTime" class="form-control beauty-time">
                        <option value="">Select time</option>
                        <?php for($i = 0; $i < count($timeSlots); $i++): ?>
                        <option value="<?php echo $timeSlots[$i]; ?>"><?php echo $timeDisplay[$i]; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group full">
                    <label>Select Staff</label>
                    <select name="staff_id" id="editStaffSelect" class="form-control">
                        <option value="">Any available staff</option>
                        <?php foreach($staff as $member): ?>
                        <option value="<?php echo $member['staffID']; ?>"><?php echo htmlspecialchars($member['fullname']); ?> (<?php echo htmlspecialchars($member['specialization'] ?: 'General'); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <small>Staff availability is validated when you save changes.</small>
                </div>
                <div class="form-group full">
                    <label>Special Requests</label>
                    <textarea name="special_request" id="editSpecialRequest" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group full">
                    <label>Notes</label>
                    <textarea name="notes" id="editNotes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" name="update_cart" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteCartModal">
    <div class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Delete Service</h3>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="cart_id" id="deleteCartID">
            <div class="warning-msg" style="margin-bottom: 0;">
                <i class="fas fa-exclamation-triangle"></i>
                Remove <strong id="deleteServiceName"></strong> from your cart?
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" name="delete_cart" class="btn btn-danger">Delete</button>
            </div>
        </form>
    </div>
    </div>
</div>

<style>
.service-filter-panel {
    display: grid;
    gap: 14px;
    margin-bottom: 24px;
    padding: 16px;
    border: 1px solid rgba(139, 58, 82, 0.13);
    border-radius: 12px;
    background: #fdf6f8;
}
.service-filter-chips {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}
.service-filter-chip {
    border: 1px solid rgba(139, 58, 82, 0.14);
    background: #fff;
    color: var(--brown-medium);
    border-radius: 999px;
    padding: 8px 12px;
    font-family: 'DM Sans', sans-serif;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
}
.service-filter-chip:hover,
.service-filter-chip.active {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: #fff;
    border-color: var(--primary);
    box-shadow: 0 10px 22px rgba(139, 58, 82, 0.18);
}
.category-section {
    margin-bottom: 30px;
}
.category-title {
    font-family: 'Cormorant Garamond', serif;
    font-size: 26px;
    color: var(--primary);
    margin-bottom: 16px;
    padding-bottom: 8px;
    border-bottom: 1px solid rgba(197, 161, 91, 0.4);
    display: flex;
    align-items: center;
    gap: 10px;
}
.category-title i {
    font-size: 24px;
}
.event-badge {
    background: var(--rose-gold);
    color: var(--brown-dark);
    font-size: 12px;
    padding: 2px 10px;
    border-radius: 20px;
    margin-left: 10px;
}
.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 16px;
}
.service-card {
    background: white;
    border: 1px solid rgba(139, 58, 82, 0.13);
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.2s ease;
    position: relative;
}
.service-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 30px rgba(139, 58, 82, 0.12);
}
.service-img {
    height: 140px;
    background-size: cover;
    background-position: center;
    background-color: var(--pink-light);
}
.service-info {
    padding: 15px;
    display: grid;
    gap: 9px;
}
.service-info h3 {
    font-size: 16px;
    color: var(--brown-dark);
    line-height: 1.25;
}
.service-info p {
    font-size: 12px;
    color: var(--brown-medium);
    line-height: 1.5;
}
.service-price {
    font-size: 15px;
    font-weight: 700;
    color: var(--primary);
}
.service-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
}
.service-duration {
    font-size: 12px;
    color: var(--brown-medium);
}
.service-card-action {
    position: absolute;
    top: 12px;
    right: 12px;
    width: 36px;
    height: 36px;
    border: none;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: #fff;
    box-shadow: 0 10px 22px rgba(139, 58, 82, 0.28);
    cursor: pointer;
    z-index: 2;
    transition: transform 0.2s, box-shadow 0.2s;
}
.service-card-action:hover {
    transform: translateY(-1px) scale(1.03);
    box-shadow: 0 14px 28px rgba(139, 58, 82, 0.34);
}
.home-service-badge {
    display: inline-block;
    margin-top: 8px;
    background: rgba(197, 161, 91, 0.15);
    color: var(--rose-gold);
    font-size: 11px;
    padding: 3px 8px;
    border-radius: 20px;
}
.cart-sidebar h3 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 24px;
    color: var(--brown-dark);
}
.cart-sidebar-item {
    border: 1px solid rgba(139, 58, 82, 0.12);
    border-radius: 10px;
    padding: 12px;
    margin-bottom: 10px;
    background: #fff;
}
.cart-sidebar-total {
    border-top: 1px solid rgba(139, 58, 82, 0.14);
    margin-top: 12px;
    padding-top: 14px;
}
@media (max-width: 700px) {
    .service-filter-panel {
        padding: 12px;
    }
    .services-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
let currentServiceId = null;
let currentIsHomeService = 0;
let activeServiceCategory = 'all';
const allStaff = <?php echo json_encode(array_map(function($s){
    return ['staffID' => $s['staffID'], 'fullname' => $s['fullname'], 'specialization' => $s['specialization'] ?: 'General'];
}, $staff)); ?>;
const cartItems = <?php echo $cartJson ?: '[]'; ?>;

function setServiceCategory(category, button){
    activeServiceCategory = String(category);
    document.querySelectorAll('.service-filter-chip').forEach(chip => chip.classList.remove('active'));
    button.classList.add('active');
    filterServices();
}

function filterServices(){
    const search = (document.getElementById('serviceSearch')?.value || '').toLowerCase().trim();
    const homeOnly = document.getElementById('homeOnlyFilter')?.checked || false;
    let visibleCount = 0;

    document.querySelectorAll('.service-catalog-card').forEach(card => {
        const matchesCategory = activeServiceCategory === 'all' || card.dataset.category === activeServiceCategory;
        const matchesSearch = !search || (card.dataset.name || '').includes(search);
        const matchesHome = !homeOnly || card.dataset.home === '1';
        const visible = matchesCategory && matchesSearch && matchesHome;

        card.style.display = visible ? '' : 'none';
        if(visible) visibleCount++;
    });

    document.querySelectorAll('.service-category-group').forEach(group => {
        const visibleCards = group.querySelectorAll('.service-catalog-card:not([style*="display: none"])').length;
        group.style.display = visibleCards > 0 ? '' : 'none';
    });

    const emptyState = document.getElementById('serviceEmptyState');
    if(emptyState){
        emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
    }
}

function openBookingModal(serviceId, serviceName, price, duration, isHomeService){
    document.getElementById('serviceID').value = serviceId;
    document.getElementById('serviceName').value = serviceName + ' - PHP ' + price + ' (' + duration + ')';
    currentIsHomeService = isHomeService;
    resetStaffOptions('Choose date and time first');
    
    let homeWarning = document.getElementById('homeServiceWarning');
    let homeMsg = document.getElementById('homeServiceMsg');
    
    if(isHomeService == 1){
        homeWarning.style.display = 'block';
        homeMsg.innerHTML = 'This service is available as home service. Additional PHP 500 fee applies for home service.';
    } else {
        homeWarning.style.display = 'none';
    }
    
    document.getElementById('bookingModal').classList.add('open');
}

function resetStaffOptions(message){
    let staffSelect = document.getElementById('staffSelect');
    staffSelect.innerHTML = '<option value="">' + message + '</option>';
    document.getElementById('staffAvailabilityHint').textContent = 'Available staff will appear after selecting a date and time.';
}

function openEditCartModal(cartId){
    const item = cartItems.find(entry => String(entry.cartID) === String(cartId));
    if(!item) return;

    document.getElementById('editCartID').value = item.cartID;
    document.getElementById('editServiceName').value = item.serviceName + ' - PHP ' + item.servicePrice;
    document.getElementById('editBookingDate').value = item.bookingDate || '';
    document.getElementById('editBookingTime').value = item.bookingTime || '';

    // Load role-appropriate staff for this service
    const editStaffSelect = document.getElementById('editStaffSelect');
    editStaffSelect.innerHTML = '<option value="">Loading staff...</option>';
    const editDate = item.bookingDate || '';
    const editTime = item.bookingTime || '';
    if(editDate && editTime){
        fetch('../api/staff_availability.php?date=' + encodeURIComponent(editDate) + '&time=' + encodeURIComponent(editTime) + '&service_id=' + encodeURIComponent(item.serviceID || ''))
            .then(r => r.json())
            .then(data => {
                editStaffSelect.innerHTML = '<option value="">Any available staff</option>';
                (data.success ? data.staff : []).forEach(s => {
                    let opt = document.createElement('option');
                    opt.value = s.staffID;
                    opt.textContent = s.fullname + ' (' + s.specialization + ')';
                    if(String(s.staffID) === String(item.staffID)) opt.selected = true;
                    editStaffSelect.appendChild(opt);
                });
            })
            .catch(() => {
                editStaffSelect.innerHTML = '<option value="">Any available staff</option>';
            });
    } else {
        // No date/time yet — populate with role-filtered staff from allStaff
        editStaffSelect.innerHTML = '<option value="">Any available staff</option>';
        allStaff.forEach(s => {
            let opt = document.createElement('option');
            opt.value = s.staffID;
            opt.textContent = s.fullname + ' (' + s.specialization + ')';
            if(String(s.staffID) === String(item.staffID)) opt.selected = true;
            editStaffSelect.appendChild(opt);
        });
    }

    document.getElementById('editSpecialRequest').value = item.special_request || '';
    document.getElementById('editNotes').value = item.notes || '';
    document.getElementById('editCartModal').classList.add('open');
}

function openDeleteModal(cartId, serviceName){
    document.getElementById('deleteCartID').value = cartId;
    document.getElementById('deleteServiceName').textContent = serviceName;
    document.getElementById('deleteCartModal').classList.add('open');
}

function updateStaffAvailability(){
    let date = document.getElementById('bookingDate').value;
    let time = document.getElementById('bookingTime').value;
    let staffSelect = document.getElementById('staffSelect');
    let hint = document.getElementById('staffAvailabilityHint');

    if(!date || !time){
        resetStaffOptions('Choose date and time first');
        return;
    }

    hint.textContent = 'Checking availability...';
    fetch('../api/staff_availability.php?date=' + encodeURIComponent(date) + '&time=' + encodeURIComponent(time) + '&service_id=' + encodeURIComponent(currentServiceId || ''))
        .then(response => response.json())
        .then(data => {
            let staff = data.success ? data.staff : [];
            staffSelect.innerHTML = '<option value="">Any available staff</option>';

            if(staff.length === 0){
                staffSelect.innerHTML = '<option value="">No staff available for this slot</option>';
                hint.textContent = 'Please choose a different date or time.';
                return;
            }

            staff.forEach(s => {
                let option = document.createElement('option');
                option.value = s.staffID;
                option.textContent = s.fullname + ' (' + s.specialization + ')';
                staffSelect.appendChild(option);
            });
            hint.textContent = staff.length + ' staff available for this slot.';
        })
        .catch(() => {
            staffSelect.innerHTML = '<option value="">Any available staff</option>';
            allStaff.forEach(s => {
                let option = document.createElement('option');
                option.value = s.staffID;
                option.textContent = s.fullname + ' (' + s.specialization + ')';
                staffSelect.appendChild(option);
            });
            hint.textContent = 'Could not check live availability. Staff choice will be validated before booking.';
        });
}

document.getElementById('bookingDate').addEventListener('change', updateStaffAvailability);
document.getElementById('bookingTime').addEventListener('change', updateStaffAvailability);

function closeModal(){
    document.querySelectorAll('.modal.open').forEach(modal => modal.classList.remove('open'));
}

function toggleCart(){
    document.getElementById('cartSidebar').classList.toggle('open');
}

window.onclick = function(event){
    if(event.target.classList.contains('modal') || event.target.classList.contains('modal-overlay')){
        closeModal();
    }
}
</script>

<?php include 'footer.php'; ?>