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

}


// Check if a cancel request is made
if (isset($_POST['cancel_appointment'])) {
    $appointment_id = $_POST['appointment_id'];

    // Prepare query to delete the appointment
    $query_cancel = "DELETE FROM appointments WHERE id = ? AND patient_id = ?";
    $stmt_cancel = $conn->prepare($query_cancel);
    $stmt_cancel->bind_param("ii", $appointment_id, $patient_id);

    // Execute the query and check if the cancellation was successful
    if ($stmt_cancel->execute()) {
        // Successfully deleted the appointment
        echo "<script>alert('Appointment has been cancelled.'); window.location.reload();</script>";
    } else {
        // Error during deletion
        echo "<script>alert('Error cancelling the appointment. Please try again.');</script>";
    }
}

// Fetch doctors along with their specialization from the database
$doctor_query = "SELECT id, full_name, specialization FROM doctors";
$doctor_result = $conn->query($doctor_query);






// Query to fetch upcoming appointments
$query_upcoming = "SELECT appointments.id, appointments.appointment_date, appointments.status, doctors.full_name AS doctor_name, doctors.specialization
                   FROM appointments 
                   JOIN doctors ON appointments.doctor_id = doctors.id
                   WHERE appointments.patient_id = ? AND appointment_date > NOW() ORDER BY appointment_date ASC";
$stmt_upcoming = $conn->prepare($query_upcoming);
$stmt_upcoming->bind_param("i", $patient_id);
$stmt_upcoming->execute();
$result_upcoming = $stmt_upcoming->get_result();

$query_past = "SELECT a.*, p.prescription_file, d.full_name AS doctor_name 
               FROM appointments a
               LEFT JOIN prescriptions p ON a.id = p.appointment_id
               JOIN doctors d ON a.doctor_id = d.id
               WHERE a.patient_id = ? 
               AND (a.appointment_date <= NOW() OR a.status = 'confirmed') 
               ORDER BY a.appointment_date DESC";
$stmt_past = $conn->prepare($query_past);
$stmt_past->bind_param("i", $patient_id);
$stmt_past->execute();
$result_past = $stmt_past->get_result();


// Query to fetch patient details
$query_profile = "SELECT full_name, email, phone_number, dob, gender, patient_image, medical_history, medications, allergies, medical_history_file FROM users WHERE id = ?";
$stmt_profile = $conn->prepare($query_profile);
$stmt_profile->bind_param("i", $patient_id);
$stmt_profile->execute();
$result_profile = $stmt_profile->get_result();
$patient = $result_profile->fetch_assoc(); // Fetching the patient's details

// If the form is submitted for booking an appointment
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $doctor_id = $_POST['doctor_id'];
    $appointment_date = $_POST['appointment_date'];

    // Validate input
    if (empty($doctor_id) || empty($appointment_date)) {
        echo "Please fill in all the fields.";
        exit();
    }

    // Set the status of the appointment (assuming 'Pending' initially)
    $status = 'Pending';

    // Insert the appointment into the database
    $query = "INSERT INTO appointments (patient_id, doctor_id, appointment_date, status, created_at) VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iiss", $patient_id, $doctor_id, $appointment_date, $status);

    if ($stmt->execute()) {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?message=Appointment+Booked+Successfully');
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Include Flatpickr CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            padding: 20px;
            display: flex;
            flex-direction: column;
    min-height: 100vh; /* Ensures body takes full height */
    margin: 0;

        }

        @media screen and (max-width: 768px) {
            body {
                background-attachment: scroll;
                background-size: cover;
            }
        }

       
        

        /* Sidebar Styling */
        .sidebar {
            width: 250px;
            position: fixed;
            top: 0;
            left: 0;
            background-color: #333;
            color: white;
            padding: 15px;
            height: 100%;
        }

        .sidebar a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
        }

        .sidebar a:hover {
            background-color: #575757;
        }

        .form-container {
            margin-left: 270px;
            background-color: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            width: calc(100% - 270px);
            text-align: center;
            flex: 1;  /* Takes up all space except for footer */
            margin-top: 0px;

        }

        label {
    font-size: 14px;
    color: black;  /* Set the label color */
    margin-bottom: 10px;  /* Spacing between label and input */
    display: block;  /* Ensure that label is on top of input */
    text-align: center;  /* Align the label to the left */
}

        input, select, button, textarea {
            width: 50%;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ccc;
            margin-right: 100px;
            margin-left: auto;  /* Center horizontally */
    margin-right: auto;
        }

        button {
            background-color: #28a745;
            color: white;
            cursor: pointer;
        }

        button:hover {
            background-color: #218838;
        }

        .appointment-table {
            width: 100%;
            border-collapse: collapse;
        }

        .appointment-table th, .appointment-table td {
            padding: 10px;
            border: 1px solid #ccc;
            text-align: center;
        }

        .section {
            display: none;
        }

        .section.active {
            display: block;
        }

        .profile-image {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
        }

        /* Profile Settings Form */
