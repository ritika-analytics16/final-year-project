<?php
include 'includes/config.php';

$doctor_id = $_SESSION['doctor_id'];

$query = "SELECT * FROM doctor_availability WHERE doctor_id = ? ORDER BY day ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();

$availability = [];
while ($row = $result->fetch_assoc()) {
    $availability[] = [
        'date' => $row['day'],
        'start_time' => $row['start_time'],
        'end_time' => $row['end_time'],
        'holiday' => 0 // No holiday flag in availability table
    ];
}

$query_holidays = "SELECT * FROM doctor_holidays WHERE doctor_id = ?";
$stmt_holidays = $conn->prepare($query_holidays);
$stmt_holidays->bind_param("i", $doctor_id);
$stmt_holidays->execute();
$result_holidays = $stmt_holidays->get_result();

while ($row = $result_holidays->fetch_assoc()) {
    $availability[] = [
        'date' => $row['holiday_date'],
        'start_time' => '00:00',
        'end_time' => '23:59',
        'holiday' => 1 // Mark as holiday
    ];
}

echo json_encode($availability);
?>
