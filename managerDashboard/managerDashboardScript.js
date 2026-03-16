document.addEventListener("DOMContentLoaded", () => {
  const taskTBody = document.getElementById("taskTBody");
  const projectTBody = document.getElementById("projectTBody");
  const employeeTBody = document.getElementById("employeeTBody");

  const createTaskButton = document.getElementById("createTaskButton");
  const createProjectButton = document.getElementById("createProjectButton");

  const taskSearch = document.getElementById("taskSearch");
  const taskIsOverdue = document.getElementById("taskIsOverdue");
  const taskDueBefore = document.getElementById("taskDueBefore");
  const taskIsUncompleted = document.getElementById("taskIsUncompleted");

  const projectSearch = document.getElementById("projectSearch");
  const projectDueOrder = document.getElementById("projectDueOrder");

  const employeeSearch = document.getElementById("employeeSearch");
  const employeeTableSort = document.getElementById("employeeTableSort");

  const overlay = document.getElementById("modalOverlay");

  const projectModal = document.getElementById("projectModal");
  const projectForm = document.getElementById("projectForm");
  const projectTitle = document.getElementById("projectTitle");
  const projectDescription = document.getElementById("projectDescription");
  const projectDueDate = document.getElementById("projectDueDate");
  const closeProjectModal = document.getElementById("closeProjectModal");
  const cancelProject = document.getElementById("cancelProject");

  const taskModal = document.getElementById("taskModal");
  const taskForm = document.getElementById("taskForm");
  const taskEmployee = document.getElementById("taskEmployee");
  const taskName = document.getElementById("taskName");
  const taskDescription = document.getElementById("taskDescription");
  const taskDueDate = document.getElementById("taskDueDate");
  const taskProject = document.getElementById("taskProject");
  const closeTaskModal = document.getElementById("closeTaskModal");
  const cancelTask = document.getElementById("cancelTask");

  const taskModalTitle = document.getElementById("taskModalTitle");
  const taskSubmitBtn = taskForm.querySelector('button[type="submit"]');

  let editingTaskId = null;

  let state = { tasks: [], projects: [], employees: [], employee_options: [] };

  const minDate = getTomorrowISO();
  if (projectDueDate) projectDueDate.min = minDate;
  if (taskDueDate) taskDueDate.min = minDate;

  function getTomorrowISO() {
    const d = new Date();
    d.setHours(0, 0, 0, 0);
    d.setDate(d.getDate() + 1);
    return d.toISOString().slice(0, 10);
  }

  async function fetchJSON(url, options) {
    const res = await fetch(url, { credentials: "same-origin", ...options });
    if (!res.ok) {
      const text = await res.text();
      throw new Error(`${url} failed (${res.status}): ${text.slice(0, 300)}`);
    }
    return res.json();
  }

  async function loadAll() {
    state = await fetchJSON("managerDashboardActions/loadDashboard.php");
    renderAll();
  }

  function renderAll() {
    renderTasks();
    renderProjects();
    renderEmployees();
  }

  function renderTasks() {
    if (!taskTBody) return;

    const q = (taskSearch?.value || "").trim().toLowerCase();
    const overdueOnly = !!taskIsOverdue?.checked;
    const uncompletedOnly = !!taskIsUncompleted?.checked;
    const dueBefore = taskDueBefore?.value ? new Date(taskDueBefore.value) : null;

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const rows = (state.tasks || []).filter((t) => {
      const isCompleted = Number(t.is_completed) === 1;

      if (uncompletedOnly && isCompleted) return false;

      const hay = `${t.employee_id} ${t.employee_name} ${t.task_name} ${t.task_description || ""}`.toLowerCase();
      if (q && !hay.includes(q)) return false;

      const due = t.due_date ? new Date(t.due_date) : null;

      if (overdueOnly) {
        if (isCompleted) return false;
        if (!due) return false;
        due.setHours(0, 0, 0, 0);
        if (!(due < today)) return false;
      }

      if (dueBefore) {
        if (!due) return false;
        due.setHours(0, 0, 0, 0);
        if (due > dueBefore) return false;
      }

      return true;
    });

    taskTBody.innerHTML = rows
      .map(
        (t) => `
      <tr>
        <td>${escapeHtml(t.employee_id)}</td>
        <td>${escapeHtml(t.employee_name || "")}</td>
        <td>${escapeHtml(t.task_name)}</td>
        <td>${escapeHtml(t.task_description || "")}</td>
        <td>${escapeHtml(t.due_date || "")}</td>

        <td>
          <label class="statusCell">
            <input
              type="checkbox"
              class="taskCompleteToggle"
              data-task-id="${escapeHtml(t.task_id)}"
              ${Number(t.is_completed) === 1 ? "checked" : ""}
            />
            <span>${Number(t.is_completed) === 1 ? "Completed" : "Uncompleted"}</span>
          </label>
        </td>

        <td>
          <div class="rowActions">
            <button type="button" class="actionBtn taskEditBtn" data-task-id="${escapeHtml(t.task_id)}">Edit</button>
            <button type="button" class="actionBtn dangerBtn taskDeleteBtn" data-task-id="${escapeHtml(t.task_id)}">Delete</button>
          </div>
        </td>
      </tr>
    `
      )
      .join("");
  }

  function renderProjects() {
    if (!projectTBody) return;

    const q = (projectSearch?.value || "").trim().toLowerCase();
    let rows = (state.projects || []).filter((p) => {
      const hay = `${p.title} ${p.description || ""}`.toLowerCase();
      return !q || hay.includes(q);
    });

    const order = projectDueOrder?.value;
    if (order === "asc") {
      rows.sort((a, b) => (a.due_date || "9999-12-31").localeCompare(b.due_date || "9999-12-31"));
    } else if (order === "desc") {
      rows.sort((a, b) => (b.due_date || "0000-01-01").localeCompare(a.due_date || "0000-01-01"));
    }

    projectTBody.innerHTML = rows
      .map(
        (p) => `
      <tr>
        <td>${escapeHtml(p.title)}</td>
        <td>${escapeHtml(p.description || "")}</td>
        <td>${escapeHtml(p.due_date || "")}</td>
      </tr>
    `
      )
      .join("");
  }

  function renderEmployees() {
    if (!employeeTBody) return;

    const q = (employeeSearch?.value || "").trim().toLowerCase();
    let rows = (state.employees || []).filter((e) => {
      const hay = `${e.employee_id} ${e.employee_name || ""}`.toLowerCase();
      return !q || hay.includes(q);
    });

    const sort = employeeTableSort?.value;
    if (sort === "most_tasks") rows.sort((a, b) => Number(b.task_count) - Number(a.task_count));
    if (sort === "least_tasks") rows.sort((a, b) => Number(a.task_count) - Number(b.task_count));
    if (sort === "most_overdue") rows.sort((a, b) => Number(b.overdue_count) - Number(a.overdue_count));
    if (sort === "least_overdue") rows.sort((a, b) => Number(a.overdue_count) - Number(b.overdue_count));

    employeeTBody.innerHTML = rows
      .map(
        (e) => `
      <tr>
        <td>${escapeHtml(e.employee_id)}</td>
        <td>${escapeHtml(e.employee_name || "")}</td>
        <td>${escapeHtml(e.task_count)}</td>
        <td>${escapeHtml(e.overdue_count)}</td>
      </tr>
    `
      )
      .join("");
  }

  function fillTaskDropdowns(selectedEmployeeId = "", selectedProjectId = "") {
    taskEmployee.innerHTML =
      `<option value="" disabled>Select employee…</option>` +
      (state.employee_options || [])
        .map(
          (e) =>
            `<option value="${escapeHtml(e.employee_id)}">${escapeHtml(e.employee_id)} — ${escapeHtml(
              e.employee_name || ""
            )}</option>`
        )
        .join("");

    taskProject.innerHTML =
      `<option value="">No project</option>` +
      (state.projects || [])
        .map((p) => `<option value="${escapeHtml(p.project_id)}">${escapeHtml(p.title)}</option>`)
        .join("");

    if (selectedEmployeeId !== "" && selectedEmployeeId !== null) taskEmployee.value = String(selectedEmployeeId);
    if (selectedProjectId !== "" && selectedProjectId !== null) taskProject.value = String(selectedProjectId);
  }

  function openTaskCreateModal() {
    editingTaskId = null;
    taskModalTitle.textContent = "Create Task";
    taskSubmitBtn.textContent = "Create Task";

    taskForm.reset();
    taskDueDate.min = minDate;

    fillTaskDropdowns();
    taskEmployee.value = "";
    openModal(taskModal);
  }

  function openTaskEditModal(task) {
    editingTaskId = Number(task.task_id);

    taskModalTitle.textContent = "Edit Task";
    taskSubmitBtn.textContent = "Save Changes";

    taskForm.reset();
    taskDueDate.min = minDate;

    fillTaskDropdowns(task.employee_id, task.project_id ? task.project_id : "");
    taskName.value = task.task_name || "";
    taskDescription.value = task.task_description || "";
    taskDueDate.value = task.due_date || "";

    openModal(taskModal);
  }

  function openModal(modal) {
    overlay.hidden = false;
    modal.hidden = false;
    document.body.style.overflow = "hidden";

    const first = modal.querySelector("input, select, textarea, button");
    if (first) first.focus();
  }

  function closeModal(modal) {
    modal.hidden = true;
    overlay.hidden = true;
    document.body.style.overflow = "";

    if (modal === taskModal) editingTaskId = null;
  }

  overlay?.addEventListener("click", () => {
    if (!projectModal.hidden) closeModal(projectModal);
    if (!taskModal.hidden) closeModal(taskModal);
  });

  //create new project
  createProjectButton?.addEventListener("click", () => {
    projectForm.reset();
    projectDueDate.min = minDate;
    openModal(projectModal);
  });

  //create a task
  createTaskButton?.addEventListener("click", openTaskCreateModal);

  closeProjectModal?.addEventListener("click", () => closeModal(projectModal));
  cancelProject?.addEventListener("click", () => closeModal(projectModal));

  closeTaskModal?.addEventListener("click", () => closeModal(taskModal));
  cancelTask?.addEventListener("click", () => closeModal(taskModal));

  projectForm?.addEventListener("submit", async (e) => {
    e.preventDefault();

    const title = projectTitle.value.trim();
    if (!title) return;

    const due = projectDueDate.value ? projectDueDate.value : null;
    if (due && due < minDate) return;

    await fetchJSON("managerDashboardActions/createProject.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        title,
        description: projectDescription.value.trim(),
        due_date: due,
      }),
    });

    closeModal(projectModal);
    await loadAll();
  });

  // Submit Task (create OR update)
  taskForm?.addEventListener("submit", async (e) => {
    e.preventDefault();

    const employeeId = Number(taskEmployee.value || 0);
    const name = taskName.value.trim();
    if (!employeeId || !name) return;

    const due = taskDueDate.value ? taskDueDate.value : null;
    if (due && due < minDate) return;

    const projectId = taskProject.value ? Number(taskProject.value) : "";

    if (!editingTaskId) {
      await fetchJSON("managerDashboardActions/createTask.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          employee_id: employeeId,
          task_name: name,
          task_description: taskDescription.value.trim(),
          due_date: due,
          project_id: projectId,
        }),
      });
    } else {
      await fetchJSON("managerDashboardActions/updateTask.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          task_id: editingTaskId,
          employee_id: employeeId,
          task_name: name,
          task_description: taskDescription.value.trim(),
          due_date: due,
          project_id: projectId,
        }),
      });
    }

    closeModal(taskModal);
    await loadAll();
  });

  taskTBody?.addEventListener("click", async (e) => {
    const editBtn = e.target.closest(".taskEditBtn");
    const delBtn = e.target.closest(".taskDeleteBtn");

    if (editBtn) {
      const id = Number(editBtn.dataset.taskId || 0);
      const task = (state.tasks || []).find((t) => Number(t.task_id) === id);
      if (!task) return;
      openTaskEditModal(task);
      return;
    }

    if (delBtn) {
      const id = Number(delBtn.dataset.taskId || 0);
      if (!id) return;

      if (!confirm("Delete this task? (It will be archived)")) return;

      await fetchJSON("managerDashboardActions/deleteTask.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ task_id: id }),
      });

      await loadAll();
    }
  });

  taskTBody?.addEventListener("change", async (e) => {
    const cb = e.target.closest(".taskCompleteToggle");
    if (!cb) return;

    const taskId = Number(cb.dataset.taskId || 0);
    const isCompleted = cb.checked ? 1 : 0;

    try {
      await fetchJSON("managerDashboardActions/updateTaskStatus.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ task_id: taskId, is_completed: isCompleted }),
      });

      await loadAll();
    } catch (err) {
      console.error(err);
      cb.checked = !cb.checked;
    }
  });

  [taskSearch, taskIsOverdue, taskIsUncompleted, taskDueBefore]
    .filter(Boolean)
    .forEach((el) => el.addEventListener("input", renderTasks));

  [projectSearch, projectDueOrder]
    .filter(Boolean)
    .forEach((el) => el.addEventListener("input", renderProjects));

  [employeeSearch, employeeTableSort]
    .filter(Boolean)
    .forEach((el) => el.addEventListener("input", renderEmployees));

  function escapeHtml(str) {
    return String(str ?? "").replace(/[&<>"']/g, (m) => ({
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#39;",
    }[m]));
  }

  loadAll().catch((err) => console.error(err));
});