#profileSettings {
    padding: 20px;
    background-color: white;
    border-radius: 10px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    width: 70%; /* Adjust width of the form container */
    margin: 20px auto; /* Center the form */
    margin-top: 0px;
}

#profileSettings h3 {
    font-size: 24px;
    margin-bottom: 20px;
    text-align: center;
    margin-top:0px;
}

/* Labels */
#profileSettings label {
    font-size: 14px;
    color: black;
    margin-bottom: 8px;
    display: block;
    text-align: left;
    margin-left: 0;  /* Add space to shift the label to the right */
}

/* Inputs and Select */
#profileSettings input, 
#profileSettings select, 
#profileSettings button {
    width: 80%; /* Make input fields stretch to 80% of the container */
    padding: 10px;
    margin-bottom: 15px;
    border-radius: 5px;
    border: 1px solid #ccc;
    display: block;
    margin-left: auto;  /* Center horizontally */
    margin-right: auto;
}

/* Button */
#profileSettings button {
    background-color: #28a745;
    color: white;
    cursor: pointer;
    width: 50%; /* Set button width */
    display: block;
    margin-left: auto;
    margin-right: auto;
}

#profileSettings button:hover {
    background-color: #218838;
}
 /* Make past dates appear disabled (lighter) */
input[type="datetime-local"] {
    background: #ffffff;
    border: 1px solid #ccc;
    padding: 10px;
    font-size: 14px;
}

/* Add a warning text above the datetime input */
input[type="datetime-local"]::before {
    content: "⚠️ Past dates are disabled!";
    color: gray;
    font-size: 12px;
    position: absolute;
    top: -20px;
    left: 5px;
    opacity: 0.6;
}

/* Change appearance when past dates are disabled */
input[type="datetime-local"]:disabled {
    background: #f0f0f0;
    color: #999;
    cursor: not-allowed;
}
footer.footer {
            background-color: #333;
            color: white;
            padding: 20px;
            width: 100%;
            position: relative;
            text-align: center;
            margin-top: 30px; /* Push footer to the bottom */
        }

        footer p {
            margin: 5px 0;
        }

        footer a {
            color: #28a745;
            text-decoration: none;
        }

        footer .social-icons a {
            margin: 0 10px;
            color: #28a745;
            text-decoration: none;
        }

        /* Responsive Design */
        @media screen and (max-width: 768px) {
            .navbar {
                flex-direction: column;
                text-align: center;
            }
            
            .login-container {
                margin-top:250px;
                flex-direction: column;
                align-items: center;
            }
            
            .footer {
                padding: 15px;
            }
        }

    </style>
</head>
<body>



    <!-- Sidebar -->
    <div class="sidebar">
        <h2>Patient Dashboard</h2>
        <a href="#" onclick="showSection('personalDetails')">Personal Details</a>
        <a href="#" onclick="showSection('upcomingAppointments')">Upcoming Appointments</a>
        <a href="#" onclick="showSection('bookAppointment')">Book Appointment</a>
        <a href="#" onclick="showSection('pastAppointments')">Past Appointments</a>
        <a href="#" onclick="showSection('profileSettings')">Profile Settings</a>
        <a href="index.php">Logout</a>

    </div>

    <!-- Main Content -->
    <div class="form-container">
       <!-- Display Success or Error Message -->
    <?php if (isset($success_message)): ?>
        <p style="color: green;"><?php echo $success_message; ?></p>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <p style="color: red;"><?php echo $error_message; ?></p>
    <?php endif; ?>

        <!-- Personal Details Section -->
        <div id="personalDetails" class="section active">
            <h3>Personal Details</h3>
            <p><strong>Name:</strong> <?php echo $patient['full_name']; ?></p>
            <p><strong>Email:</strong> <?php echo $patient['email']; ?></p>
            <p><strong>Phone:</strong> <?php echo $patient['phone_number']; ?></p>
            <p><strong>Date of Birth:</strong> <?php echo $patient['dob']; ?></p>
            <p><strong>Gender:</strong> <?php echo $patient['gender']; ?></p>
            <?php if ($patient['patient_image']): ?>
                <img src="<?php echo $patient['patient_image']; ?>" class="profile-image" alt="Patient Image">
            <?php endif; ?>
            <p><strong>Medical History:</strong> <?php echo $patient['medical_history']; ?></p>
            <p><strong>Medications:</strong> <?php echo $patient['medications']; ?></p>
            <p><strong>Allergies:</strong> <?php echo $patient['allergies']; ?></p>
            <?php if ($patient['medical_history_file']): ?>
                <p><a href="<?php echo $patient['medical_history_file']; ?>" target="_blank">View Medical History Document</a></p>
            <?php endif; ?>
