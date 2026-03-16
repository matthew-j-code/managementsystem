<?php
session_start();

require_once __DIR__ . "/../include/dbconnection.php";
require_once __DIR__ . "/../include/authenticate.php";

requireLoginPage();
$username = getCurrentUsername();
$uid = getCurrentUserId();
$tID = (int)($_GET["id"] ?? 0);
$userRole = getCurrentUserRole();

if($tID <= 0) {
    header("Location: index.php");
    exit;
}

$sql = "SELECT t.* FROM topics t WHERE t.id = ? AND (t.is_restricted = 0 OR EXISTS (SELECT 1 FROM topic_access ta WHERE ta.topic_id = t.id AND ta.user_id = ?) OR ? = 'manager')";
$result = dbQuery($conn, $sql, "iis", [$tID, $uid, $userRole]);
$topic = mysqli_fetch_assoc($result);

if(!$topic) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $upd = $conn->prepare("UPDATE topics SET views = views + 1 WHERE id = ?");
    $upd->bind_param("i", $tID);
    $upd->execute();
    $upd->close();
}

$postQuery = "SELECT p.*, u.username FROM posts p JOIN user_accounts u ON p.author_id = u.id WHERE p.topic_id = ? ORDER BY p.created_at ASC";
$postRes = dbQuery($conn, $postQuery, "i", [$tID]);
$posts = mysqli_fetch_all($postRes, MYSQLI_ASSOC);

$err = "";

if($_SERVER["REQUEST_METHOD"] === "POST") {
    
    if(isset($_POST["mark_solution"])) {
        $pid = (int)($_POST["post_id"] ?? 0);
        
        if($pid > 0) {
            $postCheck = dbQuery($conn, "SELECT author_id FROM posts WHERE id = ? AND topic_id = ?", "ii", [$pid, $tID]);
            $chk = mysqli_fetch_assoc($postCheck);
            
            if($chk && ($chk["author_id"] == $uid || $userRole === "manager")) {
                $toggleRes = dbQuery($conn, "UPDATE posts SET is_solution = !is_solution WHERE id = ?", "i", [$pid]);
                
                $solCount = dbQuery($conn, "SELECT COUNT(*) as cnt FROM posts WHERE topic_id = ? AND is_solution = 1", "i", [$tID]);
                $solData = mysqli_fetch_assoc($solCount);
                
                dbQuery($conn, "UPDATE topics SET has_solution = ? WHERE id = ?", "ii", [$solData["cnt"] > 0 ? 1 : 0, $tID]);
                
                header("Location: topic.php?id=$tID");
                exit();
            }
        }
    } 
    else {
        $postTitle = trim($_POST["title"] ?? "");
        $postContent = trim($_POST["content"] ?? "");
        $postStatus = $_POST["status"] ?? "unsolved";
        $postComplexity = $_POST["complexity"] ?? "intermediate";
        $tagsStr = trim($_POST["tags"] ?? "");
        
        $tagsList = array();
        if(!empty($tagsStr)) {
            $rawTags = explode(',', $tagsStr);
            foreach($rawTags as $t) {
                $cleaned = trim($t);
                if(!empty($cleaned)) {
                    $tagsList[] = $cleaned;
                }
            }
            if(count($tagsList) > 10) {
                $tagsList = array_slice($tagsList, 0, 10);
            }
        }
        
        $tagsEncoded = !empty($tagsList) ? json_encode($tagsList) : null;

        if(strlen($postTitle) == 0) {
            $err = "Title required";
        } elseif(strlen($postContent) == 0) {
            $err = "Content required";
        } elseif(strlen($postTitle) > 255) {
            $err = "Title too long";
        } else {
            $ins = dbQuery(
                $conn,
                "INSERT INTO posts (topic_id, author_id, title, content, status, complexity, tags, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())",
                "iisssss",
                [$tID, $uid, $postTitle, $postContent, $postStatus, $postComplexity, $tagsEncoded]
            );

            if(mysqli_errno($conn) == 0) {
                header("Location: topic.php?id=$tID");
                exit();
            } else {
                 $err = "Failed to post: " . mysqli_error($conn);
            }
        }
    }
}

