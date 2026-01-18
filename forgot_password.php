<?php
session_start();

include("connection.php"); // Ensure connection.php contains valid DB connection

// Prevent page caching to avoid using back/forward buttons
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Include PHPMailer files
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';
require 'PHPMailer-master/src/Exception.php';

$_SESSION['is_verified'] = false;

if (isset($_POST['b1']) && isset($_POST['email']) && isset($_POST['pass']) && isset($_POST['cpass']) && !empty($_POST['email']) && !empty($_POST['pass']) && !empty($_POST['cpass'])) {
    // Sanitize and validate email
    $email = mysqli_real_escape_string($cn, strtolower(trim($_POST['email'])));
    if (!preg_match('/^[a-z0-9@._]+$/', $email)) {
        $_SESSION['message'] = "Invalid email format!";
        header("Location: forgot_password.php");
        exit();
    }

    // ✅ **Check if the Email's Domain is Real**
    if (!isValidEmailDomain($email)) {
        $_SESSION['message'] = "This email does not exist! Please enter a real email.";
        header("Location: forgot_password.php");
        exit();
    }

    // ✅ **Validate Email Format**
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['message'] = "Invalid email format!";
        header("Location: forgot_password.php");
        exit();
    }

    // ✅ Check if Email Exists in Database
    $query = "SELECT userid FROM user WHERE name = '$email'";
    $result = mysqli_query($cn, $query);

    if (mysqli_num_rows($result) == 0) {
        $_SESSION['message'] = "Email not found!";
        header("Location: forgot_password.php");
        exit();
    }

    // Validate and sanitize password (only numbers, no spaces)
    $password = mysqli_real_escape_string($cn, trim($_POST['pass']));
    if (!preg_match('/^[0-9]+$/', $password)) {
        $_SESSION['message'] = "Invalid password format! Use only numbers.";
        header("Location: forgot_password.php");
        exit();
    }

    // Validate and sanitize confirm password (only numbers, no spaces)
    $cpassword = mysqli_real_escape_string($cn, trim($_POST['cpass']));
    if (!preg_match('/^[0-9]+$/', $cpassword)) {
        $_SESSION['message'] = "Invalid password format! Use only numbers.";
        header("Location: forgot_password.php");
        exit();
    }

    // Check if password and confirm password match
    if ($password !== $cpassword) {
        $_SESSION['message'] = "Password and Confirm Password do not match!";
        header("Location: forgot_password.php");
        exit();
    }



    // Store email and password temporarily in session
    $_SESSION['email'] = $email;
    $_SESSION['password'] = $password;

    // Generate OTP and send to user's email
    $otp = rand(100000, 999999);
    sendOTP($email, $otp);

    // Store OTP and the time it was generated for verification
    $_SESSION['otp'] = $otp;
    $_SESSION['otp_time'] = time(); // Timestamp when OTP is generated
    
    // Redirect to OTP verification page
    header("Location: reset_otp.php");
    exit();
}

// Display flash message if any
if (isset($_SESSION['message'])) {
    echo "<script>alert('" . $_SESSION['message'] . "');</script>";
    unset($_SESSION['message']); // Clear message after showing it
}


// ✅ **Function to Check if Email Domain is Valid**
function isValidEmailDomain($email) {
    $domain = substr(strrchr($email, "@"), 1); // Extract domain (e.g., gmail.com)
    return checkdnsrr($domain, "MX"); // Check if MX records exist (valid mail server)
}

// Function to send OTP using PHPMailer
function sendOTP($email, $otp) {
    $mail = new PHPMailer\PHPMailer\PHPMailer();
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com'; // SMTP server address
    $mail->SMTPAuth = true;
    $mail->Username = 'amanmirza0408@gmail.com'; // Your email address
    $mail->Password = 'vnek fgna ennq ekhy'; // Your email password
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587; // SMTP port

    $mail->setFrom('amanmirza0408@gmail.com', 'News Now');
    $mail->addAddress($email); // Send OTP to the user's email address

    $mail->isHTML(true);
    $mail->Subject = 'Your OTP Code';
    $mail->Body    = "Your OTP code is: $otp";

    if(!$mail->send()) {
        echo 'Mailer Error: ' . $mail->ErrorInfo;
    } else {
        echo 'OTP sent successfully!';
    }
}
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News Now - Reset Password</title>
    <link rel="stylesheet" href="styl.css">
    <script src="scripts.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
