<script>
(function () {
  const init = () => {

    // ---- Mobile Sidebar Toggle ----
    const menuBtn = document.getElementById('menuBtn');
    function toggleMobileSidebar() {
      if (typeof openAdminSidebar === 'function') {
        openAdminSidebar();
      } else {
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        sidebar?.classList.toggle('mobile-open');
        overlay?.classList.toggle('active');
      }
    }
    if (menuBtn) menuBtn.addEventListener('click', toggleMobileSidebar);

    // ---- Tasks Live Data State (Pure MySQL Driven) ----
    let tasks = [];
    let taskFetchSequence = 0;

    function uniqueTasksById(rows) {
      const byId = new Map();
      rows.forEach(task => {
        const id = String(task?.id ?? '').trim();
        if (id) byId.set(id, task);
      });
      return Array.from(byId.values());
    }

    const tableBody = document.getElementById('taskTableBody');
    const taskCount = document.getElementById('taskCount');
    const taskSearchInput = document.getElementById('taskSearchInput');
    const taskEmployeeFilter = document.getElementById('taskEmployeeFilter');
    const taskStatusFilter = document.getElementById('taskStatusFilter');
    const assignedTasksTab = document.getElementById('assignedTasksTab');
    const projectsTab = document.getElementById('projectsTab');
    const projectListPanel = document.getElementById('projectListPanel');
    const projectControlsRow = document.getElementById('projectControlsRow');
    const projectSearchInput = document.getElementById('projectSearchInput');
    const projectEmployeeFilter = document.getElementById('projectEmployeeFilter');
    const projectDetailsPanel = document.getElementById('projectDetailsPanel');
    let currentProjectDetails = null;
    const dailyWorkActivityBoard = document.getElementById('dailyWorkActivityBoard');
    const dailyWorkActivityCount = document.getElementById('dailyWorkActivityCount');
    const dailyWorkActivitySearch = document.getElementById('dailyWorkActivitySearch');
    const dailyWorkEmployeeFilter = document.getElementById('dailyWorkEmployeeFilter');
    const dailyWorkDateFilter = document.getElementById('dailyWorkDateFilter');
    const taskControlsRow = document.querySelector('.task-controls-row');
    const taskHeaderRow = document.querySelector('.task-header-row');
    const taskTableContainer = document.querySelector('.task-table-container');
    const taskBoardContainer = document.getElementById('taskBoardContainer');
    const taskBoardColumns = document.getElementById('taskBoardColumns');
    const taskBoardProjectHeader = document.getElementById('taskBoardProjectHeader');
    const taskProjectFilter = document.getElementById('taskProjectFilter');
    const taskLayoutToolbar = document.getElementById('assignedTaskLayoutToolbar');
    let dailyWorkActivities = [];
    let dailyPlanTaskIds = new Set();
    let activeFilter = 'All';
    let activeProjectId = '';
    if (taskStatusFilter) taskStatusFilter.value = 'All';

    function taskFeedbackElement() {
      let feedback = document.getElementById('taskActionFeedback');
      if (feedback) return feedback;
      const host = document.querySelector('#Admin_user_dashboard_07_task_management .main-task-wrapper');
      if (!host) return null;
      feedback = document.createElement('div');
      feedback.id = 'taskActionFeedback';
      feedback.className = 'task-action-feedback';
      feedback.hidden = true;
      feedback.setAttribute('role', 'status');
      feedback.setAttribute('aria-live', 'polite');
      host.prepend(feedback);
      return feedback;
    }

    function showTaskMessage(message, type = 'error') {
      const feedback = taskFeedbackElement();
      if (!feedback) return;
      feedback.replaceChildren();
      feedback.dataset.type = type;
      feedback.textContent = String(message || 'Something went wrong.');
      feedback.hidden = false;
      window.clearTimeout(feedback.hideTimer);
      feedback.hideTimer = window.setTimeout(() => { feedback.hidden = true; }, 6000);
    }

    function showTaskConfirmation(message, onConfirm) {
      const feedback = taskFeedbackElement();
      if (!feedback) return;
      feedback.replaceChildren();
      feedback.dataset.type = 'confirm';
      const label = document.createElement('span');
      label.textContent = message;
      const actions = document.createElement('span');
      actions.className = 'task-action-feedback-actions';
      const cancel = document.createElement('button');
      cancel.type = 'button'; cancel.textContent = 'Cancel';
      cancel.addEventListener('click', () => { feedback.hidden = true; });
      const confirm = document.createElement('button');
      confirm.type = 'button'; confirm.textContent = 'Delete';
      confirm.addEventListener('click', () => { feedback.hidden = true; onConfirm(); });
      actions.append(cancel, confirm);
      feedback.append(label, actions);
      feedback.hidden = false;
    }

    function getAssignedProjectTasks() {
      return tasks.filter(task => !dailyPlanTaskIds.has(Number(task.id)));
    }

    const iconDelete = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>`;

    function escapeActivityText(value) {
      return String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char]);
    }

    function activityDateTimeCell(value) {
      const raw = String(value || '').trim();
      if (!raw) return '<span class="daily-work-date-time">—</span>';
      const parts = raw.split(/[ T]/);
      const date = escapeActivityText(parts[0] || raw);
      const time = escapeActivityText(parts[1] || '');
      return `<span class="daily-work-date-time"><strong>${date}</strong>${time ? `<span>${time}</span>` : ''}</span>`;
    }

    function renderDailyWorkActivities() {
      if (!dailyWorkActivityBoard) return;
      const query = String(dailyWorkActivitySearch?.value || '').trim().toLowerCase();
      const employeeFilter = String(dailyWorkEmployeeFilter?.value || '').trim().toLowerCase();
      const dateFilter = String(dailyWorkDateFilter?.value || '').trim();
      const visibleWorkPlans = dailyWorkActivities.filter(row => String(row.status || 'draft').toLowerCase() !== 'draft');
      const filtered = visibleWorkPlans.filter(row => [
        row.employee_name, row.department, row.job_title, row.plan_date, row.submitted_at, row.plan_text,
        row.evening_update, row.status, row.task_status, row.assigned_task_title
      ].join(' ').toLowerCase().includes(query)
        && (!employeeFilter || String(row.employee_name || '').trim().toLowerCase() === employeeFilter)
        && (!dateFilter || String(row.plan_date || '').slice(0, 10) === dateFilter));

      if (dailyWorkActivityCount) {
        const hasFilters = Boolean(query || employeeFilter || dateFilter);
        dailyWorkActivityCount.textContent = hasFilters
          ? 'Showing ' + filtered.length + ' of ' + visibleWorkPlans.length + ' records'
          : visibleWorkPlans.length + ' daily work record' + (visibleWorkPlans.length === 1 ? '' : 's');
      }
      if (!filtered.length) {
        dailyWorkActivityBoard.innerHTML = '<div class="daily-work-board-empty">No daily work plans or updates match these filters.</div>';
        return;
      }

      dailyWorkActivityBoard.innerHTML = filtered.map(row => {
          const name = escapeActivityText(row.employee_name || 'Employee');
          const meta = [row.department, row.job_title].filter(Boolean).map(escapeActivityText).join(' · ');
          const plan = escapeActivityText(row.plan_text || 'No plan submitted.');
          const update = escapeActivityText(row.evening_update || 'No shift update submitted yet.');
          const updateClass = row.evening_update ? '' : ' is-empty';
          return '<article class="task-board-card daily-work-board-card">' +
            '<header class="daily-work-card-header"><div><h3 class="task-board-card-title">' + name + '</h3><span class="daily-work-card-employee-meta">' + (meta || 'Employee') + '</span></div><span class="daily-work-card-date">' + escapeActivityText(row.plan_date || 'No date') + '</span></header>' +
            '<section class="daily-work-card-section"><h4>Daily work plan</h4><p>' + plan + '</p></section>' +
            '<section class="daily-work-card-section daily-work-update-section"><h4>Shift update</h4><p class="' + updateClass + '">' + update + '</p></section>' +
            '<div class="daily-work-card-times"><div><span>Plan first submitted</span>' + activityDateTimeCell(row.started_at) + '</div><div><span>Work update submitted</span>' + activityDateTimeCell(row.shift_ended_at) + '</div></div>' +
          '</article>';
        }).join('');
    }

    window.fetchDailyWorkActivities = function() {
      if (dailyWorkActivityBoard) dailyWorkActivityBoard.innerHTML = '<div class="daily-work-board-loading">Loading daily work plans...</div>';
      const url = (typeof window.pth !== 'undefined' ? window.pth : '../') + 'View-List/Task_management/daily_work_activity_LIST.php';
      return fetch(url, { credentials: 'same-origin' })
        .then(response => response.json())
        .then(response => {
          dailyWorkActivities = response.status === 'success' && Array.isArray(response.data) ? response.data : [];
          dailyPlanTaskIds = new Set(dailyWorkActivities.map(row => Number(row.task_id)).filter(id => id > 0));
          if (dailyWorkEmployeeFilter) {
            const selectedEmployee = dailyWorkEmployeeFilter.value;
            const names = [...new Set(dailyWorkActivities.filter(row => String(row.status || 'draft').toLowerCase() !== 'draft').map(row => String(row.employee_name || '').trim()).filter(Boolean))].sort((a, b) => a.localeCompare(b));
            dailyWorkEmployeeFilter.innerHTML = '<option value="">All employees</option>' + names.map(name => `<option value="${escapeActivityText(name)}">${escapeActivityText(name)}</option>`).join('');
            dailyWorkEmployeeFilter.value = names.includes(selectedEmployee) ? selectedEmployee : '';
          }
          renderDailyWorkActivities();
        })
        .catch(error => {
          dailyWorkActivityBoard?.classList.add('has-load-error');
          if (dailyWorkActivityBoard) dailyWorkActivityBoard.innerHTML = '<div class="daily-work-board-loading is-error">Unable to load daily work plans. Please refresh.</div>';
          console.error('Unable to load daily work activity:', error);
        });
    };

    function showTaskManagementView(view) {
      const showProjects = view === 'projects';
      const showActivity = view === 'daily-work';
      [projectsTab, assignedTasksTab].forEach((tab, index) => {
        if (!tab) return;
        const active = index === (showProjects ? 0 : 1);
        tab.classList.toggle('active', active);
        tab.setAttribute('aria-selected', String(active));
      });
      projectListPanel?.classList.toggle('task-view-content-hidden', !showProjects);
      projectControlsRow?.classList.toggle('task-view-content-hidden', !showProjects);
      taskControlsRow?.classList.toggle('task-view-content-hidden', showActivity || showProjects);
      taskHeaderRow?.classList.toggle('task-view-content-hidden', showActivity);
      document.getElementById('openCreateTaskBtn')?.classList.toggle('task-view-content-hidden', showProjects || showActivity);
      if (taskHeaderRow) {
        if (showActivity) taskHeaderRow.style.setProperty('display', 'none', 'important');
        else taskHeaderRow.style.removeProperty('display');
      }
      taskLayoutToolbar?.classList.toggle('task-view-content-hidden', showActivity || showProjects);
      taskTableContainer?.classList.toggle('task-view-content-hidden', showActivity || showProjects);
      taskBoardContainer?.classList.add('task-view-content-hidden');
      taskBoardProjectHeader?.classList.add('task-view-content-hidden');
      if (!showProjects && projectDetailsPanel) {
        projectDetailsPanel.hidden = true;
        currentProjectDetails = null;
        setProjectEditMode(false);
      }
      if (showProjects) renderProjects();
      if (showActivity) window.fetchDailyWorkActivities();
    }

    projectsTab?.addEventListener('click', () => showTaskManagementView('projects'));
    assignedTasksTab?.addEventListener('click', () => window.openProjectTasks());
    dailyWorkActivitySearch?.addEventListener('input', renderDailyWorkActivities);
    dailyWorkEmployeeFilter?.addEventListener('change', renderDailyWorkActivities);
    dailyWorkDateFilter?.addEventListener('change', renderDailyWorkActivities);
    document.getElementById('clearDailyWorkActivityFilters')?.addEventListener('click', () => {
      if (dailyWorkActivitySearch) dailyWorkActivitySearch.value = '';
      if (dailyWorkEmployeeFilter) dailyWorkEmployeeFilter.value = '';
      if (dailyWorkDateFilter) dailyWorkDateFilter.value = '';
      renderDailyWorkActivities();
    });
    taskProjectFilter?.addEventListener('change', () => {
      activeProjectId = taskProjectFilter.value === 'all' || taskProjectFilter.value === 'none' ? '' : taskProjectFilter.value;
      renderTaskTable();
    });
    // ---- Fetch Tasks Live from MySQL Database ----
    window.fetchAdminTasks = function() {
      const requestSequence = ++taskFetchSequence;
      const fetchUrl = (typeof window.pth !== 'undefined' ? window.pth : '../') + 'UxUi-Back/Tasks/fetch_tasks/fetch_tasks.php';
      fetch(fetchUrl)
        .then(res => res.json())
        .then(res => {
          if (requestSequence !== taskFetchSequence) return;
          if (res.status === 'success' && Array.isArray(res.data)) {
            tasks = uniqueTasksById(res.data);
          } else {
            tasks = [];
          }
          populateTaskEmployeeFilter();
          populateTaskProjectFilter();
          renderTaskTable();
        })
        .catch((error) => {
          if (requestSequence !== taskFetchSequence) return;
          tasks = [];
          renderTaskTable();
          console.error('Unable to load tasks:', error);
        });
    };

    // ---- Render Task Table Rows ----
    function renderTaskTable() {
      if (!tableBody) return;

      const query = taskSearchInput ? taskSearchInput.value.trim().toLowerCase() : '';
      const activeEmployeeFilter = taskEmployeeFilter ? taskEmployeeFilter.value : 'All';
      const activeProjectFilter = taskProjectFilter?.value || activeProjectId || 'all';

      const filtered = getAssignedProjectTasks().filter(t => {
        const matchesFilter = activeFilter === 'All' || t.status === activeFilter;
        const matchesQuery = !query ||
          (t.title || '').toLowerCase().includes(query) ||
          (t.description || '').toLowerCase().includes(query) ||
          (t.project_title || '').toLowerCase().includes(query) ||
          (t.dept || '').toLowerCase().includes(query) ||
          (t.employee || t.assigned_to || '').toLowerCase().includes(query);
          
        const empName = String(t.employee || t.assigned_to || '').trim().toLocaleLowerCase();
        const matchesEmp = activeEmployeeFilter === 'All' ||
          empName === String(activeEmployeeFilter).trim().toLocaleLowerCase();
        const projectId = String(t.project_id || '');
        const matchesProject = activeProjectFilter === 'all' ||
          (activeProjectFilter === 'none' ? !projectId : projectId === activeProjectFilter);
        
        return matchesFilter && matchesQuery && matchesEmp && matchesProject;
      });

      if (filtered.length > 0) {
        tableBody.innerHTML = filtered.map(t => {
          const modeClass = (t.mode || '').toLowerCase() === 'online' ? 'pill-online' : 'pill-onsite';
          
          let statusClass = 'pill-pending';
          if (t.status === 'In Progress') statusClass = 'pill-progress';
          if (t.status === 'Completed') statusClass = 'pill-completed';

          return `
            <tr data-id="${t.id}">
              <td class="col-task" data-label="Task">
                <div class="task-title-text" style="cursor: pointer; transition: color 0.15s;" onmouseover="this.style.color='#2563eb'" onmouseout="this.style.color='#14204d'" onclick="viewTask(${t.id})" title="Click to view task details">${t.title}</div>
                <div class="task-dept-text">${t.project_title || 'No project'} · ${t.dept || t.department || 'General'}</div>
              </td>
              <td class="col-description" data-label="Description">${escapeActivityText(t.description || 'No description')}</td>
              <td class="col-employee" data-label="Assigned To" style="font-weight:600; color:#14204d;">${t.employee || t.assigned_to || 'Staff'}</td>
              <td class="col-mode" data-label="Mode"><span class="task-pill ${modeClass}">${t.mode || 'Online'}</span></td>
              <td class="col-deadline" data-label="Deadline">${t.deadline || '—'}</td>
              <td class="col-status" data-label="Status"><span class="task-pill ${statusClass}">${t.status || 'Pending'}</span></td>
              <td class="col-actions" data-label="Actions">
                <div class="task-action-group">
                  <button class="task-btn-view" aria-label="View Task" title="View Task" onclick="viewTask(${t.id})">
                    View
                  </button>
                  <button class="task-btn-edit" aria-label="Edit Task" title="Edit Task" onclick="editTask(${t.id})">Edit</button>
                </div>
              </td>
            </tr>
          `;
        }).join('');
      } else {
        tableBody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:40px 20px; color:#64748b; font-weight: 500;">No tasks found in database.</td></tr>';
      }

      if (taskCount) {
        taskCount.textContent = `${filtered.length} task${filtered.length === 1 ? '' : 's'}`;
      }
      renderTaskBoard();
    }

    function renderTaskBoard() {
      if (!taskBoardColumns) return;
      const query = taskSearchInput ? taskSearchInput.value.trim().toLowerCase() : '';
      const employee = taskEmployeeFilter ? taskEmployeeFilter.value : 'All';
      const project = taskProjectFilter?.value || activeProjectId || 'all';
      const visibleTasks = getAssignedProjectTasks().filter(task => {
        const matchesStatus = activeFilter === 'All' || task.status === activeFilter;
        const matchesQuery = !query || [task.title, task.project_title, task.dept, task.employee, task.assigned_to]
          .some(value => String(value || '').toLowerCase().includes(query));
        const employeeName = String(task.employee || task.assigned_to || '').trim().toLowerCase();
        const matchesEmployee = employee === 'All' || employeeName === String(employee).trim().toLowerCase();
        const projectId = String(task.project_id || '');
        const matchesProject = project === 'all' || (project === 'none' ? !projectId : projectId === project);
        return matchesStatus && matchesQuery && matchesEmployee && matchesProject;
      });
      const lanes = [
        { status: 'Pending', title: 'To do' },
        { status: 'In Progress', title: 'In progress' },
        { status: 'Completed', title: 'Completed' }
      ];
      const boardCount=document.getElementById('taskBoardProjectTaskCount');
      if(boardCount)boardCount.textContent=`${visibleTasks.length} task${visibleTasks.length===1?'':'s'}`;
      const lanesWithTasks = lanes.filter(lane => visibleTasks.some(task => (task.status || 'Pending') === lane.status));
      const visibleLanes = activeFilter === 'All'
        ? (lanesWithTasks.length ? lanesWithTasks : lanes)
        : lanes.filter(lane => lane.status === activeFilter);
      taskBoardColumns.classList.toggle('is-single-lane', visibleLanes.length === 1);
      taskBoardColumns.classList.toggle('is-two-lanes', visibleLanes.length === 2);
      taskBoardColumns.innerHTML = visibleLanes.map(lane => {
        const laneTasks = visibleTasks.filter(task => (task.status || 'Pending') === lane.status);
        const laneClass = lane.status === 'Pending' ? 'pending' : (lane.status === 'In Progress' ? 'progress' : 'completed');
        const cards = laneTasks.length ? laneTasks.map(task => {
          const progress = Math.max(0, Math.min(100, Number(task.progress) || 0));
          const description = String(task.description || '').trim();
          return `
          <article class="task-board-card" data-task-id="${Number(task.id)}">
            <div class="task-board-card-project">${escapeActivityText(task.project_title || 'No project')} · Task #${Number(task.id)}</div>
            <h3 class="task-board-card-title">${escapeActivityText(task.title || 'Untitled task')}</h3>
            ${description ? `<p class="task-board-card-description">${escapeActivityText(description)}</p>` : ''}
            <div class="task-board-card-meta">
              <span>Assigned to: ${escapeActivityText(task.employee || task.assigned_to || 'Unassigned')}</span>
              <span>Deadline: ${escapeActivityText(task.deadline || 'Not set')}</span>
              <span>Priority: ${escapeActivityText(task.priority || 'Medium')}</span>
              <span>Mode: ${escapeActivityText(task.mode || 'Online')}</span>
            </div>
            <div class="task-board-progress-label"><span>Progress</span><strong>${progress}%</strong></div>
            <div class="task-board-progress-track"><span style="width:${progress}%"></span></div>
            <div class="task-board-card-footer">
              <span class="task-pill ${lane.status === 'Completed' ? 'pill-completed' : (lane.status === 'In Progress' ? 'pill-progress' : 'pill-pending')}">${escapeActivityText(lane.status)}</span>
              <div class="task-board-card-actions"><button type="button" onclick="viewTask(${Number(task.id)})">View</button><button type="button" onclick="editTask(${Number(task.id)})">Edit</button></div>
            </div>
          </article>`;
        }).join('') : '<div class="task-board-empty">No tasks in this status.</div>';
        return `<section class="task-board-lane lane-${laneClass}" data-status="${lane.status}"><header class="task-board-lane-header"><span class="task-board-lane-title"><i class="task-board-lane-dot"></i>${lane.title}</span><span class="task-board-lane-count">${laneTasks.length}</span></header><div class="task-board-lane-items">${cards}</div></section>`;
      }).join('');
    }

    // ---- Filter & Search Listeners ----
    if (taskStatusFilter) {
      taskStatusFilter.addEventListener('change', () => {
        activeFilter = taskStatusFilter.value || 'All';
        renderTaskTable();
      });
    }

    if (taskSearchInput) {
      // Browsers sometimes autofill a saved email into unrelated search fields.
      taskSearchInput.value = '';
      const clearAutofilledEmail = () => {
        const value = taskSearchInput.value.trim();
        if (!taskSearchInput.matches(':focus') && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
          taskSearchInput.value = '';
          renderTaskTable();
        }
      };
      taskSearchInput.addEventListener('focus', () => {
        taskSearchInput.removeAttribute('readonly');
        if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(taskSearchInput.value.trim())) {
          taskSearchInput.value = '';
          renderTaskTable();
        }
      }, { once: true });
      window.setTimeout(clearAutofilledEmail, 300);
      window.setTimeout(clearAutofilledEmail, 1000);
      taskSearchInput.addEventListener('input', renderTaskTable);
    }
    if (taskEmployeeFilter) taskEmployeeFilter.addEventListener('change', renderTaskTable);

    // ---- State for Projects & Employees ----
    let allProjects = [];
    let allEmployees = [];
    const selectedProjectAssignmentIds = new Set();
    let projectTaskEmployees = [];
    const selectedTaskAssigneeIds = new Set();
    const selectedEditProjectEmployeeIds = new Set();

    function renderProjects() {
      if (!projectListPanel) return;
      const query = String(projectSearchInput?.value || '').trim().toLocaleLowerCase();
      const employee = String(projectEmployeeFilter?.value || 'All').trim().toLocaleLowerCase();
      const filteredProjects = allProjects.filter(project => {
        const memberNames = (project.members || []).map(person => person.name || person.full_name || person.fullname || person.email || '').filter(Boolean);
        const searchableText = [project.title, project.description, ...memberNames].filter(Boolean).join(' ').toLocaleLowerCase();
        return (!query || searchableText.includes(query)) && (employee === 'all' || memberNames.some(name => String(name).toLocaleLowerCase() === employee));
      });
      if (!filteredProjects.length) {
        projectListPanel.innerHTML = `<div class="task-board-empty" style="grid-column:1/-1">${allProjects.length ? 'No projects match the selected filters.' : 'No projects yet. Create a project and assign its employees to get started.'}</div>`;
        return;
      }
      projectListPanel.innerHTML = filteredProjects.map(project => {
        const members = (project.members || []).map(person => escapeActivityText(person.name)).join(', ');
        const id=Number(project.id);
        const deadline = project.deadline ? String(project.deadline).slice(0, 10) : 'Not set';
        return `<article class="task-board-card project-card" data-project-card="${id}" tabindex="0" role="link" aria-label="Open ${escapeActivityText(project.title || 'project')} details"><div class="project-card-deadline"><span>Deadline</span><strong>${escapeActivityText(deadline)}</strong></div><h3 class="task-board-card-title">${escapeActivityText(project.title || 'Untitled project')}</h3><p class="task-board-card-description">${escapeActivityText(project.description || 'No description')}</p><div class="task-board-card-meta"><span><strong>${Number(project.member_count || 0)}</strong> employees</span><span><strong>${Number(project.task_count || 0)}</strong> tasks</span></div><div class="project-card-members"><span>Assigned employees</span><strong>${members || 'No employees assigned yet'}</strong></div><div class="project-card-click-hint" aria-hidden="true">Click card to view details <span>↗</span></div><div class="project-card-actions"><button type="button" data-project-action="edit" data-project-id="${id}">Edit</button><button type="button" data-project-action="task" data-project-id="${id}">Add Task</button></div></article>`;
      }).join('');
    }

    function populateProjectEmployeeFilter() {
      if (!projectEmployeeFilter) return;
      const selectedValue = projectEmployeeFilter.value || 'All';
      const names = new Map();
      allEmployees.forEach(employee => {
        const name = String(employee?.name || employee?.full_name || employee?.fullname || employee?.email || '').trim();
        if (name) names.set(name.toLocaleLowerCase(), name);
      });
      allProjects.forEach(project => (project.members || []).forEach(person => {
        const name = String(person?.name || person?.full_name || person?.fullname || person?.email || '').trim();
        if (name) names.set(name.toLocaleLowerCase(), name);
      }));
      projectEmployeeFilter.replaceChildren(new Option('All Employees', 'All'));
      Array.from(names.values()).sort((a, b) => a.localeCompare(b)).forEach(name => projectEmployeeFilter.appendChild(new Option(name, name)));
      const matchingOption = Array.from(projectEmployeeFilter.options).find(option => option.value.toLocaleLowerCase() === selectedValue.toLocaleLowerCase());
      projectEmployeeFilter.value = matchingOption ? matchingOption.value : 'All';
    }

    projectSearchInput?.addEventListener('input', renderProjects);
    projectEmployeeFilter?.addEventListener('change', renderProjects);

    function setProjectEditMode(editing) {
      const display=document.getElementById('projectDetailsDisplay');
      const form=document.getElementById('projectDetailsEditForm');
      if(!display||!form)return;
      if(editing&&currentProjectDetails){
        document.getElementById('projectDetailsEditTitle').value=currentProjectDetails.title||'';
        document.getElementById('projectDetailsEditDescription').value=currentProjectDetails.description||'';
        document.getElementById('projectDetailsEditDeadline').value=String(currentProjectDetails.deadline||'').slice(0,10);
        selectedEditProjectEmployeeIds.clear();
        (currentProjectDetails.members||[]).forEach(person=>{const id=String(person.account_id||'');if(id)selectedEditProjectEmployeeIds.add(id);});
        renderEmployeeMultiSelect('projectDetailsEmployeeOptions',allEmployees,selectedEditProjectEmployeeIds,'projectDetailsEmployeeSelection','projectDetailsEmployeeDropdownButton','employees[]');
      }
      display.hidden=editing; form.hidden=!editing;
    }

    function renderEmployeeMultiSelect(optionsId, employees, selectedIds, summaryId, buttonId, fieldName) {
      const options=document.getElementById(optionsId); if(!options)return;
      options.replaceChildren();
      employees.forEach(employee=>{
        const id=String(employee.account_id||employee.user_id||employee.id||''); if(!id)return;
        const row=document.createElement('label'); row.className='project-employee-dropdown-option';
        const checkbox=document.createElement('input'); checkbox.type='checkbox'; checkbox.name=fieldName; checkbox.value=id; checkbox.checked=selectedIds.has(id);
        checkbox.addEventListener('change',()=>{checkbox.checked?selectedIds.add(id):selectedIds.delete(id);updateEmployeePickerSummary(employees,selectedIds,summaryId,buttonId);});
        const details=document.createElement('span'); const name=document.createElement('strong'); name.textContent=employee.name||employee.full_name||employee.fullname||employee.email||'Employee'; details.append(name);
        if(employee.email&&employee.email!==name.textContent){const email=document.createElement('small');email.textContent=employee.email;details.append(email);}
        row.append(checkbox,details); options.append(row);
      });
      if(!options.children.length){const empty=document.createElement('div');empty.className='project-employee-dropdown-option';empty.textContent='No employees available.';options.append(empty);}
      filterEmployeePicker(optionsId,document.getElementById(optionsId.replace(/Employees$|Options$/,'Search'))?.value||'');
      updateEmployeePickerSummary(employees,selectedIds,summaryId,buttonId);
    }
    function updateEmployeePickerSummary(employees,selectedIds,summaryId,buttonId){
      const names=employees.filter(person=>selectedIds.has(String(person.account_id||person.user_id||person.id||''))).map(person=>person.name||person.fullname||person.email||'Employee');
      const summary=document.getElementById(summaryId),button=document.getElementById(buttonId);
      if(summary)summary.textContent=names.length?`${names.length} selected: ${names.join(', ')}`:'No employees selected.';
      if(button)button.textContent=names.length?`Employees (${names.length}) selected`:'Search and select employees';
    }
    function filterEmployeePicker(optionsId,query){
      const options=document.getElementById(optionsId);if(!options)return;const term=String(query||'').trim().toLocaleLowerCase();
      options.querySelectorAll('label.project-employee-dropdown-option').forEach(row=>{row.hidden=!!term&&!row.textContent.toLocaleLowerCase().includes(term);});
    }
    function loadProjectEmployeeTeam(projectId){
      const pth=typeof window.pth!=='undefined'?window.pth:'../';
      return fetch(pth+'View-List/Task_management/project_employee_LIST.php?project_id='+encodeURIComponent(projectId),{credentials:'same-origin'})
        .then(response=>response.json()).then(response=>{if(response.status!=='success')throw new Error(response.message||'Unable to load project employees.');projectTaskEmployees=Array.isArray(response.data)?response.data:[];populateCreateTaskEmployees();return projectTaskEmployees;});
    }

    window.openProjectDetails = function(projectId, action='') {
      activeProjectId=String(projectId||'');
      if(taskProjectFilter&&Array.from(taskProjectFilter.options).some(option=>option.value===activeProjectId))taskProjectFilter.value=activeProjectId;
      showTaskManagementView('projects');
      projectListPanel?.classList.add('task-view-content-hidden');
      projectControlsRow?.classList.add('task-view-content-hidden');
      if(projectDetailsPanel) projectDetailsPanel.hidden=false;
      const titleNode=document.getElementById('projectDetailsTitle');
      const descriptionNode=document.getElementById('projectDetailsDescription');
      const deadlineNode=document.getElementById('projectDetailsDeadline');
      const employeesNode=document.getElementById('projectDetailsEmployees');
      const projectTasksNode=document.getElementById('projectDetailsTasks');
      const projectTaskCountNode=document.getElementById('projectDetailsTaskCount');
      if(titleNode) titleNode.textContent='Loading project...';
      if(descriptionNode) descriptionNode.textContent='';
      const formData=new FormData(); formData.set('id',activeProjectId);
      const url=(typeof window.pth!=='undefined'?window.pth:'../')+'View-List/Task_management/project_SINGLE_DATA.php';
      fetch(url,{method:'POST',body:formData,credentials:'same-origin'}).then(r=>r.json()).then(response=>{
        if(response.status!=='success'||!response.data) throw new Error(response.message||'Unable to load project details.');
        currentProjectDetails=response.data;
        projectTaskEmployees=Array.isArray(currentProjectDetails.members)?currentProjectDetails.members:[];
        if(titleNode) titleNode.textContent=currentProjectDetails.title||'Untitled project';
        if(descriptionNode) descriptionNode.textContent=currentProjectDetails.description||'No description provided.';
        if(deadlineNode) deadlineNode.textContent=currentProjectDetails.deadline?String(currentProjectDetails.deadline).slice(0,10):'No deadline set';
        const members=currentProjectDetails.members||[];
        selectedProjectAssignmentIds.clear();
        members.forEach(person=>{const id=String(person.account_id||person.user_id||person.id||'');if(id)selectedProjectAssignmentIds.add(id);});
        renderEmployeeMultiSelect('projectAssignEmployeeOptions',allEmployees,selectedProjectAssignmentIds,'projectAssignEmployeeSelection','','employees[]');
        document.getElementById('projectAssignEmployeesForm').hidden=true;
        if(employeesNode) employeesNode.innerHTML=members.length?members.map(person=>`<div class="project-details-employee"><span>${escapeActivityText(person.name||'Employee')}</span><small>${escapeActivityText(person.email||'')}</small></div>`).join(''):'<p>No employees assigned yet.</p>';
        const projectTasks=Array.isArray(currentProjectDetails.tasks)?currentProjectDetails.tasks:[];
        if(projectTaskCountNode)projectTaskCountNode.textContent=`(${projectTasks.length})`;
        if(projectTasksNode)projectTasksNode.innerHTML=projectTasks.length?projectTasks.map(task=>`<article class="project-details-task" data-project-task="${Number(task.id)||0}" role="button" tabindex="0" title="Open this project's task list"><strong>${escapeActivityText(task.title||'Untitled task')}</strong><small class="project-details-task-deadline">Deadline: ${escapeActivityText(task.deadline||'Not set')}</small><p>${escapeActivityText(task.description||'No description')}</p><small>Assigned to: ${escapeActivityText(task.assigned_to||'Unassigned')}</small></article>`).join(''):'<p>No tasks assigned to this project yet.</p>';
        setProjectEditMode(action==='edit');
        if(action==='task') openCreateModal();
      }).catch(error=>{if(titleNode)titleNode.textContent='Project details unavailable';showTaskMessage(error.message||'Unable to load project details.');});
    };

    projectListPanel?.addEventListener('click',event=>{
      const actionButton=event.target.closest('[data-project-action]');
      if(actionButton){event.stopPropagation();window.openProjectDetails(actionButton.dataset.projectId,actionButton.dataset.projectAction);return;}
      const card=event.target.closest('[data-project-card]');
      if(card) window.openProjectDetails(card.dataset.projectCard);
    });
    projectListPanel?.addEventListener('keydown',event=>{
      const card=event.target.closest('[data-project-card]');
      if(card&&event.target===card&&(event.key==='Enter'||event.key===' ')){event.preventDefault();window.openProjectDetails(card.dataset.projectCard);}
    });
    document.getElementById('backToProjectsBtn')?.addEventListener('click',()=>{
      projectDetailsPanel.hidden=true; projectListPanel?.classList.remove('task-view-content-hidden'); projectControlsRow?.classList.remove('task-view-content-hidden'); currentProjectDetails=null; setProjectEditMode(false);
    });
    document.getElementById('projectDetailsEditBtn')?.addEventListener('click',()=>setProjectEditMode(true));
    document.getElementById('projectDetailsAssignEmployeesBtn')?.addEventListener('click',()=>{
      document.getElementById('projectDetailsDisplay').hidden=true;
      document.getElementById('projectDetailsEditForm').hidden=true;
      document.getElementById('projectAssignEmployeesForm').hidden=false;
      document.getElementById('projectAssignEmployeeSearch')?.focus();
    });
    document.getElementById('projectAssignEmployeeSearch')?.addEventListener('input',event=>filterEmployeePicker('projectAssignEmployeeOptions',event.target.value));
    document.getElementById('cancelProjectAssignEmployeesBtn')?.addEventListener('click',()=>{document.getElementById('projectAssignEmployeesForm').hidden=true;document.getElementById('projectDetailsDisplay').hidden=false;});
    document.getElementById('projectAssignEmployeesForm')?.addEventListener('submit',event=>{
      event.preventDefault(); if(!currentProjectDetails)return;
      const formData=new FormData(event.currentTarget); formData.set('project_id',String(currentProjectDetails.id));
      const url=(typeof window.pth!=='undefined'?window.pth:'../')+'View-List/Task_management/project_employee_ADD_UPDATE.php';
      fetch(url,{method:'POST',body:formData,credentials:'same-origin'}).then(r=>r.json()).then(response=>{
        if(response.status!=='success')throw new Error(response.message||'Unable to save project employees.');
        window.loadProjectsAndEmployees(()=>{renderProjects();window.openProjectDetails(currentProjectDetails.id);});
      }).catch(error=>showTaskMessage(error.message||'Unable to save project employees.'));
    });
    document.getElementById('projectDetailsAddTaskBtn')?.addEventListener('click',()=>openCreateModal());
    document.getElementById('projectDetailsTasks')?.addEventListener('click', event => {
      if (!event.target.closest('[data-project-task]')) return;
      window.openProjectTasks(currentProjectDetails?.id);
    });
    document.getElementById('projectDetailsTasks')?.addEventListener('keydown', event => {
      if ((event.key !== 'Enter' && event.key !== ' ') || !event.target.closest('[data-project-task]')) return;
      event.preventDefault();
      window.openProjectTasks(currentProjectDetails?.id);
    });
    document.getElementById('cancelProjectDetailsEditBtn')?.addEventListener('click',()=>setProjectEditMode(false));
    document.getElementById('projectDetailsEditForm')?.addEventListener('submit',event=>{
      event.preventDefault(); if(!currentProjectDetails)return;
      const formData=new FormData(event.currentTarget); formData.set('id',String(currentProjectDetails.id));
      const url=(typeof window.pth!=='undefined'?window.pth:'../')+'View-List/Task_management/project_ADD_UPDATE.php';
      fetch(url,{method:'POST',body:formData,credentials:'same-origin'}).then(r=>r.json()).then(response=>{
        if(response.status!=='success')throw new Error(response.message||'Unable to update project.');
        window.loadProjectsAndEmployees(()=>{renderProjects();window.openProjectDetails(currentProjectDetails.id);});
      }).catch(error=>showTaskMessage(error.message||'Unable to update project.'));
    });
    window.openProjectTasks = function(projectId = '') {
      activeProjectId = String(projectId || '');
      showTaskManagementView('assigned');
      if (taskProjectFilter) { taskProjectFilter.value = activeProjectId && Array.from(taskProjectFilter.options).some(option => option.value === activeProjectId) ? activeProjectId : 'all'; renderTaskTable(); }
      else renderTaskTable();
    };

    function populateTaskEmployeeFilter() {
      if (!taskEmployeeFilter) return;

      const selectedValue = taskEmployeeFilter.value || 'All';
      const employeesByName = new Map();
      const addEmployee = value => {
        const name = String(value || '').trim();
        const key = name.toLocaleLowerCase();
        if (name && !employeesByName.has(key)) employeesByName.set(key, name);
      };

      allEmployees.forEach(employee => addEmployee(
        employee?.name || employee?.full_name || employee?.fullname
      ));
      getAssignedProjectTasks().forEach(task => addEmployee(task?.employee || task?.assigned_to));

      const options = [new Option('All Employees', 'All')];
      Array.from(employeesByName.values())
        .sort((a, b) => a.localeCompare(b))
        .forEach(name => options.push(new Option(name, name)));
      taskEmployeeFilter.replaceChildren(...options);

      const selectedOption = Array.from(taskEmployeeFilter.options)
        .find(option => option.value.toLocaleLowerCase() === selectedValue.toLocaleLowerCase());
      taskEmployeeFilter.value = selectedOption ? selectedOption.value : 'All';
    }

    function populateTaskProjectFilter() {
      if (!taskProjectFilter) return;
      const selectedValue = taskProjectFilter.value || 'all';
      const projectsById = new Map();
      allProjects.forEach(project => {
        const id = String(project.id || '');
        if (id) projectsById.set(id, String(project.title || `Project #${id}`));
      });
      getAssignedProjectTasks().forEach(task => {
        const id = String(task.project_id || '');
        if (id && !projectsById.has(id)) projectsById.set(id, String(task.project_title || `Project #${id}`));
      });
      const options = [new Option('All projects', 'all'), new Option('No project', 'none')];
      Array.from(projectsById.entries()).sort((a, b) => a[1].localeCompare(b[1]))
        .forEach(([id, title]) => options.push(new Option(title, id)));
      taskProjectFilter.replaceChildren(...options);
      taskProjectFilter.value = Array.from(taskProjectFilter.options).some(option => option.value === selectedValue) ? selectedValue : 'all';
    }

    // ---- Load Projects & Employees from Database ----
    window.loadProjectsAndEmployees = function(callback) {
      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';

      Promise.all([
        fetch(pth + 'UxUi-Back/Tasks/fetch_projects/fetch_projects.php')
          .then(r => {
            if (!r.ok) throw new Error(`Project request failed (${r.status})`);
            return r.json();
          })
          .catch(error => {
            console.error('Unable to load projects:', error);
            return { status: 'error' };
          }),
        fetch(pth + 'UxUi-Back/Employee/fetch_employee/fetch_employee.php')
          .then(r => {
            if (!r.ok) throw new Error(`Employee request failed (${r.status})`);
            return r.json();
          })
          .catch(error => {
            console.error('Unable to load employees:', error);
            return { status: 'error' };
          })
      ]).then(([projectRes, empRes]) => {
        allProjects = projectRes && projectRes.status === 'success' && Array.isArray(projectRes.data)
          ? projectRes.data
          : [];
        if (!projectRes || projectRes.status !== 'success') {
          console.error('Unable to load projects:', projectRes?.message || 'Project list request failed.');
        }
        if (empRes && empRes.status === 'success' && Array.isArray(empRes.data)) {
          allEmployees = empRes.data;
        } else {
          allEmployees = [];
          console.error('Unable to load employees:', empRes?.message || 'Employee list request failed.');
        }

        populateTaskEmployeeFilter();
        populateTaskProjectFilter();
        populateProjectEmployeeFilter();
        populateCreateTaskEmployees();
        renderProjects();

        if (typeof callback === 'function') callback();
      });
    };

    function populateCreateTaskEmployees() {
      const options = document.getElementById('createTaskEmployees');
      if (!options) return;
      options.replaceChildren();
      projectTaskEmployees.forEach(employee => {
        const id = String(employee.account_id || employee.user_id || employee.id || '');
        if (!id) return;
        const label = document.createElement('label');
        label.className = 'project-employee-dropdown-option';
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.name = 'employees[]';
        checkbox.value = id;
        checkbox.checked = selectedTaskAssigneeIds.has(id);
        checkbox.addEventListener('change', () => {
          if (checkbox.checked) selectedTaskAssigneeIds.add(id);
          else selectedTaskAssigneeIds.delete(id);
          updateTaskAssigneeSummary();
        });
        const details = document.createElement('span');
        const name = document.createElement('strong');
        name.textContent = employee.name || employee.full_name || employee.fullname || employee.email || 'Employee';
        details.appendChild(name);
        if (employee.email && employee.email !== name.textContent) {
          const email = document.createElement('small');
          email.textContent = employee.email;
          details.appendChild(email);
        }
        label.append(checkbox, details);
        options.appendChild(label);
      });
      if (!options.children.length) {
        const empty = document.createElement('div');
        empty.className = 'project-employee-dropdown-option';
        empty.textContent = 'No employees available.';
        options.appendChild(empty);
      }
      filterCreateTaskEmployees();
      updateTaskAssigneeSummary();
    }

    function filterCreateTaskEmployees() {
      const query = String(document.getElementById('createTaskEmployeeSearch')?.value || '').trim().toLocaleLowerCase();
      const options = document.getElementById('createTaskEmployees');
      if (!options) return;
      let matches = 0;
      options.querySelectorAll('label.project-employee-dropdown-option').forEach(option => {
        const visible = !query || option.textContent.toLocaleLowerCase().includes(query);
        option.hidden = !visible;
        if (visible) matches++;
      });
      let empty = options.querySelector('[data-search-empty]');
      if (query && matches === 0) {
        if (!empty) {
          empty = document.createElement('div');
          empty.dataset.searchEmpty = '1';
          empty.className = 'project-employee-dropdown-option';
          options.appendChild(empty);
        }
        empty.textContent = 'No employees match this search.';
      } else if (empty) empty.remove();
    }

    function updateTaskAssigneeSummary() {
      const summary = document.getElementById('createTaskEmployeeSelection');
      const button = document.getElementById('createTaskEmployeeDropdownButton');
      if (!summary || !button) return;
      const names = projectTaskEmployees.filter(employee => selectedTaskAssigneeIds.has(String(employee.account_id || employee.user_id || employee.id || '')))
        .map(employee => employee.name || employee.full_name || employee.fullname || employee.email || 'Employee');
      summary.textContent = names.length
        ? `${names.length} selected: ${names.join(', ')}. A task will be created for each selected employee.`
        : 'No employees selected. A task will be created for each selected employee.';
      button.textContent = names.length ? `Employees (${names.length}) selected` : 'Search and select employees';
    }

    document.getElementById('createTaskEmployeeSearch')?.addEventListener('input', filterCreateTaskEmployees);
    document.getElementById('projectDetailsEmployeeSearch')?.addEventListener('input',event=>filterEmployeePicker('projectDetailsEmployeeOptions',event.target.value));
    document.getElementById('createTaskForm')?.addEventListener('reset', () => {
      selectedTaskAssigneeIds.clear();
      const search = document.getElementById('createTaskEmployeeSearch');
      const dropdown = document.getElementById('createTaskEmployeeDropdown');
      if (search) search.value = '';
      if (dropdown) dropdown.open = false;
      window.setTimeout(populateCreateTaskEmployees, 0);
    });

    window.loadTaskFilterEmployees = function() {
      window.loadProjectsAndEmployees();
    };

    function populateProjectSelect(projectSelectId, selectedProjectId = '') {
      const select = document.getElementById(projectSelectId);
      if (!select) return;
      select.replaceChildren(new Option(allProjects.length ? 'Select Project' : 'No projects available', ''));
      allProjects.forEach(project => {
        select.add(new Option(project.title || `Project #${project.id}`, String(project.id)));
      });
      if (selectedProjectId) select.value = String(selectedProjectId);
    }

    // ---- Search Employees for the Selected Project ----
    function populateEmployees(projectSelectId, empSelectId, searchInputId, selectedEmp = '') {
      const projectSelect = document.getElementById(projectSelectId);
      const searchInput = document.getElementById(searchInputId);
      const resultsId = searchInputId.replace('Search', 'Results');
      const results = document.getElementById(resultsId);
      if (!projectSelect || !searchInput) return;

      const normalize = value => String(value || '').trim().toLocaleLowerCase();
      const selectedEmployee = selectedEmp
        ? projectTaskEmployees.find(employee =>
            normalize(employee.name) === normalize(selectedEmp) ||
            normalize(employee.email) === normalize(selectedEmp)
          )
        : null;
      const selectedEmployeeName = selectedEmployee?.name || selectedEmp;
      if (selectedEmployeeName && searchInput) searchInput.value = selectedEmployeeName;

      const query = normalize(searchInput?.value);
      const matchingEmps = projectTaskEmployees.filter(employee =>
        normalize(employee.name).includes(query) || normalize(employee.email).includes(query)
      );

      results?.replaceChildren();
      matchingEmps.forEach(employee => {
        if (results) {
          const option = document.createElement('button');
          option.type = 'button';
          option.className = 'employee-search-option';
          option.dataset.employeeName = employee.name || '';
          option.textContent = employee.name || '';
          if (employee.dept) {
            const detail = document.createElement('span');
            detail.textContent = employee.dept;
            option.append(detail);
          }
          results.append(option);
        }
      });
      if (results) results.hidden = !searchInput.matches(':focus') && !query;

      const exactMatch = matchingEmps.find(employee => normalize(employee.name) === query);
      const selectedMatch = matchingEmps.find(employee =>
        normalize(employee.name) === normalize(selectedEmployeeName)
      );
      if (selectedEmployeeName && selectedMatch) {
        searchInput.value = selectedMatch.name;
      } else if (exactMatch) {
        searchInput.value = exactMatch.name;
      }
    }

    function bindEmployeePicker(projectSelectId, searchInputId) {
      const searchInput = document.getElementById(searchInputId);
      const results = document.getElementById(searchInputId.replace('Search', 'Results'));
      if (!searchInput || !results) return;
      const clearAutofilledEmail = () => {
        const value = String(searchInput.value || '').trim();
        if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) searchInput.value = '';
      };
      clearAutofilledEmail();
      window.setTimeout(clearAutofilledEmail, 300);
      window.setTimeout(clearAutofilledEmail, 1000);
      const updateResults = () => {
        clearAutofilledEmail();
        populateEmployees(projectSelectId, '', searchInputId);
      };
      searchInput.addEventListener('input', updateResults);
      searchInput.addEventListener('focus', updateResults);
      results.addEventListener('mousedown', event => event.preventDefault());
      results.addEventListener('click', event => {
        const option = event.target.closest('.employee-search-option');
        if (!option) return;
        searchInput.value = option.dataset.employeeName || '';
        results.hidden = true;
      });
      searchInput.addEventListener('blur', () => window.setTimeout(() => {
        results.hidden = true;
      }, 120));
      document.getElementById(projectSelectId)?.addEventListener('change',event=>{
        searchInput.value=''; results.replaceChildren(); results.hidden=true;
        loadProjectEmployeeTeam(event.target.value).then(()=>populateEmployees(projectSelectId,'',searchInputId)).catch(error=>showTaskMessage(error.message||'Unable to load project employees.'));
      });
    }

    bindEmployeePicker('editTaskProject', 'editTaskEmployeeSearch');
    // ---- Create Task Modal Handler ----
    const openCreateTaskBtn = document.getElementById('openCreateTaskBtn');
    const createTaskModal = document.getElementById('createTaskModal');
    const closeCreateTaskModal = document.getElementById('closeCreateTaskModal');
    const cancelCreateTaskModal = document.getElementById('cancelCreateTaskModal');
    const createTaskForm = document.getElementById('createTaskForm');

    function openCreateModal() { 
      const projectId = activeProjectId;
      if (!projectId || projectId === 'all' || projectId === 'none') {
        showTaskMessage('Open a project from the Projects tab before creating a task.');
        return;
      }
      createTaskForm?.reset();
      const projectContext = document.getElementById('createTaskProject');
      if (projectContext) projectContext.value = projectId;
      const ready=()=>{createTaskModal?.classList.add('active');};
      if(String(currentProjectDetails?.id||'')===String(projectId)){projectTaskEmployees=currentProjectDetails.members||[];populateCreateTaskEmployees();ready();}
      else loadProjectEmployeeTeam(projectId).then(ready).catch(error=>showTaskMessage(error.message||'Unable to load project employees.'));
    }

    function closeCreateModal() { 
      createTaskModal?.classList.remove('active'); 
      createTaskForm?.reset(); 
      selectedTaskAssigneeIds.clear();
      updateTaskAssigneeSummary();
    }

    if (openCreateTaskBtn) openCreateTaskBtn.addEventListener('click', openCreateModal);
    if (closeCreateTaskModal) closeCreateTaskModal.addEventListener('click', closeCreateModal);
    if (cancelCreateTaskModal) cancelCreateTaskModal.addEventListener('click', closeCreateModal);
    createTaskModal?.addEventListener('click', (e) => { 
      if (e.target === createTaskModal) closeCreateModal(); 
    });

    if (createTaskForm) {
      createTaskForm.addEventListener('submit', (e) => {
        e.preventDefault();
        if (selectedTaskAssigneeIds.size === 0) {
          showTaskMessage('Select at least one employee to assign this task.');
          return;
        }
        const formData = new FormData(createTaskForm);
        const createUrl = (typeof window.pth !== 'undefined' ? window.pth : '../') + 'UxUi-Back/Tasks/create_task/create_task.php';
        fetch(createUrl, { method: 'POST', body: formData })
          .then(res => res.json())
          .then(res => {
            if (res.status === 'success') {
              const projectId=String(formData.get('project_id')||activeProjectId||'');
              closeCreateModal();
              window.fetchAdminTasks();
              window.loadProjectsAndEmployees(()=>{
                renderProjects();
                if(projectDetailsPanel&&!projectDetailsPanel.hidden&&String(currentProjectDetails?.id||'')===projectId)window.openProjectDetails(projectId);
              });
            } else {
              showTaskMessage(res.message || 'Error creating task.');
            }
          })
          .catch((error) => {
            showTaskMessage(error.message || 'Unable to create task. Please check your connection and try again.');
            console.error('Unable to create task:', error);
          });
      });
    }

    // ---- Create Project Modal Handler ----
    const createProjectModal = document.getElementById('createProjectModal');
    const createProjectForm = document.getElementById('createProjectForm');

    function closeCreateProjectModal() {
      createProjectModal?.classList.remove('active');
      createProjectForm?.reset();
      document.getElementById('projectFormId').value='';
      const modalTitle=createProjectModal?.querySelector('.w3-modal-header h3');
      const submitButton=createProjectForm?.querySelector('[type="submit"]');
      if(modalTitle)modalTitle.textContent='Create Project';
      if(submitButton)submitButton.textContent='Create Project';
    }

    document.getElementById('closeCreateProjectModal')?.addEventListener('click', closeCreateProjectModal);
    document.getElementById('cancelCreateProjectModal')?.addEventListener('click', closeCreateProjectModal);
    createProjectModal?.addEventListener('click', event => {
      if (event.target === createProjectModal) closeCreateProjectModal();
    });

    createProjectForm?.addEventListener('submit', event => {
      event.preventDefault();
      const editing=Boolean(document.getElementById('projectFormId')?.value);
      const createProjectUrl = (typeof window.pth !== 'undefined' ? window.pth : '../') + (editing ? 'View-List/Task_management/project_ADD_UPDATE.php' : 'UxUi-Back/Tasks/create_project/create_project.php');
      fetch(createProjectUrl, { method: 'POST', body: new FormData(createProjectForm) })
        .then(response => response.json())
        .then(response => {
          if (response.status !== 'success' || !response.data?.id) {
            showTaskMessage(response.message || 'Unable to create project.');
            return;
          }
          closeCreateProjectModal();
          if(editing){window.loadProjectsAndEmployees(()=>{renderProjects();window.openProjectDetails(response.data.id);});return;}
          window.loadProjectsAndEmployees(() => {
            renderProjects();
            window.openProjectDetails(response.data.id);
          });
        })
        .catch(error => {
          showTaskMessage('Unable to create project. Please check your connection and try again.');
          console.error('Unable to create project:', error);
        });
    });

    document.getElementById('openCreateProjectPageBtn')?.addEventListener('click', () => {
      window.loadProjectsAndEmployees(() => {
        createProjectForm?.reset();
        document.getElementById('projectFormId').value='';
        const modalTitle=createProjectModal?.querySelector('.w3-modal-header h3');
        const submitButton=createProjectForm?.querySelector('[type="submit"]');
        if(modalTitle)modalTitle.textContent='Create Project';
        if(submitButton)submitButton.textContent='Create Project';
        createProjectModal?.classList.add('active');
      });
    });

    // ---- Edit Task Modal Handler ----
    const editTaskModal = document.getElementById('editTaskModal');
    const closeEditTaskModal = document.getElementById('closeEditTaskModal');
    const cancelEditTaskModal = document.getElementById('cancelEditTaskModal');
    const editTaskForm = document.getElementById('editTaskForm');

    function closeEditModal() { 
      editTaskModal?.classList.remove('active'); 
      editTaskForm?.reset(); 
      populateEmployees('editTaskProject', 'editTaskEmployee', 'editTaskEmployeeSearch');
    }

    if (closeEditTaskModal) closeEditTaskModal.addEventListener('click', closeEditModal);
    if (cancelEditTaskModal) cancelEditTaskModal.addEventListener('click', closeEditModal);
    editTaskModal?.addEventListener('click', (e) => { 
      if (e.target === editTaskModal) closeEditModal(); 
    });

    // ---- View Task Modal Handler ----
    function closeViewTaskModal() {
      document.getElementById('viewTaskModal')?.classList.remove('active');
    }
    document.getElementById('closeViewTaskModal')?.addEventListener('click', closeViewTaskModal);
    document.getElementById('closeViewTaskModalBtn')?.addEventListener('click', closeViewTaskModal);
    document.getElementById('viewTaskModal')?.addEventListener('click', (e) => {
      if (e.target === document.getElementById('viewTaskModal')) closeViewTaskModal();
    });

    window.viewTask = function (id) {
      const task = tasks.find(t => Number(t.id) === Number(id));
      if (!task) return;

      const el = id => document.getElementById(id);
      if (el('viewTaskTitle')) el('viewTaskTitle').textContent = task.title || 'Untitled Task';
      if (el('viewTaskProjectHeader')) el('viewTaskProjectHeader').textContent = task.project_title || 'Project';
      if (el('viewTaskEmployee')) el('viewTaskEmployee').textContent = task.employee || task.assigned_to || 'Staff';
      if (el('viewTaskDeadline')) el('viewTaskDeadline').textContent = task.deadline || '—';

      const priorityPill = el('viewTaskPriorityPill');
      if (priorityPill) {
        priorityPill.textContent = task.priority || 'Medium';
        priorityPill.className = 'task-pill pill-' + (task.priority || 'Medium').toLowerCase();
      }

      const statusPill = el('viewTaskStatusPill');
      if (statusPill) {
        statusPill.textContent = task.status || 'Pending';
        statusPill.className = 'task-pill ' + (task.status === 'Completed' ? 'pill-completed' : (task.status === 'In Progress' ? 'pill-progress' : 'pill-pending'));
      }

      const modePill = el('viewTaskModePill');
      if (modePill) {
        modePill.textContent = task.mode || 'Online';
        modePill.className = 'task-pill ' + ((task.mode || '').toLowerCase() === 'online' ? 'pill-online' : 'pill-onsite');
      }

      const descEl = el('viewTaskDesc');
      if (descEl) {
        descEl.textContent = task.description || 'No additional details provided.';
      }

      const attachmentsEl = el('viewTaskAttachments');
      const attachments = Array.isArray(task.attachments) ? task.attachments : [];
      if (attachmentsEl) {
        attachmentsEl.replaceChildren();
        if (!attachments.length) {
          const empty = document.createElement('span');
          empty.textContent = 'No photos or PDF files have been added.';
          empty.style.cssText = 'color:#64748b; font-size:13px;';
          attachmentsEl.appendChild(empty);
        }
        attachments.forEach(attachment => {
          const link = document.createElement('a');
          const basePath = typeof window.pth !== 'undefined' ? window.pth : '../';
          link.href = basePath + String(attachment.file_path || '').replace(/^\/+/, '');
          link.target = '_blank';
          link.rel = 'noopener';
          link.textContent = attachment.original_name || 'Open attachment';
          link.style.cssText = 'display:block; padding:9px 11px; border:1px solid #dbe3ee; border-radius:8px; background:#f8fafc; color:#1d4ed8; font-size:13px; font-weight:700; text-decoration:none; overflow-wrap:anywhere;';
          attachmentsEl.appendChild(link);
        });
      }

      const editBtn = el('editFromViewModalBtn');
      if (editBtn) {
        editBtn.onclick = () => {
          closeViewTaskModal();
          window.editTask(task.id);
        };
      }

      document.getElementById('viewTaskModal')?.classList.add('active');
    };

    window.editTask = function (id) {
      const task = tasks.find(t => Number(t.id) === Number(id));
      if (!task) return;

      const el = id => document.getElementById(id);
      if (el('editTaskId')) el('editTaskId').value = task.id;
      if (el('editTaskTitle')) el('editTaskTitle').value = task.title || '';
      if (el('editTaskDescription')) el('editTaskDescription').value = task.description || '';
      if (el('editTaskMode')) el('editTaskMode').value = task.mode || 'Online';
      if (el('editTaskPriority')) el('editTaskPriority').value = task.priority || 'Medium';
      if (el('editTaskDeadline')) el('editTaskDeadline').value = task.deadline || '';
      if (el('editTaskStatus')) el('editTaskStatus').value = task.status || 'Pending';

      const taskEmp = task.employee || task.assigned_to || '';
      const employeeSearch = document.getElementById('editTaskEmployeeSearch');
      if (employeeSearch) employeeSearch.value = String(taskEmp).includes('@') ? '' : taskEmp;

      window.loadProjectsAndEmployees(() => {
        const matchingProject = allProjects.find(project =>
          String(project.title || '').trim().toLocaleLowerCase() ===
          String(task.project_title || '').trim().toLocaleLowerCase()
        );
        populateProjectSelect('editTaskProject', task.project_id || matchingProject?.id || '');
        const projectSelect = document.getElementById('editTaskProject');
        if (projectSelect && !projectSelect.value && task.project_id) {
          projectSelect.add(new Option(task.project_title || `Project #${task.project_id}`, String(task.project_id)));
          projectSelect.value = String(task.project_id);
        }
        if (employeeSearch) employeeSearch.value = String(taskEmp).includes('@') ? '' : taskEmp;
        loadProjectEmployeeTeam(projectSelect?.value||'').then(()=>populateEmployees('editTaskProject', 'editTaskEmployee', 'editTaskEmployeeSearch', taskEmp));
      });

      editTaskModal?.classList.add('active');
    };

    if (editTaskForm) {
      editTaskForm.addEventListener('submit', (e) => {
        e.preventDefault();
        if (editTaskForm.dataset.submitting === 'true') return;
        const taskId = String(document.getElementById('editTaskId')?.value || '').trim();
        if (!taskId) {
          showTaskMessage('The task ID is missing. Close this form and open the task again.');
          return;
        }
        editTaskForm.dataset.submitting = 'true';
        const submitButton = editTaskForm.querySelector('[type="submit"]');
        if (submitButton) submitButton.disabled = true;
        const formData = new FormData(editTaskForm);
        formData.set('id', taskId);
        const employeeName = String(document.getElementById('editTaskEmployeeSearch')?.value || '').trim();
        const selectedEmployee = projectTaskEmployees.find(employee =>
          String(employee.name || '').trim().toLocaleLowerCase() === employeeName.toLocaleLowerCase()
        );
        formData.set('employee', employeeName);
        formData.set('employee_user_id', selectedEmployee?.account_id || selectedEmployee?.user_id || '');
        formData.append('updater_role', 'admin');
        const editUrl = (typeof window.pth !== 'undefined' ? window.pth : '../') + 'UxUi-Back/Tasks/update_task/update_task.php';

        fetch(editUrl, { method: 'POST', body: formData })
          .then(res => res.json())
          .then(res => {
            if (res.status === 'success') {
              
              closeEditModal();
              window.fetchAdminTasks();
            } else {
              showTaskMessage(res.message || 'Error updating task.');
            }
          })
          .catch((error) => {
            showTaskMessage('Unable to update task. Please check your connection and try again.');
            console.error('Unable to update task:', error);
          })
          .finally(() => {
            editTaskForm.dataset.submitting = 'false';
            if (submitButton) submitButton.disabled = false;
          });
      });
    }

    // ---- Delete Task Handler ----
    window.deleteTask = function (id) {
      showTaskConfirmation('Delete this task?', () => {
        const deleteUrl = (typeof window.pth !== 'undefined' ? window.pth : '../') + 'UxUi-Back/Tasks/delete_task/delete_task.php';
        const formData = new FormData();
        formData.append('id', id);
        fetch(deleteUrl, { method: 'POST', body: formData })
          .then(res => res.json())
          .then(res => {
            if (res.status === 'success') window.fetchAdminTasks();
            else showTaskMessage(res.message || 'Could not delete task.');
          })
          .catch(() => showTaskMessage('Unable to delete task. Please try again.'));
      });
    };

    // Initial Load from DB
    showTaskManagementView('projects');
    window.loadTaskFilterEmployees();
    window.fetchDailyWorkActivities().finally(() => window.fetchAdminTasks());
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
</script>
