<?php
include 'includes/config.php';
session_start();

// Get the doctor's ID from session
$doctor_id = $_SESSION['doctor_id'];  
// Initialize message variable
$message = '';

// Handle custom date range filter
$from = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d', strtotime('monday this week'));
$to = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d', strtotime('sunday this week'));


// Fetch total appointments in selected range
$stmt = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND DATE(appointment_date) BETWEEN ? AND ?");
$stmt->bind_param("iss", $doctor_id, $from, $to);
$stmt->execute();
$stmt->bind_result($weekly_count);
$stmt->fetch();
$stmt->close();

// Completed appointments in selected range
$stmt = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'confirmed' AND DATE(appointment_date) BETWEEN ? AND ?");
$stmt->bind_param("iss", $doctor_id, $from, $to);
$stmt->execute();
$stmt->bind_result($completed_weekly);
$stmt->fetch();
$stmt->close();

// Missed/Cancelled appointments in selected range
$stmt = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'cancelled' AND DATE(appointment_date) BETWEEN ? AND ?");
$stmt->bind_param("iss", $doctor_id, $from, $to);
$stmt->execute();
$stmt->bind_result($missed_weekly);
$stmt->fetch();
$stmt->close();

// Fetch Frequent Patients (top 5)
$stmt = $conn->prepare("
    SELECT users.full_name AS name, COUNT(*) AS count 
    FROM appointments 
    JOIN users ON appointments.patient_id = users.id 
    WHERE appointments.doctor_id = ? 
    GROUP BY users.full_name 
    ORDER BY count DESC 
    LIMIT 5
");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$frequent_patients = [];

while ($row = $result->fetch_assoc()) {
    $frequent_patients[] = $row;
}
$stmt->close();




// Automatically update the status of missed appointments
$query = "SELECT appointments.*, users.full_name AS patient_name 
          FROM appointments 
          JOIN users ON appointments.patient_id = users.id
          WHERE appointments.doctor_id = ? AND appointments.status = 'confirmed'
          AND appointment_date < NOW()"; // Check for appointments in the past

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    // Appointment time has passed, mark it as missed
    $appointment_id = $row['id'];
    $patient_name = $row['patient_name'];
    
    // Update the status to 'missed'
    $update_query = "UPDATE appointments SET status = 'cancelled' WHERE id = ?";
    $stmt_update = $conn->prepare($update_query);
    $stmt_update->bind_param("i", $appointment_id);
    $stmt_update->execute();

    // Now move the appointment to patient history
    $insert_history_query = "INSERT INTO patient_history (appointment_id, patient_id, doctor_id, status, appointment_date) 
                             VALUES (?, ?, ?, 'cancelled', ?)";
    $stmt_insert_history = $conn->prepare($insert_history_query);
    $stmt_insert_history->bind_param("iiis", $appointment_id, $row['patient_id'], $doctor_id, $row['appointment_date']);
    $stmt_insert_history->execute();
}

// Fetch doctor details
$query = "SELECT * FROM doctors WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$doctor = $stmt->get_result()->fetch_assoc();

// Check and update expired appointments to "cancelled"
$query_update_status = "UPDATE appointments 
                        SET status = 'cancelled' 
                        WHERE appointment_date < NOW() 
                        AND status != 'completed' AND status != 'cancelled'";
$stmt_update_status = $conn->prepare($query_update_status);
$stmt_update_status->execute();

// Fetch upcoming appointments for the doctor
$query_upcoming = "SELECT appointments.*, users.full_name AS patient_name 
                  FROM appointments 
                  JOIN users ON appointments.patient_id = users.id
                  WHERE appointments.doctor_id = ? AND appointment_date >= NOW() 
                  AND status != 'confirmed'  -- Exclude completed appointments

                  ORDER BY appointment_date ASC";
$stmt_upcoming = $conn->prepare($query_upcoming);
$stmt_upcoming->bind_param("i", $doctor_id);
$stmt_upcoming->execute();
$result_upcoming = $stmt_upcoming->get_result();


