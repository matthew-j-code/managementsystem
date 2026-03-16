<?php
session_start();
require_once __DIR__ . "/../../include/authenticate.php";

requireLogin();

header("Content-Type: application/json; charset=utf-8");

$input = json_decode(file_get_contents("php://input"), true);

$title = trim($input["title"] ?? "");
$due = $input["due_date"] ?? null;
$listId = (int)($input["list_id"] ?? 0);
$boardId = (int)($input["board_id"] ?? 0);

if ($title === "" || $listId <= 0 || $boardId <= 0) {
  http_response_code(400);
  echo json_encode(["error" => "Missing fields"]);
  exit;
}

$userAccountId = getCurrentUserId();

$sql = "
  SELECT 1
  FROM boards b
  JOIN lists l ON l.board_id = b.board_id
  WHERE b.board_id = ? AND b.user_account_id = ? AND l.list_id = ?
  LIMIT 1
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iii", $boardId, $userAccountId, $listId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

if (!mysqli_fetch_assoc($res)) {
  http_response_code(403);
  echo json_encode(["error" => "Not allowed"]);
  exit;
}

$sql = "SELECT COALESCE(MAX(sort_order), 0) AS max_order FROM tasks WHERE list_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $listId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$maxRow = mysqli_fetch_assoc($res);
$sortOrder = (int)$maxRow["max_order"] + 10;

$sql = "
  INSERT INTO tasks (board_id, list_id, created_by_user_account_id, title, due_date, sort_order)
  VALUES (?, ?, ?, ?, ?, ?)
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iiissi", $boardId, $listId, $userAccountId, $title, $due, $sortOrder);
mysqli_stmt_execute($stmt);

echo json_encode([
  "task_id" => (int)mysqli_insert_id($conn),
  "sort_order" => $sortOrder
]);
