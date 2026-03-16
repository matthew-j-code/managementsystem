<?php
require_once "managerAuth.php";

$input = json_decode(file_get_contents("php://input"), true);
$title = trim($input["title"] ?? "");
$description = trim($input["description"] ?? "");
$due = $input["due_date"] ?? null;

if ($title === "") {
  http_response_code(400);
  echo json_encode(["error" => "Project title required"]);
  exit;
}

$sql = "INSERT INTO manager_projects (created_by_user_account_id, title, description, due_date)
        VALUES (?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "isss", $userAccountId, $title, $description, $due);
mysqli_stmt_execute($stmt);

echo json_encode(["project_id" => (int)mysqli_insert_id($conn)]);
