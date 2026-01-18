<?php
session_start();
include("connection.php"); // Ensure connection.php contains a valid DB connection

// Prevent page caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Check if the user is logged in
if (!isset($_SESSION['email'])) {
    header("Location: forgot_password.php");
    exit();
}

// Check if OTP is expired (60 seconds = 1 minute)
if (!isset($_SESSION['otp']) || !isset($_SESSION['otp_time']) || time() - $_SESSION['otp_time'] > 60) {
    $_SESSION['message'] = "OTP expired! Please try again.";
    unset($_SESSION['otp']);
    unset($_SESSION['otp_time']);
    header("Location: forgot_password.php");
    exit();
}

if (isset($_POST['verify'])) {
    $enteredOtp = trim($_POST['otp']);
    $actualOtp = $_SESSION['otp'];

    if ($enteredOtp == $actualOtp) {
        // OTP is correct
        $email = $_SESSION['email'];
        $password = $_SESSION['password'];

        // ✅ **Update password for the user**
        $updateQuery = "UPDATE user SET password='$password' WHERE name='$email'";
        if (mysqli_query($cn, $updateQuery)) {
            $_SESSION['message'] = "Password updated successfully! Please log in.";
            
            // ✅ Clear OTP session data after successful verification
            unset($_SESSION['otp']);
            unset($_SESSION['otp_time']);
            unset($_SESSION['email']);
            unset($_SESSION['password']);

            header("Location: index.php");
            exit();
        } else {
            $_SESSION['message'] = "Error updating password. Please try again.";
        }
    } else {
        $_SESSION['message'] = "Invalid OTP! Please try again.";
    }
}

// Display flash message
if (isset($_SESSION['message'])) {
    echo "<script>alert('" . $_SESSION['message'] . "');</script>";
    unset($_SESSION['message']); 
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OTP Verification</title>
    <link rel="stylesheet" href="style.css">
    <script src="scripts.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">

    <script type="text/javascript">
        window.history.forward();
        function noBack() {
            window.history.forward();
        }
        window.onload = noBack;
        window.onpageshow = function(event) {
            if (event.persisted) noBack();
        }
        window.onunload = function() { void(0); };
    </script>

    <style>
        /* Global Styles */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background: linear-gradient(135deg, #2575fc);
            color: #fff;
        }

        /* Center Wrapper */
        .center-wrapper {
            background: #ffffff;
            color: #333;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            text-align: center;
            max-width: 400px;
            width: 100%;
        }

        /* Form Header */
        .center-wrapper h2 {
            font-size: 1.8rem;
            margin-bottom: 1rem;
            color: #333;
        }

        /* Input Field */
        .center-wrapper input {
            width: 100%;
            padding: 0.8rem;
            margin-bottom: 1rem;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 1rem;
        }

        /* Button */
        .center-wrapper button {
            width: 100%;
            padding: 0.8rem;
            background: #6a11cb;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .center-wrapper button:hover {
            background: #2575fc;
        }

        /* Responsive Design */
        @media (max-width: 600px) {
            .center-wrapper {
                padding: 1.5rem;
            }

            .center-wrapper h2 {
                font-size: 1.5rem;
            }

            .center-wrapper input, 
            .center-wrapper button {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>

    
    <div class="center-wrapper">
        <form method="POST" action="reset_otp.php">
            <h2>Verify OTP</h2>
            <input type="text" name="otp" placeholder="Enter OTP" required>
            <button type="submit" name="verify">Verify & Update Password</button>
        </form>
    </div>
</body>
</html>