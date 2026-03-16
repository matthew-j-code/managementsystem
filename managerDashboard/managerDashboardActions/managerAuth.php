<?php
require_once "../../include/dbconnection.php";
session_start();

header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION["user_id"])) {
  http_response_code(401);
  echo json_encode(["error" => "Not logged in"]);
  exit;
}

$userAccountId = (int)$_SESSION["user_id"];

$sql = "
  SELECT e.role
  FROM user_accounts ua
  JOIN employees e ON e.id = ua.employee_id
  WHERE ua.id = ?
  LIMIT 1
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $userAccountId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);

if (!$row || strtolower($row["role"]) !== "manager") {
  http_response_code(403);
  echo json_encode(["error" => "Manager access required"]);
  exit;
}
