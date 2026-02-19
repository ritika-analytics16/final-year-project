<?php
include 'includes/config.php';

if (isset($_GET['doctor_id'])) {
    $doctor_id = $_GET['doctor_id'];

    $query = "SELECT availability_date, start_time, end_time, status 
              FROM doctor_availability 
              WHERE doctor_id = ? AND availability_date >= CURDATE()";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $availability = [];
    while ($row = $result->fetch_assoc()) {
        $availability[] = $row;
    }

    echo json_encode($availability);
}
?>
