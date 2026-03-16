<?php
require_once "managerAuth.php";

$input = json_decode(file_get_contents("php://input"), true);

$employeeId = (int)($input["employee_id"] ?? 0);
$name = trim($input["task_name"] ?? "");
$desc = trim($input["task_description"] ?? "");
$due = $input["due_date"] ?? null;

$projectId = isset($input["project_id"]) && $input["project_id"] !== ""
  ? (int)$input["project_id"]
  : null;

if ($employeeId <= 0 || $name === "") {
  http_response_code(400);
  echo json_encode(["error" => "employee_id and task_name required"]);
  exit;
}

$chk = mysqli_prepare($conn, "SELECT 1 FROM employees WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($chk, "i", $employeeId);
mysqli_stmt_execute($chk);
$res = mysqli_stmt_get_result($chk);
if (!mysqli_fetch_assoc($res)) {
  http_response_code(400);
  echo json_encode(["error" => "Invalid employee_id"]);
  exit;
}

if ($projectId !== null) {
  $chk2 = mysqli_prepare($conn, "SELECT 1 FROM manager_projects WHERE project_id=? AND status<>'archived' LIMIT 1");
  mysqli_stmt_bind_param($chk2, "i", $projectId);
  mysqli_stmt_execute($chk2);
  $res2 = mysqli_stmt_get_result($chk2);
  if (!mysqli_fetch_assoc($res2)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid project_id"]);
    exit;
  }
}

$sql = "
  INSERT INTO manager_employee_tasks
    (assigned_to_employee_id, created_by_user_account_id, project_id, task_name, task_description, due_date)
  VALUES
    (?, ?, ?, ?, ?, ?)
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iiisss", $employeeId, $userAccountId, $projectId, $name, $desc, $due);
mysqli_stmt_execute($stmt);

if ($projectId !== null) {
  $sql = "INSERT IGNORE INTO manager_project_members (project_id, employee_id) VALUES (?, ?)";
  $stmt2 = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt2, "ii", $projectId, $employeeId);
  mysqli_stmt_execute($stmt2);
}

echo json_encode(["manager_task_id" => (int)mysqli_insert_id($conn)]);
