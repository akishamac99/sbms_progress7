<?php
session_start();
include '../includes/functions.php';

requireRole('customer');

// The active booking flow now supports carts, staff availability, partial payments,
// home service details, and proof upload on checkout.
header("Location: services.php");
exit();
