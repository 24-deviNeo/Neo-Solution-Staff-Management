<?php
require_once __DIR__ . '/../project_tasks/ProjectTaskStore.php';
require_once __DIR__ . '/../../../../imports/need/session_setup.php';
header('Content-Type: application/json; charset=utf-8');
try { $id=(int)($_POST['project_id']??$_GET['project_id']??0); echo json_encode(['status'=>'success','data'=>(new ProjectTaskStore())->getProjectEmployees($id)]); }
catch(Throwable $e){http_response_code(500);echo json_encode(['status'=>'error','message'=>'Unable to load project employees.','data'=>[]]);}