<!-- Update Button to Open Profile Settings Form -->
<button onclick="showSection('profileSettings')">Update Profile</button>        </div>

       <!-- Upcoming Appointments Section -->
<div id="upcomingAppointments" class="section">
    <h3>Upcoming Appointments</h3>
    <table class="appointment-table">
        <tr>
            <th>Doctor</th>
            <th>Appointment Date</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
        <?php while ($row = $result_upcoming->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['doctor_name']; ?></td>
                <td><?php echo $row['appointment_date']; ?></td>
                <td><?php echo $row['status']; ?></td>
                <td>
                    <!-- Cancel Button with Appointment ID -->
                    <form action="" method="POST">
                        <input type="hidden" name="appointment_id" value="<?php echo $row['id']; ?>">
                        <button type="submit" name="cancel_appointment">Cancel</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
</div>

        <!-- Book Appointment Section -->
        <div id="bookAppointment" class="section">

            <h3>Book an Appointment</h3>
            <form action="" method="POST">
                <label for="doctor">Choose a Doctor:</label>
                <select name="doctor_id" id="doctor" required>
                    <?php
                        while ($doctor = $doctor_result->fetch_assoc()) {
                            echo "<option value='{$doctor['id']}'>
                                    {$doctor['full_name']} ({$doctor['specialization']})
                                  </option>";
                        }
                    ?>
                </select>

                <label for="appointment_date">Select Date and Time:</label>
                <input type="text" name="appointment_date" id="appointment_date" required>

                <div id="availability-message" style="display: none; padding: 10px; border-radius: 5px; margin-top: 8px; font-size: 14px;"></div>



                <button type="submit">Book Appointment</button>

                <div id="holiday-list" style="margin-top: 10px; font-size: 14px; color: #b30000;"></div>

            </form>
        </div>

        <!-- Past Appointments Section -->
        <div id="pastAppointments" class="section">
            <h3>Past Appointments</h3>
            <table class="appointment-table">
                <tr>
                    <th>Doctor</th>
                    <th>Appointment Date</th>
                    <th>Status</th>
                    <th>Prescription</th>

                </tr>
                <?php while ($row = $result_past->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['doctor_id']; ?></td>
                        <td><?php echo $row['appointment_date']; ?></td>
                        <td><?php echo $row['status']; ?></td>
                        <td>
            <?php if (!empty($row['prescription_file'])): ?>
                <a href="<?php echo $row['prescription_file']; ?>" target="_blank">📄 View</a>
            <?php else: ?>
                N/A
            <?php endif; ?>
        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>
    

         <!-- Profile Settings Section -->
        <div id="profileSettings" class="section">
        <h3>Edit Profile</h3>
        <form action="update_profile.php" method="POST">
        <label for="full_name">Full Name:</label>
        <input type="text" name="full_name" id="full_name" value="<?php echo $patient['full_name']; ?>" required>

        <label for="email">Email Address:</label>
        <input type="email" name="email" id="email" value="<?php echo $patient['email']; ?>" required>

        <label for="phone_number">Phone Number:</label>
        <input type="text" name="phone_number" id="phone_number" value="<?php echo $patient['phone_number']; ?>">

        <button type="submit" name="update_profile">Save Changes</button>
        </form>
        </div>
                </div>

                <script>
    function setMinDateTime() {
        var now = new Date();
        var year = now.getFullYear();
        var month = (now.getMonth() + 1).toString().padStart(2, '0');
        var day = now.getDate().toString().padStart(2, '0');
        var hours = now.getHours().toString().padStart(2, '0');
        var minutes = now.getMinutes().toString().padStart(2, '0');

        var minDateTime = `${year}-${month}-${day}T${hours}:${minutes}`;

        var appointmentInput = document.getElementById('appointment_date');
        appointmentInput.setAttribute('min', minDateTime);
    }

    window.onload = setMinDateTime;
</script>

    <script>
        // Show the selected section and hide others
        function showSection(sectionId) {
            var sections = document.querySelectorAll('.section');
            sections.forEach(function(section) {
                section.classList.remove('active');  // Remove active class from all sections
            });

            var selectedSection = document.getElementById(sectionId);
            selectedSection.classList.add('active');  // Add active class to the selected section
        }
    </script>

<!-- Footer Section -->
 <footer class="footer">
        <p>&copy; 2025 GP Appointment System. All Rights Reserved.</p>
        <p>
            <a href="#">Home</a> |
            <a href="#">About Us</a> |
            <a href="#">Contact</a> |
            <a href="#">Privacy Policy</a> |
            <a href="#">Terms & Conditions</a>
        </p>
        <p>📍 123 GP Clinic, London, UK | 📞 +44 1234 567890 | ✉️ support@gpappointments.com</p>
        <div class="social-icons">
            <a href="#" target="_blank">🔗 Facebook</a>
            <a href="#" target="_blank">🔗 Twitter</a>
            <a href="#" target="_blank">🔗 LinkedIn</a>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const doctorDropdown = document.getElementById("doctor");
    const appointmentInput = document.getElementById("appointment_date");

    let fpInstance = null; // store flatpickr instance

    function loadAvailability(doctorId) {
        fetch(`get_doctor_availability.php?doctor_id=${doctorId}`)
            .then(res => res.json())
            .then(data => {
                let unavailableDates = [];
                let timeMap = {};

                data.forEach(item => {
                    if (item.status === 'Holiday') {
                        unavailableDates.push(item.availability_date);
                    } else {
                        timeMap[item.availability_date] = {
                            start: item.start_time,
                            end: item.end_time
                        };
                    }
                });

                // Update Holiday List Display
const holidayListDiv = document.getElementById("holiday-list");
const today = new Date().toISOString().split("T")[0];

// Filter and sort upcoming holidays
const holidayDates = data
    .filter(item => item.status === "Holiday" && item.availability_date >= today)
    .map(item => item.availability_date)
    .sort((a, b) => new Date(a) - new Date(b)); // 🔁 sort ascending

if (holidayDates.length > 0) {
    let html = "<strong>❌ Doctor is on holiday on:</strong><br>";
    holidayDates.forEach(date => {
        html += `🗓️ ${date}<br>`;
    });
    holidayListDiv.innerHTML = html;
} else {
    holidayListDiv.innerHTML = "";
}

                // If flatpickr was already initialized, destroy it
                if (fpInstance) {
                    fpInstance.destroy();
                }

                // Reinitialize flatpickr
                fpInstance = flatpickr(appointmentInput, {
                    enableTime: true,
                    dateFormat: "Y-m-d H:i",
                    minDate: "today",
                    disable: unavailableDates,
                    disableMobile: true,
                    onChange: function(selectedDates, dateStr) {
                        const selectedDate = selectedDates[0];
const dateOnly = selectedDate.toISOString().split("T")[0];  // Always gets YYYY-MM-DD
    const msgBox = document.getElementById("availability-message");

    if (unavailableDates.includes(dateOnly)) {
        msgBox.style.display = "block";
        msgBox.style.backgroundColor = "#f8d7da"; // light red
        msgBox.style.color = "#721c24";
        msgBox.style.border = "1px solid #f5c6cb";
        msgBox.textContent = "❌ Doctor is on Holiday for the selected date.";
        this.clear(); // Clear selection
        return;
    
    }
    if (timeMap[dateOnly]) {
        msgBox.style.display = "block";
        msgBox.style.backgroundColor = "#d4edda"; // light green
        msgBox.style.color = "#155724";
        msgBox.style.border = "1px solid #c3e6cb";
        msgBox.textContent = `✅ Doctor is available on ${dateOnly} from ${timeMap[dateOnly].start} to ${timeMap[dateOnly].end}`;
        this.set('minTime', timeMap[dateOnly].start);
        this.set('maxTime', timeMap[dateOnly].end);
    } else {
        msgBox.style.display = "block";
        msgBox.style.backgroundColor = "#fff3cd"; // light yellow
        msgBox.style.color = "#856404";
        msgBox.style.border = "1px solid #ffeeba";
        msgBox.textContent = "⚠️ Doctor has not set availability for this date.";
        this.set('minTime', "00:00");
        this.set('maxTime', "23:59");
    }
                    }
                });
            });
    }

    // Initial call
    if (doctorDropdown) {
        loadAvailability(doctorDropdown.value);
    }

    // When doctor changes, update calendar
    doctorDropdown.addEventListener("change", function () {
        loadAvailability(this.value);
    });
});
</script>




</body>
</html>

<?php
// Close the database connection
$conn->close();
?>
