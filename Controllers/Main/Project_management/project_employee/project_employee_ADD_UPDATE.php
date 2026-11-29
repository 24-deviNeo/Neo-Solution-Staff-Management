<?php
require_once __DIR__ . '/../project_tasks/ProjectTaskStore.php';
require_once __DIR__ . '/../../../../imports/need/session_setup.php';
header('Content-Type: application/json; charset=utf-8');
try { if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);throw new RuntimeException('Invalid request method.');} $members=(new ProjectTaskStore())->saveProjectEmployees((int)($_POST['project_id']??0),is_array($_POST['employees']??null)?$_POST['employees']:[]); echo json_encode(['status'=>'success','data'=>$members]); }
catch(InvalidArgumentException $e){http_response_code(400);echo json_encode(['status'=>'error','message'=>$e->getMessage()]);}
catch(Throwable $e){if(http_response_code()<400)http_response_code(500);echo json_encode(['status'=>'error','message'=>'Unable to save project employees.']);}
