document.addEventListener("DOMContentLoaded", () => {

  const createTaskButton = document.getElementById("createTaskButton");
  const addTaskForm = document.getElementById("addTaskForm");
  const addTaskButton = document.getElementById("addTaskButton");
  const taskTextInput = document.getElementById("taskTextInput");
  const dueDateInput = document.getElementById("dueDate");
  const inboxTaskList = document.getElementById("inboxTaskList");

  const createListButton = document.getElementById("createListButton");
  const listsContainer = document.getElementById("listsContainer");

  let nextTaskId = 1;

  let boardId = null;
  let inboxListDbId = null;

  let initDone = false;

  //load from database or create one if not in database
  (async function initFromDb() {
    try {
      const res = await fetch("todoActions/loadBoard.php", { credentials: "same-origin" });
      const data = await res.json();

      //create new board
      if (!data.board_id) {
        const res2 = await fetch("todoActions/getOrCreateBoard.php", { credentials: "same-origin" });
        const data2 = await res2.json();
        boardId = data2.board_id;
        inboxListDbId = data2.inbox_list_id;

        inboxTaskList.dataset.listDbId = String(inboxListDbId);

        inboxTaskList.innerHTML = "";
        listsContainer.innerHTML = "";

        initDone = true;
        return;
      } else {
        boardId = Number(data.board_id);
      }

      inboxTaskList.innerHTML = "";
      listsContainer.innerHTML = "";

      const listIdToUl = new Map();

      for (const l of (data.lists || [])) {
        const listId = Number(l.list_id);

        if (Number(l.is_inbox) === 1) {
          inboxListDbId = listId;
          inboxTaskList.dataset.listDbId = String(listId);
          listIdToUl.set(listId, inboxTaskList);
        } else {
          const listEl = createBoardList(l.title, Number(l.list_id));
          const ul = listEl.querySelector("ul.taskList");

          listsContainer.appendChild(listEl);
          listIdToUl.set(listId, ul);
        }
      }

      if (!inboxListDbId) {
        const res2 = await fetch("todoActions/getOrCreateBoard.php", { credentials: "same-origin" });
        const data2 = await res2.json();
        boardId = data2.board_id;
        inboxListDbId = data2.inbox_list_id;
        inboxTaskList.dataset.listDbId = String(inboxListDbId);
        listIdToUl.set(inboxListDbId, inboxTaskList);
      }

      for (const t of (data.tasks || [])) {
        const targetUl = listIdToUl.get(Number(t.list_id)) || inboxTaskList;
        const card = createTaskCard(t.title, t.due_date || "");
        card.dataset.dbId = String(t.task_id);
        targetUl.appendChild(card);
      }

      initDone = true;
    } catch (err) {
      console.error("Init failed:", err);
      initDone = true;
    }
  })();

  if (createTaskButton && addTaskForm) {
    createTaskButton.addEventListener("click", () => {
      createTaskButton.hidden = true;
      addTaskForm.hidden = false;
      taskTextInput?.focus();
    });
  }

  if (addTaskButton) {
    addTaskButton.addEventListener("click", async () => {
      if (!initDone || !boardId || !inboxListDbId) return;

      //removing unnecessary whitespace from user input
      const text = (taskTextInput?.value || "").trim();
      const due = dueDateInput?.value || "";
      if (!text) return;

      const card = createTaskCard(text, due);
      inboxTaskList.appendChild(card);

      taskTextInput.value = "";
      if (dueDateInput) dueDateInput.value = "";
      addTaskForm.hidden = true;
      createTaskButton.hidden = false;

      try {
        const resp = await fetch("todoActions/createTask.php", {
          method: "POST",
          credentials: "same-origin",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            board_id: boardId,
            list_id: inboxListDbId,
            title: text,
            due_date: due || null
          })
        });

        const saved = await resp.json();
        if (saved.task_id) {
          card.dataset.dbId = String(saved.task_id);
        } else {
          card.classList.add("unsaved");
        }
      } catch (e) {
        card.classList.add("unsaved");
      }
    });
  }

  let listFormEl = null;

  //adding a new list
  if (createListButton && listsContainer) {
    createListButton.addEventListener("click", () => {
      if (listFormEl) return;

      createListButton.hidden = true;

      listFormEl = document.createElement("div");
      listFormEl.className = "listCreateCard";

      listFormEl.innerHTML = `
        <input id="newListTitle" class="listTitleInput" type="text" placeholder="List title...">
        <button id="addListButton" type="button" class="btnSecondary">Add List</button>
        <button id="cancelListButton" type="button" class="btnTertiary">Cancel</button>
      `;

      listsContainer.prepend(listFormEl);

      const newListTitle = document.getElementById("newListTitle");
      const addListButton = document.getElementById("addListButton");
      const cancelListButton = document.getElementById("cancelListButton");

      newListTitle.focus();

      addListButton.addEventListener("click", async () => {
        if (!initDone || !boardId) return;

        const title = newListTitle.value.trim();
        if (!title) return;

        try {
          const resp = await fetch("todoActions/createList.php", {
            method: "POST",
            credentials: "same-origin",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ board_id: boardId, title })
          });

          const text = await resp.text(); // read raw response first

          let saved;
          try {
            saved = JSON.parse(text);
          } catch {
            console.error("Non-JSON response from createList.php:", text);
            alert("Server returned a non-JSON response. Check Network -> Response.");
            return;
          }

          if (!resp.ok) {
            alert(saved.error || "Failed to create list.");
            return;
          }

          if (!saved.list_id) {
            alert("List could not be saved.");
            return;
          }

          const listEl = createBoardList(title, saved.list_id);
          listsContainer.appendChild(listEl);

          listFormEl.remove();
          listFormEl = null;
          createListButton.hidden = false;
        } catch (e) {
          alert("Failed to create list.");
        }
      });

      cancelListButton.addEventListener("click", () => {
        listFormEl.remove();
        listFormEl = null;
        createListButton.hidden = false;
      });
    });
  }

  function createTaskCard(text, due) {
    const li = document.createElement("li");
    li.className = "task-card";
    li.dataset.taskId = "task_" + (nextTaskId++);

    li.innerHTML = `
      <div class="taskTopRow">
        <div class="taskTitle">${escapeHtml(text)}</div>
        <button type="button" class="iconBtn deleteTaskBtn" title="Delete task">✕</button>
      </div>
      ${due ? `<div class="taskDue">Due: ${escapeHtml(due)}</div>` : ""}
    `;

    li.addEventListener("pointerdown", (e) => {
      if (e.target.closest("button")) return;
      onDragStart(e);
    });

    li.querySelector(".deleteTaskBtn").addEventListener("click", async () => {

      const dbTaskId = Number(li.dataset.dbId || 0);
      li.remove();

      if (!dbTaskId) return;

      try {
        await fetch("todoActions/deleteTask.php", {
          method: "POST",
          credentials: "same-origin",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ task_id: dbTaskId })
        });
      } catch (e) {
        console.error("Failed to delete task:", e);
      }
    });

    return li;
  }

  function createBoardList(title, listDbId = null) {
    const wrapper = document.createElement("div");
    wrapper.className = "board-list";

    const header = document.createElement("div");
    header.className = "listHeaderRow";
    
    const name = document.createElement("div");
    name.className = "listHeaderTitle";
    name.textContent = title;

    const delBtn = document.createElement("button");
    delBtn.type = "button";
    delBtn.className = "iconBtn deleteListBtn";
    delBtn.title = "Delete list";
    delBtn.textContent = "🗑";

    header.appendChild(name);
    header.appendChild(delBtn);

    const ul = document.createElement("ul");
    ul.className = "taskList droppable";
    ul.dataset.dropzone = "true";

    if (listDbId) ul.dataset.listDbId = String(listDbId);

    delBtn.addEventListener("click", async () => {
      const dbListId = Number(ul.dataset.listDbId || 0);

      if (!dbListId) {
        wrapper.remove();
        return;
      }

      if (!confirm(`Delete list "${title}" and all tasks in it?`)) return;
      wrapper.remove();

      try {
        await fetch("todoActions/deleteList.php", {
          method: "POST",
          credentials: "same-origin",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ list_id: dbListId })
        });

      } catch (e) {
        console.error("Failed to delete list:", e);
      }
    });

    wrapper.appendChild(header);
    wrapper.appendChild(ul);
    return wrapper;
  }

  let draggingEl = null;
  let placeholderEl = null;
  let pointerId = null;
  let offsetX = 0;
  let offsetY = 0;

  function onDragStart(e) {

    if (e.button !== 0) return;

    draggingEl = e.currentTarget;
    pointerId = e.pointerId;

    const rect = draggingEl.getBoundingClientRect();
    offsetX = e.clientX - rect.left;
    offsetY = e.clientY - rect.top;

    placeholderEl = document.createElement("li");
    placeholderEl.className = "placeholder";
    placeholderEl.style.height = rect.height + "px";

    draggingEl.parentElement.insertBefore(placeholderEl, draggingEl.nextSibling);

    draggingEl.classList.add("dragging");
    draggingEl.style.width = rect.width + "px";
    draggingEl.style.position = "fixed";
    draggingEl.style.left = rect.left + "px";
    draggingEl.style.top = rect.top + "px";
    draggingEl.style.zIndex = "9999";
    draggingEl.style.pointerEvents = "none";
    document.body.appendChild(draggingEl);

    document.documentElement.classList.add("isDragging");

    draggingEl.setPointerCapture(pointerId);
    draggingEl.addEventListener("pointermove", onDragMove);
    draggingEl.addEventListener("pointerup", onDragEnd);
    draggingEl.addEventListener("pointercancel", onDragEnd);

    e.preventDefault();
  }

  function onDragMove(e) {
    if (!draggingEl) return;
 
    draggingEl.style.left = (e.clientX - offsetX) + "px";
    draggingEl.style.top = (e.clientY - offsetY) + "px";

    const elUnder = document.elementFromPoint(e.clientX, e.clientY);
    const dropList = elUnder?.closest("ul.taskList");

    if (dropList && isValidDropList(dropList)) {
      dropList.classList.add("drop-hover");
  
      const after = getInsertAfterElement(dropList, e.clientY);
      if (!after) dropList.appendChild(placeholderEl);
      else dropList.insertBefore(placeholderEl, after);
    }
    
    document.querySelectorAll("ul.taskList.drop-hover").forEach((ul) => {
      if (ul !== dropList) ul.classList.remove("drop-hover");
    });
  }

  function onDragEnd() {
    if (!draggingEl) return;

    const finalList = placeholderEl?.parentElement;

    draggingEl.classList.remove("dragging");
    draggingEl.style.position = "";
    draggingEl.style.left = "";
    draggingEl.style.top = "";
    draggingEl.style.zIndex = "";
    draggingEl.style.width = "";
    draggingEl.style.pointerEvents = "";

    document.documentElement.classList.remove("isDragging");
    document.querySelectorAll("ul.taskList.drop-hover").forEach((ul) => ul.classList.remove("drop-hover"));

    if (finalList && finalList.matches("ul.taskList")) {
      finalList.insertBefore(draggingEl, placeholderEl);

      persistMoveIfPossible(draggingEl, finalList);
    } else {
      inboxTaskList.appendChild(draggingEl);

      persistMoveIfPossible(draggingEl, inboxTaskList);
    }

    placeholderEl?.remove();
    placeholderEl = null;

    draggingEl.removeEventListener("pointermove", onDragMove);
    draggingEl.removeEventListener("pointerup", onDragEnd);
    draggingEl.removeEventListener("pointercancel", onDragEnd);

    draggingEl = null;
    pointerId = null;
  }

  function persistMoveIfPossible(taskEl, listUl) {
    const dbTaskId = Number(taskEl.dataset.dbId || 0);
    const newListDbId = Number(listUl.dataset.listDbId || 0);
    if (!dbTaskId || !newListDbId) return;

    const index = [...listUl.querySelectorAll(".task-card")].indexOf(taskEl);
    const sortOrder = (index + 1) * 10;
 
    fetch("todoActions/moveTask.php", {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        task_id: dbTaskId,
        new_list_id: newListDbId,
        sort_order: sortOrder
      })
    }).catch(() => taskEl.classList.add("unsaved"));
  }
 
  function isValidDropList(ul) {
    return ul.id === "inboxTaskList" || ul.closest(".board-list") || ul.closest(".sidebar");
  }

  function getInsertAfterElement(container, mouseY) {
    const items = [...container.querySelectorAll(".task-card:not(.dragging)")];
    let closest = { offset: Number.NEGATIVE_INFINITY, el: null };

    for (const child of items) {
      const box = child.getBoundingClientRect();
      const offset = mouseY - (box.top + box.height / 2);
      if (offset < 0 && offset > closest.offset) {
        closest = { offset, el: child };
      }
    }
    return closest.el;
  }

  function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, (m) => ({
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#39;"
    }[m]));
  }
});
