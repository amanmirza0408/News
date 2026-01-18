<?php
include("connection.php");
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
    $service_id = isset($_POST['service_id']) ? (int) $_POST['service_id'] : 0;
    $comment_text = isset($_POST['comment_text']) ? trim($_POST['comment_text']) : '';
    $logged_in_user_id = isset($_SESSION['userid']) ? (int) $_SESSION['userid'] : 0;

    if (!$user_id || !$service_id || empty($comment_text)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
        exit;
    }

    // Ensure user is deleting only their own comment
    if ($logged_in_user_id !== $user_id) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized action']);
        exit;
    }

    // Fetch existing comments
    $sql = "SELECT comment_text FROM post_interactions WHERE userid = ? AND serviceid = ?";
    $stmt = mysqli_prepare($cn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $service_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if ($row) {
        $comments = explode(' | ', $row['comment_text']);
        $updatedComments = array_filter($comments, function ($c) use ($comment_text) {
            return trim($c) !== trim($comment_text);
        });

        $newCommentString = implode(' | ', $updatedComments);

        if (empty($newCommentString)) {
            // If no comments are left, update comment_text to NULL
            $updateQuery = "UPDATE post_interactions SET comment_text = NULL WHERE userid = ? AND serviceid = ?";
            $stmt2 = mysqli_prepare($cn, $updateQuery);
            mysqli_stmt_bind_param($stmt2, "ii", $user_id, $service_id);
        } else {
            // Otherwise, update the comment_text column
            $updateQuery = "UPDATE post_interactions SET comment_text = ? WHERE userid = ? AND serviceid = ?";
            $stmt2 = mysqli_prepare($cn, $updateQuery);
            mysqli_stmt_bind_param($stmt2, "sii", $newCommentString, $user_id, $service_id);
        }

        $result = mysqli_stmt_execute($stmt2);

        if ($result) {
            echo json_encode(['status' => 'success', 'message' => 'Comment deleted']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete comment']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'No comments found']);
    }
}
?>
