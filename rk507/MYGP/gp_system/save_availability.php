<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'includes/config.php';
session_start();

// Get doctor ID from session
$doctor_id = $_SESSION['doctor_id'];

// Get form data
$start_time = $_POST['start_time'];
$end_time = $_POST['end_time'];
$status = isset($_POST['status']) ? $_POST['status'] : "Available"; // Default to "Available" if missing
$availability_date = $_POST['availability_date'];

  // **Debugging Log to Check if PHP is Getting Correct Data**
  error_log("Received Status: " . $status);
  echo "Received Status: " . $status . "<br>";
// Validate inputs
if (empty($start_time) || empty($end_time) || empty($availability_date)) {
    echo "All fields are required.";
    exit;
}

// Prepare SQL query
$query = "INSERT INTO doctor_availability (doctor_id, availability_date, start_time, end_time, status) 
          VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($query);



// Bind parameters and execute query
$stmt->bind_param("issss", $doctor_id, $availability_date, $start_time, $end_time, $status);

if ($stmt->execute()) {
    echo "Availability saved successfully!";
} else {
    echo "Error saving availability: " . $stmt->error;  // Show any error if it occurs
}

?>
