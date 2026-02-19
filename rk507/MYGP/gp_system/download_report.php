<?php
include 'includes/config.php';
session_start();

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=doctor_report_" . date("Ymd_His") . ".xls");

$doctor_id = $_SESSION['doctor_id'];

$from = $_GET['from_date'] ?? date('Y-m-d', strtotime('monday this week'));
$to   = $_GET['to_date'] ?? date('Y-m-d', strtotime('sunday this week'));

// Fetch data
function getCount($conn, $doctor_id, $status, $from, $to) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM appointments WHERE doctor_id = ? AND status = ? AND DATE(appointment_date) BETWEEN ? AND ?");
    $stmt->bind_param("isss", $doctor_id, $status, $from, $to);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['count'];
}

$total = getCount($conn, $doctor_id, 'confirmed', $from, $to) + getCount($conn, $doctor_id, 'cancelled', $from, $to);
$confirmed = getCount($conn, $doctor_id, 'confirmed', $from, $to);
$cancelled = getCount($conn, $doctor_id, 'cancelled', $from, $to);

// Fetch frequent patients (visited more than once)
$frequent_patients = [];
$stmt = $conn->prepare("
    SELECT users.full_name AS name, COUNT(*) AS count 
    FROM appointments 
    JOIN users ON appointments.patient_id = users.id 
    WHERE appointments.doctor_id = ? 
      AND DATE(appointments.appointment_date) BETWEEN ? AND ?
    GROUP BY appointments.patient_id 
    HAVING count > 1
    ORDER BY count DESC
");
$stmt->bind_param("iss", $doctor_id, $from, $to);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $frequent_patients[] = $row;
}

// Output Excel format
echo "<table border='1'>";
echo "<tr><th colspan='2'>Doctor Appointment Report</th></tr>";
echo "<tr><td><strong>Date Range</strong></td><td>" . $from . " to " . $to . "</td></tr>";
echo "<tr><td>Total Appointments</td><td>$total</td></tr>";
echo "<tr><td>Confirmed</td><td>$confirmed</td></tr>";
echo "<tr><td>Missed / Cancelled</td><td>$cancelled</td></tr>";
echo "<tr><td><strong>Frequent Patients</strong></td><td>";
if (count($frequent_patients) > 0) {
    foreach ($frequent_patients as $patient) {
        echo $patient['name'] . " (" . $patient['count'] . " visits)<br>";
    }
} else {
    echo "No frequent patients in this range.";
}
echo "</td></tr>";


echo "</table>";
?>
