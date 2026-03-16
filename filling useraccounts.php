<?php
    $dbHost = "localhost";
    $dbName = "group_coursework";
    $dbUser = "team007";
    $dbPass = "rdVrcgjW3nhpvAKhsNaR";

    $conn = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);
    $defaultRole = "Employee";

    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }

    //Get employees from database
    $sql = "SELECT id, first_name, last_name FROM employees";
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        die("Employee query failed: " . mysqli_error($conn));
    }

    // Insert statement
    $insertSql = "INSERT INTO user_accounts (employee_id, username, password_hash, is_active, created_at, role)
                VALUES (?, ?, ?, 1, NOW(), ?)";

    $stmt = mysqli_prepare($conn, $insertSql);

    if (!$stmt) {
        die("Prepare failed: " . mysqli_error($conn));
    }

    //duplicate check
    $checkSql = "SELECT 1 FROM user_accounts WHERE employee_id = ? LIMIT 1";
    $checkStmt = mysqli_prepare($conn, $checkSql);

    $inserted = 0;
    $skipped = 0;

    while ($row = mysqli_fetch_assoc($result)) {

        $employeeId = (int)$row["id"];
        $firstName = trim($row["first_name"]);
        $lastName  = trim($row["last_name"]);

        // Skip if missing name
        if ($firstName === "" || $lastName === "") {
            $skipped++;
            continue;
        }

        // Username: first initial + surname (lowercase)
        $firstInitial = strtolower(substr($firstName, 0, 1));
        $surnameLower = strtolower($lastName);
        $username = $firstInitial . $surnameLower;

        // Password: Surname + @ + 123 : added security based on password rule set
        $plainPassword = $lastName . "@" . "123";

        // Hash before storing
        $passwordHash = password_hash($plainPassword, PASSWORD_DEFAULT);

        // Check if it already exists
        mysqli_stmt_bind_param($checkStmt, "i", $employeeId);
        mysqli_stmt_execute($checkStmt);
        mysqli_stmt_store_result($checkStmt);

        if (mysqli_stmt_num_rows($checkStmt) > 0) {
            $skipped++;
            continue;
        }

        // Insert into user_accounts
        mysqli_stmt_bind_param($stmt, "isss", $employeeId, $username, $passwordHash, $defaultRole);

        if (mysqli_stmt_execute($stmt)) {
            $inserted++;
            echo "Created account for Employee ID {$employeeId}: username={$username}, password={$plainPassword}\n";
        } else {
            echo "Insert failed for employee ID {$employeeId}: " . mysqli_stmt_error($stmt) . "\n";
            $skipped++;
        }
    }

    mysqli_stmt_close($stmt);
    mysqli_stmt_close($checkStmt);
    mysqli_close($conn);

    echo "\nDONE.\nInserted: $inserted\nSkipped: $skipped\n";

?>