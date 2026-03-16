<?php
session_start();

require_once "../include/dbconnection.php";

$error = "";
$success = "";
$allowedDomains = ['makeitall.com', 'makeitall.co.uk'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!isset($conn) || !$conn) {
        die("DB connection not available. Check dbconnection.php");
    }

    //collecting fields from form safely
    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $username = strtolower(trim($_POST["username"] ?? ""));
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    $hasLowerCase = preg_match('/[a-z]/', $password);
    $hasUpperCase = preg_match('/[A-Z]/', $password);
    $hasSpecialChar = preg_match('/[\W_]/', $password);
    $hasNumber = preg_match('/[0-9]/', $password);

    // Password validation
    if ($first_name === '' || $last_name === '') {
        $error = "First name and last name are required";
    }
    elseif ($username === '' || $password === '' || $email === '' || $confirmPassword === '') {
        $error = "Fields cannot be empty";
    }
    elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters";
    }
    elseif (!$hasLowerCase) {
        $error = "Password must have a lower case character";
    }
    elseif (!$hasUpperCase) {
        $error = "Password must have an upper case character";
    }
    elseif (!$hasNumber) {
        $error = "Password must have at least 1 number";
    }
    elseif (!$hasSpecialChar) {
        $error = "Password must have at least 1 special character";
    }
    elseif (strlen($password) > 50) {
        $error = "Password can't be more than 50 characters";
    }
    elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match";
    }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";
    }
    else {
        $emailParts = explode('@', $email);
        $emailDomain = end($emailParts);

        if (!in_array($emailDomain, $allowedDomains, true)) {
            $error = "Please use your company email address.";
        }
        else {
            // Check if email OR username already exists
            $checkSql = "SELECT ua.id
                         FROM user_accounts ua
                         LEFT JOIN employees e ON ua.employee_id = e.id
                         WHERE ua.username = ?
                            OR e.email = ?
                         LIMIT 1;";
            $stmt = mysqli_prepare($conn, $checkSql);

            if (!$stmt) {
                die("Prepare failed: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param($stmt, "ss", $username, $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) > 0) {
                $error = "An account with this email or username already exists.";
                mysqli_stmt_close($stmt);
            } else {
                mysqli_stmt_close($stmt);

                // start transaction: create both employee and account together with transaction
                mysqli_begin_transaction($conn);

                try {
                    // Create employee record
                    $insertEmpSql = "
                        INSERT INTO employees (first_name, last_name, email, role, job_title)
                        VALUES (?, ?, ?, 'employee', '')
                    ";
                    $stmtEmp = mysqli_prepare($conn, $insertEmpSql);

                    if (!$stmtEmp) {
                        throw new Exception("Employee prepare failed: " . mysqli_error($conn));
                    }

                    mysqli_stmt_bind_param($stmtEmp, "sss", $first_name, $last_name, $email);

                    if (!mysqli_stmt_execute($stmtEmp)) {
                        throw new Exception("Failed to create employee record");
                    }

                    // Get employee_id
                    $employee_id = mysqli_insert_id($conn);
                    mysqli_stmt_close($stmtEmp);

                    // Create user from employee
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                    $insertSql = "
                        INSERT INTO user_accounts (employee_id, username, password_hash, is_active)
                        VALUES (?, ?, ?, 1)
                    ";
                    $stmtInsert = mysqli_prepare($conn, $insertSql);

                    if (!$stmtInsert) {
                        throw new Exception("Account prepare failed: " . mysqli_error($conn));
                    }

                    mysqli_stmt_bind_param($stmtInsert, "iss", $employee_id, $username, $passwordHash);

                    if (!mysqli_stmt_execute($stmtInsert)) {
                        throw new Exception("Failed to create account");
                    }

                    $user_account_id = mysqli_insert_id($conn);
                    mysqli_stmt_close($stmtInsert);

                    // Commit transaction
                    mysqli_commit($conn);

                    //auto login user
                    session_regenerate_id(true);
                    $_SESSION["user_id"] = $user_account_id;
                    $_SESSION["employee_id"] = $employee_id;
                    $_SESSION["username"] = $username;
                    $_SESSION["role"] = "employee";

                    //$success = "Account created successfully! You can now log in.";
                    header("Location: ../forum/index.php");
                    exit;

                } catch (Exception $e) {
                    // Rollback if anything fails
                    mysqli_rollback($conn);
                    $error = "Failed to create account. Please try again: " . $e->getMessage();
                    // Error debugging
                    error_log("Registration error: " . $e->getMessage());
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make-It-All - Create Account</title>
    <link rel="stylesheet" href="createAccountPageStyleSheet.css">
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

    <h2>Create Your Account</h2>

    <form method="POST" action="">
        <!-- added first and last name fields, and sustaining fields if validation rejects-->
        <div class="form-group">
            <label for="first_name">First Name</label>
            <input type="text" name="first_name" id="first_name"
                   value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="last_name">Last Name</label>
            <input type="text" name="last_name" id="last_name"
                   value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" name="username" id="username"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                   aria-describedby="usernameHelp" required>
            <small id="usernameHelp">
              First letter of first name with full surname. E.g dhamilton, hpetersen
            </small>
        </div>

        <div class="form-group">
            <label for="email">Company Email</label>
            <input type="email" id="email" name="email"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" name="password" id="password" aria-describedby="passwordHelp" required>
            <small id="passwordHelp">
              Must contain: lowercase, uppercase, a special character and a number. Minimum length of 8 characters
            </small>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php elseif (!empty($success)): ?>
            <div class="info"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <button type="submit" class="btn btn-login">Create Account</button>
        <button type="button" class="btn btn-create" onclick="window.location.href='../loginPage/loginPage.php'">
            Back to Login
        </button>
    </form>
</div>
</body>
</html>