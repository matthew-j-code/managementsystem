<?php
session_start();
require_once __DIR__ . "/../../include/authenticate.php";
requireLogin();
header("Content-Type: application/json; charset=utf-8");

$userAccountId = getCurrentUserId();

$sql = "SELECT board_id FROM boards WHERE user_account_id = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $userAccountId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);

if ($row) {
  $boardId = (int)$row["board_id"];
} else {
  $sql = "INSERT INTO boards (user_account_id, name) VALUES (?, 'My Board')";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $userAccountId);
  mysqli_stmt_execute($stmt);
  $boardId = (int)mysqli_insert_id($conn);
}

$sql = "SELECT list_id FROM lists WHERE board_id = ? AND is_inbox = 1 LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $boardId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);

if ($row) {
  $inboxListId = (int)$row["list_id"];
} else {
  $sql = "INSERT INTO lists (board_id, title, sort_order, is_inbox) VALUES (?, 'Inbox', 0, 1)";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $boardId);
  mysqli_stmt_execute($stmt);
  $inboxListId = (int)mysqli_insert_id($conn);
}

echo json_encode([
  "board_id" => $boardId,
  "inbox_list_id" => $inboxListId
]);
