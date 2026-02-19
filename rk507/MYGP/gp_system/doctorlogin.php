<?php
// Include your database connection file
include 'includes/config.php';

// Handle the form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get the submitted PIN
    $entered_pin = $_POST['doctor_pin'];

    // Query to get the doctor's record based on PIN
    $query = "SELECT * FROM doctors WHERE pin = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $entered_pin);  // Bind the PIN to the query
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if a doctor with the provided PIN exists
    if ($result->num_rows > 0) {
        // If the PIN is correct, start a session and redirect the doctor
        session_start();
        $_SESSION['doctor_id'] = $result->fetch_assoc()['id'];  // Store the doctor's ID in session
        header('Location: doctordashboard.php');  // Redirect to doctor dashboard
        exit();
    } else {
        // If the PIN is incorrect, display an error message
        $error_message = "Invalid PIN. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Login</title>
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
        
        .login-container {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0px 6px 20px rgba(0, 0, 0, 0.1);
            margin-top: 190px; /* Space for navbar */

            width: 350px;
        }

        h2 {
            text-align: center;
            color: #28a745;
        }

        label {
            font-size: 14px;
            color: black;
            margin-bottom: 8px;
            display: block;
        }

        input {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        button {
            width: 100%;
            padding: 10px;
            font-size: 16px;
            border: none;
            border-radius: 5px;
            background-color: #28a745;
            color: white;
            cursor: pointer;
        }

        button:hover {
            background-color: #218838;
        }

        p {
            text-align: center;
            margin-top: 10px;
        }

        .error-message {
            color: red;
            text-align: center;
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
<nav>
        <h1>GP System</h1>
    </nav>
<div class="login-container">
    <h2>Doctor Login</h2>

    <!-- Display error message if PIN is invalid -->
    <?php if (isset($error_message)): ?>
        <p class="error-message"><?php echo $error_message; ?></p>
    <?php endif; ?>

    <form action="doctorlogin.php" method="POST">
        <label for="doctor_pin">Enter your PIN:</label>
        <input type="password" name="doctor_pin" id="doctor_pin" required>

        <button type="submit">Login</button>
    </form>
</div>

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
