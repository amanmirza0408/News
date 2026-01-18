<?php
session_start();
include("connection.php");

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Redirect if the user is not logged in or email is not verified
if (!isset($_SESSION['email']) || !isset($_SESSION['is_verified']) || $_SESSION['is_verified'] !== true) {
    header("Location: index.php");
    exit;
}

// Validate and sanitize the 'id' parameter
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = intval($_GET['id']);
} else {
    die("Invalid request. No ID provided.");
}

// Fetch the service details
$query = "SELECT * FROM services WHERE id = " . $id;
$result = mysqli_query($cn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
} else {
    die("Service not found.");
}


// ✅ **Ensure `userid` exists in session**
if (!isset($_SESSION['userid'])) {
    die("User ID not found in session. Please log in again.");
}

$user_id = intval($_SESSION['userid']); // Convert to integer for safety

// ✅ Check if user has already viewed the post
$checkViewQuery = "SELECT * FROM post_interactions WHERE userid = $user_id AND serviceid = $id";
$checkViewResult = mysqli_query($cn, $checkViewQuery);

if (mysqli_num_rows($checkViewResult) == 0) {
    // Insert new view record
    $insertViewQuery = "INSERT INTO post_interactions (userid, serviceid, is_viewed) VALUES ($user_id, $id, 1)";
    mysqli_query($cn, $insertViewQuery);
} else {
    // Update the existing view count (ensure is_viewed is counted)
    $updateViewQuery = "UPDATE post_interactions SET is_viewed = is_viewed + 1 WHERE userid = $user_id AND serviceid = $id";
    mysqli_query($cn, $updateViewQuery);
}

// ✅ Get total views count
$viewQuery = "SELECT SUM(is_viewed) AS total_views FROM post_interactions WHERE serviceid = $id";
$viewResult = mysqli_query($cn, $viewQuery);
$viewRow = mysqli_fetch_assoc($viewResult);
$total_views = $viewRow['total_views'];

// Get the like count (only count rows where is_liked = 1)
$likeQuery = "SELECT COUNT(*) AS total_likes, 
                     SUM(CASE WHEN userid = " . $_SESSION['userid'] . " AND is_liked = 1 THEN 1 ELSE 0 END) AS user_has_liked
              FROM post_interactions 
              WHERE serviceid = " . $id . " AND is_liked = 1"; // <-- Ensure only likes are counted

$likeResult = mysqli_query($cn, $likeQuery);
$likeRow = mysqli_fetch_assoc($likeResult);
$total_likes = $likeRow['total_likes'];
$user_has_liked = $likeRow['user_has_liked'] > 0 ? true : false;


// ✅ **Get total comment count for the service**
include("get_comment_count.php"); // Include the file

$total_comments = getTotalComments($cn, $id); // Call the function with database connection and service ID




?>





<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News Now - Fulldisplay</title>
    <link rel="stylesheet" href="styl.css">
    <script src="scripts.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <script src="http://ajax.googleapis.com/ajax/libs/jquery/1.10.2/jquery.min.js"></script>        

</head>

<script>
    window.onpopstate = function(event) {
        history.pushState(null, null, document.URL);
        window.history.back(); // Redirects back instead of reloading
    };
</script>


<body>
    <!-- Prvent Screenshot -->
    <div class="no-screenshot"></div>
    

    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <img src="image/news_logo.png" width="120" height="120" alt="News_Now Logo" class="logo">
                <h1>News Now</h1>
                <nav>
                    
                    <ul id="nav-links">
                        <li><a href="display.php" class="btn">See All Services</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>


        <!--<div style="text-align: left; font-size: 20px; font-weight: bold; color: #333; margin-top: 5px; margin-left: 1200px; padding: 8px; background: #f8f8f8; border-radius: 5px; width: fit-content;">
        <strong>👀 Views: <?php echo $total_views; ?></strong>
    </div>-->

    

    <style>
/* General Styling */
body {
    font-family: Arial, sans-serif;
    line-height: 1.8;
    margin: 0;
    padding: 0;
    background-color: #f9f9f9;
}

