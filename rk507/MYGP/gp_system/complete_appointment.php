<?php

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);
include 'includes/config.php';
session_start();

if (isset($_POST['appointment_id'])) {
    $appointment_id = $_POST['appointment_id'];

    // Update the appointment status to 'completed'
    $query = "UPDATE appointments SET status = 'confirmed' WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();

    // Redirect back to the doctor dashboard
    header("Location: doctordashboard.php");  // Redirect to the doctor dashboard after updating the appointment status
    exit;
} else {
    echo "No appointment ID provided!";
    exit;
}
?>
