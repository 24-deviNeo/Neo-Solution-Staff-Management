<?php
ob_start();
require_once __DIR__ . '/../../../../imports/need/session_setup.php';
require_once __DIR__ . '/daily_plan_task_link.php';
header('Content-Type: application/json; charset=utf-8');
try {
    $role=normalize_role_value(get_user_role_value());
    if(!is_logged_in()||!in_array($role,['admin','superadmin'],true)){http_response_code(403);throw new RuntimeException('Administrator access is required.');}
    if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);throw new RuntimeException('Invalid request method.');}
    $planId=(int)($_POST['plan_id']??0); $taskId=(int)($_POST['task_id']??0);
    if($planId<=0){http_response_code(400);throw new RuntimeException('A daily work plan is required.');}
    $controller=new daily_plan_task_link(); $result=$controller->get_plan($planId); $plan=$result?$result->fetch_assoc():null;
    if(!$plan){http_response_code(404);throw new RuntimeException('Daily work plan not found.');}
    if($taskId>0){$task=$controller->get_task($taskId); if(!$task||mb_strtolower(trim((string)$plan['employee_name']))!==mb_strtolower(trim((string)$task['assigned_to']))){http_response_code(422);throw new RuntimeException('Choose a task assigned to this employee.');}}
    $controller->assign($planId,$taskId); ob_clean(); echo json_encode(['status'=>'success','message'=>'Assigned task linked to the daily work plan.']);
} catch(Throwable $e) { if(http_response_code()<400)http_response_code(500); ob_clean(); echo json_encode(['status'=>'error','message'=>$e->getMessage()]); }