// Fetch completed appointments (for patient history)
$query_completed = "SELECT appointments.*, users.full_name AS patient_name 
                    FROM appointments 
                    JOIN users ON appointments.patient_id = users.id
 WHERE appointments.doctor_id = ? AND (appointments.status = 'confirmed' OR appointments.status = 'cancelled')                   
  ORDER BY appointment_date ASC";
$stmt_completed = $conn->prepare($query_completed);
$stmt_completed->bind_param("i", $doctor_id);
$stmt_completed->execute();
$result_completed = $stmt_completed->get_result();


?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard</title>

    <!-- FullCalendar CSS and JS -->
<!-- FullCalendar CSS and JS -->

<link href="https://cdn.jsdelivr.net/npm/fullcalendar@3.3.0/dist/fullcalendar.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>  <!-- First load jQuery -->

    <script src="https://cdn.jsdelivr.net/npm/moment@2.24.0/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@3.3.0/dist/fullcalendar.min.js"></script>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            padding: 20px;
        }

        .sidebar {
            width: 200px;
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
        }

        button {
            background-color: #28a745;
            color: white;
            cursor: pointer;
            padding: 10px;
            border: none;
            border-radius: 5px;
            margin: 5px;
        }

        button:hover {
            background-color: #218838;
        }

        /* Table Styling */
.appointment-table {
    width: 90%; /* Set the table width to 90% of its container */
    margin-left: auto;  /* Align the table towards the right */
    margin-right: auto; /* Center align the table horizontally */
    border-collapse: collapse;
    table-layout: fixed; /* Prevents the table from overflowing */
    word-wrap: break-word; /* Ensures content wraps inside the cells */
}

/* Table Header and Cell Styling */
.appointment-table th, .appointment-table td {
    padding: 10px;
    border: 1px solid #ccc;
    text-align: center;
    word-wrap: break-word; /* Ensures text doesn't overflow */
}

/* Aligning the Date Column to the Right */
.appointment-table th:nth-child(1), .appointment-table td:nth-child(1) {
    text-align: right; /* Aligns the patient name column to the left */
}

.appointment-table th:nth-child(2), .appointment-table td:nth-child(2) {
    text-align: right; /* Aligns the appointment time column to the right */
}

/* Group by date - Adjusting the date section */
h4.appointments-date-heading {
    text-align: left; /* Align the "Appointments for {date}" to the right */
    font-weight: bold;
    font-size: 18px;
    margin-bottom: 10px;
}



        .profile-settings {
            padding: 20px;
            background-color: white;
            border-radius: 10px;
            width: 70%;
            margin: 20px auto;
        }

        .profile-settings input {
            width: 80%;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ccc;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }

        .section {
            display: none;
        }

        .section.active {
            display: block;
        }

        #calendar {
    width: 60%%;
    height: 1000px;  /* Set a height for the calendar */
}


        #availability-modal {
            display: none;
            background-color: rgba(0,0,0,0.5);
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: white;
            padding: 20px;
            border-radius: 5px;
        }
    </style>
   
  
</head>
<body>

<!-- Sidebar Navigation -->
<div class="sidebar">
    <h2>Doctor Dashboard</h2>
    <a href="#profile" onclick="showSection('profile')">Profile</a>
    <a href="#appointments" onclick="showSection('appointments')">Appointments</a>
    <a href="#patientHistory" onclick="showSection('patientHistory')">Patient History</a>
    <a href="#setAvailability" onclick="showSection('setAvailability')">Set Availability</a>
    <a href="#reports" onclick="showSection('reports')">Analytics & Reports</a>

    <a href="gpdashboard.php">Logout</a>
</div>

