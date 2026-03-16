<?php
require_once "managerAuth.php";
header("Content-Type: application/json; charset=utf-8");

$input = json_decode(file_get_contents("php://input"), true) ?: [];
$taskId = (int)($input["task_id"] ?? 0);

if ($taskId <= 0) {
  http_response_code(400);
  echo json_encode(["error" => "task_id required"]);
  exit;
}

$sql = "
  UPDATE manager_employee_tasks
  SET status = 'archived'
  WHERE manager_task_id = ?
    AND created_by_user_account_id = ?
    AND status <> 'archived'
  LIMIT 1
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $taskId, $userAccountId);
mysqli_stmt_execute($stmt);

echo json_encode(["ok" => true]);
