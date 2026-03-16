<?php
session_start();
require_once "../include/dbconnection.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!isset($conn) || !$conn) {
        die("DB connection not available. Check dbconnection.php");
    }

    $username = strtolower(trim($_POST["username"] ?? ""));
    $password = $_POST["password"] ?? "";

    $sql = "
        SELECT 
            ua.id AS user_id,
            ua.username,
            ua.password_hash,
            ua.is_active,
            e.id AS employee_id,
            e.role
        FROM user_accounts ua
        JOIN employees e ON e.id = ua.employee_id
        WHERE ua.username = ?
        LIMIT 1
    ";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        die("Prepare failed: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = $result ? mysqli_fetch_assoc($result) : null;

    mysqli_stmt_close($stmt);

    if (!$user || (int)$user["is_active"] !== 1) {
        $error = "Account has been deactivated please contact a manager.";
    } elseif (!password_verify($password, $user["password_hash"])) {
        $error = "Invalid username or password.";
    } else {
        session_regenerate_id(true);
        $_SESSION["user_id"]     = (int)$user["user_id"];
        $_SESSION["employee_id"] = (int)$user["employee_id"];
        $_SESSION["username"]    = $user["username"];
        $_SESSION["role"]        = $user["role"];

        if ($user["role"] === "manager") {
            header("Location: ../managerDashboard/managerDashboard.php");
        } else {
            header("Location: ../toDoList/toDoList.php");
        }
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make-It-All - Login</title>
    <link rel="stylesheet" href="loginPageStylesheet.css">
</head>
<body>
    <div class="login-container">
        <div class="company-header">
            <div class="logo-header">
                <img src="../images/logo.png" alt="Logo" class="company-logo">
                <h1 class="company-name">Make-It-All</h1>
                <img src="../images/logo.png" alt="Logo" class="company-logo">
            </div>
            <p class="company-tagline">Innovative Solutions for Everyone</p>
        </div>

        <h2>Welcome Back</h2>

        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-login">Login</button>
            <button id="createAccountBtn" type="button" class="btn btn-create">Register</button>
        </form>
    </div>

    <script src="createAccount.js"></script>
</body>
</html>
