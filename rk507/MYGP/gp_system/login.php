<?php
error_reporting(E_ALL);    // Enable all error reporting
ini_set('display_errors', 1);    // Display errors on the page


session_start();
include 'includes/config.php'; // Database connection

$error = ''; // Initialize the error variable
$email = ''; // Initialize the email variable



if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $form_submitted = true;  // Set the flag when the form is submitted

    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    // Validate user input
    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Prepare and execute query
        $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $stmt->bind_result($user_id, $hashed_password,$role);
            $stmt->fetch();
            
            if (password_verify($password, $hashed_password)) {
                $_SESSION["user_id"] = $user_id;
                $_SESSION["role"] = $role;  // Store role (patient or gp)

                if ($role == 'patient') {
                    header("Location: patientdashboard.php"); // Redirect to patient dashboard
                } else if ($role == 'gp') {
                    header("Location: gpdashboard.php"); // Redirect to GP dashboard
                }
                exit(); // Ensure no further code is executed after redirection
            } else {
                $error = "Invalid email or password.";
            }
        } else {
            $error = "User not found.";
        }

        // Close the prepared statement
        $stmt->close();
    }

    // Clear the error after it is displayed
    if ($error) {
        $error_displayed = true; // Set this flag if error is displayed
    }

    

    // Close the database connection
    $conn->close();

}
?>

  

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - GP System</title>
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
            background: rgba(0, 0, 0, 0.8);
            padding: 20px;
            border-radius: 10px;
            width: 300px;
            text-align: center;
            color: white;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.3);
            margin-top: 190px; /* Space for navbar */
            margin-bottom: 20px; /* Space to avoid footer overlap */
            align-self: center; /* Center the login form horizontally */
        }

        .login-container h2 {
            margin-bottom: 20px;
        }

        .login-container input {
            width: 90%;
            padding: 10px;
            margin: 10px 0;
            border: none;
            border-radius: 5px;
        }

        .login-container button {
            background: #28a745;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            margin-top: 10px;
        }

        .login-container button:hover {
            background: #218838;
        }

        .login-container a {
            color: #28a745;
            text-decoration: none;
            display: block;
            margin-top: 10px;
        }

         /* Style for error box */
         .error-box {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            border-radius: 5px;
            text-align: center;
        }

        .error-box button {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 15px;
            cursor: pointer;
            border-radius: 5px;
        }

        .error-box button:hover {
            background: #c82333;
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

 

    <div class="login-container">
        <h2>Login</h2>
        <!-- Display the error box if there's an error -->
        <?php if (!empty($error)): ?>
            <div class="error-box">
                <p><?php echo $error; ?></p>
                <button onclick="this.parentElement.style.display='none'">OK</button>
            </div>
        <?php endif; ?>
        <form action="login.php" method="POST">
        <input type="email" name="email" placeholder="Email" value="" required>
        <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>

    

        <a href="forgotpassword.php">Forgot Password?</a>
        <a href="dashboard.php">Create an Account</a>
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