$tagsQry = dbQuery($conn, "SELECT DISTINCT tags FROM posts WHERE topic_id = ? AND tags IS NOT NULL", "i", [$tID]);
$allTagsCombined = array();
while($row = mysqli_fetch_assoc($tagsQry)) {
    if($row["tags"]) {
        $decoded = json_decode($row["tags"], true);
        if(is_array($decoded)) {
            foreach($decoded as $tagItem) {
                $allTagsCombined[] = $tagItem;
            }
        }
    }
}
$allTagsCombined = array_values(array_unique($allTagsCombined));

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($topic["title"]) ?> - Knowledge Base</title>
    <link rel="stylesheet" href="topic.css">
</head>

<body>

<header class="navbar">
   <div class="navbar-left">
    <div class="navbar-logo"></div>
    <span class="company-brand">Make-It-All</span> Knowledge Base Forum
    </div>
    <span class="username-display"><?= htmlspecialchars($username) ?></span>
    <form action="../logout.php" method="post" style="display:inline;">
        <button type="submit" class="btn-logout">Logout</button>
    </form>
</header>

<main class="container">

    <a class="btn-secondary" href="index.php">← Back</a>

    <section class="topic-header">
        <h2><?= htmlspecialchars($topic["title"]) ?></h2>
        <span class="badge"><?= htmlspecialchars($topic["category"]) ?></span>
        <p><?= htmlspecialchars($topic["description"]) ?></p>
        <small class="meta">
            <?php if ($topic["is_restricted"]): ?>
                <div class="restricted-notice">
                    <span>Restricted Access</span>
                </div>
            <?php endif; ?>
            <?php if ($topic["has_solution"]): ?>
                <span class="badge badge-solution">Has Solution</span>
            <?php endif; ?>
            <?= count($posts) ?> posts · <?= (int)$topic["views"] ?> views
        </small>
    </section>
    
    <section class="filter-box posts-filter">
        <div class="search-box" style="margin-bottom: 15px;">
            <input type="text" placeholder="Search posts..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
        </div>
        <div class="filter-options">
            <label>
                <input type="radio" name="postFilter" value="all" checked>
                All Posts
            </label>
            <label>
                <input type="radio" name="postFilter" value="has-solution">
                Has Solution
            </label>
            <label>
                <input type="radio" name="postFilter" value="unsolved">
                Unsolved
            </label>
            <label>
                <input type="radio" name="postFilter" value="solved">
                Solved
            </label>
        </div>
    

            <div class="filter-options complexity-filter" style="margin-top: 10px;">
            <label>
                <input type="radio" name="complexityFilter" value="all" checked>
                All Levels
            </label>
            <label>
                <input type="radio" name="complexityFilter" value="beginner">
                Beginner
            </label>
            <label>
                <input type="radio" name="complexityFilter" value="intermediate">
                Intermediate
            </label>
            <label>
                <input type="radio" name="complexityFilter" value="advanced">
                Advanced
            </label>
        </div>
    </section>
    
    <details class="add-post">
        <summary>Add Reply</summary>
        <div>
            <?php if ($err): ?>
                <p class="error"><?= htmlspecialchars($err) ?></p>
            <?php endif; ?>

            <form method="post" name="postForm">
                <label>
                    Title
                    <input type="text" name="title" required>
                </label>

                <label>
                    Message
                    <textarea name="content" rows="5" required></textarea>
                </label>

                <label>
                    Status
                    <select name="status">
                        <option value="unsolved">Unsolved</option>
                        <option value="in_progress">In Progress</option>
                        <option value="solved">Solved</option>
                        <option value="n/a">N/A</option>
                    </select>
                </label>

                <label>
                    Level
                    <select name="complexity">
                        <option value="beginner">Beginner</option>
                        <option value="intermediate" selected>Intermediate</option>
                        <option value="advanced">Advanced</option>
                    </select>
                </label>

                <label>
                    Tags
                    <input type="text" name="tags" placeholder="comma separated">
                </label>

                <button class="btn-primary" type="submit">Submit</button>
            </form>
        </div>
    </details>

    


    <section class="posts-section">
        <?php if (empty($posts)): ?>
            <p class="muted">No posts.</p>
        <?php else: ?>
            <?php foreach ($posts as $p): ?>
                <?php 
                    $pTags = $p["tags"] ? json_decode($p["tags"], true) : array();
                    if(!is_array($pTags)) $pTags = array();
                ?>
                <article 
                    class="post-card" 
                    data-status="<?= htmlspecialchars($p["status"]) ?>"
                    data-complexity="<?= htmlspecialchars($p["complexity"]) ?>"
                    data-solution="<?= $p["is_solution"] ? '1' : '0' ?>"
                    data-tags="<?= htmlspecialchars(json_encode($pTags)) ?>"
                >
                    <div class="post-header">
                        <div class="post-title-badges">
                            <h4><?= htmlspecialchars($p["title"]) ?></h4>
                            
                            <div class="post-badges">
                                <?php if($p["is_solution"]): ?>
                                    <span class="badge badge-solution">Solution</span>
                                <?php endif; ?>
                                <span class="badge badge-status" data-status="<?= htmlspecialchars($p["status"]) ?>">
                                    <?= ucfirst(str_replace('_', ' ', $p["status"])) ?>
                                </span>
                                <span class="badge badge-complexity badge-<?= htmlspecialchars($p["complexity"]) ?>">
                                    <?= ucfirst($p["complexity"]) ?>
                                </span>
                            </div>
                        </div>
                        
                        <?php if ($p["author_id"] == $uid || $userRole === "manager"): ?>
                            <div class="post-actions">
                                <a href="editPost.php?id=<?= $p["id"] ?>" class="btn-small btn-edit">
                                    Edit
                                </a>
                                <form method="post" action="deletePost.php" style="display:inline;">
                                    <input type="hidden" name="post_id" value="<?= $p["id"] ?>">
                                    <input type="hidden" name="topic_id" value="<?= $tID ?>">
                                    <button type="submit" class="btn-small btn-delete" onclick="return confirm('Delete?')">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>

                    <p><?= nl2br(htmlspecialchars($p["content"])) ?></p>

                    <?php if(!empty($pTags)): ?>
                        <div class="post-tags">
                            <?php 
                                $tagDisplay = '';
                                foreach($pTags as $tagVal): 
                                    $tagDisplay .= '<span class="tag-badge">' . htmlspecialchars($tagVal) . '</span>';
                                endforeach;
                                echo $tagDisplay;
                            ?>
                        </div>
                    <?php endif; ?>

                    <small class="meta">
                        by <?= htmlspecialchars($p["username"]) ?> 
                        on <?= date("M d, Y", strtotime($p["created_at"])) ?>
                        <?php if ($p["updated_at"] != $p["created_at"]): ?>
                            <span class="edited-note">(edited)</span>
                        <?php endif; ?>
                    </small>

                    <?php if (($p["author_id"] == $uid || $userRole === "manager") && $p["status"] !== "n/a"): ?>
                        <?php if(!$p["is_solution"]): ?>
                            <form method="post" style="display:inline; margin-top: 10px;">
                                <input type="hidden" name="mark_solution" value="1">
                                <input type="hidden" name="post_id" value="<?= $p["id"] ?>">
                                <button type="submit" class="btn-small btn-solution">Mark Solution</button>
                            </form>
                        <?php elseif($p["is_solution"]): ?>
                            <form method="post" style="display:inline; margin-top: 10px;">
                                <input type="hidden" name="mark_solution" value="1">
                                <input type="hidden" name="post_id" value="<?= $p["id"] ?>">
                                <button type="submit" class="btn-small btn-unmark-solution">Unmark</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>


</main>

<script src="forum.js"></script>

</body>
</html>