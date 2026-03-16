<?php
session_start();
require_once __DIR__ . "/../../include/authenticate.php";
requireLogin();
header("Content-Type: application/json; charset=utf-8");

$userAccountId = (int)$_SESSION["user_id"];

$sql = "SELECT board_id FROM boards WHERE user_account_id = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $userAccountId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$board = mysqli_fetch_assoc($res);

if (!$board) {
  echo json_encode(["board_id" => null, "lists" => [], "tasks" => []]);
  exit;
}

$boardId = (int)$board["board_id"];

$sql = "SELECT list_id, title, sort_order, is_inbox
        FROM lists
        WHERE board_id = ?
        ORDER BY is_inbox DESC, sort_order ASC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $boardId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$lists = [];
while ($row = mysqli_fetch_assoc($res)) {
  $lists[] = $row;
}

$sql = "SELECT task_id, list_id, title, due_date, status, sort_order
        FROM tasks
        WHERE board_id = ? AND status <> 'archived'
        ORDER BY list_id ASC, sort_order ASC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $boardId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$tasks = [];
while ($row = mysqli_fetch_assoc($res)) {
  $tasks[] = $row;
}

echo json_encode([
  "board_id" => $boardId,
  "lists" => $lists,
  "tasks" => $tasks
]);
