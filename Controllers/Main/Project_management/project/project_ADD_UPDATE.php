<?php
require_once __DIR__ . '/../project_tasks/ProjectTaskStore.php';
require_once __DIR__ . '/../../../../imports/need/session_setup.php';
header('Content-Type: application/json; charset=utf-8');
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); throw new RuntimeException('Invalid request method.'); }
    $store=new ProjectTaskStore(); $id=(int)($_POST['id']??0);
    if (($_POST['del']??'')==='1') { $store->deleteProject($id); echo json_encode(['status'=>'success','id'=>$id]); exit; }
    $title=trim((string)($_POST['title']??'')); $description=trim((string)($_POST['description']??''));
    $deadline=trim((string)($_POST['deadline']??''));
    if ($id) $store->updateProject($id,$title,$description,$deadline); else $id=$store->createProject($title,$description,$deadline);
    if (isset($_POST['employees'])) $store->saveProjectEmployees($id,is_array($_POST['employees'])?$_POST['employees']:[]);
    echo json_encode(['status'=>'success','data'=>$store->getProject($id)]);
} catch (InvalidArgumentException $e) { http_response_code(400); echo json_encode(['status'=>'error','message'=>$e->getMessage()]); }
catch (Throwable $e) { if(http_response_code()<400)http_response_code(500); echo json_encode(['status'=>'error','message'=>'Unable to save project.']); }
