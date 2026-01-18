<?php
include("connection.php");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['userid']) && isset($_GET['id']) && isset($_GET['comment'])) {
        $user_id = (int) $_GET['userid'];
        $service_id = (int) $_GET['id'];
        $comment_text = trim($_GET['comment']);

        if (empty($comment_text)) {
            echo json_encode(['status' => 'error', 'message' => 'Comment cannot be empty']);
            exit;
        }

        // Check if the user has already commented
        $sql = "SELECT comment_text FROM post_interactions WHERE userid = ? AND serviceid = ?";
        $stmt = mysqli_prepare($cn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $service_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        
        if ($row) {
            // ✅ Append new comment instead of updating
            $new_comment = $row['comment_text'] ? $row['comment_text'] . ' | ' . $comment_text : $comment_text;
            $updateQuery = "UPDATE post_interactions SET comment_text = ?, created_at = NOW() WHERE userid = ? AND serviceid = ?";
            $stmt2 = mysqli_prepare($cn, $updateQuery);
            mysqli_stmt_bind_param($stmt2, "sii", $new_comment, $user_id, $service_id);
            $result = mysqli_stmt_execute($stmt2);
        } else {
            // ✅ Insert new comment if none exists
            $insertQuery = "INSERT INTO post_interactions (userid, serviceid, comment_text, is_liked, created_at) 
                            VALUES (?, ?, ?, 0, NOW())";
            $stmt2 = mysqli_prepare($cn, $insertQuery);
            mysqli_stmt_bind_param($stmt2, "iis", $user_id, $service_id, $comment_text);
            $result = mysqli_stmt_execute($stmt2);
        }

        if ($result) {
            echo json_encode(['status' => 'success', 'message' => 'Comment saved']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save comment']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>

