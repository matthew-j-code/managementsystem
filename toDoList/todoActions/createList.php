<?php
session_start();
require_once __DIR__ . "/../../include/authenticate.php";
requireLogin();
header("Content-Type: application/json; charset=utf-8");

$input = json_decode(file_get_contents("php://input"), true);
$title = trim($input["title"] ?? "");
$boardId = (int)($input["board_id"] ?? 0);

if ($title === "" || $boardId <= 0) {
  http_response_code(400);
  echo json_encode(["error" => "Missing fields"]);
  exit;
}

$userAccountId = (int)$_SESSION["user_id"];

$sql = "SELECT 1 FROM boards WHERE board_id = ? AND user_account_id = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $boardId, $userAccountId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if (!mysqli_fetch_assoc($res)) {
  http_response_code(403);
  echo json_encode(["error" => "Not allowed"]);
  exit;
}

$sql = "SELECT COALESCE(MAX(sort_order), 0) AS max_order FROM lists WHERE board_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $boardId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);
$sortOrder = (int)$row["max_order"] + 10;

$sql = "INSERT INTO lists (board_id, title, sort_order, is_inbox) VALUES (?, ?, ?, NULL)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "isi", $boardId, $title, $sortOrder);
mysqli_stmt_execute($stmt);

echo json_encode([
  "list_id" => (int)mysqli_insert_id($conn),
  "sort_order" => $sortOrder
]);
