<?php
session_start();
require_once '../conn.php';

// Check if user is logged in and is a business owner
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'business_owner') {
    header("Location: ../index.php");
    exit();
}

function getBusinessProfile($conn, $user_id) {
    $query = "SELECT bp.*, u.name, u.email FROM business_profiles bp JOIN users u ON bp.user_id = u.id WHERE bp.user_id = $user_id";
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result);
}

function getBusinessId($conn, $user_id) {
    $result = mysqli_query($conn, "SELECT id FROM business_profiles WHERE user_id = $user_id");
    $row = mysqli_fetch_assoc($result);
    return $row['id'] ?? null;
}
?>
