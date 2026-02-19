


<?php
// Include necessary files and start the session
include 'includes/config.php';
session_start();

// Check if doctor is logged in
if (!isset($_SESSION['doctor_id'])) {
    header("Location: login.php");  // Redirect to login if doctor is not logged in
    exit();
}

// Fetch doctor details from the session
$doctor_id = $_SESSION['doctor_id'];
$query = "SELECT * FROM doctors WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$doctor = $stmt->get_result()->fetch_assoc();

// Check if the patient_id is passed via URL
if (isset($_GET['patient_id'])) {
    $patient_id = $_GET['patient_id'];

    // Fetch the patient details from the 'users' table
    $query = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $patient = $stmt->get_result()->fetch_assoc();

    // Fetch the appointment details
    $query = "SELECT appointments.*, users.full_name AS patient_name
              FROM appointments
              JOIN users ON appointments.patient_id = users.id
              WHERE appointments.patient_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $appointment = $stmt->get_result()->fetch_assoc();


    // If the patient is not found, show an error message
    if (!$patient) {
        echo "<p>Patient not found!</p>";
        exit;
    }
} else {
    echo "<p>No patient selected!</p>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Details</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            margin-left: 300px; /* This moves the container towards the right */

            background-color: #fff;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        h3 {
            text-align: center;
            margin-bottom: 20px;
        }
        .patient-details {
            font-size: 16px;
        }
        .patient-details p {
            margin: 10px 0;
        }
        .patient-details img {
            max-width: 200px;
            height: auto;
            display: block;
            margin-top: 10px;
        }

        /* Sidebar styling */
#sidebar {
    width: 250px;
    float: left;
    background-color: black; /* Dark background color */
    color: black;  /* White text color */
    padding: 20px;
    height: 100vh;  /* Full-height */
    position: fixed;  /* Keep the sidebar fixed */
    top: 0;
    left: 0;
    box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1); /* Add shadow for depth */
}

#sidebar h2 {
    text-align: center;
    margin-bottom: 30px;
    color: #ff9800;  /* Orange color for title */
}

#sidebar ul {
    list-style-type: none;
    padding: 0;
}

#sidebar ul li {
    margin: 20px 0;
}

#sidebar ul li a {
    display: block;
    text-decoration: none;
    color: black;  /* White text color */
    font-size: 18px;
    padding: 10px 15px;
    border-radius: 5px;
    transition: background-color 0.3s;
}

#sidebar ul li a:hover {
    background-color: #ff9800; /* Highlight with orange on hover */
}

#sidebar ul li a.active {
    background-color: #ff9800; /* Active link color */
}

#main-content {
    margin-left: 270px; /* Move content to the right, considering sidebar width */
    padding: 20px;
}

button {
    background-color: #28a745;  /* Green background */
    color: white;  /* White text */
    font-size: 16px;  /* Medium text size */
    padding: 10px 20px;  /* Padding for size */
    border: none;  /* Remove border */
    border-radius: 5px;  /* Rounded corners */
    cursor: pointer;  /* Pointer cursor on hover */
    transition: background-color 0.3s ease;  /* Smooth background color change */
}

button:hover {
    background-color: #218838;  /* Darker green on hover */
}

button:focus {
    outline: none;  /* Remove outline on click */
}

    </style>
</head>
<body>

<div id="sidebar" style="width: 250px; float: left; background-color: #f4f4f4; padding: 20px;">
    <h2>Doctor Dashboard</h2>
    <ul>
        <!-- Link to Start Appointment with POST form -->
        <li>
            <!-- The hidden form will send data to the start_appointment.php using POST -->
            <form action="start_appointment.php" method="POST">
                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                <button type="submit">Prescription</button>
            </form>
        </li>
    </ul>
</div>


<div class="container">
    <h3>Patient Details</h3>
    <div class="patient-details">
        <p><strong>Name:</strong> <?php echo $patient['full_name']; ?></p>
        <p><strong>Patient ID:</strong> <?php echo $patient['id']; ?></p>
        <p><strong>Email:</strong> <?php echo $patient['email']; ?></p>
        <p><strong>Phone Number:</strong> <?php echo $patient['phone_number']; ?></p>
        <p><strong>Date of Birth:</strong> <?php echo $patient['dob']; ?></p>
        <p><strong>Gender:</strong> <?php echo $patient['gender']; ?></p>
        <p><strong>Medical History:</strong> <?php echo $patient['medical_history']; ?></p>
        <p><strong>Medications:</strong> <?php echo $patient['medications']; ?></p>
        <p><strong>Allergies:</strong> <?php echo $patient['allergies']; ?></p>

        <?php if (!empty($patient['patient_image'])): ?>
            <p><strong>Patient Image:</strong><br><img src="<?php echo $patient['patient_image']; ?>" alt="Patient Image"></p>
        <?php endif; ?>

        <?php if (!empty($patient['medical_history_file'])): ?>
            <p><strong>Medical History File:</strong> <a href="<?php echo $patient['medical_history_file']; ?>" download>Download</a></p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>

<?php
// Close the connection
$conn->close();
?>
