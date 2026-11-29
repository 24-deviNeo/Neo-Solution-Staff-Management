<?php
header('Content-Type: application/json; charset=utf-8');
include_once __DIR__ . '/../ProjectTaskStore.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}
try {
    $store = new ProjectTaskStore();
    $ids = $_POST['employees'] ?? [];
    if (!is_array($ids)) $ids = [];
    $projectId = (int)($_POST['project_id'] ?? 0);
    $members = ($_POST['mode'] ?? '') === 'add'
        ? $store->addProjectEmployees($projectId, $ids)
        : $store->saveProjectEmployees($projectId, $ids);
    echo json_encode(['status' => 'success', 'data' => $members]);
} catch (Throwable $error) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $error->getMessage()]);
}