.conteiner {
    max-width: 900px;
    margin: 20px auto;
    background: #fff;
    border: 1px solid #ddd;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    border-radius: 8px;
    overflow: hidden;
    padding: 20px;
}

/* Title Section */
.title-section h1 {
    font-size: 28px;
    font-weight: bold;
    margin-bottom: 15px;
    color: #333;
}

.title-section .meta {
    font-size: 14px;
    color: #666;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.title-section .meta span {
    margin-right: 10px;
}

.title-section .meta a {
    color: #007BFF;
    text-decoration: none;
}

.title-section .meta a:hover {
    text-decoration: underline;
}

/* Image Section */
.image-section img {
    width: 100%;
    height: auto;
    border-radius: 8px;
    margin-bottom: 20px;
}

/* Content Section */
.content-section p {
    font-size: 16px;
    color: #333;
    text-align: justify;
    margin-bottom: 20px;
    word-spacing: 2px; /* Adjust spacing between words */
    letter-spacing: 0.5px; /* Slightly increase spacing between characters */
    line-height: 1.8; /* Add consistent line height for better readability */
}

.content-section p:last-child {
    margin-bottom: 0;
}

/* Share Section */
.share-section {
    display: flex;
    justify-content: flex-start;
    margin-top: 20px;
}

.share-section button {
    background-color: #007BFF;
    color: #fff;
    border: none;
    padding: 10px 15px;
    margin-right: 10px;
    cursor: pointer;
    font-size: 14px;
    border-radius: 4px;
}

.share-section button:hover {
    background-color: #0056b3;
}

