<?php
// auth/logout.php - Logout Handler
session_start();
include '../config/database.php';

$system = new SalonSystem();

if(isset($_SESSION['user_id']) && isset($_SESSION['user_type'])){
    $userType = $_SESSION['user_type'];
    $userId = $_SESSION['user_id'];
    $system->addSystemLog($userType, $userId, 'logout', 'User logged out');
}

// Destroy all session data
$_SESSION = array();

if(ini_get("session.use_cookies")){
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Redirect to login page
header("Location: ../index.php");
exit();
?>