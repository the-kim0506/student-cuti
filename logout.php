<?php
session_start();

$userType = $_SESSION['user_type'] ?? 'admin'; 

session_unset();

session_destroy();

if ($userType == 'lecturer') {
    header("Location: login.html?status=logged_out");
} else {
    header("Location: login.html?status=logged_out");
}

exit;
?>