<!-- Main Content -->
<div class="form-container">
    <!-- Profile Section -->
    <div id="profile" class="section active">
        <h3>Doctor's Profile</h3>
        <p><strong>Full Name:</strong> <?php echo $doctor['full_name']; ?></p>
        <p><strong>Email:</strong> <?php echo $doctor['email']; ?></p>
        <p><strong>Specialization:</strong> <?php echo $doctor['specialization']; ?></p>
        <button onclick="window.location.href='edit_profile.php';">Edit Profile</button>
    </div>

    <!-- Appointments Section -->
    <div id="appointments" class="section">
        <h3>Upcoming Appointments</h3>
        <?php
        // Grouping appointments by date
        $appointments_by_date = [];
        
        // Fetching and grouping appointments by date
        while ($row = $result_upcoming->fetch_assoc()) {
            $appointment_date = date('Y-m-d', strtotime($row['appointment_date']));  // Group by date only (ignoring time)
            $appointments_by_date[$appointment_date][] = $row;

        
        }
        // Loop through grouped appointments and display them
        foreach ($appointments_by_date as $date => $appointments) {
            echo "<h4 class='appointments-date-heading'>Appointments for " . date('F j, Y', strtotime($date)) . "</h4>";
            echo "<table class='appointment-table'>
                    <tr>
                        <th>Patient Name</th>
                        <th>Appointment Time</th>
                        <th>Actions</th>
                    </tr>";
            
            foreach ($appointments as $appointment) {
                echo "<tr>
                        <td>{$appointment['patient_name']}</td>
                        <td>" . date('h:i A', strtotime($appointment['appointment_date'])) . "</td>
                        <td>
                             <form action='complete_appointment.php' method='POST'>
                                <input type='hidden' name='appointment_id' value='{$appointment['id']}'>
                                <button type='submit'>Complete Appointment</button>
                            </form>
                            <form action='start_appointment.php' method='POST'>
                                <input type='hidden' name='appointment_id' value='{$appointment['id']}'>
                                <button type='submit'>Start Appointment</button>
                            </form>
                        </td>
                      </tr>";
            }

            echo "</table><br>";
        }
        ?>

    </div>


        


    <!-- Patient History Section -->
    <div id="patientHistory" class="section">
        <h3>Patient History</h3>
        <!-- Content for patient history goes here -->
        <?php
        // Grouping completed appointments by date
        $completed_appointments_by_date = [];
        
        // Fetching and grouping completed appointments by date
        while ($row = $result_completed->fetch_assoc()) {
            $appointment_date = date('Y-m-d', strtotime($row['appointment_date']));  // Group by date only (ignoring time)
            $completed_appointments_by_date[$appointment_date][] = $row;
        }
        
        // Loop through grouped completed appointments and display them
        foreach ($completed_appointments_by_date as $date => $appointments) {
            echo "<h4>Appointments for " . date('F j, Y', strtotime($date)) . "</h4>";
            echo "<table class='appointment-table'>
                    <tr>
                        <th>Patient Name</th>
                        <th>Appointment Time</th>
                        <th>Status</th> <!-- Add a column for status -->

                    </tr>";
            
            foreach ($appointments as $appointment) {
                echo "<tr>
                        <td>{$appointment['patient_name']}</td>
                        <td>" . date('h:i A', strtotime($appointment['appointment_date'])) . "</td>
                        <td>{$appointment['status']}</td> <!-- Display the status here -->

                      </tr>";
            }

            echo "</table><br>";
        }
        ?>
    </div>

    


    <div id="reports" class="section">
    <h3>📊 Doctor Analytics & Reports</h3>
    <form method="GET" action="#reports">
    <input type="date" name="from_date" required>
    <input type="date" name="to_date" required>
    <input type="hidden" name="stay_on_reports" value="1">
    <button type="submit">Filter</button>
</form>

    <!-- 📅 Appointment Summary -->
    <table class="appointment-table">
        <tr><th>Summary</th><th>Count</th></tr>
        <tr><td>Total Appointments (This Week)</td><td><?php echo $weekly_count; ?></td></tr>
        <tr><td>Total Completed</td><td><?php echo $completed_weekly; ?></td></tr>
        <tr><td>Missed/Cancelled</td><td><?php echo $missed_weekly; ?></td></tr>
    </table>

    <form method="GET" action="download_report.php" target="_blank" style="margin-top: 10px;">
    <input type="hidden" name="from_date" value="<?php echo $_GET['from_date'] ?? ''; ?>">
    <input type="hidden" name="to_date" value="<?php echo $_GET['to_date'] ?? ''; ?>">
    <button type="submit">📥 Download Report (Excel)</button>
