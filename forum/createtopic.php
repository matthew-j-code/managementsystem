<?php
session_start();

require_once "../include/dbconnection.php";
require_once "../include/authenticate.php";

requireLoginPage();

$userId = getCurrentUserId();
$error = "";
$username = getCurrentUsername();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category = $_POST["category"] ?? "";
    $isRestricted = isset($_POST["is_restricted"]) ? 1 : 0;

    if ($title === "" || $description === "" || $category === "") {
        $error = "All fields are required.";
    } else {

        dbQuery(
            $conn,
            "INSERT INTO topics (
                title,
                description,
                category,
                created_by,
                created_at,
                is_restricted,
                views
            ) VALUES (?, ?, ?, ?, NOW(), ?, 0)",
            "sssii",
            [$title, $description, $category, $userId, $isRestricted]
        );

        $topicId = mysqli_insert_id($conn);

        if ($isRestricted) {
            dbQuery(
                $conn,
                "INSERT INTO topic_access (topic_id, user_id)
                 VALUES (?, ?)",
                "ii",
                [$topicId, $userId]
            );
        }

        header("Location: index.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create New Topic</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="createtopic.css">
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

    <a class="btn-secondary" href="index.php">← Back to Topics</a>

    <section class="form-card">
        <h2>Create New Topic</h2>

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
                    value="<?= htmlspecialchars($_POST["title"] ?? "") ?>">
            </label>

            <fieldset class="radio-group">
                <legend>Category</legend>

                <label>
                    <input
                        type="radio"
                        name="category"
                        value="technical"
                        <?= (($_POST["category"] ?? "") === "technical") ? "checked" : "" ?>>
                    Technical
                </label>

                <label>
                    <input
                        type="radio"
                        name="category"
                        value="non-technical"
                        <?= (($_POST["category"] ?? "") === "non-technical") ? "checked" : "" ?>>
                    Non-Technical
                </label>
            </fieldset>

            <label class="checkbox">
                <input
                    type="checkbox"
                    name="is_restricted"
                    <?= isset($_POST["is_restricted"]) ? "checked" : "" ?>>
                Restrict this topic to selected users
            </label>

            <label>
                Description
                <textarea
                    name="description"
                    rows="4"
                    required><?= htmlspecialchars($_POST["description"] ?? "") ?></textarea>
            </label>

            <div class="form-actions">
                <button class="btn-primary" type="submit">
                    Create Topic
                </button>
                <button class="btn-secondary" type="reset">
                    Reset
                </button>
            </div>

        </form>
    </section>

</main>

</body>
</html>