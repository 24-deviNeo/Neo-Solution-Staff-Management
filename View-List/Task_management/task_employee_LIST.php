<?php
include_once __DIR__ . '/../../imports/need/session_setup.php';
require __DIR__ . '/../../Controllers/Main/Project_management/task_employee/task_employee_LIST.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $result = (new task_employee_LIST())->get_result();
    if ($result === false) throw new RuntimeException('Unable to load task employees.');
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $row['employees_id'] = isset($row['employees_id']) ? (int)$row['employees_id'] : null;
        $row['project_task_id'] = isset($row['project_task_id']) ? (int)$row['project_task_id'] : null;
        $row['ast'] = (int)$row['ast'];
        $row['is_completed'] = (int)$row['is_completed'];
        $row['is_pending'] = (int)$row['is_pending'];
        $rows[] = $row;
    }
    echo json_encode(['status' => 'success', 'data' => $rows]);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Unable to load task employees.']);
}
?>
