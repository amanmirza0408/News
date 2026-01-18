<?php
session_start();
include("connection.php");

// Prevent page caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// ✅ Ensure user is logged in
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

// ✅ Ensure OTP is verified before accessing this page
if (!isset($_SESSION['is_verified']) || $_SESSION['is_verified'] !== true) {
    header("Location: index.php");
    exit();
}

// ✅ Logout handling
if (isset($_POST['b3'])) {
    session_unset();
    session_destroy();
    
    // ✅ Destroy login token cookie
    setcookie("login_token", "", time() - 3600, "/");

    // ✅ Remove login_token from database
    $email = $_SESSION['email'];
    mysqli_query($cn, "UPDATE user SET login_token=NULL WHERE name='$email'");

    // ✅ Redirect to login page
    header("Location: index.php");
    exit();
}

// Get category filter if set
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : '';
$searchQuery = isset($_GET['search']) ? $_GET['search'] : ''; // Get search query

// Fetch all categories dynamically
$categoryQuery = "SELECT category FROM services GROUP BY category ORDER BY category ASC";
$categoryResult = mysqli_query($cn, $categoryQuery);

// Query to fetch services based on category and search filters
$query = "SELECT * FROM services WHERE 1";
if ($categoryFilter) {
    $query .= " AND category = '" . mysqli_real_escape_string($cn, $categoryFilter) . "'";
}
if ($searchQuery) {
    $query .= " AND title LIKE '%" . mysqli_real_escape_string($cn, $searchQuery) . "%'";
}
$query .= " ORDER BY id DESC";  // This ensures newest entries show first

