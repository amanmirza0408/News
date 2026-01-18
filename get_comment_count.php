<?php
include("connection.php"); // Ensure this file includes the database connection

function getTotalComments($cn, $service_id) {
    $commentQuery = "
        SELECT comment_text FROM post_interactions 
        WHERE serviceid = ? AND comment_text IS NOT NULL AND comment_text <> ''
    ";
    
    $stmt = mysqli_prepare($cn, $commentQuery);
    mysqli_stmt_bind_param($stmt, "i", $service_id);
    mysqli_stmt_execute($stmt);
    $commentResult = mysqli_stmt_get_result($stmt);

    $total_comments = 0;

    while ($row = mysqli_fetch_assoc($commentResult)) {
        $comment_text = trim($row['comment_text']);
        
        // Ensure comment_text is not empty
        if (!empty($comment_text)) {
            // Count the number of comments separated by '|'
            $total_comments += count(explode(' | ', $comment_text));
        }
    }

    return $total_comments;
}
?>
