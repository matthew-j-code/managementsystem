<?php
session_start();
require_once __DIR__ . "/../../include/authenticate.php";
requireLogin();

$input = json_decode(file_get_contents("php://input"), true);
$listId = (int)($input["list_id"] ?? 0);

if ($listId <= 0) {
  http_response_code(400);
  echo json_encode(["error" => "Missing list_id"]);
  exit;
}

$userAccountId = (int)$_SESSION["user_id"];

$sql = "
  SELECT l.is_inbox
  FROM lists l
  JOIN boards b ON b.board_id = l.board_id
  WHERE l.list_id = ? AND b.user_account_id = ?
  LIMIT 1
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $listId, $userAccountId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);

if (!$row) {
  http_response_code(403);
  echo json_encode(["error" => "Not allowed"]);
  exit;
}

if ((int)$row["is_inbox"] === 1) {
  http_response_code(400);
  echo json_encode(["error" => "Cannot delete inbox list"]);
  exit;
}

$sql = "DELETE FROM lists WHERE list_id = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $listId);
mysqli_stmt_execute($stmt);

echo json_encode(["ok" => true]);
