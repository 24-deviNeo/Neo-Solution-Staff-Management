<?php
header('Content-Type: application/json; charset=utf-8');

include_once __DIR__ . '/../../../imports/need/SystemNotifications.php';
include_once __DIR__ . '/../ProjectTaskStore.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Task ID is required.']);
    exit;
}

try {
    $store = new ProjectTaskStore();
    $existing = $store->getTask($id);
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Task not found.']);
        exit;
    }

    $task = [
        'id' => $id,
        'project_id' => isset($_POST['project_id']) ? (int)$_POST['project_id'] : (int)($existing['project_id'] ?? 0),
        'title' => trim((string)($_POST['title'] ?? $existing['title'])),
        'description' => trim((string)($_POST['description'] ?? $existing['description'])),
        'department' => trim((string)($_POST['dept'] ?? $_POST['department'] ?? (isset($_POST['project_id']) ? '' : $existing['department']))),
        'assigned_to' => trim((string)($_POST['employee'] ?? $_POST['assigned_to'] ?? $existing['assigned_to'])),
        'employee_user_id' => (int)($_POST['employee_user_id'] ?? 0),
        'mode' => trim((string)($_POST['mode'] ?? $existing['mode'])),
        'priority' => trim((string)($_POST['priority'] ?? $existing['priority'])),
        'status' => trim((string)($_POST['status'] ?? $existing['status'])),
        'deadline' => trim((string)($_POST['deadline'] ?? $existing['deadline'])),
        'progress' => isset($_POST['progress'])
            ? (int)$_POST['progress']
            : (isset($_POST['status'])
                ? (strtolower(trim((string)$_POST['status'])) === 'completed' ? 100
                    : (strtolower(trim((string)$_POST['status'])) === 'in progress' ? 50 : 0))
                : (int)$existing['progress'])
    ];
    $updaterRole = trim((string)($_POST['updater_role'] ?? ''));
    $attachmentOnlyUpdate = isset($_FILES['attachments'])
        && !isset($_POST['title'], $_POST['project_id'], $_POST['description'], $_POST['status']);
    if ($updaterRole === 'employee' && isset($_POST['status'])) {
        $task = $store->updateTaskStatus($id, $task['status']);
    } elseif ($attachmentOnlyUpdate) {
        $task = $existing;
    } else {
        if ($task['project_id'] > 0 && $task['employee_user_id'] > 0) {
            $projectAssigneeIds = array_map(
                static fn(array $member): int => (int)($member['account_id'] ?? 0),
                $store->getProjectEmployees($task['project_id'])
            );
            if (!in_array($task['employee_user_id'], $projectAssigneeIds, true)) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Tasks can only be assigned to employees assigned to this project.']);
                exit;
            }
        }
        $store->saveTask($task);
    }

    $files = $_FILES['attachments'] ?? null;
    if ($files && is_array($files['name'] ?? null)) {
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
        $uploadDirectory = __DIR__ . '/../../../uploads/task_attachments/';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            throw new RuntimeException('Unable to create the task attachment folder.');
        }
        foreach ($files['name'] as $index => $originalName) {
            if (($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            if (($files['error'][$index] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new InvalidArgumentException('One of the selected files could not be uploaded.');
            $fileSize = (int)($files['size'][$index] ?? 0);
            if ($fileSize <= 0 || $fileSize > 10 * 1024 * 1024) throw new InvalidArgumentException('Each attachment must be no larger than 10 MB.');
            $temporaryPath = (string)($files['tmp_name'][$index] ?? '');
            $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath) ?: '';
            if (!in_array($mimeType, $allowedMimeTypes, true)) throw new InvalidArgumentException('Attachments must be images or PDF files.');
            $extension = strtolower(pathinfo((string)$originalName, PATHINFO_EXTENSION));
            $storedName = bin2hex(random_bytes(16)) . ($extension ? '.' . $extension : '');
            if (!move_uploaded_file($temporaryPath, $uploadDirectory . $storedName)) throw new RuntimeException('Unable to save a task attachment.');
            $store->addTaskAttachment($id, basename((string)$originalName), $storedName, 'uploads/task_attachments/' . $storedName, $mimeType, $fileSize);
        }
        $task = $store->getTask($id) ?? $task;
    }

    if (!$attachmentOnlyUpdate && !empty($_POST['status']) && $updaterRole !== 'admin') {
        try {
            $notificationSaved = SystemNotifications::create(
                'Task Status Updated: ' . $task['title'],
                "Task status is now '" . $task['status'] . "' for " . $task['assigned_to'],
                'task_update',
                'admin',
                'Admin'
            );
            if ($notificationSaved === false) {
                error_log('Unable to save task status notification for task ' . $id);
            }
        } catch (Throwable $notificationError) {
            error_log('Unable to save task status notification for task ' . $id . ': ' . $notificationError->getMessage());
        }
    }
    if (!$attachmentOnlyUpdate && $task['assigned_to'] !== '' && $updaterRole !== 'employee') {
        SystemNotifications::create(
            'Task Updated: ' . $task['title'],
            "Your task '" . $task['title'] . "' has been updated.",
            'task_update',
            'employee',
            $task['assigned_to']
        );
    }

    echo json_encode(['status' => 'success', 'message' => 'Task updated successfully.', 'data' => $task]);
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $error->getMessage()]);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to update task: ' . $error->getMessage()]);
}
exit;
?>