$result = mysqli_query($cn, $query);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News Now - Services</title>
    <link rel="stylesheet" href="styl.css">
    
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
                <h1>News Now</h1>
                <nav>
                    <ul id="nav-links">
                        <li>
                            <form method="POST">
                                <button type="submit" name="b3" class="btn">Log out</button>
                            </form>
                        </li>
                    </ul>
                    
                </nav>
            </div>
        </div>
    </header>


    <script>
    // JavaScript for Hamburger Menu Toggle
    const hamburger = document.getElementById('hamburger');
    const navLinks = document.getElementById('nav-links');

    // Function to toggle the navigation drawer
    hamburger.addEventListener('click', (event) => {
        navLinks.classList.toggle('show');
        // Stop the event from propagating to the document
        event.stopPropagation();
    });

    // Close the navigation drawer when clicking outside
    document.addEventListener('click', (event) => {
        if (!navLinks.contains(event.target) && !hamburger.contains(event.target)) {
            navLinks.classList.remove('show');
        }
    });
    </script>
    


        <!-- Search and Category Filter Section 
        <div class="category-filter">
           
            <a href="display.php" class="category-link">All</a>
            <a href="display.php?category=sports" class="category-link">Sports</a>
            <a href="display.php?category=entertainment" class="category-link">Entertainment</a>
            <a href="display.php?category=politics" class="category-link">Politics</a>
            <a href="display.php?category=Business" class="category-link">Business</a>

            
            <div class="search-bar">
                <form method="GET" action="display.php">
                    <input type="text" name="search" placeholder="Search by title..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <button type="submit">Search</button>
                </form>
            </div>
        </div>-->


    <!-- Search and Category Filter Section -->
            <div class="category-filter">
            <div class="category-container">
                <!-- Scrollable Categories -->
                <div class="category-scroll-wrapper">
                    <div class="category-scroll">
                        <a href="display.php" class="category-link">All</a>
                        <?php while ($category = mysqli_fetch_assoc($categoryResult)): ?>
                            <a href="display.php?category=<?= urlencode($category['category']) ?>" 
                               class="category-link <?= ($selectedCategory == $category['category']) ? 'active' : '' ?>">
                               <?= htmlspecialchars($category['category']) ?>
                            </a>
                        <?php endwhile; ?>
                    </div>
                </div>

                <!-- Search Bar -->
                <div class="search-bar">
                    <form method="GET" action="display.php">
                        <input type="text" name="search" placeholder="🔍 Search by title..." value="<?= htmlspecialchars($searchQuery) ?>">
                        <button type="submit">Search</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Updated CSS for Better UI -->
        <style>
            /* Centering Filter Section */
            .category-filter {
                display: flex;
                justify-content: center;
                width: 100%;
                padding: 15px 0;
                background: linear-gradient(135deg, #ffffff, #f8f9fa);
                border-bottom: 2px solid #ddd;
            }

            /* Layout for Category and Search */
            .category-container {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 20px;
                width: 90%;
                max-width: 1100px;
            }

            /* Scrollable Categories Wrapper */
            .category-scroll-wrapper {
                width: 100%;
                max-width: 650px;
                overflow-x: auto;
                white-space: nowrap;
                padding-bottom: 5px;
                scroll-behavior: smooth;
            }

            /* Scrollable Categories */
            .category-scroll {
                display: flex;
                gap: 10px;
                padding: 5px 0;
            }

            /* Smooth Custom Scrollbar */
            .category-scroll-wrapper::-webkit-scrollbar {
                height: 6px;
            }

            .category-scroll-wrapper::-webkit-scrollbar-thumb {
                background: #007bff;
                border-radius: 6px;
            }

            .category-scroll-wrapper::-webkit-scrollbar-track {
                background: #ddd;
                border-radius: 6px;
            }

            /* Category Buttons */
            .category-link {
                padding: 10px 16px;
                background: #f8f9fa;
                border-radius: 8px;
                text-decoration: none;
                color: #333;
                font-size: 15px;
                font-weight: 500;
                transition: all 0.3s ease;
                box-shadow: 2px 2px 5px rgba(0, 0, 0, 0.1);
            }

            /* Hover & Active Category */
            .category-link:hover {
                background: #007bff;
                color: white;
                transform: translateY(-2px);
            }

            .category-link.active {
                background: #007bff;
                color: white;
                font-weight: bold;
                border-bottom: 3px solid #0056b3;
            }

            /* Search Bar Styling */
            .search-bar {
                flex-grow: 1;
                max-width: 250px;
            }

                .search-bar form {
                display: flex;
                gap: 5px;
            }

            .search-bar input {
                flex-grow: 1;
                padding: 6px;
                border: 1px solid #ccc;
                border-radius: 5px;
                font-size: 14px;
            }

            .search-bar button {
                padding: 6px 10px;
                background: #007bff;
                color: white;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-size: 14px;
            }
        </style>







    <section class="section">
    <div class="container">
        <h2>News List</h2>
        <div class="project-grid">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_array($result)): ?>
                    <div class="project-item">
                        <?php 
                        $imagePaths = explode(",", $row['image_path']); // Split images
                        ?>

                        <!-- Image Slider Container with Link -->
                        <a href="fulldisplay.php?id=<?php echo $row['id']; ?>" class="image-slider" data-news-id="<?php echo $row['id']; ?>">
                            <?php foreach ($imagePaths as $index => $image): ?>
                                <img src="<?php echo trim($image); ?>" 
                                     alt="<?php echo htmlspecialchars($row['title']); ?>" 
                                     class="slider-image <?php echo $index === 0 ? 'active' : ''; ?>" 
                                     style="max-width: 100%; height: auto; display: <?php echo $index === 0 ? 'block' : 'none'; ?>;">
                            <?php endforeach; ?>
                        </a>

                        <div class="project-details">
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            <p class="truncate-text">
                                <?php echo htmlspecialchars($row['description']); ?>
                            </p>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No news/services available.</p>
            <?php endif; ?>
        </div>
        <!-- Slider navigation buttons -->
        <button class="slider-prev">◀</button>  
        <button class="slider-next">▶</button>
    </div>
</section>

<!-- JavaScript for Automatic Image Slider -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    const sliders = document.querySelectorAll(".image-slider");

    sliders.forEach(slider => {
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
});
</script>

