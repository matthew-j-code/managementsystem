<?php
$dbHost = "localhost";
$dbName = "group_coursework";
$dbUser = "team007";
$dbPass = "rdVrcgjW3nhpvAKhsNaR";

$conn = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}



function dbQuery($conn, $sql, $types = "", $params = []) {
    $stmt = mysqli_prepare($conn, $sql);

    if($types !== ""){
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}
?>