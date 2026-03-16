<?php
session_start();
require_once __DIR__ . "/../include/authenticate.php";
requireLoginPage();

?>

<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Make-It-All - Employee ToDo-List</title>
  <link rel="stylesheet" href="todoListStylesheet.css"/>
</head>

<body>
  <header class="heading">
    <img src="../images/logo.png" alt="Logo" class="company-logo" />
    <div class="pageTitle">
      <?= getcurrentUsername() ?>'s to-do List
    </div>
    <button class="toForumsButton" type="button" onclick="window.location.href='../forum/index.php'">To Forums</button>
  </header>

  <main class="mainContainer">
    <aside class="sidebar">
      <div class="panelHeader">
        <h2>Inbox</h2>
      </div>
      <button class="createTask" type="button" id="createTaskButton">
        <span>Create a task</span>
      </button>

      <form id="addTaskForm" hidden>
        <div class="taskContentsInput">
          <textarea id="taskTextInput" class="taskTextInput" placeholder="Enter the details of your task" required></textarea>

          <label for="dueDate" class="fieldLabel">Task due date</label>
          <input type="date" id="dueDate" name="dueDate" required />
        </div>

        <button class="addTask" type="button" id="addTaskButton">
          <span>Add Task</span>
        </button>
      </form>

      <div class="inboxArea">
        <ul class="taskList" id="inboxTaskList"></ul>
      </div>
    </aside>

    <section class="board">
      <div class="boardHeader">
        <h2>Boards</h2>
        <button class="createList" type="button" id="createListButton">
          <span>Create List</span>
        </button>
      </div>

      <div class="organiserContainer" id="listsContainer"></div>
    </section>
  </main>

  <script src="todoListScript.js"></script>
</body>
</html>