</form>


    <!-- 👥 Frequent Visitors -->
    <h4>🧍 Frequent Patients</h4>
    <ul>
        <?php foreach($frequent_patients as $patient): ?>
            <li><?php echo $patient['name']; ?> - <?php echo $patient['count']; ?> visits</li>
        <?php endforeach; ?>
    </ul>

    <!-- 🤒 Common Symptoms -->
    <h4>🤒 Most Reported Symptoms</h4>
    <ul>
        <?php foreach($common_symptoms as $symptom => $count): ?>
            <li><?php echo $symptom; ?> - <?php echo $count; ?> times</li>
        <?php endforeach; ?>
    </ul>
</div>

    <!-- Set Availability Section -->
    <div id="setAvailability" class="section">
        <h3>Set Your Availability</h3>

        <!-- Calendar Div -->
        <div id="calendar"></div>

        <!-- Availability Modal -->
        <div id="availability-modal" style="display:none;">
            <form id="set-availability-form">
                <label for="start-time">Start Time:</label>
                <input type="time" name="start_time" required>
                
                <label for="end-time">End Time:</label>
                <input type="time" name="end_time" required>

                <label for="holiday-checkbox">Is this a holiday?</label>
                <input type="checkbox" name="holiday" id="holiday-checkbox">

                <input type="hidden" name="availability_date" id="selected-date">  <!-- Hidden input for selected date -->



                <button type="submit">Save Availability</button>
            </form>
        </div>

        <button type="submit" name="save_availability">Save Availability</button>
    </div>

</div>

</div>



<script>
    // Initialize FullCalendar
    $(document).ready(function() {
        $('#calendar').fullCalendar({
            header: {
                left: 'prev,next today',
                center: 'title',
                right: 'month,agendaWeek,agendaDay'
            },
            events: 'get_events.php', // URL of the PHP script that returns events
            dayClick: function(date, jsEvent, view) {
                // Open modal when a date is clicked
                $('#availability-modal').show();
                // You can also pre-fill the modal with data
                // Set the selected date in the modal
                var selectedDate = date.format('YYYY-MM-DD'); // Format the date as needed
                $('#selected-date').val(selectedDate);
            }
        });

        // Handle the save availability form submission
        $('#set-availability-form').on('submit', function(e) {
            e.preventDefault();
            var start_time = $('input[name="start_time"]').val();
            var end_time = $('input[name="end_time"]').val();
            var status = $('#holiday-checkbox').is(':checked') ? "Holiday" : "Available";

            var selectedDate = $('#selected-date').val();


            // Handle the saving of the availability
            // Use AJAX to send data to the server, or submit via form (depending on your backend setup)
            
            // Example using AJAX (you would replace 'save_availability.php' with your actual endpoint)
            $.ajax({
                type: 'POST',
                url: 'save_availability.php',
                data: {
                    start_time: start_time,
                    end_time: end_time,
                    status: status,
                    availability_date: $('#selected-date').val()  // Adding the availability_date here


                },
                success: function(response) {
                    alert('Availability saved successfully');
                    $('#availability-modal').hide(); // Hide modal after saving
                },
                error: function() {
                    alert('Error saving availability');
                }
            });
        });
    });
    function showSection(sectionId) {
        var sections = document.querySelectorAll('.section');
        sections.forEach(function(section) {
            section.classList.remove('active');  // Hide all sections
        });

        var selectedSection = document.getElementById(sectionId);
        selectedSection.classList.add('active');  // Show the selected section
    }


    
</script>
<script>
    // Automatically open the 'reports' section if page has #reports in URL
    window.onload = function() {
        if (window.location.hash === '#reports') {
            showSection('reports');
        }
    };
</script>
</body>
</html>

<?php
$conn->close();
?>
