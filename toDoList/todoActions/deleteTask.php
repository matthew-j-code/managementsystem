<?php
session_start();
require_once __DIR__ . "/../../include/authenticate.php";
requireLogin();

$input = json_decode(file_get_contents("php://input"), true);
$taskId = (int)($input["task_id"] ?? 0);

if ($taskId <= 0) {
  http_response_code(400);
  echo json_encode(["error" => "Missing task_id"]);
  exit;
}

$userAccountId = (int)$_SESSION["user_id"];

$sql = "
  SELECT 1
  FROM tasks t
  JOIN boards b ON b.board_id = t.board_id
  WHERE t.task_id = ? AND b.user_account_id = ?
  LIMIT 1
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $taskId, $userAccountId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

if (!mysqli_fetch_assoc($res)) {
  http_response_code(403);
  echo json_encode(["error" => "Not allowed"]);
  exit;
}

$sql = "DELETE FROM tasks WHERE task_id = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $taskId);
mysqli_stmt_execute($stmt);

echo json_encode(["ok" => true]);
