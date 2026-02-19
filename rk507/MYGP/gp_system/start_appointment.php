<?php
// Include the TCPDF library
require_once('vendor/autoload.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;




include 'includes/config.php';
session_start();


ini_set('display_errors', 1);  // Enable error reporting
error_reporting(E_ALL);

// Get the doctor's ID from session
$doctor_id = $_SESSION['doctor_id'];  

// Fetch doctor details from the database
$query = "SELECT * FROM doctors WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$doctor = $stmt->get_result()->fetch_assoc();

$tests_result = $conn->query("SELECT id, test_name FROM lab_tests");



// Check if appointment_id is provided
if (isset($_POST['appointment_id'])) {
    $appointment_id = $_POST['appointment_id'];
    





     

    // Fetch appointment and patient details
    $query = "SELECT appointments.*, users.full_name AS patient_name , users.email AS patient_email
              FROM appointments
              JOIN users ON appointments.patient_id = users.id
              WHERE appointments.id = ?";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $appointment = $stmt->get_result()->fetch_assoc();

    // If no appointment is found, redirect or show error
    if (!$appointment) {
        echo "Appointment not found!";
        exit;
    }
} else {
    echo "No appointment ID provided!";
    exit;
}

$patient_name = $appointment['patient_name']; // Patient name is fetched from the database
// Get the appointment date
$appointment_date = $appointment['appointment_date'];  // Assuming it's in 'Y-m-d H:i:s' format

// Format the appointment date as needed (e.g., 'Y-m-d')
$formatted_appointment_date = date('Y-m-d', strtotime($appointment_date));


if (isset($_POST['save_prescription'])) {
    // Get form data
    $age = $_POST['age'];
    $symptoms = $_POST['symptoms'];
    $tests_required = isset($_POST['tests_required']) ? implode(', ', $_POST['tests_required']) : '';
   

    $doctor_name = $doctor['full_name'];

    // Ensure that we are getting the medicines, dosages, and instructions arrays
    $medicines = isset($_POST['medicines']) ? $_POST['medicines'] : [];
    $dosages = isset($_POST['dosage']) ? $_POST['dosage'] : [];
    $instructions = isset($_POST['instructions']) ? $_POST['instructions'] : [];



    $doctor_qualification = $doctor['specialization'];  // Specialization is being used as qualification
    $signature = $_POST['signature'];

    // Create the PDF document
    $pdf = new TCPDF();

    // Set document properties
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetTitle('Prescription for ' . $appointment['patient_name']);
    $pdf->SetHeaderData('', 0, 'Prescription', 'Doctor: ' . $doctor_name);

    // Add a page
    $pdf->AddPage();

    // Set font
    $pdf->SetFont('helvetica', '', 12);

    // Add content to the PDF
    $pdf->Cell(0, 10, 'Patient Name: ' . $appointment['patient_name'], 0, 1);
    $pdf->Cell(0, 10, 'Appointment Date and Time: ' . $appointment['appointment_date'], 0, 1);

    $pdf->Cell(0, 10, 'Age: ' . $age, 0, 1);
    $pdf->Cell(0, 10, 'Symptoms: ' . $symptoms, 0, 1);
    $pdf->Cell(0, 10, 'Tests Required: ' . $tests_required, 0, 1);
    
    $pdf->Ln(10);  // Line break

    // Add Medicines Table
    $pdf->Cell(60, 10, 'Medicine', 1, 0, 'C');  // Medicine column
    $pdf->Cell(60, 10, 'Dosage', 1, 0, 'C');    // Dosage column
    $pdf->Cell(60, 10, 'Instructions', 1, 1, 'C');  // Instructions column

   // Loop through the medicines, dosages, and instructions to populate the table
$pdf->SetFont('helvetica', '', 10);  // Smaller font size for table
for ($i = 0; $i < count($medicines); $i++) {
    // Check if we have the same count for medicines, dosages, and instructions
    $medicine = isset($medicines[$i]) ? $medicines[$i] : '';
    $dosage = isset($dosages[$i]) ? $dosages[$i] : '';
    $instruction = isset($instructions[$i]) ? $instructions[$i] : '';

    // Add the medicine, dosage, and instructions in a row
    $pdf->Cell(60, 10, $medicine, 1, 0, 'C');
    $pdf->Cell(60, 10, $dosage, 1, 0, 'C');
    $pdf->Cell(60, 10, $instruction, 1, 1, 'C');
}

$tests_result = $conn->query("SELECT id, test_name FROM lab_tests");



    // Add doctor's qualifications and signature
    $pdf->Ln(10);
    $pdf->Cell(0, 10, 'Doctor\'s Name: ' . $doctor_name, 0, 1);
    $pdf->Cell(0, 10, 'Qualification: ' . $doctor_qualification, 0, 1);
    $pdf->Cell(0, 10, 'Signature: ' . $signature, 0, 1);

    // Output the PDF to the server
    $pdf_output_path = __DIR__ . '/uploads/prescriptions/' . $patient_name . '_' . $formatted_appointment_date . '_prescription.pdf';
    $prescriptionLink = "https://yourdomain.com/uploads/prescriptions/" . basename($pdf_output_path);

    $pdf->Output($pdf_output_path, 'F');  // Save PDF to server (F means write to file)

    $query = "INSERT INTO prescriptions (appointment_id, prescription_file) VALUES (?, ?)";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $appointment_id, $pdf_output_path);
$stmt->execute();

// Get inserted prescription ID
$prescription_id = $stmt->insert_id;

if (!empty($_POST['tests_required'])) {
    foreach ($_POST['tests_required'] as $test) {
        if (strtolower($test) !== 'none') {  // skip "None"
            $insert_test = $conn->prepare("INSERT INTO prescription_tests (prescription_id, test_name) VALUES (?, ?)");
            $insert_test->bind_param("is", $prescription_id, $test);
            $insert_test->execute();
        }
    }
}


    if (!empty($_POST['pharmacy_email'])) {
        $pharmacy_email = $_POST['pharmacy_email'];

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'ritikak0908@gmail.com';
            $mail->Password = 'vyqf kpme lkpc apzj';
            $mail->SMTPSecure = 'tls';

            $mail->Port = 587;

            $mail->setFrom('ritikak0908@gmail.com', $doctor_name);
            $mail->addAddress($pharmacy_email);
            $mail->Subject = "Prescription for $patient_name";
            $mail->Body = "A new prescription for $patient_name is attached.\n\nRegards,\nDr. $doctor_name";
            $mail->addAttachment($pdf_output_path); // ✅ use correct path variable

            $mail->send();
            echo "<script>alert('Prescription emailed to $pharmacy_email');</script>";
        } catch (Exception $e) {
            echo "<script>alert('Email failed: {$mail->ErrorInfo}');</script>";
        }
    }

    

    
