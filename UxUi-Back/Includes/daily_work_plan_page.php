<?php
$dailyPageId = $dailyWorkPageId ?? 'dailyWorkPlanPage';
$dailyIsSuperAdmin = strpos($dailyPageId, 'Super_Admin_') === 0;
$dailySidebarOpen = 'typeof openAdminSidebar === \'function\' ? openAdminSidebar() : null';
$dailyNotificationsOpen = $dailyIsSuperAdmin ? 'typeof Super_Admin_user_dashboard_09_OPEN === \'function\' ? Super_Admin_user_dashboard_09_OPEN() : null' : 'typeof Admin_user_dashboard_09_OPEN === \'function\' ? Admin_user_dashboard_09_OPEN() : null';
$dailyProfileOpen = $dailyIsSuperAdmin ? 'typeof Super_Admin_user_dashboard_10_OPEN === \'function\' ? Super_Admin_user_dashboard_10_OPEN() : null' : 'typeof Admin_user_dashboard_10_OPEN === \'function\' ? Admin_user_dashboard_10_OPEN() : null';
$dailyRoleName = $dailyIsSuperAdmin ? 'Super Admin' : 'Admin';
?>
<main id="<?php echo htmlspecialchars($dailyPageId, ENT_QUOTES, 'UTF-8'); ?>" class="w3-container daily-work-page" style="display:none; padding:24px;">
  <header class="daily-work-topbar" aria-label="Daily work plans navigation">
    <div class="daily-work-topbar-left">
      <button type="button" class="daily-work-menu-btn" aria-label="Open menu" onclick="<?php echo $dailySidebarOpen; ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12h18"/><path d="M3 6h18"/><path d="M3 18h18"/></svg>
      </button>
      <h2>Daily Work Plans</h2>
    </div>
    <div class="daily-work-topbar-right">
      <button type="button" class="daily-work-notification-btn" aria-label="Notifications" title="Notifications" onclick="<?php echo $dailyNotificationsOpen; ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
        <span class="daily-work-notification-dot"></span>
      </button>
      <button type="button" class="daily-work-profile-pill" title="Profile &amp; Settings" onclick="<?php echo $dailyProfileOpen; ?>">
        <span class="daily-work-profile-avatar">AU</span>
        <span class="daily-work-profile-name"><?php echo htmlspecialchars($dailyRoleName, ENT_QUOTES, 'UTF-8'); ?></span>
      </button>
    </div>
  </header>
  <section class="daily-work-activity-panel" id="dailyWorkActivityPanel" aria-label="Daily work plans and updates">
    <div class="daily-work-activity-toolbar">
      <p class="task-count-text" id="dailyWorkActivityCount">Loading daily work activity...</p>
      <div class="daily-work-activity-controls" aria-label="Filter daily work records">
        <div class="task-search-box">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input type="search" id="dailyWorkActivitySearch" autocomplete="off" placeholder="Search employees, plans, updates, or status...">
        </div>
        <label class="daily-work-filter-field">Employee<select id="dailyWorkEmployeeFilter" aria-label="Filter by employee"><option value="">All employees</option></select></label>
        <label class="daily-work-filter-field">Plan date<input type="date" id="dailyWorkDateFilter" aria-label="Filter by plan date"></label>
        <button type="button" id="clearDailyWorkActivityFilters">Clear filters</button>
      </div>
    </div>
    <div class="daily-work-board-columns" id="dailyWorkActivityBoard" aria-live="polite">
      <div class="daily-work-board-loading">Loading daily work plans...</div>
    </div>
  </section>
