<?php
// manager/header.php - Manager Portal Header
if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'staff' || $_SESSION['staff_role'] != 'Manager'){
    header("Location: ../auth/login.php");
    exit();
}

$page_title = $page_title ?? 'Manager Portal';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?> - Janet's Beauty Salon</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="dashboard-container">