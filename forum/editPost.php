<?php
session_start();

require_once __DIR__ . "/../include/dbconnection.php";
require_once __DIR__ . "/../include/authenticate.php";

requireLoginPage();

$userId = getCurrentUserId();
$postId = (int)($_GET["id"] ?? 0);
$error = "";
$post = null;
$username = getCurrentUsername();
if($postId <= 0) {
    die("Invalid post ID.");
}

// Get post and verify user can edit it
$postResult = dbQuery($conn, "SELECT p.*, t.id as topic_id FROM posts p JOIN topics t ON p.topic_id = t.id WHERE p.id = ?", "i", [$postId]);
$post = mysqli_fetch_assoc($postResult);

if(!$post) {
    die("Post not found.");
}

$userRole = getCurrentUserRole();
if($post["author_id"] != $userId && $userRole !== "manager") {
    die("You do not have permission to edit this post.");
}

if($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $content = trim($_POST["content"] ?? "");
    $status = $_POST["status"] ?? "unsolved";
    $complexity = $_POST["complexity"] ?? "intermediate";
    $tagsInput = trim($_POST["tags"] ?? "");
    
    
    $tagsArray = [];
    if(!empty($tagsInput)) {
        $tagsArray = array_filter(array_map('trim', explode(',', $tagsInput)));
        $tagsArray = array_slice($tagsArray, 0, 10);
    }
    $tagsJson = !empty($tagsArray) ? json_encode($tagsArray) : NULL;

    if($title === "" || $content === "") {
        $error = "All fields are required.";
    } else {
        dbQuery(
            $conn,
            "UPDATE posts SET title = ?, content = ?, status = ?, complexity = ?, tags = ?, updated_at = NOW() WHERE id = ?",
            "sssssi",
            [$title, $content, $status, $complexity, $tagsJson, $postId]
        );

        header("Location: topic.php?id=" . $post["topic_id"]);
        exit();
    }
}

// Decode tags for display
$postTags = $post["tags"] ? json_decode($post["tags"], true) : [];
$tagsDisplay = implode(", ", $postTags);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Post</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="editpost.css">
</head>

<body>

<header class="navbar">
    <div class="navbar-left">
        <div class="navbar-logo"></div>
        <span class="company-brand">Make-It-All</span> Knowledge Base Forum
    </div>
    <div class="navbar-right">
        Welcome, <?= htmlspecialchars($username) ?>

        <form action="../logout.php" method="post" style="display:inline;">
            <button type="submit" class="btn-logout">Logout</button>
        </form>
    </div>
</header>
<main class="container">

    <a class="btn-secondary" href="topic.php?id=<?= $post['topic_id'] ?>">← Back to Topic</a>

    <section class="form-card">
        <h2>Edit Post</h2>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post" novalidate>

            <label>
                Title
                <input
                    type="text"
                    name="title"
                    required
                    value="<?= htmlspecialchars($post["title"]) ?>">
            </label>

            <label>
                Content
                <textarea
                    name="content"
                    rows="4"
                    required><?= htmlspecialchars($post["content"]) ?></textarea>
            </label>

            <label>
                Status
                <select name="status" required>
                    <option value="unsolved" <?= $post["status"] === "unsolved" ? "selected" : "" ?>>Unsolved</option>
                    <option value="in_progress" <?= $post["status"] === "in_progress" ? "selected" : "" ?>>In Progress</option>
                    <option value="solved" <?= $post["status"] === "solved" ? "selected" : "" ?>>Solved</option>
                </select>
            </label>

            <label>
                Complexity Level
                <select name="complexity" required>
                    <option value="beginner" <?= $post["complexity"] === "beginner" ? "selected" : "" ?>>Beginner</option>
                    <option value="intermediate" <?= $post["complexity"] === "intermediate" ? "selected" : "" ?>>Intermediate</option>
                    <option value="advanced" <?= $post["complexity"] === "advanced" ? "selected" : "" ?>>Advanced</option>
                </select>
            </label>

            <label>
                Tags (comma-separated)
                <input 
                    type="text" 
                    name="tags" 
                    placeholder="Enter tags..." 
                    value="<?= htmlspecialchars($tagsDisplay) ?>">
            </label>

            <div class="form-actions">
                <button class="btn-primary" type="submit">
                    Save Changes
                </button>
                <a class="btn-secondary" href="topic.php?id=<?= $post['topic_id'] ?>">
                    Cancel
                </a>
            </div>

        </form>
    </section>

</main>

</body>
</html>