</main>
<style>
  .daily-work-page { min-height:100%; box-sizing:border-box; }
  .daily-work-page,
  .daily-work-page * { box-sizing:border-box; }
  .daily-work-page { color:#1e293b; }
  .daily-work-topbar {
    display:flex;
    align-items:center;
    justify-content:space-between;
    width:calc(100% + 48px);
    min-width:0;
    height:64px;
    min-height:64px;
    max-height:64px;
    margin:-24px -24px 28px;
    padding:0 24px;
    box-sizing:border-box;
    background:#fff;
    border-bottom:1px solid #e2e8f0;
    box-shadow:0 1px 3px rgba(20,25,60,.03);
    position:sticky;
    top:0;
    z-index:1000;
  }
  .daily-work-topbar-left,
  .daily-work-topbar-right { display:flex; align-items:center; min-width:0; }
  .daily-work-topbar-left { flex:1 1 auto; gap:6px; }
  .daily-work-topbar-right { flex:0 0 auto; gap:12px; }
  .daily-work-topbar h2 { margin:0; min-width:0; color:#14204d !important; font-size:22px !important; font-weight:800 !important; line-height:1.2; letter-spacing:-.3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .daily-work-menu-btn,
  .daily-work-notification-btn { display:inline-flex; align-items:center; justify-content:center; border:0; cursor:pointer; flex:0 0 auto; }
  .daily-work-menu-btn { width:38px !important; height:38px !important; min-width:38px !important; min-height:38px !important; max-width:38px !important; max-height:38px !important; padding:0 !important; border-radius:8px; background:#eef2ff; color:#14204d; }
  .daily-work-menu-btn svg { width:20px !important; height:20px !important; max-width:20px !important; max-height:20px !important; display:inline-block !important; }
  .daily-work-notification-btn { position:relative; width:40px !important; height:40px !important; min-width:40px !important; min-height:40px !important; max-width:40px !important; max-height:40px !important; padding:0 !important; border-radius:50%; background:#eef2ff; color:#14204d; }
  .daily-work-notification-btn svg { width:18px !important; height:18px !important; max-width:18px !important; max-height:18px !important; display:inline-block !important; }
  .daily-work-notification-dot { position:absolute; top:8px; right:9px; width:7px; height:7px; border:2px solid #fff; border-radius:50%; background:#ef4444; }
  .daily-work-profile-pill { display:inline-flex; align-items:center; gap:8px; height:40px !important; padding:5px 14px 5px 5px !important; border:1px solid #e2e8f0; border-radius:999px; background:#f8fafc; color:#14204d; font:inherit; font-size:13.5px !important; font-weight:700; cursor:pointer; }
  .daily-work-profile-avatar { display:inline-flex; align-items:center; justify-content:center; width:30px !important; height:30px !important; min-width:30px !important; min-height:30px !important; max-width:30px !important; max-height:30px !important; border-radius:50%; background:#14204d; color:#fff; font-size:11.5px !important; }
  .daily-work-profile-name { white-space:nowrap; font-size:13.5px !important; line-height:1.2; }
  .daily-work-page-header { margin:0 0 22px; }
  .daily-work-page-header h1 { margin:0 0 6px; color:#14204d; font-size:24px !important; line-height:1.25; font-weight:800; }
  .daily-work-page-header p { margin:0; color:#64748b; font-size:14px !important; line-height:1.45; }
  .daily-work-activity-panel { width:100%; }
  .daily-work-activity-toolbar { gap:12px !important; margin-bottom:16px !important; }
  .daily-work-activity-toolbar .task-count-text { margin:0; color:#64748b; font-size:14px !important; font-weight:700; }
  .daily-work-activity-controls { gap:12px !important; }
  .daily-work-filter-field { gap:5px !important; color:#52617a !important; font-size:11px !important; font-weight:700 !important; }
  .daily-work-activity-controls .task-search-box,
  .daily-work-activity-controls select,
  .daily-work-activity-controls input,
  .daily-work-activity-controls button { height:46px !important; min-height:46px !important; font-size:13px !important; }
  .daily-work-activity-controls .task-search-box { padding:0 14px !important; border-radius:10px !important; }
  .daily-work-activity-controls button { padding:0 16px !important; border-radius:10px !important; }
  .daily-work-board-columns { gap:16px !important; }
  .daily-work-board-card { padding:18px !important; border-radius:14px !important; }
  .daily-work-card-header { gap:12px !important; margin-bottom:14px !important; }
  .daily-work-card-header .task-board-card-title { margin:0 0 4px !important; color:#14204d !important; font-size:15px !important; line-height:1.35 !important; }
  .daily-work-card-employee-meta { color:#64748b !important; font-size:12px !important; }
  .daily-work-card-date { padding:6px 9px !important; border-radius:8px !important; font-size:11px !important; }
  .daily-work-card-first-saved { margin-bottom:11px !important; padding:9px 10px !important; font-size:11px !important; }
  .daily-work-card-first-saved .daily-work-date-time { font-size:12px !important; }
  .daily-work-card-section { margin:0 0 11px !important; padding:12px !important; border-radius:10px !important; }
  .daily-work-card-section h4 { margin:0 0 6px !important; color:#52617a !important; font-size:10px !important; }
  .daily-work-card-section p { color:#27364d !important; font-size:13px !important; line-height:1.55 !important; }
  .daily-work-card-status-row { gap:7px !important; margin:11px 0 !important; }
  .daily-work-status-pill { padding:5px 9px !important; font-size:11px !important; }
  .daily-work-card-times { gap:10px !important; margin-bottom:12px !important; }
  .daily-work-card-times > div { padding:10px !important; border-radius:9px !important; }
  .daily-work-card-times > div > span:first-child { margin-bottom:5px !important; font-size:10px !important; }
  .daily-work-card-times > div > strong,
  .daily-work-card-times > div > span:last-child { font-size:12px !important; }
  @media (max-width:600px) {
    .daily-work-page { padding:16px 12px 96px !important; }
    .daily-work-topbar { width:calc(100% + 24px); height:58px; min-height:58px; max-height:58px; margin:-16px -12px 16px; padding:0 12px; }
    .daily-work-topbar-left { gap:7px; }
    .daily-work-topbar-right { gap:7px; }
    .daily-work-topbar h2 { font-size:16px !important; }
    .daily-work-menu-btn { width:38px !important; height:38px !important; border-radius:10px; }
    .daily-work-menu-btn svg { width:20px !important; height:20px !important; }
    .daily-work-notification-btn { width:38px !important; height:38px !important; }
    .daily-work-notification-btn svg { width:19px !important; height:19px !important; }
    .daily-work-notification-dot { top:7px; right:8px; }
    .daily-work-profile-pill { width:38px !important; height:38px !important; padding:3px !important; }
    .daily-work-profile-name { display:none; }
    .daily-work-profile-avatar { width:30px !important; height:30px !important; font-size:11px !important; }
    .daily-work-page-header { margin-bottom:18px; }
    .daily-work-page-header h1 { font-size:20px !important; }
    .daily-work-page-header p { font-size:13px !important; }
    .daily-work-activity-toolbar { gap:10px !important; margin-bottom:14px !important; }
    .daily-work-activity-toolbar .task-count-text { font-size:13px !important; }
    .daily-work-activity-controls { gap:9px !important; }
    .daily-work-activity-controls .task-search-box,
    .daily-work-activity-controls select,
    .daily-work-activity-controls input,
    .daily-work-activity-controls button { height:44px !important; min-height:44px !important; font-size:12px !important; }
    .daily-work-board-card { padding:14px !important; }
    .daily-work-card-header .task-board-card-title { font-size:14px !important; }
    .daily-work-card-section p { font-size:12px !important; }
    .daily-work-page .daily-work-activity-controls { grid-template-columns:minmax(0,1fr) !important; }
    .daily-work-page .daily-work-activity-controls > * { grid-column:1 / -1 !important; }
    .daily-work-page .daily-work-board-columns { grid-template-columns:minmax(0,1fr) !important; }
  }
</style>
