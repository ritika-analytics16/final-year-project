<?php
// Include the database connection and any other necessary files
include 'includes/config.php'; 

// Initialize variables
$error = '';
$success = '';

// Check if the token is set in the URL
if (isset($_GET['token'])) {
    $token = $_GET['token'];

    // Verify the token in the database
    $stmt = $conn->prepare("SELECT id FROM users WHERE reset_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        // Token is valid, proceed to password reset form
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $newPassword = $_POST["password"];
            $confirmPassword = $_POST["confirm_password"];
            
            // Validate the new password
            if (empty($newPassword) || empty($confirmPassword)) {
                $error = "Please fill in all fields.";
            } elseif ($newPassword != $confirmPassword) {
                $error = "Passwords do not match.";
            } else {
                // Hash the new password
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

                // Update the user's password in the database
                $stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL WHERE reset_token = ?");
                $stmt->bind_param("ss", $hashedPassword, $token);
                if ($stmt->execute()) {
                    $success = "Your password has been updated successfully.";
                } else {
                    $error = "There was an error updating your password.";
                }
            }
        }
    } else {
        // Token is invalid
        $error = "Invalid or expired token.";
    }
} else {
    // Token not provided
    $error = "No token provided.";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - GP System</title>
    <style>
        /* Include your styles here */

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
        

        .reset-password-container {
            background-color: black;
            color: white;
            padding: 30px;
            border-radius: 10px;
            width: 400px;
            box-shadow: 0px 4px 12px rgba(0, 0, 0, 0.3);
            text-align: center;
            margin-top: 190px; /* Space for navbar */

        }

        .reset-password-container h2 {
            margin-bottom: 20px;
        }

        .reset-password-container p {
            font-size: 16px;
            margin-bottom: 20px;
        }

        .reset-password-container input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
            border: none;
            font-size: 16px;
            background-color: #333;
            color: white;
        }

        .reset-password-container input:focus {
            outline: none;
            border: 2px solid #28a745;
        }

        .reset-password-container button {
            background-color: #28a745;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            width: 100%;
            border: none;
            cursor: pointer;
        }

        .reset-password-container button:hover {
            background-color: #218838;
        }
        .success {
            color: green;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            padding: 10px;
            margin-top: 20px;
            background-color: rgba(0, 128, 0, 0.1);
            border-radius: 5px;
        }
        .button-link {
            text-decoration: none;
            display: inline-block;
            background-color: #28a745;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .button-link:hover {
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
<nav>
        <h1>GP System</h1>
    </nav>

    <div class="reset-password-container">
        <h2>Reset Your Password</h2>

        <!-- Display errors or success messages -->
        <?php if (!empty($error)) { echo "<p class='error'>$error</p>"; } ?>
        <?php if (!empty($success)) { ?>
            <p class="success"><?php echo $success; ?></p>

            <!-- Button to go back to login -->
            <a href="login.php" class="button-link">Back to Login</a>
        <?php } ?>

        <?php if (empty($success)) { ?>
            <form action="resetpassword.php?token=<?php echo $token; ?>" method="POST">
                <input type="password" name="password" placeholder="New Password" required>
                <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
                <button type="submit">Reset Password</button>
            </form>
        <?php } ?>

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