// Redirect to the doctor dashboard after saving the prescription
header("Location: doctordashboard.php");  // Redirect to the doctor dashboard page
exit;  // Make sure to exit after the redirect to avoid any further execution
    
    

}



?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Start Appointment</title>
    <style>
        /* Basic Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            padding: 20px;
            color: #333;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        h3 {
            text-align: center;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        input, textarea {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 14px;
        }

        textarea {
            resize: vertical;
        }

        button {
            background-color: #28a745;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background-color: #218838;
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

/* Make sure content is responsive */
@media (max-width: 768px) {
    #sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    #main-content {
        margin-left: 0;
    }
}

    </style>
    <!-- Select2 CSS & JS CDN -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

</head>
<body>

<div id="sidebar" style="width: 250px; float: left; background-color: #f4f4f4; padding: 20px;">
    <h2>Doctor Dashboard</h2>
    <ul>
        <li><a href="doctordashboard.php">Dashboard</a></li>
        <li><a href="view_patient_details.php?patient_id=<?php echo $appointment['patient_id']; ?>">View Patient Details</a></li>
        <!-- More links as needed -->
    </ul>
</div>



<div class="container">
    <h3>Start Appointment - Patient Details</h3>

    <!-- Patient Information -->
    <p><strong>Patient Name:</strong> <?php echo $appointment['patient_name']; ?></p>
    <p><strong>Appointment Date and Time:</strong> <?php echo date('F j, Y, g:i a', strtotime($appointment['appointment_date'])); ?></p>

    <!-- Prescription Form -->
    <form action="start_appointment.php" method="POST">
    <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">

        <div class="form-group">
            <label for="age">Age:</label>
            <input type="text" id="age" name="age" required>
        </div>

        <div class="form-group">
            <label for="symptoms">Symptoms:</label>
            <textarea id="symptoms" name="symptoms" rows="4" required></textarea>
        </div>

        <div class="form-group">
    <label for="tests_required">Tests Required:</label>
    <select name="tests_required[]" id="tests_required" multiple class="select2" style="width:100%">
        <option value="None">None</option> <!-- Optional: if doctor wants no tests -->
        <?php while($row = $tests_result->fetch_assoc()): ?>
            <option value="<?php echo $row['test_name']; ?>">
                <?php echo $row['test_name']; ?>
            </option>
        <?php endwhile; ?>
    </select>
