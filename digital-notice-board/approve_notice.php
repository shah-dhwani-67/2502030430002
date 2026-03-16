<?php
session_start();
if ($_SESSION['role'] !== 'hod') {
    header("Location: login.php");
    exit();
}
include 'db.php';

if (isset($_GET['id']) && isset($_GET['action'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];
    
    $status = ($action == 'approve') ? 'approved' : 'rejected';
    $stmt = $conn->prepare("UPDATE notices SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    
    header("Location: hod_dashboard.php");
    exit();
}
?>