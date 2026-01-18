<?php
session_start();
include("connection.php"); // Ensure connection.php contains a valid DB connection

// Prevent page caching to avoid using back/forward buttons
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Check if the user is logged in
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

if (!isset($_SESSION['otp']) || !isset($_SESSION['otp_time'])) {
    $_SESSION['message'] = "OTP expired! Please log in again.";
    header("Location: index.php");
    exit();
}

// Check if OTP is expired (60 seconds = 1 minute)
if (time() - $_SESSION['otp_time'] > 60) {
    $_SESSION['message'] = "OTP expired! Please log in again.";
    unset($_SESSION['otp']);
    unset($_SESSION['otp_time']);
    unset($_SESSION['email']);
    header("Location: index.php");
    exit();
}


if (isset($_POST['verify'])) {
    $enteredOtp = $_POST['otp'];
    $actualOtp = $_SESSION['otp'];

    // Check if the entered OTP matches the stored OTP
    if ($enteredOtp == $actualOtp) {
        // OTP is correct, insert user data into the database
        $email = $_SESSION['email'];
        $password = $_SESSION['password']; // Retrieve the password stored in the session
        
        // Check if the email already exists in the database before inserting
        $result = mysqli_query($cn, "SELECT * FROM user WHERE BINARY name = '$email'");
        if (mysqli_num_rows($result) > 0) {
            // Email already exists, no need to insert
            $_SESSION['message'] = "Email already registered! Please log in.";
        } else {
            // Insert new user data into the database
             $query = "INSERT INTO user (name, password) VALUES ('$email', '$password')";
            if (!mysqli_query($cn, $query)) {
                $_SESSION['message'] = "Error during registration. Please try again.";
                header("Location: otp_verification.php");
                exit();
            }
        }

        // ✅ **Generate and store login token for persistent login**
        $token = substr(bin2hex(random_bytes(3)), 0, 5); // Generates a 5-character token
        $updateQuery = "UPDATE user SET login_token='$token' WHERE name='$email'";
        mysqli_query($cn, $updateQuery);

        // ✅ **Set cookie for persistent login (30 days)**
        setcookie("login_token", $token, time() + (30 * 24 * 60 * 60), "/");

        // ✅ **Mark user as verified**
        $_SESSION['is_verified'] = true;
        unset($_SESSION['otp']); // Remove OTP after successful verification
        unset($_SESSION['otp_time']);


        header("Location: display.php"); // Redirect to dashboard
        exit();
    } else {
        // OTP is incorrect
        $_SESSION['message'] = "Invalid OTP! Please try again.";
    }
}

// Display flash message if any
if (isset($_SESSION['message'])) {
    echo "<script>alert('" . $_SESSION['message'] . "');</script>";
    unset($_SESSION['message']); // Clear message after showing it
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
        <form method="POST" action="otp_verification.php">
            <h2>Enter OTP</h2>
            <input type="text" name="otp" placeholder="Enter OTP" required>
            <button type="submit" name="verify">Verify OTP</button>
        </form>
    </div>
</body>
</html>

