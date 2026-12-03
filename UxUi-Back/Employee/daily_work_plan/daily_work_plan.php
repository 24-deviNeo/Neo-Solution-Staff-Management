<?php
@ini_set('display_errors', '0');
@ini_set('html_errors', '0');
ob_start();
header('Content-Type: application/json; charset=utf-8');

try {

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// NOTE: Do NOT include session_setup.php here — it triggers auth redirects (HTML)
// which would corrupt the JSON response.
include_once __DIR__ . '/../../../imports/need/DB.php';
// Email_Send is optional; only load if it does not output HTML

$db = new DataBase();

// Ensure table exists with all necessary columns
$db->get_result("CREATE TABLE IF NOT EXISTS `daily_employee_work_plans` (
    `id` int NOT NULL AUTO_INCREMENT,
    `user_id` int NOT NULL,
    `employee_profile_id` int DEFAULT NULL,
    `employee_name` varchar(255) DEFAULT NULL,
    `department` varchar(150) DEFAULT NULL,
    `job_title` varchar(150) DEFAULT NULL,
    `plan_date` date NOT NULL,
    `plan_text` text NOT NULL,
    `planned_tasks_json` longtext DEFAULT NULL,
    `status` varchar(30) NOT NULL DEFAULT 'submitted',
    `started_at` datetime DEFAULT NULL,
    `shift_ended_at` datetime DEFAULT NULL,
    `evening_update` text DEFAULT NULL,
    `task_status` varchar(30) DEFAULT NULL,
    `task_id` int DEFAULT NULL,
    `submitted_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_user_plan_date` (`user_id`, `plan_date`),
    KEY `idx_work_plan_date` (`plan_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

@$db->get_result("ALTER TABLE `daily_employee_work_plans` ADD COLUMN IF NOT EXISTS `employee_name` varchar(255) DEFAULT NULL");
@$db->get_result("ALTER TABLE `daily_employee_work_plans` ADD COLUMN IF NOT EXISTS `department` varchar(150) DEFAULT NULL");
@$db->get_result("ALTER TABLE `daily_employee_work_plans` ADD COLUMN IF NOT EXISTS `job_title` varchar(150) DEFAULT NULL");
@$db->get_result("ALTER TABLE `daily_employee_work_plans` ADD COLUMN IF NOT EXISTS `planned_tasks_json` longtext DEFAULT NULL");
@$db->get_result("ALTER TABLE `daily_employee_work_plans` ADD COLUMN IF NOT EXISTS `shift_ended_at` datetime DEFAULT NULL");
@$db->get_result("ALTER TABLE `daily_employee_work_plans` ADD COLUMN IF NOT EXISTS `evening_update` text DEFAULT NULL");
@$db->get_result("ALTER TABLE `daily_employee_work_plans` ADD COLUMN IF NOT EXISTS `task_status` varchar(30) DEFAULT NULL");
@$db->get_result("ALTER TABLE `daily_employee_work_plans` ADD COLUMN IF NOT EXISTS `task_id` int DEFAULT NULL");

// Determine user ID
$userId = 0;
if (!empty($_SESSION['user_id'])) {
    $userId = (int)$_SESSION['user_id'];
} elseif (!empty($_SESSION['main_user_login_id'])) {
    $userId = (int)$_SESSION['main_user_login_id'];
} elseif (isset($_REQUEST['user_id']) && (int)$_REQUEST['user_id'] > 0) {
    $userId = (int)$_REQUEST['user_id'];
} else {
    $userId = 1;
}

// Resolve profile information
$profileId = $userId;
$profileName = '';
$profileDept = '';
$profileRole = '';

$pRes = $db->get_result("SELECT id, full_name, department, job_title FROM `employee_profiles` WHERE user_id = {$userId} ORDER BY id DESC LIMIT 1");
if (!$pRes || $pRes->num_rows === 0) {
    $pRes = $db->get_result("SELECT id, full_name, department, job_title FROM `employee_profiles` WHERE id = {$userId} LIMIT 1");
}
if ($pRes && ($p = $pRes->fetch_assoc())) {
    $profileId = (int)$p['id'];
    $profileName = trim((string)($p['full_name'] ?? ''));
    $profileDept = trim((string)($p['department'] ?? ''));
    $profileRole = trim((string)($p['job_title'] ?? ''));
} else {
    $eRes = $db->get_result("SELECT id, name, department, role FROM `employees` WHERE id = {$userId} LIMIT 1");
    if ($eRes && ($e = $eRes->fetch_assoc())) {
        $profileId = (int)$e['id'];
        $profileName = trim((string)($e['name'] ?? ''));
        $profileDept = trim((string)($e['department'] ?? ''));
        $profileRole = trim((string)($e['role'] ?? ''));
    }
}

// Store the latest work-plan date counted toward probation. The end-of-shift
// update is the confirmation that both today's plan and work update were sent.
$probationDateColumn = $db->get_result("SHOW COLUMNS FROM `employee_profiles` WHERE `Field` = 'probation_last_counted_date'");
if ($probationDateColumn && $probationDateColumn->num_rows === 0) {
    $db->get_result("ALTER TABLE `employee_profiles` ADD COLUMN `probation_last_counted_date` DATE DEFAULT NULL");
}

if ($profileName === '' && !empty($_SESSION['user_name'])) {
    $profileName = (string)$_SESSION['user_name'];
}
if ($profileName === '') {
    $profileName = 'Employee';
}

// Resolve both login and profile IDs for this employee. Older rows may have
// been saved using either identifier, so all reads and writes must match both.
$identityUserIds = [$userId];
$identityProfileIds = [$profileId];
$identityRes = $db->get_result("SELECT user_id, id FROM `employee_profiles` WHERE user_id = {$userId} OR id = {$profileId}");
if ($identityRes) {
    while ($identity = $identityRes->fetch_assoc()) {
        $identityUserIds[] = (int)($identity['user_id'] ?? 0);
        $identityProfileIds[] = (int)($identity['id'] ?? 0);
    }
}
$identityUserIds = array_values(array_unique(array_filter($identityUserIds, static fn($id) => $id > 0)));
$identityProfileIds = array_values(array_unique(array_filter($identityProfileIds, static fn($id) => $id > 0)));
$userIdList = implode(',', $identityUserIds);
$profileIdList = implode(',', $identityProfileIds);

$today = date('Y-m-d');

// GET: Retrieve today's work plan
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $result = $db->get_result("SELECT id, user_id, employee_profile_id, employee_name, department, job_title, plan_text, status, started_at, shift_ended_at, submitted_at, updated_at, evening_update, task_status, task_id
        FROM `daily_employee_work_plans` WHERE (user_id IN ({$userIdList}) OR employee_profile_id IN ({$profileIdList})) AND plan_date = '{$today}' ORDER BY id ASC LIMIT 1");
    $plan = $result ? $result->fetch_assoc() : null;
    echo json_encode(['status' => 'success', 'data' => $plan ?: null, 'date' => $today]);
    exit;
}

// POST Handling
if (file_exists(__DIR__ . '/../../../imports/need/SystemNotifications.php')) {
    include_once __DIR__ . '/../../../imports/need/SystemNotifications.php';
}
include_once __DIR__ . '/../../Tasks/ProjectTaskStore.php';

$action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';
$now = date('Y-m-d H:i:s');
$nameSql = addslashes($profileName);
$deptSql = addslashes($profileDept ?: 'Engineering');
$roleSql = addslashes($profileRole);
$profileSql = $profileId > 0 ? (string)$profileId : 'NULL';

// Both IDs can identify the same employee. Reuse an existing row before
// inserting so legacy rows keyed by either ID cannot create a second plan.
function findTodaysWorkPlan($db, int $userId, int $profileId, string $today): ?array
{
    $result = $db->get_result("SELECT id, plan_text, task_id, status FROM `daily_employee_work_plans`
        WHERE (user_id IN ({$userIdList}) OR employee_profile_id IN ({$profileIdList}))
          AND plan_date = '{$today}'
        ORDER BY id ASC LIMIT 1");
    return $result ? ($result->fetch_assoc() ?: null) : null;
}

// Action 1: Evening Shift End Wrap-Up (Simple, clean, sync to tasks)
if ($action === 'shift_end_update' || isset($_POST['evening_update'])) {
    $eveningUpdate = trim((string)($_POST['evening_update'] ?? ''));
    if ($eveningUpdate === '') {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => 'Please enter your work update before submitting the shift.']);
        exit;
    }
    $taskStatus = trim((string)($_POST['task_status'] ?? 'Completed'));
    if ($taskStatus !== 'Pending' && $taskStatus !== 'Completed') {
        $taskStatus = 'Completed';
    }
    $taskStatusSql = addslashes($taskStatus);
    $progress = ($taskStatus === 'Completed') ? 100 : 0;

    // Check existing work plan
    $planRow = findTodaysWorkPlan($db, $userId, $profileId, $today);
    $planStatus = strtolower(trim((string)($planRow['status'] ?? '')));
    if (!$planRow || trim((string)($planRow['plan_text'] ?? '')) === '' || !in_array($planStatus, ['active', 'completed'], true)) {
        http_response_code(422);
        echo json_encode([
            'status' => 'error',
            'message' => 'Use Submit Plan & Start Work before submitting a shift update.'
        ]);
        exit;
    }

    $planId = $planRow ? (int)$planRow['id'] : 0;
    $existingPlanText = $planRow ? trim((string)$planRow['plan_text']) : '';
    $existingTaskId = $planRow && !empty($planRow['task_id']) ? (int)$planRow['task_id'] : 0;

    $finalEveningText = $eveningUpdate !== '' ? $eveningUpdate : ($existingPlanText ?: 'Shift work wrapped up.');
    $eveningSql = addslashes($finalEveningText);

    // Derive concise task title from morning plan or default
    $firstLine = '';
    if ($existingPlanText !== '') {
        $lines = preg_split('/\r\n|\r|\n/', $existingPlanText);
        $firstLine = trim(preg_replace('/^[-*•\d\.\)]\s*/u', '', (string)$lines[0]));
    }
    $taskTitle = $firstLine !== '' ? $firstLine : ("Daily Work (" . date('M j') . ")");
    if (mb_strlen($taskTitle) > 50) {
        $taskTitle = mb_substr($taskTitle, 0, 47) . '...';
    }
    $fullDescription = "Plan: " . ($existingPlanText ?: 'Daily Work') . "\n\nShift End Update: " . $finalEveningText;

    // 1. Update or create daily_employee_work_plans record
    if ($planId > 0) {
        $db->get_result("UPDATE `daily_employee_work_plans` SET
            `evening_update` = '{$eveningSql}',
            `shift_ended_at` = '{$now}',
            `task_status` = '{$taskStatusSql}',
            `status` = 'completed',
            `updated_at` = '{$now}'
            WHERE `id` = {$planId}");
    } else {
        $insPlanSql = "INSERT INTO `daily_employee_work_plans`
            (`user_id`, `employee_profile_id`, `employee_name`, `department`, `job_title`, `plan_date`, `plan_text`, `evening_update`, `status`, `started_at`, `shift_ended_at`, `submitted_at`, `updated_at`, `task_status`)
            VALUES
            ({$userId}, {$profileSql}, '{$nameSql}', '{$deptSql}', '{$roleSql}', '{$today}', '{$eveningSql}', '{$eveningSql}', 'completed', '{$now}', '{$now}', '{$now}', '{$now}', '{$taskStatusSql}')";
        $db->get_result($insPlanSql);
        $pRes = $db->get_result("SELECT LAST_INSERT_ID() AS id");
        if ($pRes && $pr = $pRes->fetch_assoc()) {
            $planId = (int)$pr['id'];
        }
    }

    // 2. Sync the employee plan with the normalized project task tables.
    $taskStore = new ProjectTaskStore();
    $taskId = $taskStore->saveTask([
        'id' => $existingTaskId,
        'title' => $taskTitle,
        'description' => $fullDescription,
        'department' => $profileDept ?: 'Engineering',
        'assigned_to' => $profileName,
        'mode' => 'Online',
        'priority' => 'Medium',
        'deadline' => $today,
        'progress' => $progress,
        'status' => $taskStatus
    ]);

    // Link task_id in daily_employee_work_plans
    if ($taskId > 0 && $planId > 0) {
        $db->get_result("UPDATE `daily_employee_work_plans` SET `task_id` = {$taskId} WHERE id = {$planId}");
    }

    // Count a probation workday once per employee per date, only after both
    // the daily plan and a non-empty shift update have been submitted.
    $probationProgress = null;
    $probationProfileResult = $db->get_result("SELECT `id`, `probation_required`, `probation_status`, `probation_period_days`, `probation_days_worked`, `probation_start_date`, `probation_last_counted_date` FROM `employee_profiles` WHERE `id` = {$profileId} LIMIT 1");
    $probationProfile = $probationProfileResult ? $probationProfileResult->fetch_assoc() : null;
    if ($probationProfile && (int)($probationProfile['probation_required'] ?? 0) === 1 && preg_match('/^in progress$/i', trim((string)($probationProfile['probation_status'] ?? '')))) {
        $requiredDays = max(1, (int)($probationProfile['probation_period_days'] ?? 15));
        $workedDays = max(0, (int)($probationProfile['probation_days_worked'] ?? 0));
        $probationStartDate = (string)($probationProfile['probation_start_date'] ?? '');
        $alreadyCountedToday = (string)($probationProfile['probation_last_counted_date'] ?? '') === $today;
        if (!$alreadyCountedToday && $probationStartDate !== '' && $today >= $probationStartDate && $workedDays < $requiredDays) {
            $workedDays++;
            $newProbationStatus = $workedDays >= $requiredDays ? 'Pending Approval' : 'In Progress';
            $db->get_result("UPDATE `employee_profiles` SET `probation_days_worked` = {$workedDays}, `probation_last_counted_date` = '{$today}', `probation_status` = '{$newProbationStatus}' WHERE `id` = {$profileId} AND `probation_required` = 1 AND `probation_status` = 'In Progress' AND (`probation_last_counted_date` IS NULL OR `probation_last_counted_date` <> '{$today}')");
            $probationProgress = ['worked' => $workedDays, 'required' => $requiredDays, 'status' => $newProbationStatus];
        }
    }

    // Notify Admin
    if (class_exists('SystemNotifications')) {
        SystemNotifications::create(
            "Shift End Update: " . $profileName,
            "{$profileName} submitted shift wrap-up for '{$taskTitle}' [Status: {$taskStatus}].",
            "task_update",
            "admin",
            "Admin"
        );
    }

    // Send Daily Update Email to Admin
    try {
        if (class_exists('Email')) {
            Email::send_daily_update_notification([
                'update_type'    => 'shift_end',
                'employee_name'  => $profileName,
                'department'     => $profileDept,
                'job_title'      => $profileRole,
                'task_title'     => $taskTitle,
                'task_status'    => $taskStatus,
                'evening_update' => $eveningUpdate,
                'date'           => $today
            ]);
        }
    } catch (Exception $e) {}

    $updatedPlanRes = $db->get_result("SELECT id, user_id, employee_profile_id, employee_name, department, job_title, plan_text, status, started_at, shift_ended_at, submitted_at, updated_at, evening_update, task_status, task_id
        FROM `daily_employee_work_plans` WHERE id = {$planId} LIMIT 1");

    echo json_encode([
        'status' => 'success',
        'message' => 'Shift update saved.',
        'task_id' => $taskId,
        'task_status' => $taskStatus,
        'probation_progress' => $probationProgress,
        'data' => $updatedPlanRes ? $updatedPlanRes->fetch_assoc() : null
    ]);
    exit;
}


// Action 2: Morning Work Plan / Start Work
$planText = trim((string)($_POST['plan_text'] ?? ''));
$tasksRaw = isset($_POST['tasks']) ? $_POST['tasks'] : null;
$startWork = isset($_POST['start_work']) && ((string)$_POST['start_work'] === '1' || $_POST['start_work'] === true);

$tasksList = [];
if (is_string($tasksRaw)) {
    $tasksList = json_decode($tasksRaw, true) ?: [];
} elseif (is_array($tasksRaw)) {
    $tasksList = $tasksRaw;
}

// If tasksList is empty but planText is provided, parse lines into tasks
if (empty($tasksList) && $planText !== '') {
    $lines = preg_split('/\r\n|\r|\n/', $planText);
    $idx = 1;
    foreach ($lines as $line) {
        $line = trim(preg_replace('/^[-*•\d\.\)]\s*/u', '', $line));
        if ($line !== '') {
            $tasksList[] = [
                'id' => $idx++,
                'title' => $line,
                'status' => 'Pending',
                'note' => '',
                'mode' => 'Online',
                'task_id' => 0
            ];
        }
    }
}

if ($planText === '' && empty($tasksList)) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Please add at least one planned task for today before starting work.']);
    exit;
}

// If planText was empty but tasksList provided, construct planText
if ($planText === '' && !empty($tasksList)) {
    $titles = array_map(function($t) { return '• ' . $t['title']; }, $tasksList);
    $planText = implode("\n", $titles);
}

$planTextSql = addslashes($planText);
$plannedTasksJsonSql = addslashes(json_encode($tasksList));
$status = $startWork ? 'active' : 'draft';
$statusSql = addslashes($status);
$startedSql = $startWork ? "'{$now}'" : 'NULL';

$existingPlan = findTodaysWorkPlan($db, $userId, $profileId, $today);
if ($existingPlan) {
    $existingPlanId = (int)$existingPlan['id'];
    $db->get_result("UPDATE `daily_employee_work_plans` SET
        `plan_text` = '{$planTextSql}',
        `planned_tasks_json` = '{$plannedTasksJsonSql}',
        `employee_name` = '{$nameSql}',
        `department` = '{$deptSql}',
        `job_title` = '{$roleSql}',
        `status` = IF(`started_at` IS NULL, '{$statusSql}', `status`),
        `started_at` = COALESCE(`started_at`, {$startedSql}),
        `updated_at` = '{$now}'
        WHERE `id` = {$existingPlanId}");
} else {

$query = "INSERT INTO `daily_employee_work_plans`
    (`user_id`, `employee_profile_id`, `employee_name`, `department`, `job_title`, `plan_date`, `plan_text`, `planned_tasks_json`, `status`, `started_at`, `submitted_at`, `updated_at`)
    VALUES ({$userId}, {$profileSql}, '{$nameSql}', '{$deptSql}', '{$roleSql}', '{$today}', '{$planTextSql}', '{$plannedTasksJsonSql}', '{$statusSql}', {$startedSql}, '{$now}', '{$now}')
    ON DUPLICATE KEY UPDATE 
    `plan_text` = '{$planTextSql}',
    `planned_tasks_json` = '{$plannedTasksJsonSql}',
    `employee_name` = '{$nameSql}',
    `department` = '{$deptSql}',
    `job_title` = '{$roleSql}',
    `status` = IF(`started_at` IS NULL, '{$statusSql}', `status`),
    `started_at` = COALESCE(`started_at`, {$startedSql}),
    `updated_at` = '{$now}'";

if (!$db->get_result($query)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Unable to save the daily work plan.']);
    exit;
}
}

if ($startWork && function_exists('update_daily_employee_presence')) {
    update_daily_employee_presence();
}

$result = $db->get_result("SELECT id, user_id, employee_profile_id, employee_name, department, job_title, plan_text, planned_tasks_json, status, started_at, shift_ended_at, submitted_at, updated_at, evening_update, task_status, task_id
    FROM `daily_employee_work_plans` WHERE (user_id IN ({$userIdList}) OR employee_profile_id IN ({$profileIdList})) AND plan_date = '{$today}' ORDER BY id ASC LIMIT 1");
$plan = $result ? $result->fetch_assoc() : null;
if ($plan) {
    $plan['planned_tasks'] = $tasksList;
}

// Send Morning Plan Email to Admin
try {
    if (class_exists('Email')) {
        Email::send_daily_update_notification([
            'update_type'   => 'morning_plan',
            'employee_name' => $profileName,
            'department'    => $profileDept,
            'job_title'     => $profileRole,
            'plan_text'     => $planText,
            'tasks'         => $tasksList,
            'date'          => $today
        ]);
    }
} catch (Exception $e) {}

ob_end_clean();
echo json_encode([
    'status'  => 'success',
    'message' => $startWork ? 'Work started! You are active today with your planned tasks.' : 'Daily work plan saved successfully!',
    'data'    => $plan,
    'date'    => $today
], JSON_INVALID_UTF8_SUBSTITUTE);

} catch (\Throwable $e) {
    ob_end_clean();
    echo json_encode([
        'status'  => 'error',
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
