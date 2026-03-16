<?php
session_start();

require_once __DIR__ . "/../include/dbconnection.php";
require_once __DIR__ . "/../include/authenticate.php";

requireLoginPage();

$userId = getCurrentUserId();
$postId = (int)($_POST["post_id"] ?? 0);
$topicId = (int)($_POST["topic_id"] ?? 0);
$userRole = getCurrentUserRole();

if($postId <= 0 || $topicId <= 0) {
    die("Invalid post or topic ID.");
}

// Get post and verify user can delete it
$postResult = dbQuery($conn, "SELECT author_id FROM posts WHERE id = ? AND topic_id = ?", "ii", [$postId, $topicId]);
$post = mysqli_fetch_assoc($postResult);

if(!$post) {
    die("Post not found.");
}

// Only author or manager can delete
if($post["author_id"] != $userId && $userRole !== "manager") {
    die("You do not have permission to delete this post.");
}

// Delete the post
dbQuery($conn, "DELETE FROM posts WHERE id = ?", "i", [$postId]);

// Update topic's has_solution flag if a solution was deleted
$hasSolution = dbQuery($conn, "SELECT COUNT(*) as count FROM posts WHERE topic_id = ? AND is_solution = 1", "i", [$topicId]);
$hasSol = mysqli_fetch_assoc($hasSolution);
dbQuery($conn, "UPDATE topics SET has_solution = ? WHERE id = ?", "ii", [$hasSol["count"] > 0 ? 1 : 0, $topicId]);

header("Location: topic.php?id=$topicId");
exit();
?>