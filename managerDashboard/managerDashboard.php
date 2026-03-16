<?php
session_start();
require_once __DIR__ . "/../include/authenticate.php";
requireLoginPage();

$username = htmlspecialchars($_SESSION["username"] ?? "User");
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manager Dashboard</title>
  <link rel="stylesheet" href="managerDashboardStylesheet.css">
</head>

<body>
    <header class="heading">
        <div class="brand">
        <img src="../images/logo.png" alt="Make-It-All logo" class="company-logo" />
        <div class="brandName">Make-It-All</div>
        </div>

        <div class="pageTitle">
        <?= $username ?>'s manager dashboard
        </div>

        <div class="headerActions">
        <button class="toForumsButton" type="button" onclick="window.location.href='../forum/index.php'">
            To Forums
        </button>

        <form action="../logout.php" method="post">
            <button type="submit" class="btn-logout">Logout</button>
        </form>
        </div>
    </header>

    <main class="mainBody">
        <section class="leftSide" aria-label="Employee tasks">
        <div class="panel">
            <div class="panelHeader">
            <h2>Employee Tasks</h2>
            </div>

            <div class="filters taskTableFilters">
            <label for="taskSearch">
                Search (name/task/desc)
                <input id="taskSearch" type="text" placeholder="Type to filter…" />
            </label>

            <label for="taskIsOverdue" class="checkboxLabel">
                <input id="taskIsOverdue" type="checkbox" />
                Display only overdue
            </label>

            <label for="taskDueBefore">
                Due on / before
                <input id="taskDueBefore" type="date" />
            </label>

            <label for="taskIsUncompleted" class="checkboxLabel">
                <input id="taskIsUncompleted" type="checkbox" />
                Uncompleted only
            </label>

            </div>

            <div class="table-wrap" role="region" aria-label="Scrollable tasks table" tabindex="0">
            <table id="tasksTable">
                <thead>
                <tr>
                    <th scope="col">Employee ID</th>
                    <th scope="col">Employee Name</th>
                    <th scope="col">Task Name</th>
                    <th scope="col">Task Description</th>
                    <th scope="col">Due Date</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
                </thead>
                <tbody id="taskTBody">
                <!-- table contents here -->
                </tbody>
            </table>
            </div>

            <div class="creationButtons">
            <button id="createTaskButton" class="primaryBtn" type="button">
                + Create Task
            </button>

            <button id="createProjectButton" class="secondaryBtn" type="button">
                + Create Project
            </button>
            </div>
        </div>
        </section>
        <aside class="rightSide" aria-label="Projects and employees">
        <div class="panel">
            <div class="panelHeader">
            <h2>Projects</h2>
            </div>

            <div class="filters projectsTableFilters">
            <label for="projectDueOrder">
                Due date order
                <select id="projectDueOrder">
                <option value="">No order</option>
                <option value="asc">Due earliest → latest</option>
                <option value="desc">Due latest → earliest</option>
                </select>
            </label>

            <label for="projectSearch">
                Search (title/description)
                <input id="projectSearch" type="text" placeholder="Type to filter…" />
            </label>
            </div>

            <div class="table-wrap" role="region" aria-label="Scrollable projects table" tabindex="0">
            <table id="projectTable">
                <thead>
                <tr>
                    <th scope="col">Project Title</th>
                    <th scope="col">Project Description</th>
                    <th scope="col">Due Date</th>
                </tr>
                </thead>
                <tbody id="projectTBody">
                <!-- table contents here -->
                </tbody>
            </table>
            </div>
        </div>

        <div class="panel">
            <div class="panelHeader">
            <h2>Employees</h2>
            </div>

            <div class="filters employeeTableFilters">
            <label for="employeeSearch">
                Search (id/name)
                <input id="employeeSearch" type="text" placeholder="Type to filter…" />
            </label>

            <label for="employeeTableSort">
                Sort by
                <select id="employeeTableSort">
                <option value="">No sort</option>
                <option value="most_tasks">Most tasks</option>
                <option value="least_tasks">Least tasks</option>
                <option value="most_overdue">Most overdue tasks</option>
                <option value="least_overdue">Least overdue tasks</option>
                </select>
            </label>
            </div>

            <div class="table-wrap" role="region" aria-label="Scrollable employees table" tabindex="0">
            <table id="employeeTable">
                <thead>
                <tr>
                    <th scope="col">Employee ID</th>
                    <th scope="col">Employee Name</th>
                    <th scope="col">Number of tasks</th>
                    <th scope="col">Tasks overdue</th>
                </tr>
                </thead>
                <tbody id="employeeTBody">
                <!-- table contents here -->
                </tbody>
            </table>
            </div>
        </div>
        </aside>
    </main>

    <div id="modalOverlay" class="modalOverlay" hidden></div>

    <div id="projectModal" class="modal" hidden role="dialog" aria-modal="true" aria-labelledby="projectModalTitle">
        <div class="modalHeader">
        <h3 id="projectModalTitle">Create Project</h3>
        <button type="button" class="iconBtn" id="closeProjectModal" aria-label="Close">✕</button>
        </div>

        <form id="projectForm" class="modalBody">
        <label class="field">
            <span>Project title</span>
            <input id="projectTitle" type="text" required maxlength="200" />
        </label>

        <label class="field">
            <span>Project description</span>
            <textarea id="projectDescription" rows="4"></textarea>
        </label>

        <label class="field">
            <span>Due date (optional)</span>
            <input id="projectDueDate" type="date" />
            <small class="hint">Only dates after today are allowed.</small>
        </label>

        <div class="modalActions">
            <button type="button" class="btnTertiary" id="cancelProject">Cancel</button>
            <button type="submit" class="btnPrimary">Create Project</button>
        </div>
        </form>
    </div>

    <div id="taskModal" class="modal" hidden role="dialog" aria-modal="true" aria-labelledby="taskModalTitle">
        <div class="modalHeader">
        <h3 id="taskModalTitle">Create Task</h3>
        <button type="button" class="iconBtn" id="closeTaskModal" aria-label="Close">X</button>
        </div>

        <form id="taskForm" class="modalBody">
        <label class="field">
            <span>Assign to employee</span>
            <select id="taskEmployee" required></select>
        </label>

        <label class="field">
            <span>Task name</span>
            <input id="taskName" type="text" required maxlength="200" />
        </label>

        <label class="field">
            <span>Task description</span>
            <textarea id="taskDescription" rows="4"></textarea>
        </label>

        <label class="field">
            <span>Due date (optional)</span>
            <input id="taskDueDate" type="date" />
        </label>

        <label class="field">
            <span>Link to project (optional)</span>
            <select id="taskProject">
            <option value="">No project</option>
            </select>
        </label>

        <div class="modalActions">
            <button type="button" class="btnTertiary" id="cancelTask">Cancel</button>
            <button type="submit" class="btnPrimary">Create Task</button>
        </div>
        </form>
    </div>

    <script src="managerDashboardScript.js"></script>
</body>
</html>

