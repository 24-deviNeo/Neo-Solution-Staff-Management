<script type="text/javascript">
 function setSidebarActive(pageName) {
   document.querySelectorAll('.wwjm-sidebar-nav-item, .sidebar-link, .sidebar-sublink, .admin-bottom-nav-link').forEach(function(item){
     var isMatch = item.getAttribute('data-page') === pageName;
     item.classList.toggle('active', isMatch);
     item.classList.toggle('wwjm-sidebar-active', isMatch);
   });

   sessionStorage.setItem('adminPortalActivePage', pageName);
 }

 function setSuperAdminDashboardSectionDisplay(id, displayValue) {
   var section = document.getElementById(id);
   if (section) {
     section.style.display = displayValue;
   }
 }

function Super_Admin_user_dashboard_close_all() {
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_01", "none");
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_02_employees", "none");
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_03_documents", "none");
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_04_bank_details", "none");
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_05_departments", "none");
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_06_job_roles", "none");
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_07_task_management", "none");
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_11_daily_work_plan", "none");
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_08_leave_requests", "none");
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_09_notifications", "none");
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_10_settings", "none");
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_12_staff_info", "none");

 }

 function Super_Admin_user_dashboard_01_OPEN() {
  Super_Admin_user_dashboard_close_all();
  var el = document.getElementById("Super_Admin_user_dashboard_01");
  if (el) el.style.display = "block";
  setSidebarActive('dashboard');
  if (typeof window.playDashboardChartAnimations === 'function') {
    window.playDashboardChartAnimations();
  }
 }

function Super_Admin_user_dashboard_02_OPEN() {
 Super_Admin_user_dashboard_close_all();
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_02_employees", "block");
 setSidebarActive('employees');
 if (typeof window.fetchAdminEmployees === 'function') {
   window.fetchAdminEmployees();
 }
}

  function Super_Admin_user_dashboard_03_OPEN() {
    Super_Admin_user_dashboard_close_all();
    var el = document.getElementById("Super_Admin_user_dashboard_03_documents");
    if (el) el.style.display = "block";
    setSidebarActive('documents');
    if (typeof window.switchAdminDocTab === 'function') {
      window.switchAdminDocTab('documents');
    } else if (typeof window.loadAdminDocuments === 'function') {
      window.loadAdminDocuments();
    }
  }

  function Super_Admin_user_dashboard_03_REQUESTS_OPEN() {
    Super_Admin_user_dashboard_close_all();
    var el = document.getElementById("Super_Admin_user_dashboard_03_documents");
    if (el) el.style.display = "block";
    setSidebarActive('documents');
    if (typeof window.switchAdminDocTab === 'function') {
      window.switchAdminDocTab('requests');
    } else if (typeof window.loadDocumentRequests === 'function') {
      window.loadDocumentRequests();
    }
  }

function Super_Admin_user_dashboard_04_OPEN() {
  Super_Admin_user_dashboard_close_all();
  var el = document.getElementById("Super_Admin_user_dashboard_04_bank_details");
  if (el) el.style.display = "block";
  setSidebarActive('bank_details');
  if (typeof window.loadAdminBankDetails === 'function') {
    window.loadAdminBankDetails();
  }
}

function Super_Admin_user_dashboard_05_OPEN() {
  Super_Admin_user_dashboard_close_all();
  setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_05_departments", "block");
  setSidebarActive('departments');
  if (typeof window.fetchAdminDepartments === 'function') {
    window.fetchAdminDepartments();
  }
}

function Super_Admin_user_dashboard_06_OPEN() {
  Super_Admin_user_dashboard_close_all();
  setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_06_job_roles", "block");
  setSidebarActive('job_roles');
  if (typeof window.loadLiveDepartmentsIntoJobRoles === 'function') {
    window.loadLiveDepartmentsIntoJobRoles();
  }
  if (typeof window.fetchAdminJobRoles === 'function') {
    window.fetchAdminJobRoles();
  }
}

 function Super_Admin_user_dashboard_07_OPEN(statusFilter) {
  Super_Admin_user_dashboard_close_all();
  setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_07_task_management", "block");
  setSidebarActive('task_management');
  var statusSelect = document.getElementById('taskStatusFilter');
  if (statusSelect) {
    statusSelect.value = statusFilter || 'All';
    statusSelect.dispatchEvent(new Event('change', { bubbles: true }));
  }
  if (typeof window.fetchAdminTasks === 'function') {
    window.fetchAdminTasks();
  }
}