</head>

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

<body>
    <!-- Prvent Screenshot -->
    <div class="no-screenshot"></div>


    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <img src="image/news_logo.png" width="120" height="120" alt="News_Now Logo" class="logo">
                <h1>News Now Reset Password</h1>
                <nav>
                    <ul id="nav-links">
                        <li><a href="index.php" class="btn" name="b3">Login</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>


    <!-- WhatsApp Floating Button -->
    <a href="https://wa.me/+919624049624" class="whatsapp-button" target="_blank">
        <img src="https://upload.wikimedia.org/wikipedia/commons/6/6b/WhatsApp.svg" alt="WhatsApp">
    </a>

    
    <!--Markque-->
    <div class="marquee-container">
        <div class="marquee">
            <img src="image/logo/l30.jpg" alt="NPCIL Logo">
            <img src="image/logo/l31.png" alt="TCS Logo">
            <img src="image/logo/l32.jpg" alt="Mott MacDonald Logo">
            <img src="image/logo/l33.jpg" alt="SRF Logo">
            <img src="image/logo/l34.png" alt="Reliance Logo">
            <img src="image/logo/l35.png" alt="NPCIL Logo">
            <img src="image/logo/l36.jpg" alt="Reliance Logo">

            <img src="image/logo/l1.jpg" alt="NPCIL Logo">
            <img src="image/logo/l10.png" alt="TCS Logo">
            <img src="image/logo/l11.jpeg" alt="Mott MacDonald Logo">
            <img src="image/logo/l12.png" alt="SRF Logo">
            <img src="image/logo/l13.png" alt="Reliance Logo">
            <img src="image/logo/l14.jpeg" alt="NPCIL Logo">
            <img src="image/logo/l15.png" alt="Reliance Logo">
            <img src="image/logo/l16.jpeg" alt="NPCIL Logo">
            <img src="image/logo/l17.png" alt="TCS Logo">
            <img src="image/logo/l18.png" alt="Mott MacDonald Logo">
            <img src="image/logo/l19.png" alt="SRF Logo">

            <img src="image/logo/l2.jpg" alt="Reliance Logo">
            <img src="image/logo/l21.png" alt="NPCIL Logo">
            <img src="image/logo/l22.png" alt="Reliance Logo">
            <img src="image/logo/l23.png" alt="Reliance Logo">
            <img src="image/logo/l24.png" alt="NPCIL Logo">
            <img src="image/logo/l25.png" alt="Reliance Logo">
            <img src="image/logo/l26.png" alt="NPCIL Logo">
            <img src="image/logo/l27.jpeg" alt="TCS Logo">
            <img src="image/logo/l28.png" alt="Mott MacDonald Logo">
            <img src="image/logo/l29.png" alt="SRF Logo">

            <img src="image/logo/l3.jpg" alt="Mott MacDonald Logo">
            <img src="image/logo/l4.jpg" alt="SRF Logo">
            <img src="image/logo/l5.jpg" alt="Reliance Logo">
            <img src="image/logo/l6.jpg" alt="NPCIL Logo">
            <img src="image/logo/l7.jpeg" alt="Mott MacDonald Logo">
            <img src="image/logo/l8.png" alt="SRF Logo">
            <img src="image/logo/l9.jpeg" alt="NPCIL Logo">
        </div>
    </div>




   <script>
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector(this.getAttribute('href')).scrollIntoView({
                behavior: 'smooth'
            });
        });
    });
    </script>


   <style>
    /* Centering Wrapper */
    .center-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        margin-bottom: 30px;
        margin-top: 30px;
        background: linear-gradient(135deg, #ffffff); /* Background for the wrapper */
    }

    /* Centered Form Styling */
    form {
        background: #fff;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        width: 100%;
        max-width: 400px;
        text-align: center;
    }

    h2 {
        margin-bottom: 20px;
        font-size: 24px;
        color: #333;
    }

    input {
        width: 90%;
        padding: 10px;
        margin: 10px 0;
        border: 1px solid #ccc;
        border-radius: 5px;
        font-size: 16px;
    }

    button {
        width: 100%;
        padding: 12px;
        background: #2575fc;
        color: #fff;
        border: none;
        border-radius: 5px;
        font-size: 16px;
        cursor: pointer;
        transition: background 0.3s ease;
    }

    button:hover {
        background: #6a11cb;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        form {
            padding: 20px;
        }

        h2 {
            font-size: 20px;
        }

        button {
            font-size: 14px;
        }
    }
    .recaptcha-container {
        display: flex;
        justify-content: center;
        margin: 5px auto; /* Adjust magin as needed */
        margin-right: 10px;
    }
    </style>


    <div class="center-wrapper">
        <form method="POST" action="forgot_password.php">
            <h2>Reset-Password</h2>
            <input type="email" name="email" placeholder="Email-Id" required>

            <div class="password-container">
                <input type="password" name="pass" id="password" placeholder="Password" required>
                <span class="eye-icon" onclick="togglePasswordVisibility('password', 'eye-icon')">&#128065;</span>
                
                <input type="password" name="cpass" id="cpassword" placeholder="Confirm Password" required>
                <span class="eye-icon1" onclick="togglePasswordVisibility('cpassword', 'eye-icon1')">&#128065;</span>
            </div>

            <button type="submit" name="b1">Reset</button>
        </form>
    </div>

    <script>
        function togglePasswordVisibility(fieldId, iconClass) {
            var passwordField = document.getElementById(fieldId);
            var icon = document.querySelector("." + iconClass);

            if (passwordField.type === "password") {
                passwordField.type = "text";  // Show password
                icon.innerHTML = "&#128064;";  // Change to closed eye icon
            } else {
                passwordField.type = "password";  // Hide password
                icon.innerHTML = "&#128065;";  // Change to open eye icon
            }
        }
    </script>


    <style>
        /* Password container to position the icon inside the input box */
        .password-container {
            position: relative;
        }

        .eye-icon {
            position: absolute;
            right: 30px;
            top: 25%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 20px;
        }

        .eye-icon1 {
            position: absolute;
            right: 30px;
            top: 75%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 20px;
        }
    </style>






    <footer>
    <div class="container">
        <div class="footer-content">
            <div class="contact-info">
                <h3>Contact Us</h3>
                <p><strong>Address:</strong> Shop No. 51 Abed Business Center Chikhli-Thala, Gujrat.</p>
                <p><strong>Phone:</strong> (+91)-9624049624</p>
                <p><strong>Email:</strong> 
                    <a href="mailto:draftomech@gmail.com" style="color: #ffffff; text-decoration: underline;">
                        draftomech@gmail.com
                    </a>
                </p>
            </div>
            <div class="map">
                <h3>Our Location</h3>
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d4702.741337008535!2d73.06510556076016!3d20.762751897667954!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3be0ed920a07e259%3A0xf2ca0efcbffc2081!2sDraftomech!5e1!3m2!1sen!2sin!4v1728737945929!5m2!1sen!2sin" 
                    width="300" 
                    height="200" 
                    style="border:0;" 
                    allowfullscreen="" 
                    loading="lazy">
                </iframe>
            </div>
        </div>
        <p>&copy; <span id="year"></span> News Now. All Rights Reserved.</p>
        <script>
            document.getElementById("year").textContent = new Date().getFullYear();
        </script>
    </div>
    </footer>

</body>

</html>
