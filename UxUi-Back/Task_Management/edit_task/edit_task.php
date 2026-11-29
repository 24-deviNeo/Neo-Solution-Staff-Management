<?php
header('Content-Type: application/json; charset=utf-8');

include_once __DIR__ . '/../../../imports/need/DB.php';
include_once __DIR__ . '/../../../Controllers/Main/Project_management/project_tasks/task_management_ADD_UPDATE.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$id       = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$title    = isset($_POST['title']) ? trim($_POST['title']) : (isset($_POST['task_title']) ? trim($_POST['task_title']) : '');
$dept     = isset($_POST['dept']) ? trim($_POST['dept']) : (isset($_POST['department']) ? trim($_POST['department']) : '');
$employee = isset($_POST['employee']) ? trim($_POST['employee']) : (isset($_POST['assigned_employee']) ? trim($_POST['assigned_employee']) : '');
$mode     = isset($_POST['mode']) ? trim($_POST['mode']) : (isset($_POST['work_mode']) ? trim($_POST['work_mode']) : 'Online');
$deadline = isset($_POST['deadline']) ? trim($_POST['deadline']) : date('Y-m-d');
$priority = isset($_POST['priority']) ? trim($_POST['priority']) : 'Medium';
$status   = isset($_POST['status']) ? trim($_POST['status']) : 'Pending';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';

if ($id <= 0 || empty($title)) {
    echo json_encode(['status' => 'error', 'message' => 'Task ID and Title are required.']);
    exit;
}

$task_obj = new task_management_ADD_UPDATE();
$task_obj->set_id($id);
$task_obj->set_data($title, $dept, $employee, $mode, $deadline, $priority, $status, $description);
$res = $task_obj->process_update();

if ($res) {
    echo json_encode([
        'status'  => 'success',
        'message' => 'Task updated successfully in database.',
        'data'    => [
            'id'        => $id,
            'title'     => $title,
            'dept'      => $dept,
            'employee'  => $employee,
            'mode'      => $mode,
            'priority'  => $priority,
            'description' => $description,
            'deadline'  => $deadline,
            'status'    => $status
        ]
    ]);
} else {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Database error: ' . $task_obj->get_error()
    ]);
}
exit;
?>
