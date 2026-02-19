<?php

session_start();  // Start the session

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include Composer's autoload file
require 'vendor/autoload.php';

// Use PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Include database connection
include 'includes/config.php'; 

// Initialize error variable
$error = '';

// Check if form is submitted
  if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Check if the email exists in the database
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            // Generate a unique reset token
            $token = bin2hex(random_bytes(32));  // 32-byte random token
            
            // Store the reset token in the database (associated with the user)
            $stmt = $conn->prepare("UPDATE users SET reset_token = ? WHERE email = ?");
            $stmt->bind_param("ss", $token, $email);
            $stmt->execute();
            
            // Create the reset password link
            $resetLink = "http://localhost/gp_system/resetpassword.php?token=" . $token;

            
            // Initialize PHPMailer
            $mail = new PHPMailer(true);

            try {
                //Server settings
                $mail->isSMTP();                      // Send using SMTP
                $mail->Host       = 'smtp.gmail.com';  // Set the SMTP server to Gmail
                $mail->SMTPAuth   = true;              // Enable SMTP authentication
                $mail->Username   = 'iyerritika982000@gmail.com';  // Your Gmail address
                $mail->Password   = 'usjo bnii mlya vokb';         // Your Gmail password (use app password if 2-step verification is enabled)
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;  // Enable TLS encryption
                $mail->Port       = 587;  // TCP port to connect to

                //Recipients
                $mail->setFrom('iyerritika982000@gmail.com', 'Support');  // Your Gmail address
                $mail->addAddress($email);  // Add the recipient's email

                // Content
                $mail->isHTML(true);  // Set email format to HTML
                $mail->Subject = 'Password Reset Request';
                $mail->Body    = "Hello,<br><br>Please click the following link to reset your password:<br><a href='$resetLink'>$resetLink</a>";

                // Send email
                $mail->send();
                echo "<p class='success'>An email with a password reset link has been sent to your email address.</p>";
            } catch (Exception $e) {
                $error = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
            }
        } else {
            $error = "Email address not found.";
        }


        // Close the prepared statement
        $stmt->close();
    }

    // Display error if any
    if (!empty($error)) {
        echo "<p>Error: $error</p>";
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
    <title>Forgot Password - GP System</title>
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

        .forgot-password-container {
            background-color: rgba(0, 0, 0, 0.8);
            padding: 30px;
            border-radius: 10px;
            width: 350px;
            color: white;
            box-shadow: 0px 4px 12px rgba(0, 0, 0, 0.4);
            margin-top: 190px; /* Space for navbar */

            text-align: center;
            display: flex;
    flex-direction: column; /* Stacks the form and message vertically */
    justify-content: flex-start; /* Spreads the content and pushes the message to the bottom */
    height: 350px; /* Set a fixed height for the container */
}
        

        .forgot-password-container h2 {
            margin-bottom: 20px;
        }

        .forgot-password-container input {
            width: 80%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
            border: none;
            font-size: 16px;
        }

        .forgot-password-container button {
            background-color: #28a745;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            width: 80%;
            border: none;
            cursor: pointer;
        }

        .forgot-password-container button:hover {
            background-color: #218838;
        }

        .forgot-password-container a {
            color: #28a745;
            text-decoration: none;
            display: inline-block;
            margin-top: 15px;
        }

        .forgot-password-container a:hover {
            text-decoration: underline;
        }

        /* Style for success and error messages */
        p.success, p.error {
    color: white;
    font-size: 16px;
    font-weight: bold;
    text-align: center;
    padding: 10px;
    margin-top: 230px;
    width: 80%;
    max-width: 350px;
    margin-left: auto;
    margin-right: auto;
    border-radius: 5px;
    background-color: rgba(0, 0, 0, 0.8);
    position: absolute;
}

p.success {
    color: green;
}

p.error {
    color: red;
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

    <div class="forgot-password-container">
        <h2>Forgot Your Password?</h2>
        <p>Enter your email address, and we will send you a link to reset your password.</p>

        <form action="forgotpassword.php" method="POST">
            <input type="email" name="email" placeholder="Email Address" required>
            <button type="submit">Send Reset Link</button>
        </form>

        <?php
// Display success or error messages here
if (!empty($error)) {
    echo "<p class='error'>$error</p>";
}
if (!empty($success)) {
    echo "<p class='success'>$success</p>";
}
?>

        <a href="login.php">Back to Login</a>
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
