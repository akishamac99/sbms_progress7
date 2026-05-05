<?php
// includes/functions.php - Helper Functions

/**
 * Check if user is logged in
 */
function isLoggedIn(){
    return isset($_SESSION['user_id']);
}

/**
 * Require login - redirect if not logged in
 */
function requireLogin(){
    if(!isLoggedIn()){
        header("Location: ../auth/login.php");
        exit();
    }
}

/**
 * Require specific role
 */
function requireRole($role){
    requireLogin();
    $currentRole = strtolower($_SESSION['user_role'] ?? '');
    $requiredRole = strtolower($role);
    if($currentRole != $requiredRole && $currentRole != 'owner'){
        header("Location: ../" . $currentRole . "/dashboard.php");
        exit();
    }
}

/**
 * Display toast message
 */
function showToast($message){
    $_SESSION['toast'] = $message;
}

/**
 * Get and clear toast message
 */
function getToast(){
    if(isset($_SESSION['toast'])){
        $msg = $_SESSION['toast'];
        unset($_SESSION['toast']);
        return $msg;
    }
    return null;
}

/**
 * Status badge HTML
 */
function statusBadge($status){
    $map = [
        'pending' => '<span class="pill p-pend">Pending</span>',
        'approved' => '<span class="pill p-conf">Approved</span>',
        'completed' => '<span class="pill p-comp">Completed</span>',
        'declined' => '<span class="pill p-dec">Declined</span>',
        'cancelled' => '<span class="pill p-cancel">Cancelled</span>',
        'confirmed' => '<span class="pill p-conf">Confirmed</span>',
        'paid' => '<span class="pill p-conf">Paid</span>',
        'proof-submitted' => '<span class="pill p-proof">Proof Submitted</span>',
        'rejected' => '<span class="pill p-dec">Rejected</span>',
        'no-show' => '<span class="pill p-cancel">No-Show</span>'
    ];
    return $map[$status] ?? '<span class="pill">' . $status . '</span>';
}

/**
 * Format date
 */
function formatDate($date){
    return date('M d, Y', strtotime($date));
}

/**
 * Format date time
 */
function formatDateTime($datetime){
    return date('M d, Y g:i A', strtotime($datetime));
}

/**
 * Format time
 */
function formatTime($time){
    return date('g:i A', strtotime($time));
}

/**
 * Format currency
 */
function formatCurrency($amount){
    return '₱' . number_format($amount, 2);
}

/**
 * Generate random OTP
 */
function generateOTP($length = 6){
    return str_pad(rand(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}

/**
 * Send SMS (placeholder - implement with actual API)
 */
function sendSMS($number, $message){
    // In production, integrate with SMS API
    error_log("SMS to {$number}: {$message}");
    return true;
}

/**
 * Send Email
 */
function sendEmail($to, $subject, $message){
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Janet's Beauty Salon <noreply@janetsalon.com>" . "\r\n";
    return mail($to, $subject, $message, $headers);
}

/**
 * Clean input
 */
function cleanInput($data){
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Validate phone number (Philippines)
 */
function validatePhoneNumber($number){
    $pattern = '/^(09|\+639)\d{9}$/';
    return preg_match($pattern, $number);
}

/**
 * Validate email
 */
function validateEmail($email){
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Calculate downpayment amount
 */
function calculateDownpayment($totalAmount, $percentage = 20){
    return ($totalAmount * $percentage) / 100;
}

/**
 * Get day name from date
 */
function getDayName($date){
    return date('l', strtotime($date));
}

/**
 * Check if date is past
 */
function isPastDate($date){
    return strtotime($date) < strtotime(date('Y-m-d'));
}

/**
 * Get time slots
 */
function getTimeSlots(){
    return ['09:00:00', '10:00:00', '11:00:00', '13:00:00', '14:00:00', '15:00:00', '16:00:00', '17:00:00'];
}

/**
 * Get time slots display
 */
function getTimeSlotsDisplay(){
    return ['9:00 AM', '10:00 AM', '11:00 AM', '1:00 PM', '2:00 PM', '3:00 PM', '4:00 PM', '5:00 PM'];
}

/**
 * Redirect with message
 */
function redirectWithMessage($url, $message, $type = 'success'){
    $_SESSION['flash_message'] = ['text' => $message, 'type' => $type];
    header("Location: " . $url);
    exit();
}

/**
 * Display flash message
 */
function displayFlashMessage(){
    if(isset($_SESSION['flash_message'])){
        $msg = $_SESSION['flash_message'];
        echo '<div class="' . $msg['type'] . '-msg">' . $msg['text'] . '</div>';
        unset($_SESSION['flash_message']);
    }
}
function formatDuration($time){
    $seconds = strtotime($time) - strtotime('00:00:00');
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    
    if($hours > 0 && $minutes > 0){
        return $hours . ' hr ' . $minutes . ' min';
    } elseif($hours > 0){
        return $hours . ' hr' . ($hours > 1 ? 's' : '');
    } else {
        return $minutes . ' min';
    }
}
?>
