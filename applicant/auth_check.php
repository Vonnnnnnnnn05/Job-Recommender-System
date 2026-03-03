<?php
session_start();
require_once '../conn.php';

// Check if user is logged in and is an applicant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'applicant') {
    header("Location: ../index.php");
    exit();
}

function getApplicantProfile($conn, $user_id) {
    $query = "SELECT ap.*, u.name, u.email FROM applicant_profiles ap JOIN users u ON ap.user_id = u.id WHERE ap.user_id = $user_id";
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result);
}

function getApplicantId($conn, $user_id) {
    $result = mysqli_query($conn, "SELECT id FROM applicant_profiles WHERE user_id = $user_id");
    $row = mysqli_fetch_assoc($result);
    return $row['id'] ?? null;
}
?>
