<?php
session_start();

if (!isset($_SESSION['role'])) {
    header("Location: ../loginPage/loginPage.php");
    exit;
}

switch ($_SESSION['role']) {
    case 'Manager':
        header("Location: ../managerDashboard/managerDashboard.php");
        break;
    case 'Employee':
        header("Location: ../toDoList/toDoList.php");
        break;
    default:
        header("Location: ../loginPage/loginPage.php");
}
exit;
?>