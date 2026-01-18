<?php
include('connection.php'); // Ensure database connection

// Ensure it's a GET request
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['userid']) && isset($_GET['id'])) {
        $user_id = (int) $_GET['userid'];
        $service_id = (int) $_GET['id'];

        // Check if the user already has an entry in post_interactions
        $sql = "SELECT * FROM post_interactions WHERE userid = $user_id AND serviceid = $service_id";
        $result = mysqli_query($cn, $sql);

        if (mysqli_num_rows($result) > 0) {
            // If record exists, toggle the like status instead of deleting the row
            $row = mysqli_fetch_assoc($result);
            $new_like_status = $row['is_liked'] == 1 ? 0 : 1; // Toggle between 1 (like) and 0 (unlike)
            
            $updateQuery = "UPDATE post_interactions SET is_liked = $new_like_status WHERE userid = $user_id AND serviceid = $service_id";
            mysqli_query($cn, $updateQuery);
            
            $status = $new_like_status == 1 ? 'liked' : 'unliked';
        } else {
            // If no record exists, create a new entry with is_liked = 1
            $insertQuery = "INSERT INTO post_interactions (userid, serviceid, is_liked) VALUES ($user_id, $service_id, 1)";
            mysqli_query($cn, $insertQuery);
            $status = 'liked';
        }

        // Get the updated like count (count only where is_liked = 1)
        $likeQuery = "SELECT COUNT(*) AS total_likes FROM post_interactions WHERE serviceid = $service_id AND is_liked = 1";
        $result = mysqli_query($cn, $likeQuery);
        $likeRow = mysqli_fetch_assoc($result);
        $total_likes = $likeRow['total_likes'];

        // Return JSON response
        echo json_encode(['status' => 'success', 'action' => $status, 'total_likes' => $total_likes]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}

?>