/* Responsive Design */
@media (max-width: 768px) {
    .container {
        padding: 15px;
    }

    .title-section h1 {
        font-size: 24px;
    }

    .content-section p {
        font-size: 14px;
    }
}
</style>

    <div class="conteiner">
        <!-- Title Section -->
        <div class="title-section">
             <div class="meta" style="display: flex; justify-content: space-between; align-items: center;">
                <span style="margin-left: 800px;"><strong>Views: <?php echo $total_views; ?></strong></span>
            </div>
            
            <h1><?php echo htmlspecialchars($row['title']); ?></h1>
            <div class="meta">
                <span>By <!--<?php echo htmlspecialchars($row['author']); ?>--> News Now</span>
                <span><?php echo htmlspecialchars(date("F d, Y", strtotime($row['date_published']))); ?></span>
            </div>
        </div>

        <!-- Image Section -->
        <div class="image-section">
            <?php 
            $imagePaths = explode(",", $row['image_path']); // Split images
            ?>

            <!-- Image Slider Container -->
            <div class="image-slider">
                <?php foreach ($imagePaths as $index => $image): ?>
                    <img src="<?php echo trim($image); ?>" 
                         alt="<?php echo htmlspecialchars($row['title']); ?>" 
                         class="slider-image <?php echo $index === 0 ? 'active' : ''; ?>" 
                         style="max-width: 100%; height: auto; display: <?php echo $index === 0 ? 'block' : 'none'; ?>;">
                <?php endforeach; ?>
            </div>
        </div>

        <!-- JavaScript for Automatic Image Slider -->
        <script>
        document.addEventListener("DOMContentLoaded", function () {
            const slider = document.querySelector(".image-slider");
            let images = slider.querySelectorAll(".slider-image");
            let currentIndex = 0;

            if (images.length > 1) {
                setInterval(() => {
                    images[currentIndex].classList.remove("active");
                    images[currentIndex].style.display = "none"; // Hide current image

                    currentIndex = (currentIndex + 1) % images.length; // Move to next image

                    images[currentIndex].classList.add("active");
                    images[currentIndex].style.display = "block"; // Show next image
                }, 3000); // Change image every 3 seconds
            }
        });
        </script>

        <!-- CSS for Slider -->
        <style>
        .image-slider {
            position: relative;
            width: 100%;
            overflow: hidden;
        }

        .slider-image {
            position: absolute;
            width: 100%;
            transition: opacity 0.5s ease-in-out;
        }

        .slider-image.active {
            position: relative;
            opacity: 1;
            display: block;
        }

        .slider-image:not(.active) {
            opacity: 0;
            display: none;
        }
        </style>


        <!-- Content Section -->
        <div class="content-section">
            <?php
            // Dynamically splitting the description into paragraphs
            $description = htmlspecialchars($row['description']);
            $paragraphs = preg_split('/(\r\n|\n|\r)/', $description);

            foreach ($paragraphs as $paragraph) {
                if (trim($paragraph) !== '') {
                    echo "<p>" . nl2br(trim($paragraph)) . "</p>";
                }
            }
            ?>
        </div>

        <!-- Share Section -->
        <div class="share-section">
            <button onclick="shareOnPlatform('facebook')">Share on Facebook</button>
            <button onclick="shareOnPlatform('twitter')">Share on Twitter</button>
            <button onclick="shareOnPlatform('linkedin')">Share on LinkedIn</button>
        </div>
    </div>

    <script>
    function shareOnPlatform(platform) {
        let url = window.location.href;
        switch (platform) {
            case 'facebook':
                window.open(`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`, '_blank');
                break;
            case 'twitter':
                window.open(`https://twitter.com/intent/tweet?url=${encodeURIComponent(url)}`, '_blank');
                break;
            case 'linkedin':
                window.open(`https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(url)}`, '_blank');
                break;
        }
    }
    </script>

    <style>
        /* Floating Buttons Container */
        .floating-buttons {
            position: fixed;
            bottom: 100px; /* Adjusted to fit above WhatsApp button */
            right: 20px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            z-index: 1000;
        }

        /* Button Styling */
        .floating-buttons button {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 24px;
            transition: transform 0.2s ease-in-out;
        }

        /* Count Display */
        .count {
            font-size: 16px;
            color: black;
        }

        /* Like Animation */
        .liked {
            color: red;
            transform: scale(1.2);
        }

        /* Responsive Adjustments */
        @media (max-width: 480px) {
            .floating-buttons {
                bottom: 80px; /* Adjusted for smaller screens */
            }
        }
    </style>



    <!--post - interaction-->
    <script>
        // Function to toggle like status
        function toggleLike(userId, serviceId) {
            fetch(`like.php?userid=${userId}&id=${serviceId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        let likeBtn = document.getElementById(`likeBtn-${serviceId}`);
                        let likeCountDisplay = document.getElementById(`likeCount-${serviceId}`);

                        likeCountDisplay.innerText = data.total_likes; // Update like count

                        if (data.action === 'liked') {
                            likeBtn.innerHTML = `❤️ <span id="likeCount-${serviceId}">${data.total_likes}</span>`;
                        } else {
                            likeBtn.innerHTML = `🤍 <span id="likeCount-${serviceId}">${data.total_likes}</span>`;
                        }
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Function to add a comment
        function addComment(userId, serviceId) {
            let comment = prompt("Enter your comment:");
            if (comment && comment.trim() !== "") {
                fetch(`comment.php?userid=${userId}&id=${serviceId}&comment=${encodeURIComponent(comment)}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            document.getElementById(`commentCount-${serviceId}`).innerText = data.total_comments;
                            alert('Comment added successfully!');
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }
        }
    </script>

    <!-- Floating Social Buttons -->
    <div class="floating-buttons">
        <!-- Like Button -->
        <button id="likeBtn-<?php echo $id; ?>" onclick="toggleLike(<?php echo $user_id; ?>, <?php echo $id; ?>)">
            <?php echo $user_has_liked ? '❤️' : '🤍'; ?>
            <span id="likeCount-<?php echo $id; ?>"><?php echo $total_likes; ?></span>
        </button>

        <!-- Comment Button -->
        <button id="commentBtn-<?php echo $id; ?>" onclick="openCommentSection(<?php echo $id; ?>)">
            💬 <span id="commentCount-<?php echo $id; ?>"><?php echo $total_comments; ?></span>
        </button>

    </div>



    <!-- Comment Modal -->
    <div id="commentModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeCommentSection()">&times;</span>
            <h2>Comments</h2>
            <div id="commentsList"></div>
            <textarea id="newComment" placeholder="Write a comment..."></textarea>
            <button onclick="addComment()">Post</button>
        </div>
    </div>






    <!-- CSS for Modal -->
    <style>
    /* Modal Overlay */
    .modal {
        display: none;  /* Ensure it's hidden by default */
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(8px);
        animation: fadeIn 0.3s ease-in-out;
        justify-content: center;
        align-items: center;
    }


    /* Modal Content */
    .modal-content {
        background: rgba(255, 255, 255, 0.9);
        width: 90%;
        max-width: 450px;
        padding: 20px;
        border-radius: 15px;
        box-shadow: 0px 10px 30px rgba(0, 0, 0, 0.2);
        animation: slideUp 0.3s ease-in-out;
        position: relative;
        backdrop-filter: blur(10px);
    }

    /* Modal Header */
    .modal-content h2 {
        background: linear-gradient(135deg, #007bff, #0056b3);
        color: #fff;
        text-align: center;
        padding: 12px;
        margin: -20px -20px 15px -20px;
        font-size: 18px;
        border-top-left-radius: 15px;
        border-top-right-radius: 15px;
    }

    /* Close Button */
    .close-btn {
        position: absolute;
        right: 15px;
        top: 10px;
        font-size: 22px;
        cursor: pointer;
        color: white;
        transition: 0.3s;
    }

    .close-btn:hover {
        color: #ff4d4d;
    }

    /* Comments List */
    #commentsList {
        max-height: 300px;
        overflow-y: auto;
        padding: 10px;
        background: #f9f9f9;
        border-radius: 8px;
        box-shadow: inset 0px 2px 5px rgba(0, 0, 0, 0.1);
    }

    /* Single Comment Box */
    .comment-box {
        padding: 12px;
        border-bottom: 1px solid #ddd;
        margin-bottom: 8px;
        border-radius: 8px;
        background: #fff;
        box-shadow: 0px 3px 6px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s ease;
    }

    .comment-box:hover {
        transform: scale(1.02);
    }

    .comment-box strong {
        color: #007bff;
        font-size: 14px;
    }

    .comment-box small {
        display: block;
        font-size: 12px;
        color: #777;
        margin-top: 4px;
    }

    /* Comment Input */
    .comment-input {
        padding: 12px;
        border-top: 1px solid #ddd;
        background: white;
        display: flex;
        gap: 10px;
        align-items: center;
    }

    #newComment {
        flex-grow: 1;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 8px;
        font-size: 14px;
        resize: none;
        outline: none;
        transition: 0.3s;
    }

    #newComment:focus {
        border-color: #007bff;
        box-shadow: 0px 0px 5px rgba(0, 123, 255, 0.5);
    }

    /* Post Button */
    button {
        background: #007bff;
        color: black;
        padding: 10px 12px;
        border: none;
        border-radius: 6px;
        font-size: 14px;
        cursor: pointer;
        transition: background 0.3s ease;
    }



    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes slideUp {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    </style>



    <!--Comment script-->
    <script>
    let currentServiceId = null;

    // Open Comment Section (Show Modal)
    function openCommentSection(serviceId) {
        currentServiceId = serviceId;
        document.getElementById('commentModal').style.display = 'block';
        loadComments(serviceId);
    }

    // Close Comment Section (Hide Modal)
    function closeCommentSection() {
        document.getElementById('commentModal').style.display = 'none';
    }

    // Load Comments for the Service
    /*function loadComments(serviceId) {
        fetch(`fetch_comments.php?id=${serviceId}`)
            .then(response => response.json())
            .then(data => {
                let commentsList = document.getElementById('commentsList');
                commentsList.innerHTML = '';

                if (data.status === 'success') {
                    if (data.comments.length === 0) {
                        commentsList.innerHTML = '<p>No comments yet.</p>';
                    } else {
                        data.comments.forEach(comment => {
                            let commentItem = document.createElement('div');
                            commentItem.classList.add('comment-box');
                            commentItem.innerHTML = `
                                <strong>${comment.name}:</strong> ${comment.comment_text}
                                <br><small>${comment.timestamp}</small>
                                ${comment.is_owner ? `<button onclick="deleteComment(${comment.user_id}, ${comment.service_id})" class="delete-btn">Delete</button>` : ''}
                            `;
                            commentsList.appendChild(commentItem);
                        });
                    }
                } else {
                    commentsList.innerHTML = '<p>No comments yet.</p>';
                }
            })
            .catch(error => console.error('Error:', error));
    }

    // Delete Comment (Uses user_id and service_id)
    function deleteComment(userId, serviceId) {
        if (!confirm("Are you sure you want to delete this comment?")) return;

        fetch('delete_comment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `user_id=${userId}&service_id=${serviceId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert("Comment removed successfully!");
                loadComments(serviceId); // Refresh comments
            } else {
                alert("Error: " + data.message);
            }
        })
        .catch(error => console.error('Error:', error));
    }

    // Add New Comment
    function addComment() {
        let commentText = document.getElementById('newComment').value;
        if (commentText.trim() === '') {
            alert("Comment cannot be empty!");
            return;
        }

        fetch(`comment.php?userid=<?php echo $_SESSION['userid']; ?>&id=${currentServiceId}&comment=${encodeURIComponent(commentText)}`)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    document.getElementById('newComment').value = ''; // Clear input field
                    loadComments(currentServiceId); // Reload comments
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(error => console.error('Error:', error));
    }*/

    //load comment
    function loadComments(serviceId) {
        fetch(`fetch_comments.php?id=${serviceId}`)
            .then(response => response.json())
            .then(data => {
                let commentsList = document.getElementById('commentsList');
                commentsList.innerHTML = '';

                if (data.status === 'success') {
                    if (data.comments.length === 0) {
                        commentsList.innerHTML = '<p>No comments yet.</p>';
                    } else {
                        data.comments.forEach(comment => {
                            let commentItem = document.createElement('div');
                            commentItem.classList.add('comment-box');
                            commentItem.innerHTML = `
                                <strong>${comment.name}:</strong> ${comment.comment_text}
                                <br><small>${comment.timestamp}</small>
                                ${comment.is_owner ? `<button onclick="deleteComment(${comment.user_id}, ${comment.service_id}, '${comment.comment_text}')" class="delete-btn">Delete</button>` : ''}
                            `;
                            commentsList.appendChild(commentItem);
                        });
                    }
                } else {
                    commentsList.innerHTML = '<p>No comments yet.</p>';
                }
            })
            .catch(error => console.error('Error:', error));
    }


    //delete comment
    function deleteComment(userId, serviceId, commentText) {
        if (!confirm("Are you sure you want to delete this comment?")) return;

        fetch('delete_comment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `user_id=${userId}&service_id=${serviceId}&comment_text=${encodeURIComponent(commentText)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert("Comment removed successfully!");
                loadComments(serviceId); // Refresh comments
            } else {
                alert("Error: " + data.message);
            }
        })
        .catch(error => console.error('Error:', error));
    }



    // Add New Comment
    function addComment() {
        let commentText = document.getElementById('newComment').value;
        if (commentText.trim() === '') {
            alert("Comment cannot be empty!");
            return;
        }

        fetch(`comment.php?userid=<?php echo $_SESSION['userid']; ?>&id=${currentServiceId}&comment=${encodeURIComponent(commentText)}`)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    document.getElementById('newComment').value = ''; // Clear input field
                    loadComments(currentServiceId); // Reload comments
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(error => console.error('Error:', error));
    }

    // Load comments when page loads
    document.addEventListener("DOMContentLoaded", function() {
        loadComments(currentServiceId);
    });
        
    </script>




    <!-- Floating Social Buttons 
    <div class="floating-buttons">
        <button id="likeBtn" onclick="toggleLike()">❤️ <span id="likeCount" class="count">0</span></button>
        <button id="commentBtn" onclick="addComment()">💬 <span id="commentCount" class="count">0</span></button>
        <button onclick="savePost()">🔖</button>
    </div>-->

    

    <!-- WhatsApp Floating Button with dynamic URL -->
    <a id="whatsapp-button" class="whatsapp-button" target="_blank">
        <img src="https://upload.wikimedia.org/wikipedia/commons/6/6b/WhatsApp.svg" alt="WhatsApp">
    </a>

    <script>
        let url = window.location.href;
        document.getElementById('whatsapp-button').href = `https://wa.me/?text=${encodeURIComponent(url)}`;
    </script>

   
    


    <!--footer-->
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



