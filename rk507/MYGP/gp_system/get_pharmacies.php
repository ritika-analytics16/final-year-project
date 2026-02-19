<?php
include 'includes/config.php';

if (isset($_GET['postcode'])) {
    $postcode = $_GET['postcode'];

    $query = "SELECT name, email FROM pharmacies WHERE postcode LIKE ?"; // match similar postcodes
    $stmt = $conn->prepare($query);
    $postcode_like = $postcode . '%';
    $stmt->bind_param("s", $postcode_like);
    $stmt->execute();
    $result = $stmt->get_result();

    $pharmacies = [];
    while ($row = $result->fetch_assoc()) {
        $pharmacies[] = $row;
    }

    echo json_encode($pharmacies);
}
?>
