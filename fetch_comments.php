<?php
include("connection.php");
session_start();

header("Content-Type: application/json");

$service_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$logged_in_user_id = isset($_SESSION['userid']) ? intval($_SESSION['userid']) : 0;

if (!$service_id) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid service ID']);
    exit;
}

// Fetch comments
$query = "
    SELECT 
        pi.userid AS user_id, 
        pi.serviceid AS service_id,
        COALESCE(u.name, a.name, 'Unknown') AS name, 
        pi.comment_text, 
        pi.created_at 
    FROM post_interactions pi
    LEFT JOIN user u ON pi.userid = u.userid
    LEFT JOIN admin a ON pi.userid = a.userid
    WHERE pi.serviceid = ? 
    ORDER BY pi.created_at DESC
";
$stmt = mysqli_prepare($cn, $query);
mysqli_stmt_bind_param($stmt, "i", $service_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$comments = [];

while ($row = mysqli_fetch_assoc($result)) {
    if (!empty($row['comment_text'])) {
        $commentArray = explode(' | ', $row['comment_text']); // Split comments
        foreach ($commentArray as $singleComment) {
            $comments[] = [
                'user_id' => $row['user_id'],
                'service_id' => $row['service_id'],
                'name' => $row['name'],
                'comment_text' => trim($singleComment),
                'timestamp' => date("d M Y, H:i", strtotime($row['created_at'])),
                'is_owner' => ($logged_in_user_id === $row['user_id']) // Check if user owns comment
            ];
        }
    }
}

if (empty($comments)) {
    echo json_encode(['status' => 'error', 'message' => 'No comments found']);
} else {
    echo json_encode(['status' => 'success', 'comments' => $comments]);
}
?>
