<?php
header('Content-Type: application/json; charset=utf-8');

include_once __DIR__ . '/../../../imports/need/SystemNotifications.php';
include_once __DIR__ . '/../ProjectTaskStore.php';
include_once __DIR__ . '/../../../imports/email/Email_Send.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$title = trim((string)($_POST['title'] ?? ''));
$projectId = (int)($_POST['project_id'] ?? 0);
if ($title === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Task title is required.']);
    exit;
}
if ($projectId <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Select a project using the Project Filter.']);
    exit;
}

try {
    $store = new ProjectTaskStore();
    $assigneeIds = $_POST['employees'] ?? [];
    if (!is_array($assigneeIds)) $assigneeIds = [];

    // Keep compatibility with older clients that submit one employee.
    if (!$assigneeIds && !empty($_POST['employee_user_id'])) {
        $assigneeIds[] = (int)$_POST['employee_user_id'];
    }
    $assigneeIds = array_values(array_unique(array_filter(array_map('intval', $assigneeIds))));
    if (!$assigneeIds) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Select at least one employee.']);
        exit;
    }

    $projectEmployees = $store->getProjectEmployees($projectId);
    $allowedAccountIds = [];
    foreach ($projectEmployees as $projectEmployee) {
        $allowedAccountIds[(int)($projectEmployee['account_id'] ?? 0)] = true;
    }
    if (!$allowedAccountIds) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Assign employees to this project before creating tasks.']);
        exit;
    }

    $assignees = [];
    foreach ($assigneeIds as $accountId) {
        if (!isset($allowedAccountIds[$accountId])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Tasks can only be assigned to employees assigned to this project.']);
            exit;
        }
        $employee = $store->getEmployeeAssignment($accountId);
        if ($employee === null) {
            throw new InvalidArgumentException('One or more selected employees could not be found.');
        }
        $assignees[] = $employee;
    }
    $baseTask = [
        'title' => $title,
        'project_id' => $projectId,
        'description' => trim((string)($_POST['description'] ?? '')),
        'department' => trim((string)($_POST['dept'] ?? $_POST['department'] ?? '')),
        'mode' => trim((string)($_POST['mode'] ?? 'Online')),
        'priority' => trim((string)($_POST['priority'] ?? 'Medium')),
        'status' => trim((string)($_POST['status'] ?? 'Pending')),
        'deadline' => trim((string)($_POST['deadline'] ?? date('Y-m-d'))),
        'progress' => isset($_POST['progress']) ? (int)$_POST['progress'] : null
    ];

    $createdTasks = [];
    foreach ($assignees as $assignee) {
        $task = $baseTask;
        $task['assigned_to'] = $assignee['name'];
        $task['employee_user_id'] = $assignee['account_id'];
        $task['id'] = $store->saveTask($task);
        $createdTasks[] = $task;

        try {
            SystemNotifications::create(
                'New Task Assigned',
                'You have been assigned a new task: ' . $title . ' (Deadline: ' . $task['deadline'] . ')',
                'task_assigned',
                'employee',
                $assignee['name']
            );
        } catch (Throwable $error) {
            error_log('Unable to save task assignment notification: ' . $error->getMessage());
        }

        if (class_exists('Email')) {
            try {
                Email::send_task_assigned_notification([
                    'title' => $title,
                    'description' => $task['description'],
                    'department' => $task['department'],
                    'assigned_to' => $assignee['name'],
                    'mode' => $task['mode'],
                    'priority' => $task['priority'],
                    'status' => $task['status'],
                    'deadline' => $task['deadline'],
                    'progress' => $task['progress']
                ]);
            } catch (Throwable $error) {
                error_log('Unable to send task assignment email: ' . $error->getMessage());
            }
        }
    }

    echo json_encode([
        'status' => 'success',
        'message' => count($createdTasks) === 1 ? 'Task assigned successfully.' : 'Task assigned to all selected employees.',
        'total' => count($createdTasks),
        'data' => $createdTasks[0],
        'tasks' => $createdTasks
    ]);
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $error->getMessage()]);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to create task: ' . $error->getMessage()]);
}
exit;
?>