</div>


        <div class="form-group">
            <label for="medicines">Medicines & Dosage:</label>
            <table id="medicines_table">
                <tr>
                    <th>Medicine Name</th>
                    <th>Dosage</th>
                    <th>Instructions</th>
                </tr>
                <tr>
                    <td><input type="text" name="medicines[]" required></td>
                    <td><input type="text" name="dosage[]" required></td>
                    <td><input type="text" name="instructions[]" required></td>
                    <td><button type="button" onclick="addRow()">Add Medicine</button></td>

                </tr>
            </table>
        </div>

        <div class="form-group">
            <label for="doctor_name">Doctor's Name:</label>
            <input type="text" id="doctor_name" name="doctor_name" value="<?php echo $doctor['full_name']; ?>" disabled>
        </div>

        <div class="form-group">
            <label for="doctor_qualification">Doctor's Qualification:</label>
            <input type="text" id="doctor_qualification" name="doctor_qualification" value="<?php echo isset($doctor['specialization']) ? $doctor['specialization'] : ''; ?>" disabled>
        </div>

        <div class="form-group">
            <label for="signature">Doctor's Signature:</label>
            <input type="text" id="signature" name="signature" required>
        </div>

        <div class="form-group">
    <label for="postcode">Enter Patient's Postcode:</label>
    <input type="text" id="postcode" name="postcode" oninput="searchPharmacies(this.value)">
</div>

<div class="form-group">
    <label>Select a Pharmacy:</label>
    <select name="pharmacy_email" id="pharmacy_list">
        <option value="">-- Select Pharmacy --</option>
    </select>
</div>




        <button type="submit" name="save_prescription">Save Prescription</button>

        
    </form>
</div>

<script>
    // Function to add a new row to the medicines table
    function addRow() {
        var table = document.getElementById("medicines_table");
        var row = table.insertRow(table.rows.length - 1);  // Insert row before the last row (the Add button row)

        var cell1 = row.insertCell(0);
        var cell2 = row.insertCell(1);
        var cell3 = row.insertCell(2);
        var cell4 = row.insertCell(3);

        // Create input fields for the new row
        cell1.innerHTML = '<input type="text" name="medicines[]" required>';
        cell2.innerHTML = '<input type="text" name="dosage[]" required>';
        cell3.innerHTML = '<input type="text" name="instructions[]" required>';
        cell4.innerHTML = '<button type="button" onclick="removeRow(this)">Remove</button>';
    }

    // Function to remove a row from the medicines table
    function removeRow(button) {
        var row = button.parentNode.parentNode;
        row.parentNode.removeChild(row);
    }
</script>

<script>
function searchPharmacies(postcode) {
    if (postcode.length < 2) return;

    fetch(`get_pharmacies.php?postcode=${postcode}`)
        .then(res => res.json())
        .then(data => {
            const pharmacyList = document.getElementById("pharmacy_list");
            pharmacyList.innerHTML = '<option value="">-- Select Pharmacy --</option>';

            data.forEach(pharmacy => {
                const option = document.createElement("option");
                option.value = pharmacy.email;
                option.text = `${pharmacy.name} (${pharmacy.email})`;
                pharmacyList.appendChild(option);
            });
        });
}
</script>
<script>
    $(document).ready(function() {
        $('#tests_required').select2({
            placeholder: "Select tests or choose None",
            allowClear: true
        });
    });
</script>


</body>
</html>

<?php
$conn->close();
?>


