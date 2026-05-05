<?php
// customer/feedback.php - Submit Feedback for Completed Bookings
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'My Feedback';
$system = new SalonSystem();
$conn = $system->getConnection();
$customerID = $_SESSION['user_id'];

// Get pending feedback
$pendingFeedback = $system->getPendingFeedback($customerID);

// Get submitted feedback
$myFeedback = $system->getCustomerFeedback($customerID);

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_feedback'])){
    $bookingID = $_POST['booking_id'];
    $staffID = $_POST['staff_id'];
    $serviceID = $_POST['service_id'];
    $serviceRating = (int)$_POST['service_rating'];
    $staffRating = (int)$_POST['staff_rating'];
    $rating = round(($serviceRating + $staffRating) / 2);
    $comment = trim($_POST['comment']);
    
    $system->addFeedback($bookingID, $customerID, $staffID, $serviceID, $rating, $comment, $serviceRating, $staffRating);
    $system->addNotification('customer', $customerID, 'Feedback Submitted', 'Thank you for your feedback!');
    header("Location: feedback.php");
    exit();
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Rate Your Experience</h1>
        <p>Share your feedback about our services and staff</p>
    </div>
    
    <?php if(count($pendingFeedback) > 0): ?>
    <div class="card">
        <div class="card-header">Pending Feedback</div>
        <div class="card-body">
            <?php foreach($pendingFeedback as $booking): ?>
            <div style="border-bottom: 1px solid var(--primary-light); margin-bottom: 20px; padding-bottom: 20px;">
                <form method="POST">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['bookingID']; ?>">
                    <input type="hidden" name="staff_id" value="<?php echo $booking['staffID']; ?>">
                    <input type="hidden" name="service_id" value="<?php echo $booking['serviceID']; ?>">
                    
                    <h4><?php echo htmlspecialchars($booking['serviceName']); ?></h4>
                    <p>Staff: <?php echo htmlspecialchars($booking['staffName'] ?? 'Not assigned'); ?> | Date: <?php echo date('M d, Y', strtotime($booking['bookingDate'])); ?></p>
                    
                    <div class="form-group">
                        <label>Service Rating</label>
                        <div class="star-rating" data-rating="0">
                            <span class="star" data-value="1" onclick="setRating(this, 1)">★</span>
                            <span class="star" data-value="2" onclick="setRating(this, 2)">★</span>
                            <span class="star" data-value="3" onclick="setRating(this, 3)">★</span>
                            <span class="star" data-value="4" onclick="setRating(this, 4)">★</span>
                            <span class="star" data-value="5" onclick="setRating(this, 5)">★</span>
                        </div>
                        <input type="hidden" name="service_rating" class="rating-input" required>
                    </div>

                    <div class="form-group">
                        <label>Staff Rating</label>
                        <div class="star-rating" data-rating="0">
                            <span class="star" data-value="1" onclick="setRating(this, 1)">â˜…</span>
                            <span class="star" data-value="2" onclick="setRating(this, 2)">â˜…</span>
                            <span class="star" data-value="3" onclick="setRating(this, 3)">â˜…</span>
                            <span class="star" data-value="4" onclick="setRating(this, 4)">â˜…</span>
                            <span class="star" data-value="5" onclick="setRating(this, 5)">â˜…</span>
                        </div>
                        <input type="hidden" name="staff_rating" class="rating-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Your Comment</label>
                        <textarea name="comment" class="form-control" rows="3" placeholder="Share your experience..." required></textarea>
                    </div>
                    
                    <button type="submit" name="submit_feedback" class="btn-primary">Submit Feedback</button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="card-body">
            <p style="text-align: center; padding: 40px;">No pending feedback. You'll be able to rate after your appointments are completed.</p>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if(count($myFeedback) > 0): ?>
    <div class="card">
        <div class="card-header">Your Previous Feedback</div>
        <div class="card-body">
            <?php foreach($myFeedback as $feedback): ?>
            <div style="border-bottom: 1px solid var(--primary-light); margin-bottom: 15px; padding-bottom: 15px;">
                <div><strong><?php echo htmlspecialchars($feedback['serviceName']); ?></strong> - Staff: <?php echo htmlspecialchars($feedback['staffName']); ?></div>
                <div>
                    <?php for($i = 1; $i <= 5; $i++): ?>
                    <span style="color: <?php echo $i <= $feedback['rating'] ? '#ffc107' : '#ddd'; ?>; font-size: 18px;">★</span>
                    <?php endfor; ?>
                </div>
                <small>Service: <?php echo (int)($feedback['service_rating'] ?? $feedback['rating']); ?>/5 | Staff: <?php echo (int)($feedback['staff_rating'] ?? $feedback['rating']); ?>/5</small>
                <p><?php echo htmlspecialchars($feedback['comment']); ?></p>
                <small style="color: var(--brown-light);"><?php echo date('M d, Y', strtotime($feedback['created_at'])); ?></small>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</main>

<script>
function setRating(element, value){
    let container = element.parentElement;
    let stars = container.querySelectorAll('.star');
    let ratingInput = container.parentElement.querySelector('.rating-input');
    
    stars.forEach((star, index) => {
        if(index < value){
            star.classList.add('active');
        } else {
            star.classList.remove('active');
        }
    });
    
    ratingInput.value = value;
}

// Initialize any existing ratings
document.querySelectorAll('.star-rating').forEach(container => {
    let stars = container.querySelectorAll('.star');
    let ratingInput = container.parentElement.querySelector('.rating-input');
    let currentRating = ratingInput ? parseInt(ratingInput.value) : 0;
    
    stars.forEach((star, index) => {
        if(index < currentRating){
            star.classList.add('active');
        }
    });
});
</script>

<style>
.star-rating { display: flex; gap: 5px; cursor: pointer; }
.star { font-size: 24px; color: #ddd; transition: color 0.2s; }
.star.active { color: #ffc107; }
</style>

<?php include 'footer.php'; ?>
