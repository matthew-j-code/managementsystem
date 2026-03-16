<?php
require_once "managerAuth.php";
header("Content-Type: application/json; charset=utf-8");

$input = json_decode(file_get_contents("php://input"), true) ?: [];

$taskId = (int)($input["task_id"] ?? 0);
$employeeId = (int)($input["employee_id"] ?? 0);
$name = trim($input["task_name"] ?? "");
$desc = trim($input["task_description"] ?? "");
$due = $input["due_date"] ?? "";
$projectId = (isset($input["project_id"]) && $input["project_id"] !== "") ? (int)$input["project_id"] : 0;

if ($taskId <= 0 || $employeeId <= 0 || $name === "") {
  http_response_code(400);
  echo json_encode(["error" => "task_id, employee_id and task_name required"]);
  exit;
}

/*check task belongs to this manager */
$chkTask = mysqli_prepare($conn, "
  SELECT 1
  FROM manager_employee_tasks
  WHERE manager_task_id = ? AND created_by_user_account_id = ? AND status <> 'archived'
  LIMIT 1
");
mysqli_stmt_bind_param($chkTask, "ii", $taskId, $userAccountId);
mysqli_stmt_execute($chkTask);
$res = mysqli_stmt_get_result($chkTask);
if (!mysqli_fetch_assoc($res)) {
  http_response_code(404);
  echo json_encode(["error" => "Task not found"]);
  exit;
}

/*check employee exists */
$chkEmp = mysqli_prepare($conn, "SELECT 1 FROM employees WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($chkEmp, "i", $employeeId);
mysqli_stmt_execute($chkEmp);
$res2 = mysqli_stmt_get_result($chkEmp);
if (!mysqli_fetch_assoc($res2)) {
  http_response_code(400);
  echo json_encode(["error" => "Invalid employee_id"]);
  exit;
}

if ($projectId !== 0) {
    $chkProj = mysqli_prepare($conn, "
        SELECT 1
        FROM manager_projects
        WHERE project_id = ? AND created_by_user_account_id = ? AND status <> 'archived'
        LIMIT 1
    ");
    mysqli_stmt_bind_param($chkProj, "ii", $projectId, $userAccountId);
    mysqli_stmt_execute($chkProj);
    $res3 = mysqli_stmt_get_result($chkProj);
    if (!mysqli_fetch_assoc($res3)) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid project_id"]);
        exit;
    }
}

/* due date validtion */
$dueParam = "";
if ($due !== null && $due !== "") {
    $tomorrow = date("Y-m-d", strtotime("+1 day"));
    if ($due < $tomorrow) {
        http_response_code(400);
        echo json_encode(["error" => "Due date must be after today"]);
        exit;
    }
    $dueParam = $due;
}

$sql = "
    UPDATE manager_employee_tasks
    SET
        assigned_to_employee_id = ?,
        project_id = NULLIF(?, 0),
        task_name = ?,
        task_description = NULLIF(?, ''),
        due_date = NULLIF(?, '')
    WHERE manager_task_id = ?
        AND created_by_user_account_id = ?
        AND status <> 'archived'
    LIMIT 1
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param(
    $stmt,
    "iisssii",
    $employeeId,
    $projectId,
    $name,
    $desc,
    $dueParam,
    $taskId,
    $userAccountId
);
mysqli_stmt_execute($stmt);

if ($projectId !== 0) {
    $sql2 = "INSERT IGNORE INTO manager_project_members (project_id, employee_id) VALUES (?, ?)";
    $stmt2 = mysqli_prepare($conn, $sql2);
    mysqli_stmt_bind_param($stmt2, "ii", $projectId, $employeeId);
    mysqli_stmt_execute($stmt2);
}

echo json_encode(["ok" => true]);
