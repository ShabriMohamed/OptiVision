<?php
// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    header('Location: ../index.php');
    exit();
}

// Check if user has access to the current area
$allowed_types = [];
$script_name = basename($_SERVER['SCRIPT_NAME']);
$dir_name = basename(dirname($_SERVER['SCRIPT_NAME']));

if ($dir_name == 'admin' && $_SESSION['user_type'] != 'admin') {
    header('Location: ../medical/dashboard.php');
    exit();
} elseif ($dir_name == 'medical' && $_SESSION['user_type'] != 'medical') {
    header('Location: ../admin/dashboard.php');
    exit();
}
?>