<?php
require_once "managerAuth.php";
header("Content-Type: application/json; charset=utf-8");

$projects = [];
$sql = "
  SELECT project_id, title, description, due_date
  FROM manager_projects
  WHERE created_by_user_account_id = ? AND status <> 'archived'
  ORDER BY (due_date IS NULL) ASC, due_date ASC, project_id DESC
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $userAccountId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) $projects[] = $r;

$tasks = [];
$sql = "
  SELECT
    t.manager_task_id AS task_id,
    t.assigned_to_employee_id AS employee_id,
    COALESCE(ua_emp.username, CONCAT('Employee ', e.id)) AS employee_name,
    t.task_name,
    t.task_description,
    t.due_date,
    t.project_id,
    t.status,
    CASE WHEN t.status = 'done' THEN 1 ELSE 0 END AS is_completed
  FROM manager_employee_tasks t
  JOIN employees e ON e.id = t.assigned_to_employee_id
  LEFT JOIN user_accounts ua_emp ON ua_emp.employee_id = e.id
  WHERE t.created_by_user_account_id = ? AND t.status <> 'archived'
  ORDER BY (t.due_date IS NULL) ASC, t.due_date ASC, t.manager_task_id DESC
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $userAccountId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) $tasks[] = $r;

$employees = [];
$sql = "
  SELECT
    e.id AS employee_id,
    COALESCE(ua_emp.username, CONCAT('Employee ', e.id)) AS employee_name,
    COUNT(t.manager_task_id) AS task_count,
    SUM(
      CASE
        WHEN t.status = 'open'
         AND t.due_date IS NOT NULL
         AND t.due_date < CURDATE()
        THEN 1 ELSE 0
      END
    ) AS overdue_count
  FROM (
    SELECT DISTINCT pm.employee_id
    FROM manager_project_members pm
    JOIN manager_projects p ON p.project_id = pm.project_id
    WHERE p.created_by_user_account_id = ? AND p.status <> 'archived'
  ) pe
  JOIN employees e ON e.id = pe.employee_id
  LEFT JOIN user_accounts ua_emp ON ua_emp.employee_id = e.id
  LEFT JOIN manager_employee_tasks t
    ON t.assigned_to_employee_id = e.id
   AND t.created_by_user_account_id = ?
   AND t.status <> 'archived'
  GROUP BY e.id, employee_name
  ORDER BY e.id ASC
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $userAccountId, $userAccountId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) $employees[] = $r;

$employeeOptions = [];
$sql = "
  SELECT e.id AS employee_id,
         COALESCE(ua_emp.username, CONCAT('Employee ', e.id)) AS employee_name
  FROM employees e
  LEFT JOIN user_accounts ua_emp ON ua_emp.employee_id = e.id
  ORDER BY e.id ASC
";
$res = mysqli_query($conn, $sql);
while ($r = mysqli_fetch_assoc($res)) $employeeOptions[] = $r;

echo json_encode([
  "tasks" => $tasks,
  "projects" => $projects,
  "employees" => $employees,
  "employee_options" => $employeeOptions
]);
