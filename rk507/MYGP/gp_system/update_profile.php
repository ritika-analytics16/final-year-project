<?php
// Include your database connection file
include 'includes/config.php';
session_start();

// Get the patient's ID from the session
$patient_id = $_SESSION['user_id']; // Assumes the user's id is stored in the session after login

// Check if the form is submitted
if (isset($_POST['update_profile'])) {
    // Get the updated details from the form
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone_number = $_POST['phone_number'];

    // Update the patient's details in the database
    $query_update = "UPDATE users SET full_name = ?, email = ?, phone_number = ? WHERE id = ?";
    $stmt_update = $conn->prepare($query_update);
    $stmt_update->bind_param("sssi", $full_name, $email, $phone_number, $patient_id);

    // Execute the query and check if the update was successful
    if ($stmt_update->execute()) {
        // Successfully updated
        echo "<script>alert('Your profile has been updated successfully.'); window.location.href = 'patientdashboard.php';</script>";
    } else {
        // Error during update
        echo "<script>alert('Error updating your profile. Please try again.');</script>";
    }
}

// Close the database connection
$conn->close();
?>
