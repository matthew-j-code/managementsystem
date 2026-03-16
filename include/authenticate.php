<?php
require_once "dbconnection.php";

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(["error" => "Unauthorized access"]);
        exit;
    }
}

function requireLoginPage(): void {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../loginPage/loginPage.php");
        exit;
    }
}

function getCurrentUserId() {
    return (int)($_SESSION['user_id'] ?? 0);
}

function getCurrentUsername() {
    return $_SESSION['username'] ?? null;
}


function getCurrentUserRole() {
    return $_SESSION["role"] ?? "employee";
}

?>

