<?php
header('Content-Type: application/json; charset=utf-8');

include_once __DIR__ . '/../../../imports/need/DB.php';
include_once __DIR__ . '/../../../Controllers/Main/Project_management/project_tasks/task_management_details_LIST.php';

$task_list_obj = new task_management_details_LIST();

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $task_list_obj->filter_by_search($_GET['search']);
}
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $task_list_obj->filter_by_status($_GET['status']);
}
if (isset($_GET['department']) && !empty($_GET['department'])) {
    $task_list_obj->filter_by_department($_GET['department']);
}
if (isset($_GET['employee']) && !empty($_GET['employee'])) {
    $task_list_obj->filter_by_employee($_GET['employee']);
}

$res = $task_list_obj->get_result();
$tasks = [];

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $tasks[] = [
            'id'        => (int)$row['id'],
            'project_id' => isset($row['project_id']) ? (int)$row['project_id'] : null,
            'project_title' => $row['project_title'] ?? null,
            'task_employee_id' => isset($row['task_employee_id']) ? (int)$row['task_employee_id'] : null,
            'title'     => $row['task_title'],
            'dept'      => $row['department'],
            'employee'  => $row['assigned_employee'],
            'mode'      => $row['work_mode'],
            'priority'  => $row['priority'],
            'description' => $row['description'],
            'deadline'  => $row['deadline'],
            'progress'  => (int)$row['progress'],
            'status'    => $row['status']
        ];
    }
}

echo json_encode([
    'status' => 'success',
    'total'  => count($tasks),
    'data'   => $tasks
]);
exit;
?>
