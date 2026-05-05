<?php
// config/database.php - Complete Database Configuration (NO DUPLICATES)

if(!defined('DB_HOST')) define("DB_HOST", "localhost");
if(!defined('DB_NAME')) define("DB_NAME", "sbms");
if(!defined('DB_USER')) define("DB_USER", "root");
if(!defined('DB_PASS')) define("DB_PASS", "");

class Database {
    private $conn;
    
    function __construct(){
        try {
            $this->conn = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    
    function getConnection(){
        return $this->conn;
    }
}

class SalonSystem {
    private $conn;
    
    function __construct(){
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    function getConnection(){
        return $this->conn;
    }
    
    // ========== AUTHENTICATION METHODS ==========
    
    function login($email, $password, &$userType, &$userData){
        $stmt = $this->conn->prepare("SELECT *, CONCAT(firstName,' ',lastName) as fullname, 'customer' as type FROM customer WHERE email = :email AND password = :pass AND accountStatus = 'active' AND is_verified = 1");
        $stmt->execute([':email' => $email, ':pass' => $password]);
        if($stmt->rowCount() > 0){
            $userType = 'customer';
            $userData = $stmt->fetch();
            return true;
        }
        $stmt = $this->conn->prepare("SELECT *, CONCAT(firstName,' ',lastName) as fullname, 'staff' as type FROM salon_staff WHERE email = :email AND password = :pass AND is_active = 1");
        $stmt->execute([':email' => $email, ':pass' => $password]);
        if($stmt->rowCount() > 0){
            $userType = 'staff';
            $userData = $stmt->fetch();
            return true;
        }
        return false;
    }
    
    function registerCustomer($firstName, $lastName, $email, $password, $contactNumber){
        $stmt = $this->conn->prepare("INSERT INTO customer (firstName, lastName, email, password, contactNumber, accountStatus) VALUES (:first, :last, :email, :pass, :contact, 'pending')");
        return $stmt->execute([':first'=>$firstName, ':last'=>$lastName, ':email'=>$email, ':pass'=>$password, ':contact'=>$contactNumber]);
    }
    
    function verifyCustomer($customerID){
        $stmt = $this->conn->prepare("UPDATE customer SET accountStatus = 'active', is_verified = 1 WHERE customerID = :id");
        return $stmt->execute([':id'=>$customerID]);
    }
    
    function getCustomerByEmail($email){
        $stmt = $this->conn->prepare("SELECT * FROM customer WHERE email = :email");
        $stmt->execute([':email'=>$email]);
        return $stmt->fetch();
    }
    
    function getCustomerByContact($contact){
        $stmt = $this->conn->prepare("SELECT * FROM customer WHERE contactNumber = :contact");
        $stmt->execute([':contact'=>$contact]);
        return $stmt->fetch();
    }
    
    function generateResetToken($email){
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $stmt = $this->conn->prepare("UPDATE customer SET reset_token = :token, reset_token_expiry = :expiry WHERE email = :email");
        $stmt->execute([':token'=>$token, ':expiry'=>$expiry, ':email'=>$email]);
        return $token;
    }
    
    function verifyResetToken($token){
        $stmt = $this->conn->prepare("SELECT * FROM customer WHERE reset_token = :token AND reset_token_expiry > NOW()");
        $stmt->execute([':token'=>$token]);
        return $stmt->fetch();
    }
    
    function resetPassword($token, $newPassword){
        $stmt = $this->conn->prepare("UPDATE customer SET password = :pass, reset_token = NULL, reset_token_expiry = NULL WHERE reset_token = :token");
        return $stmt->execute([':pass'=>$newPassword, ':token'=>$token]);
    }
    
    function updatePassword($email, $newPassword){
        $stmt = $this->conn->prepare("UPDATE customer SET password = :pass WHERE email = :email");
        return $stmt->execute([':pass'=>$newPassword, ':email'=>$email]);
    }
    
    // ========== CUSTOMER METHODS ==========
    
    function getCustomerById($customerID){
        $stmt = $this->conn->prepare("SELECT *, CONCAT(firstName,' ',lastName) as fullname FROM customer WHERE customerID = :id");
        $stmt->execute([':id'=>$customerID]);
        return $stmt->fetch();
    }
    
    function updateCustomerProfile($customerID, $firstName, $lastName, $contactNumber, $homeAddress){
        $stmt = $this->conn->prepare("UPDATE customer SET firstName=:first, lastName=:last, contactNumber=:contact, home_address=:address WHERE customerID=:id");
        return $stmt->execute([':first'=>$firstName, ':last'=>$lastName, ':contact'=>$contactNumber, ':address'=>$homeAddress, ':id'=>$customerID]);
    }
    
    // ========== CART METHODS ==========
    
    function getCartItems($customerID){
        $stmt = $this->conn->prepare("
            SELECT c.*, s.serviceName, s.servicePrice, s.duration 
            FROM booking_cart c 
            JOIN service s ON c.serviceID = s.serviceID 
            WHERE c.customerID = :customer
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([':customer' => $customerID]);
        return $stmt->fetchAll();
    }
    
    function addToCart($customerID, $sessionId, $serviceID, $staffID, $bookingDate, $bookingTime, $notes, $specialRequest = null){
        $stmt = $this->conn->prepare("
            INSERT INTO booking_cart (customerID, session_id, serviceID, staffID, bookingDate, bookingTime, notes, special_request) 
            VALUES (:customer, :session, :service, :staff, :date, :time, :notes, :special)
        ");
        return $stmt->execute([
            ':customer' => $customerID,
            ':session' => $sessionId,
            ':service' => $serviceID,
            ':staff' => $staffID,
            ':date' => $bookingDate,
            ':time' => $bookingTime,
            ':notes' => $notes,
            ':special' => $specialRequest
        ]);
    }

    function updateCartItem($cartID, $customerID, $staffID, $bookingDate, $bookingTime, $notes, $specialRequest = null){
        $stmt = $this->conn->prepare("
            UPDATE booking_cart
            SET staffID = :staff, bookingDate = :date, bookingTime = :time, notes = :notes, special_request = :special
            WHERE cartID = :cart AND customerID = :customer
        ");
        return $stmt->execute([
            ':staff' => $staffID,
            ':date' => $bookingDate,
            ':time' => $bookingTime,
            ':notes' => $notes,
            ':special' => $specialRequest,
            ':cart' => $cartID,
            ':customer' => $customerID
        ]);
    }
    
    function removeCartItem($cartID, $customerID){
        $stmt = $this->conn->prepare("DELETE FROM booking_cart WHERE cartID = :cart AND customerID = :customer");
        return $stmt->execute([':cart' => $cartID, ':customer' => $customerID]);
    }
    
    function clearCart($customerID){
        $stmt = $this->conn->prepare("DELETE FROM booking_cart WHERE customerID = :customer");
        return $stmt->execute([':customer' => $customerID]);
    }
    
    function getCartCount($customerID){
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM booking_cart WHERE customerID = :customer");
        $stmt->execute([':customer' => $customerID]);
        return $stmt->fetchColumn();
    }

    function getPolicyValue($key, $default = null){
        $stmt = $this->conn->prepare("SELECT policy_value FROM system_policies WHERE policy_key = :key LIMIT 1");
        $stmt->execute([':key' => $key]);
        $value = $stmt->fetchColumn();
        return $value !== false ? $value : $default;
    }
    
    // ========== BOOKING METHODS ==========
    
    function getCustomerBookings($customerID){
        $stmt = $this->conn->prepare("
            SELECT b.*, COALESCE(NULLIF(b.service, ''), s.serviceName) as serviceName, 
                   CONCAT(st.firstName, ' ', st.lastName) as staffName,
                   p.payStatus, p.amount as paid_amount
            FROM booking b
            JOIN service s ON b.serviceID = s.serviceID
            LEFT JOIN salon_staff st ON b.staffID = st.staffID
            LEFT JOIN payment p ON b.bookingID = p.bookingID
            WHERE b.customerID = :customer
            ORDER BY b.created_at DESC
        ");
        $stmt->execute([':customer' => $customerID]);
        return $stmt->fetchAll();
    }
    
    function getBookingById($bookingID){
        $stmt = $this->conn->prepare("
            SELECT b.*, COALESCE(NULLIF(b.service, ''), s.serviceName) as serviceName, CONCAT(st.firstName, ' ', st.lastName) as staffName,
                   CONCAT(c.firstName, ' ', c.lastName) as customerName
            FROM booking b
            JOIN service s ON b.serviceID = s.serviceID
            LEFT JOIN salon_staff st ON b.staffID = st.staffID
            JOIN customer c ON b.customerID = c.customerID
            WHERE b.bookingID = :id
        ");
        $stmt->execute([':id' => $bookingID]);
        return $stmt->fetch();
    }
    
    function getAllBookings(){
        $stmt = $this->conn->prepare("
            SELECT b.*, COALESCE(NULLIF(b.service, ''), s.serviceName) as serviceName, 
                   CONCAT(st.firstName, ' ', st.lastName) as staffName,
                   CONCAT(c.firstName, ' ', c.lastName) as customerName
            FROM booking b
            JOIN service s ON b.serviceID = s.serviceID
            LEFT JOIN salon_staff st ON b.staffID = st.staffID
            JOIN customer c ON b.customerID = c.customerID
            ORDER BY b.created_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    function getBookingStats($startDate = null, $endDate = null){
        $sql = "
            SELECT 
                COUNT(*) AS total,
                COALESCE(SUM(total_amount), 0) AS revenue,
                SUM(CASE WHEN bookingStatus = 'completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN bookingStatus = 'cancelled' THEN 1 ELSE 0 END) AS cancelled
            FROM booking
        ";
        $params = [];

        if($startDate !== null && $endDate !== null){
            $sql .= " WHERE bookingDate BETWEEN :start AND :end";
            $params = [':start' => $startDate, ':end' => $endDate];
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    function getBookingsByService($startDate = null, $endDate = null){
        $sql = "
            SELECT s.serviceName AS service, COUNT(b.bookingID) AS count, COALESCE(SUM(b.total_amount), 0) AS revenue
            FROM booking b
            JOIN service s ON b.serviceID = s.serviceID
        ";
        $params = [];

        if($startDate !== null && $endDate !== null){
            $sql .= " WHERE b.bookingDate BETWEEN :start AND :end";
            $params = [':start' => $startDate, ':end' => $endDate];
        }

        $sql .= " GROUP BY s.serviceID ORDER BY count DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    function createMultiServiceBooking($customerID, $cartItems, $totalAmount, $downpayment, $paymentType, $paymentOption, $homeAddress = null, $specialRequest = null, $promoCode = null){
        $bookingRef = 'BK' . time() . rand(100, 999);
        $serviceType = $homeAddress ? 'home_service' : 'salon';
        $discount = 0;
        
        if($promoCode){
            $promoResult = $this->validatePromo($promoCode, $totalAmount);
            if($promoResult['valid']){
                $discount = $promoResult['discount'];
                $totalAmount -= $discount;
                $downpayment = $totalAmount * 0.2;
                $this->applyPromo($promoCode);
            }
        }
        
        $servicesList = [];
        foreach($cartItems as $item){
            $servicesList[] = $item['serviceName'];
        }
        $servicesStr = implode(', ', $servicesList);
        $firstItem = $cartItems[0];
        
        $stmt = $this->conn->prepare("
            INSERT INTO booking (
                bookingRef, customerID, serviceID, staffID, bookingDate, bookingTime, 
                service, bookingStatus, paymentStatus, payment_type, total_amount, downpayment_amount, 
                service_type, home_address, special_request, discount_amount, discount_reason
            ) VALUES (
                :ref, :customer, :service, :staff, :date, :time, 
                :service_names, 'pending', 'pending', :paymentType, :total, :down, 
                :type, :address, :special, :discount, :discount_reason
            )
        ");
        
        $result = $stmt->execute([
            ':ref' => $bookingRef,
            ':customer' => $customerID,
            ':service' => $servicesStr,
            ':staff' => $firstItem['staffID'] ?? null,
            ':date' => $firstItem['bookingDate'] ?? date('Y-m-d'),
            ':time' => $firstItem['bookingTime'] ?? '09:00:00',
            ':service_names' => $servicesStr,
            ':paymentType' => $paymentType,
            ':total' => $totalAmount,
            ':down' => $downpayment,
            ':type' => $serviceType,
            ':address' => $homeAddress,
            ':special' => $specialRequest,
            ':discount' => $discount,
            ':discount_reason' => $promoCode
        ]);
        
        if($result){
            $bookingID = $this->conn->lastInsertId();
            $this->clearCart($customerID);
            $this->addSystemLog('customer', $customerID, 'create_booking', "Created multi-service booking #{$bookingRef}");
            return $bookingID;
        }
        return false;
    }
    
    function cancelBookingByCustomer($bookingID){
        $stmt = $this->conn->prepare("UPDATE booking SET bookingStatus = 'cancelled', cancellation_reason = 'Cancelled by customer' WHERE bookingID = :id AND bookingStatus = 'pending'");
        return $stmt->execute([':id' => $bookingID]);
    }
    
    function hasUnpaidBookings($customerID){
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) FROM booking 
            WHERE customerID = :customer 
            AND paymentStatus NOT IN ('paid', 'confirmed', 'cancelled') 
            AND bookingStatus NOT IN ('cancelled', 'declined', 'completed')
        ");
        $stmt->execute([':customer' => $customerID]);
        return $stmt->fetchColumn() > 0;
    }

    function getSlotBookingCount($bookingDate, $bookingTime){
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) FROM booking
            WHERE bookingDate = :date
            AND bookingTime = :time
            AND bookingStatus NOT IN ('cancelled', 'declined', 'no-show')
        ");
        $stmt->execute([':date' => $bookingDate, ':time' => $bookingTime]);
        return (int)$stmt->fetchColumn();
    }

    function isStaffAvailable($staffID, $bookingDate, $bookingTime){
        if(empty($staffID) || empty($bookingDate) || empty($bookingTime)){
            return true;
        }

        $day = date('l', strtotime($bookingDate));
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) FROM staff_availability
            WHERE staffID = :staff
            AND day_of_week = :day
            AND is_available = 1
            AND start_time <= :time
            AND end_time > :time
        ");
        $stmt->execute([':staff' => $staffID, ':day' => $day, ':time' => $bookingTime]);
        if((int)$stmt->fetchColumn() === 0){
            return false;
        }

        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM staff_unavailability WHERE staffID = :staff AND unavailable_date = :date");
        $stmt->execute([':staff' => $staffID, ':date' => $bookingDate]);
        if((int)$stmt->fetchColumn() > 0){
            return false;
        }

        $stmt = $this->conn->prepare("
            SELECT COUNT(*) FROM booking
            WHERE staffID = :staff
            AND bookingDate = :date
            AND bookingTime = :time
            AND bookingStatus NOT IN ('cancelled', 'declined', 'completed', 'no-show')
        ");
        $stmt->execute([':staff' => $staffID, ':date' => $bookingDate, ':time' => $bookingTime]);
        return (int)$stmt->fetchColumn() === 0;
    }

    function getAvailableStaffForSlot($bookingDate, $bookingTime){
        $day = date('l', strtotime($bookingDate));
        $stmt = $this->conn->prepare("
            SELECT st.*, CONCAT(st.firstName, ' ', st.lastName) as fullname
            FROM salon_staff st
            JOIN staff_availability a ON st.staffID = a.staffID
            WHERE st.is_active = 1
            AND st.is_archived = 0
            AND a.day_of_week = :day
            AND a.is_available = 1
            AND a.start_time <= :time
            AND a.end_time > :time
            AND st.staffID NOT IN (
                SELECT staffID FROM staff_unavailability WHERE unavailable_date = :date
            )
            AND st.staffID NOT IN (
                SELECT staffID FROM booking
                WHERE bookingDate = :date
                AND bookingTime = :time
                AND staffID IS NOT NULL
                AND bookingStatus NOT IN ('cancelled', 'declined', 'completed', 'no-show')
            )
            ORDER BY st.firstName
        ");
        $stmt->execute([':day' => $day, ':time' => $bookingTime, ':date' => $bookingDate]);
        return $stmt->fetchAll();
    }
    
    // ========== PROMO METHODS ==========
    
    function validatePromo($promoCode, $totalAmount){
        $stmt = $this->conn->prepare("
            SELECT * FROM promos 
            WHERE promo_code = :code 
            AND is_active = 1 
            AND valid_from <= CURDATE() 
            AND valid_until >= CURDATE()
            AND (usage_limit IS NULL OR used_count < usage_limit)
            AND min_spend <= :amount
        ");
        $stmt->execute([':code' => $promoCode, ':amount' => $totalAmount]);
        $promo = $stmt->fetch();
        
        if($promo){
            if($promo['discount_type'] == 'percentage'){
                $discount = ($totalAmount * $promo['discount_value']) / 100;
                if($promo['max_discount']){
                    $discount = min($discount, $promo['max_discount']);
                }
            } else {
                $discount = min($promo['discount_value'], $totalAmount);
            }
            return ['valid' => true, 'discount' => $discount, 'promo' => $promo];
        }
        return ['valid' => false, 'discount' => 0];
    }
    
    function applyPromo($promoCode){
        $stmt = $this->conn->prepare("UPDATE promos SET used_count = used_count + 1 WHERE promo_code = :code");
        return $stmt->execute([':code' => $promoCode]);
    }
    
    // ========== FEEDBACK METHODS ==========
    
    function getPendingFeedback($customerID){
        $stmt = $this->conn->prepare("
            SELECT b.*, COALESCE(NULLIF(b.service, ''), s.serviceName) as serviceName, s.serviceID,
                   CONCAT(st.firstName, ' ', st.lastName) as staffName,
                   st.staffID
            FROM booking b
            JOIN service s ON b.serviceID = s.serviceID
            LEFT JOIN salon_staff st ON b.staffID = st.staffID
            WHERE b.customerID = :customer 
            AND b.bookingStatus = 'completed'
            AND b.bookingID NOT IN (SELECT bookingID FROM feedback WHERE customerID = :customer)
            ORDER BY b.bookingDate DESC
        ");
        $stmt->execute([':customer' => $customerID]);
        return $stmt->fetchAll();
    }
    
    function getCustomerFeedback($customerID){
        $stmt = $this->conn->prepare("
            SELECT f.*, s.serviceName, CONCAT(st.firstName, ' ', st.lastName) as staffName
            FROM feedback f
            JOIN service s ON f.serviceID = s.serviceID
            JOIN salon_staff st ON f.staffID = st.staffID
            WHERE f.customerID = :customer
            ORDER BY f.created_at DESC
        ");
        $stmt->execute([':customer' => $customerID]);
        return $stmt->fetchAll();
    }
    
    function addFeedback($bookingID, $customerID, $staffID, $serviceID, $rating, $comment, $serviceRating = null, $staffRating = null){
        $stmt = $this->conn->prepare("
            INSERT INTO feedback (bookingID, customerID, staffID, serviceID, rating, service_rating, staff_rating, comment) 
            VALUES (:booking, :customer, :staff, :service, :rating, :service_rating, :staff_rating, :comment)
        ");
        return $stmt->execute([
            ':booking' => $bookingID,
            ':customer' => $customerID,
            ':staff' => $staffID,
            ':service' => $serviceID,
            ':rating' => $rating,
            ':service_rating' => $serviceRating ?? $rating,
            ':staff_rating' => $staffRating ?? $rating,
            ':comment' => $comment
        ]);
    }
    
    // ========== NOTIFICATION METHODS ==========
    
    function getCustomerNotifications($customerID){
        $stmt = $this->conn->prepare("
            SELECT * FROM notifications 
            WHERE user_type = 'customer' AND userID = :id 
            ORDER BY created_at DESC
        ");
        $stmt->execute([':id' => $customerID]);
        return $stmt->fetchAll();
    }
    
    function markNotificationRead($notifID, $userType, $userID){
        $stmt = $this->conn->prepare("
            UPDATE notifications SET is_read = 1 
            WHERE notifID = :id AND user_type = :type AND userID = :user
        ");
        return $stmt->execute([':id' => $notifID, ':type' => $userType, ':user' => $userID]);
    }
    
    function markAllNotificationsRead($userType, $userID){
        $stmt = $this->conn->prepare("
            UPDATE notifications SET is_read = 1 
            WHERE user_type = :type AND userID = :user
        ");
        return $stmt->execute([':type' => $userType, ':user' => $userID]);
    }
    
    function addNotification($userType, $userID, $title, $message){
        $stmt = $this->conn->prepare("INSERT INTO notifications (user_type, userID, title, message) VALUES (:type, :id, :title, :msg)");
        return $stmt->execute([
            ':type' => $userType,
            ':id' => $userID,
            ':title' => $title,
            ':msg' => $message
        ]);
    }
    
    // ========== STAFF METHODS ==========
    
    function getAllStaff(){
        $stmt = $this->conn->prepare("
            SELECT *, CONCAT(firstName, ' ', lastName) as fullname 
            FROM salon_staff 
            WHERE is_active = 1 AND is_archived = 0
            ORDER BY firstName
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    function getArchivedStaff(){
        $stmt = $this->conn->prepare("
            SELECT *, CONCAT(firstName, ' ', lastName) as fullname 
            FROM salon_staff 
            WHERE is_archived = 1
            ORDER BY firstName
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    function getStaffById($staffID){
        $stmt = $this->conn->prepare("SELECT *, CONCAT(firstName, ' ', lastName) as fullname FROM salon_staff WHERE staffID = :id");
        $stmt->execute([':id' => $staffID]);
        return $stmt->fetch();
    }
    
    function addStaff($firstName, $lastName, $username, $password, $role, $contactNumber = null, $email = null, $specialization = null, $schedule = null, $emergencyContactName = null, $emergencyContactNumber = null){
        $stmt = $this->conn->prepare("
            INSERT INTO salon_staff (firstName, lastName, username, password, role, contactNumber, email, specialization, schedule, emergency_contact_name, emergency_contact_number, is_active) 
            VALUES (:first, :last, :user, :pass, :role, :contact, :email, :spec, :sched, :emergency_name, :emergency_number, 1)
        ");
        return $stmt->execute([
            ':first' => $firstName,
            ':last' => $lastName,
            ':user' => $username,
            ':pass' => $password,
            ':role' => $role,
            ':contact' => $contactNumber,
            ':email' => $email,
            ':spec' => $specialization,
            ':sched' => $schedule,
            ':emergency_name' => $emergencyContactName,
            ':emergency_number' => $emergencyContactNumber
        ]);
    }
    
    function archiveStaff($staffID){
        $stmt = $this->conn->prepare("UPDATE salon_staff SET is_active = 0, is_archived = 1 WHERE staffID = :id");
        return $stmt->execute([':id' => $staffID]);
    }
    
    function restoreStaff($staffID){
        $stmt = $this->conn->prepare("UPDATE salon_staff SET is_active = 1, is_archived = 0 WHERE staffID = :id");
        return $stmt->execute([':id' => $staffID]);
    }
    
    function deleteStaff($staffID){
        $stmt = $this->conn->prepare("DELETE FROM salon_staff WHERE staffID = :id");
        return $stmt->execute([':id' => $staffID]);
    }
    
    // ========== SERVICE METHODS ==========
    
    function getAllServices(){
        $stmt = $this->conn->prepare("SELECT * FROM service WHERE is_active = 1 ORDER BY serviceName");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    function addService($serviceName, $servicePrice, $duration, $description, $catID, $image = null, $isHomeService = 0){
        $stmt = $this->conn->prepare("
            INSERT INTO service (serviceName, servicePrice, duration, description, catID, image, is_home_service) 
            VALUES (:name, :price, :duration, :desc, :cat, :img, :home)
        ");
        return $stmt->execute([
            ':name' => $serviceName,
            ':price' => $servicePrice,
            ':duration' => $duration,
            ':desc' => $description,
            ':cat' => $catID,
            ':img' => $image,
            ':home' => $isHomeService
        ]);
    }
    
    function updateService($serviceID, $serviceName, $servicePrice, $duration, $description, $catID, $image = null, $isHomeService = 0){
        $stmt = $this->conn->prepare("
            UPDATE service SET serviceName = :name, servicePrice = :price, duration = :duration, 
            description = :desc, catID = :cat, image = :img, is_home_service = :home 
            WHERE serviceID = :id
        ");
        return $stmt->execute([
            ':name' => $serviceName,
            ':price' => $servicePrice,
            ':duration' => $duration,
            ':desc' => $description,
            ':cat' => $catID,
            ':img' => $image,
            ':home' => $isHomeService,
            ':id' => $serviceID
        ]);
    }
    
    function deleteService($serviceID){
        $stmt = $this->conn->prepare("UPDATE service SET is_active = 0 WHERE serviceID = :id");
        return $stmt->execute([':id' => $serviceID]);
    }
    
    // ========== SYSTEM LOGS METHODS ==========
    
    function addSystemLog($userType, $userID, $action, $details = null){
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt = $this->conn->prepare("
            INSERT INTO system_logs (user_type, userID, action, details, ip_address) 
            VALUES (:type, :id, :action, :details, :ip)
        ");
        return $stmt->execute([
            ':type' => $userType,
            ':id' => $userID,
            ':action' => $action,
            ':details' => $details,
            ':ip' => $ip
        ]);
    }
    
    // ========== EMAIL/SMS METHODS ==========
    
    function sendEmail($to, $subject, $message){
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: Janet's Beauty Salon <noreply@janetsalon.com>" . "\r\n";
        return mail($to, $subject, $message, $headers);
    }
}
?>
