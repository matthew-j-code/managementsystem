<?php
session_start();

require_once __DIR__ . "/../include/dbconnection.php";
require_once __DIR__ . "/../include/authenticate.php";

requireLoginPage();
$userId = getCurrentUserId();
$username = getCurrentUsername();
$userRole = getCurrentUserRole();

if($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_restrict"])){
    $topicId = (int)($_POST["topic_id"] ?? 0); 
     if ($userRole === "manager" && $topicId > 0) {
        dbQuery($conn, "UPDATE topics SET is_restricted = !is_restricted WHERE id = ?", "i", [$topicId]);
    }
    header("Location: index.php");
    exit();
}

if($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_topic"])){
    $topicId = (int)($_POST["topic_id"] ?? 0);
    $topicCheck = dbQuery($conn, "SELECT created_by FROM topics WHERE id = ?", "i", [$topicId]);
    $topicData = mysqli_fetch_assoc($topicCheck);
    if($topicData && ($topicData["created_by"] == $userId || $userRole === "manager")){
        dbQuery($conn, "DELETE FROM posts WHERE topic_id = ?", "i", [$topicId]);
        dbQuery($conn, "DELETE FROM topic_access WHERE topic_id = ?", "i", [$topicId]);
        dbQuery($conn, "DELETE FROM topics WHERE id = ?", "i", [$topicId]);
    }
}

$sql = "SELECT t.*, u.username FROM topics t
        LEFT JOIN user_accounts u ON t.created_by = u.id
        WHERE t.is_restricted = 0
        OR ? = 'manager'
        OR EXISTS (
            SELECT 1 FROM topic_access ta
            WHERE ta.topic_id = t.id AND ta.user_id = ?
            )
        ";


$result = dbQuery($conn, $sql, "si", [$userRole, $userId]);
$topics = mysqli_fetch_all($result, MYSQLI_ASSOC);

$restrictedTopics = [];

if($userRole === "manager"){
    $restrictedSql = "SELECT t.*, u.username, COUNT(ta.user_id) AS access_count
                  FROM topics t
                  LEFT JOIN user_accounts u ON t.created_by = u.id
                  LEFT JOIN topic_access ta ON t.id = ta.topic_id
                  WHERE t.is_restricted = 1
                  GROUP BY t.id
                  ORDER BY t.created_at DESC";
    $restrictedResult = dbQuery($conn, $restrictedSql);
    $restrictedTopics = mysqli_fetch_all($restrictedResult, MYSQLI_ASSOC);
}

?>


<!DOCTYPE html>
<html lang="en">


<head>
    <meta charset="UTF-8">
    <title>Forum page Make-It-All Knowledge Base Forum</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="index.css">
    
    
</head>

<body>

<header class="navbar">
    <div class="navbar-left">
        <div class="navbar-logo"></div>
        <span class="company-brand">Make-It-All</span> Knowledge Base Forum
    </div>
    <?php if ($userRole === "employee"): ?>
        <a class="btn-primary" href="../toDoList/toDoList.php">
                To-Do List
        </a>
    <?php endif; ?>

        <?php if ($userRole === "manager"): ?>
            <a class="btn-primary" href="../managerDashboard/managerDashboard.php">
                Manager Dashboard
            </a>
        <?php endif; ?>

    <div class="navbar-right">
        Welcome, <?= htmlspecialchars($username) ?>

        <form action="../logout.php" method="post" style="display:inline;">
            <button type="submit" class="btn-logout">Logout</button>
        </form>
    </div>
</header>

<main class="container">

    <div class="header-row">
    <h2>Forum Topics</h2>

    <div class="header-buttons">

        <a class="btn-primary" href="createtopic.php">
            + Create New Topic
        </a>

    </div>
</div>
    <section class="filter-box">
        <input
            type="text"
            id="searchInput"
            placeholder="Search topics..."
        >

        <div class="filter-options">
            <label>
                <input type="radio" name="filter" value="all" checked>
                All
            </label>
            <label>
                <input type="radio" name="filter" value="technical">
                Technical
            </label>
            <label>
                <input type="radio" name="filter" value="non-technical">
                Non-Technical
            </label>
            <label>
                <input type="radio" name="filter" value="has-solution">
                Has Solution
            </label>
            <?php if ($userRole === "manager"): ?>
                <label>
                    <input type="radio" name="filter" value="restricted">
                    Restricted
                </label>
            <?php endif; ?>
        </div>
    </section>

   
    <section id="topics-container">
        <?php if (empty($topics)): ?>
            <p class="muted">No topics available.</p>
        <?php else: ?>
            <?php foreach ($topics as $topic): ?>
               <article
                    class="topic-card"
                    data-category="<?= htmlspecialchars($topic["category"] ?? "unknown") ?>"
                    data-has-solution="<?= (int)($topic['has_solution'] ?? 0) ?>"
                    data-is-restricted="<?= (int)($topic['is_restricted'] ?? 0) ?>"
                >
                    <div class="topic-main">
                        <h3>
                            <a href="topic.php?id=<?= $topic["id"] ?>">
                                <?= htmlspecialchars($topic["title"]) ?>
                            </a>
                        </h3>

                        <p class="description">
                            <?= htmlspecialchars($topic["description"]) ?>
                        </p>

                        <span class="meta">
                            Created by <?= htmlspecialchars($topic["username"]) ?>
                            on <?= date("M d, Y", strtotime($topic["created_at"])) ?>
                        </span>
                    </div>

                    <div class="topic-side">
                        <div class="badge-group">
                            <?php if ($topic["is_restricted"]): ?>
                                <span class="badge badge-restricted">Restricted</span>
                            <?php endif; ?>
                            <?php if ($topic["has_solution"]): ?>
                                <span class="badge badge-solution">Has Solution</span>
                            <?php endif; ?>
                            <span class="badge">
                                <?= htmlspecialchars($topic["category"] ?? "Non Restricted") ?>
                            </span>
                        </div>
                        <span class="views">
                            <?= (int)$topic["views"] ?> views
                        </span>
                        <div class="topic-actions">
                        <?php if ($userRole === "manager"): ?>
                            <form method="post">
                                 <input type="hidden" name="toggle_restrict" value="1">
                                <input type="hidden" name="topic_id" value="<?= $topic["id"] ?>">
                                <button type="submit" class="btn-restrict">
                                    <?= $topic["is_restricted"] ? "Unrestrict" : "Restrict" ?>
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if ($userRole === "manager" || $topic["created_by"] == $userId): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="delete_topic" value="1">
                                <input type="hidden" name="topic_id" value="<?= $topic["id"] ?>">
                                <button type="submit" class="btn-delete">Delete</button>
                            </form>
                        <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

</main>

<script src="forum.js"></script>
</body>
</html>