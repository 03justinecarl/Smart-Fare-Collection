<?php
session_start();
require_once '../config.php';
// Clean up location on logout
if(isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $conn->query("DELETE FROM driver_locations WHERE user_id = $uid");
    $conn->query("UPDATE users SET last_seen = NULL WHERE id = $uid");
}

session_unset();
session_destroy();
header("Location: ../index.php");
exit();

