<?php
// Enable error reporting to see any issues
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>

<?php
// Include your database connection file
include 'includes/config.php';

// Directories creation (if they don't exist)
if (!is_dir('uploads/patient_images')) {
    mkdir('uploads/patient_images', 0777, true);
}

if (!is_dir('uploads/medical_history')) {
    mkdir('uploads/medical_history', 0777, true);
}

$error = "";
$success = "";

// Process the form when submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Basic Info
    $full_name = $_POST['full_name'] ?? null;
    $email = $_POST['email'] ?? null;
    $password = $_POST['password'] ?? null;
    $confirm_password = $_POST['confirm_password'] ?? null;
    $phone_number = $_POST['phone_number'] ?? null;
    $dob = $_POST['dob'] ?? null;
    $gender = $_POST['gender'] ?? null;

    // Medical Info
    $medical_history = $_POST['medical_history'] ?? null;
    $medications = $_POST['medications'] ?? null;
    $allergies = $_POST['allergies'] ?? null;

    // Check for required fields
    if (empty($full_name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "Please fill in all required fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    }

    // Image Handling (optional)
    $patient_image = null;
    if (!empty($_POST['patient_image'])) {
        $image_data = $_POST['patient_image'];
        $image_data = str_replace('data:image/png;base64,', '', $image_data);
        $image_data = base64_decode($image_data);

        $image_name = strtolower(str_replace(' ', '_', $full_name)) . '.png';
        $image_path = 'uploads/patient_images/' . $image_name;

        file_put_contents($image_path, $image_data);
        $patient_image = $image_path;
    }

    // File Upload for Medical History (optional)
    $medical_history_file = null;
    if (isset($_FILES['medical_history_file']) && $_FILES['medical_history_file']['error'] == 0) {
        $allowed_types = ['pdf', 'docx', 'jpg', 'jpeg', 'png'];
        $file_info = pathinfo($_FILES['medical_history_file']['name']);
        $file_extension = strtolower($file_info['extension']);

        if (in_array($file_extension, $allowed_types)) {
            $uploaded_file_name = strtolower(str_replace(' ', '_', $full_name)) . '.png';
            $uploaded_file_path = 'uploads/medical_history/' . $uploaded_file_name;

            if (move_uploaded_file($_FILES['medical_history_file']['tmp_name'], $uploaded_file_path)) {
                $medical_history_file = $uploaded_file_path;
            } else {
                $error = "Failed to upload medical history file.";
            }
        } else {
            $error = "Invalid file type. Please upload a PDF, DOCX, JPG, or PNG.";
        }
    }

    // If no errors, proceed with registration
    if (empty($error)) {
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert into `users` table
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, phone_number, dob, gender, patient_image, medical_history, medications, allergies, medical_history_file) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param("sssssssssss", $full_name, $email, $hashed_password, $phone_number, $dob, $gender, $patient_image, $medical_history, $medications, $allergies, $medical_history_file);

        if ($stmt->execute()) {
            $success = "<div class='success-box'>
            <p>Registration successful! You can now log in.</p>
            <a href='login.php'>Go to Login</a>
        </div>";
            } else {
            $error = "Error occurred during registration. Please try again.";
        }

        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Registration</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: url('assests/images/bg.jpg') no-repeat center center fixed;
            background-size: cover;
            background-color: #D3D3D3;
            display: flex;
            flex-direction: column;
            animation: backgroundAnimation 20s infinite alternate ease-in-out;


            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        @media screen and (max-width: 768px) {
            body {
                background-attachment: scroll;
                background-size: cover;
            }
        }

        @keyframes backgroundAnimation {
            0% {
                background-size: 100%;
            }
            50% {
                background-size: 110%;
            }
            100% {
                background-size: 100%;
            }
        }

        /* Navbar Styling */
      nav {
        background-color: #333;
            color: white;
            padding: 15px;
            width: 100%;
            text-align: center;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;  /* Ensure navbar is above other elements */

        }

        nav h1 {
            margin: 0;
            font-size: 30px;
        }
        

        .form-container {
            background-color: #D3D3D3;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            width: 520px;
            margin: 0 auto;
            text-align: center;
            color: black;
            margin-top: 800px; /* Space for navbar */
            margin-bottom: 20px; /* Space to avoid footer overlap */
            align-self: center; /* Center the login form horizontally */
        }
        label {
            font-size: 14px;
            margin-bottom: 5px;
            display: block;
            align: center;
        }
        input, select, button, textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ccc;
            align:center;
            margin-left: -10px; /* Move inputs to the left */
        }
        button {
            background-color: #28a745;
            color: white;
            cursor: pointer;
        }
        button:hover {
            background-color: #218838;
        }
        .video-container {
            margin-bottom: 10px;
        }
        .step {
            display: none;
        }
        .step.active {
            display: block;
        }

        .success-box {
    background-color: #d4edda;
    color: #155724;
    padding: 20px;
    border-radius: 5px;
    text-align: center;
    margin-bottom: 20px;
    border: 1px solid #c3e6cb;
}
.success-box a {
    color: #28a745;
    text-decoration: none;
    padding: 10px 20px;
    background-color: #28a745;
    color: white;
    border-radius: 5px;
    text-align: center;
}
.success-box a:hover {
    background-color: #218838;
}

footer.footer {
            background-color: #333;
            color: white;
            padding: 20px;
            width: 100%;
            position: relative;
            text-align: center;
            margin-top: auto; /* Push footer to the bottom */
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
     <!-- Navbar -->
 <nav>
        <h1>GP System</h1>
    </nav>




    <div class="form-container">
        <h2>Patient Registration</h2>

        <!-- Display success or error messages -->
        <?php if (!empty($success)): ?>
            <p style="color: green;"><?php echo $success; ?></p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <p style="color: red;"><?php echo $error; ?></p>
        <?php endif; ?>

        <!-- Step 1: Basic Patient Information -->
        <div class="step active" id="step1">
            <h3>Basic Patient Information</h3>
            <form action="dashboard.php" method="POST" enctype="multipart/form-data">
            <!-- Full Name -->
                <label for="full_name">Full Name:</label>
                <input type="text" name="full_name" id="full_name" placeholder="Enter your full name" required>

                <!-- Email Address -->
                <label for="email">Email Address:</label>
                <input type="email" name="email" id="email" placeholder="Enter your email address" required>

                <!-- Password -->
                <label for="password">Password:</label>
                <input type="password" name="password" id="password" placeholder="Enter your password" required>

                <!-- Confirm Password -->
                <label for="confirm_password">Confirm Password:</label>
                <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm your password" required>

                <!-- Phone Number (Optional) -->
                <label for="phone_number">Phone Number (Optional):</label>
                <input type="text" name="phone_number" id="phone_number" placeholder="Enter your phone number">

                <!-- Date of Birth (Optional) -->
                <label for="dob">Date of Birth (Optional):</label>
                <input type="date" name="dob" id="dob">

                <!-- Gender (Optional) -->
                <label for="gender">Gender (Optional):</label>
                <select name="gender" id="gender">
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Other</option>
                </select>

                <!-- Image Capture (Optional) -->
                <label for="camera">Capture Your Image (Optional):</label>
                <div class="video-container">
                    <video id="video" width="300" height="200" autoplay></video>
                    <button type="button" id="capture">Capture Image</button>
                </div>
                <canvas id="canvas" width="300" height="200" style="display:none;"></canvas>
                <input type="hidden" name="patient_image" id="patient_image"> <!-- Hidden input to store image data -->

                <!-- Image preview after capturing -->
<label for="captured_image">Captured Image:</label>
<img id="captured_image" style="display:none; width: 300px; height: 200px;" />

                <!-- Medical History (Optional) -->
                <label for="medical_history">Medical History (Optional):</label>
                <textarea name="medical_history" id="medical_history" placeholder="Enter your medical history"></textarea>

                <!-- Medications (Optional) -->
                <label for="medications">Medications (Optional):</label>
                <textarea name="medications" id="medications" placeholder="Enter your current medications"></textarea>

                <!-- Allergies (Optional) -->
                <label for="allergies">Allergies (Optional):</label>
                <textarea name="allergies" id="allergies" placeholder="Enter any known allergies"></textarea>

                <!-- Upload Medical History Document (Optional) -->
                <label for="medical_history_file">Upload Medical History Document (Optional):</label>
                <input type="file" name="medical_history_file" id="medical_history_file" accept=".pdf, .docx, .jpg, .jpeg, .png">

                <button type="submit">Submit</button>

            </form>
        </div>

    </div>

    <script>
        // Handle camera functionality
        const video = document.getElementById('video');
        const captureButton = document.getElementById('capture');
        const canvas = document.getElementById('canvas');
        const ctx = canvas.getContext('2d');
        const hiddenInput = document.getElementById('patient_image');

        // Access the camera
        navigator.mediaDevices.getUserMedia({ video: true })
            .then(stream => {
                video.srcObject = stream;
            })
            .catch(error => {
                console.error("Error accessing the camera", error);
            });

        // Capture the image when the button is clicked
        captureButton.addEventListener('click', function() {
            // Draw the current frame from the video onto the canvas
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            // Get the image data from the canvas (as a base64 string)
            const imageData = canvas.toDataURL('image/png');
            
            // Set the hidden input field with the image data
            hiddenInput.value = imageData;

            // Display the captured image in the image element
    const capturedImageElement = document.getElementById('captured_image');
    capturedImageElement.src = imageData;  // Set the src to the captured image
    capturedImageElement.style.display = 'block';  // Make the image visible
        });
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
</body>
</html>
