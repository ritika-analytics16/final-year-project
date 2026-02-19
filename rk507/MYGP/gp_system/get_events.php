<?php
include 'includes/config.php';

// Query for doctor availability or appointments
$doctor_id = $_SESSION['doctor_id'];
$query = "SELECT * FROM doctor_availability WHERE doctor_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();

$events = [];

// Fetch availability data and format as FullCalendar events
while ($row = $result->fetch_assoc()) {
    $events[] = [
        'title' => 'Available',
        'start' => $row['availability_date'] . 'T' . $row['start_time'],
        'end' => $row['availability_date'] . 'T' . $row['end_time'],
        'description' => 'Doctor is available',
    ];
}

// Return events as JSON
echo json_encode($events);
?>
