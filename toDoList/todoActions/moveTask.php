<?php
session_start();
require_once __DIR__ . "/../../include/authenticate.php";
requireLogin();

header("Content-Type: application/json; charset=utf-8");

$input = json_decode(file_get_contents("php://input"), true);

$taskId = (int)($input["task_id"] ?? 0);
$newListId = (int)($input["new_list_id"] ?? 0);
$sortOrder = (int)($input["sort_order"] ?? 0);

if ($taskId <= 0 || $newListId <= 0 || $sortOrder <= 0) {
  http_response_code(400);
  echo json_encode(["error" => "Missing fields"]);
  exit;
}

$userAccountId = getCurrentUserId();

$sql = "
  SELECT t.board_id
  FROM tasks t
  JOIN boards b ON b.board_id = t.board_id
  WHERE t.task_id = ? AND b.user_account_id = ?
  LIMIT 1
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $taskId, $userAccountId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);

if (!$row) {
  http_response_code(403);
  echo json_encode(["error" => "Not allowed"]);
  exit;
}
$boardId = (int)$row["board_id"];

$sql = "SELECT 1 FROM lists WHERE list_id = ? AND board_id = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $newListId, $boardId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

if (!mysqli_fetch_assoc($res)) {
  http_response_code(403);
  echo json_encode(["error" => "Invalid list"]);
  exit;
}

$sql = "UPDATE tasks SET list_id = ?, sort_order = ? WHERE task_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iii", $newListId, $sortOrder, $taskId);
mysqli_stmt_execute($stmt);

echo json_encode(["ok" => true]);