function Super_Admin_user_dashboard_11_OPEN() {
  Super_Admin_user_dashboard_close_all();
  setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_11_daily_work_plan", "block");
  setSidebarActive('daily_work_plan');
  if (typeof window.fetchDailyWorkActivities === 'function') window.fetchDailyWorkActivities();
}

 function Super_Admin_user_dashboard_08_OPEN() {
  Super_Admin_user_dashboard_close_all();
  var el = document.getElementById("Super_Admin_user_dashboard_08_leave_requests");
  if (el) el.style.display = "block";
  setSidebarActive('leave_requests');
  if (typeof window.fetchAdminLeaveRequests === 'function') {
    window.fetchAdminLeaveRequests();
  }
 }
 function Super_Admin_user_dashboard_09_OPEN() {
  Super_Admin_user_dashboard_close_all();
  var el = document.getElementById("Super_Admin_user_dashboard_09_notifications");
  if (el) el.style.display = "block";
  setSidebarActive('notifications');
  if (typeof window.fetchAdminNotifications === 'function') {
    window.fetchAdminNotifications();
  }
 }

function Super_Admin_user_dashboard_10_OPEN() {
 Super_Admin_user_dashboard_close_all();
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_10_settings", "block");
 setSidebarActive('settings');
 if (typeof window.fetchAdminSettings === 'function') {
   window.fetchAdminSettings();
 }
}

function Super_Admin_user_dashboard_12_OPEN() {
 Super_Admin_user_dashboard_close_all();
 setSuperAdminDashboardSectionDisplay("Super_Admin_user_dashboard_12_staff_info", "block");
 setSidebarActive('staff_info');
}

function Super_Admin_user_dashboard_restore_active_page() {
  var pageOpeners = {
    dashboard: Super_Admin_user_dashboard_01_OPEN,
    employees: Super_Admin_user_dashboard_02_OPEN,
    documents: Super_Admin_user_dashboard_03_OPEN,
    bank_details: Super_Admin_user_dashboard_04_OPEN,
    departments: Super_Admin_user_dashboard_05_OPEN,
    job_roles: Super_Admin_user_dashboard_06_OPEN,
    task_management: Super_Admin_user_dashboard_07_OPEN,
    daily_work_plan: Super_Admin_user_dashboard_11_OPEN,
    leave_requests: Super_Admin_user_dashboard_08_OPEN,
    notifications: Super_Admin_user_dashboard_09_OPEN,
    settings: Super_Admin_user_dashboard_10_OPEN,
    staff_info: Super_Admin_user_dashboard_12_OPEN
  };
  var openPage = pageOpeners[sessionStorage.getItem('adminPortalActivePage')];
  if (typeof openPage !== 'function') {
    openPage = Super_Admin_user_dashboard_01_OPEN;
  }
  openPage();
}

 
// Backward compatibility bridge for sidebar & existing calls
window.Admin_user_dashboard_close_all = Super_Admin_user_dashboard_close_all;
window.Admin_user_dashboard_01_OPEN = Super_Admin_user_dashboard_01_OPEN;
window.Admin_user_dashboard_02_OPEN = Super_Admin_user_dashboard_02_OPEN;
window.Admin_user_dashboard_03_OPEN = Super_Admin_user_dashboard_03_OPEN;
window.Admin_user_dashboard_03_REQUESTS_OPEN = Super_Admin_user_dashboard_03_REQUESTS_OPEN;
window.Admin_user_dashboard_04_OPEN = Super_Admin_user_dashboard_04_OPEN;
window.Admin_user_dashboard_05_OPEN = Super_Admin_user_dashboard_05_OPEN;
window.Admin_user_dashboard_06_OPEN = Super_Admin_user_dashboard_06_OPEN;
window.Admin_user_dashboard_07_OPEN = Super_Admin_user_dashboard_07_OPEN;
window.Admin_user_dashboard_08_OPEN = Super_Admin_user_dashboard_08_OPEN;
window.Admin_user_dashboard_09_OPEN = Super_Admin_user_dashboard_09_OPEN;
window.Admin_user_dashboard_10_OPEN = Super_Admin_user_dashboard_10_OPEN;
window.Admin_user_dashboard_12_OPEN = Super_Admin_user_dashboard_12_OPEN;
</script>
