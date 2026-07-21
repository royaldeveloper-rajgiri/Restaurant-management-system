<?php
session_start();
require_once 'db.php';

// Log the logout activity
if (isset($_SESSION['admin_id'])) {
    log_activity($conn, $_SESSION['admin_id'], 'Logout', 'admin', $_SESSION['admin_id'], 'User logged out');
}

session_destroy();
header("Location: login.php");
exit;
?>