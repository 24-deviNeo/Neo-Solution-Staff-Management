<?php

include_once __DIR__ . '/../../imports/need/session_setup.php';
include_once __DIR__ . '/../../Controllers/Main/Project_management/project_tasks/task_management_details_LIST.php';

header('Content-Type: application/json; charset=utf-8');

$list_obj = new task_management_details_LIST();

if (isset($_POST['search']) && !empty($_POST['search'])) {
    $list_obj->filter_by_search($_POST['search']);
}
if (isset($_POST['department']) && !empty($_POST['department'])) {
    $list_obj->filter_by_department($_POST['department']);
}
if (isset($_POST['status']) && !empty($_POST['status'])) {
    $list_obj->filter_by_status($_POST['status']);
}


$res = $list_obj->get_result();
$data = array();

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $data[] = [
            'id'                => (int)$row['id'],
            'project_id'        => isset($row['project_id']) ? (int)$row['project_id'] : null,
            'project_title'     => $row['project_title'] ?? null,
            'task_employee_id'  => isset($row['task_employee_id']) ? (int)$row['task_employee_id'] : null,
            'task_title'        => $row['task_title'],
            'department'        => $row['department'],
            'assigned_employee' => $row['assigned_employee'],
            'work_mode'         => $row['work_mode'],
            'priority'          => $row['priority'],
            'description'       => $row['description'],
            'deadline'          => $row['deadline'],
            'progress'          => (int)($row['progress'] ?? 0),
            'created_at'        => $row['created_at'] ?? null,
            'status'            => $row['status']
        ];
    }
}

echo json_encode([
    'status' => 'success',
    'error' => '0',
    'data' => $data
]);
?>
