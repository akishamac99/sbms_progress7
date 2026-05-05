<?php
session_start();
header('Content-Type: application/json');

include '../config/database.php';
include '../includes/functions.php';

if(!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'customer'){
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$date = $_GET['date'] ?? '';
$time = $_GET['time'] ?? '';
$serviceID = (int)($_GET['service_id'] ?? 0);

if(!$date || !$time){
    echo json_encode(['success' => false, 'message' => 'Date and time are required', 'staff' => []]);
    exit();
}

$system = new SalonSystem();
$conn = $system->getConnection();

// Determine which specialization to show based on the service category
$requiredSpecialization = null; // null = All-Around Beautician (default)
if($serviceID > 0){
    $stmt = $conn->prepare("SELECT c.category_name FROM service s JOIN service_categories c ON s.catID = c.catID WHERE s.serviceID = :id");
    $stmt->execute([':id' => $serviceID]);
    $row = $stmt->fetch();
    if($row){
        $catName = strtolower($row['category_name']);
        if(strpos($catName, 'hair') !== false){
            // Hair Services → Barbers only
            $requiredSpecialization = 'Barber';
        } else {
            // All other services → All-Around Beauticians only
            $requiredSpecialization = 'All-Around Beautician';
        }
    }
}

$staff = $system->getAvailableStaffForSlot($date, $time);

// Filter staff by required specialization based on service
if($requiredSpecialization !== null){
    $staff = array_filter($staff, function($s) use ($requiredSpecialization){
        return stripos($s['specialization'], $requiredSpecialization) !== false;
    });
    $staff = array_values($staff);
}

echo json_encode([
    'success' => true,
    'staff' => array_map(function($row){
        return [
            'staffID' => $row['staffID'],
            'fullname' => $row['fullname'],
            'specialization' => $row['specialization'] ?: 'General'
        ];
    }, $staff)
]);