<!-- CSS for Slider -->
<style>
.image-slider {
    position: relative;
    width: 100%;
    overflow: hidden;
    display: block; /* Ensure the link wraps around images */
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



    <!--Button navigation-->
<style>
    /* Positioning the slider navigation at the bottom */
.slider-nav {
    position: absolute;
    bottom: 10px; /* Adjust based on the desired position */
    left: 50%;
    transform: translateX(-50%);
    z-index: 10;
    display: flex;
    justify-content: space-between;
    width: 100%;
    top: 50px;
    padding: 0 60px;
}

/* Style for the navigation buttons */
.slider-prev, .slider-next {
    background-color: rgba(0, 0, 0, 0.5); /* Dark background */
    color: #fff; /* White text color */
    border: none;
    top: 50px;
    padding: 10px 15px;
    font-size: 20px; /* Adjust size */
    cursor: pointer;
    border-radius: 50%;
    transition: background-color 0.3s ease, transform 0.2s ease;
}

/* Hover effect for buttons */
.slider-prev:hover, .slider-next:hover {
    background-color: rgba(0, 0, 0, 0.8);
    transform: scale(1.1); /* Slightly enlarge on hover */
}

/* Optional: Focus style for accessibility */
.slider-prev:focus, .slider-next:focus {
    outline: none;
    box-shadow: 0 0 0 2px rgba(0, 0, 255, 0.6); /* Blue outline on focus */
}

.hidden {
    display: none; /* Completely hides the slide */
}

</style>




    <style>
    .truncate-text {
        display: -webkit-box;
        -webkit-line-clamp: 2; /* Limit to 2 lines */
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: normal; /* Allows text wrapping */
        max-height: 3rem; /* Adjust based on font size */
    }

    .project-details h3 {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%; /* Ensures it doesn't break layout */
    }

    .project-details a {
        color: red;
    }

    a {
        pointer-events: auto !important;
        display: inline-block;
    }
    </style>



    
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const slider = document.querySelector('.project-grid');
        const slides = document.querySelectorAll('.project-item');
        const nextBtn = document.querySelector('.slider-next');
        const prevBtn = document.querySelector('.slider-prev');

        let currentIndex = 0; // Keep track of the current visible slide
        let visibleSlides = 9; // Default number of visible slides

        const calculateVisibleSlides = () => {
            // Adjust visibleSlides based on screen width
            if (window.innerWidth <= 768) { // Mobile view (<= 768px)
                visibleSlides = 3;
            } else if (window.innerWidth <= 1024) { // Tablet view (768px < width <= 1024px)
                visibleSlides = 6;
            } else { // Desktop view (> 1024px)
                visibleSlides = 9;
            }
        };

        const updateVisibility = () => {
            slides.forEach((slide, index) => {
                if (index >= currentIndex && index < currentIndex + visibleSlides) {
                    slide.classList.remove('hidden'); // Show slide
                } else {
                    slide.classList.add('hidden'); // Hide slide
                }
            });
        };

        nextBtn.addEventListener('click', () => {
            if (currentIndex + visibleSlides < slides.length) {
                currentIndex += visibleSlides;
                updateVisibility();
            }
        });

        prevBtn.addEventListener('click', () => {
            if (currentIndex > 0) {
                currentIndex -= visibleSlides;
                updateVisibility();
            }
        });

        // Recalculate visible slides and update visibility on resize
        window.addEventListener('resize', () => {
            calculateVisibleSlides();
            updateVisibility();
        });

        // Initialize visibility and visible slides on page load
        calculateVisibleSlides();
        updateVisibility();
    });
</script>


    
    <!-- WhatsApp Floating Button 
    <a href="https://wa.me/+919313727822" class="whatsapp-button" target="_blank">
        <img src="https://upload.wikimedia.org/wikipedia/commons/6/6b/WhatsApp.svg" alt="WhatsApp">
    </a>-->

   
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
