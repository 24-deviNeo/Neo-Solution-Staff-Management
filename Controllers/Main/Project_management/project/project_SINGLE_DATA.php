<?php
require_once __DIR__ . '/../project_tasks/ProjectTaskStore.php';
require_once __DIR__ . '/../../../../imports/need/session_setup.php';
header('Content-Type: application/json; charset=utf-8');
try { $project=(new ProjectTaskStore())->getProject((int)($_POST['id']??$_GET['id']??0)); if(!$project){http_response_code(404);echo json_encode(['status'=>'error','message'=>'Project not found.']);}else echo json_encode(['status'=>'success','data'=>$project]); }
catch(Throwable $e) { http_response_code(500); echo json_encode(['status'=>'error','message'=>'Unable to load project.']); }
