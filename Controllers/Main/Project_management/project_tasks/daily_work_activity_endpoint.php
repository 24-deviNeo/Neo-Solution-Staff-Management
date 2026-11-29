<?php
ob_start();
require_once __DIR__ . '/../../../../imports/need/session_setup.php';
require_once __DIR__ . '/daily_work_activity_LIST.php';
header('Content-Type: application/json; charset=utf-8');
try {
    $role=normalize_role_value(get_user_role_value());
    if(!is_logged_in()||!in_array($role,['admin','superadmin'],true)){http_response_code(403);throw new RuntimeException('Administrator access is required.');}
    $result=(new daily_work_activity_LIST())->get_result(); if($result===false)throw new RuntimeException('Unable to load daily work activity.');
    $rows=[]; while($result&&($row=$result->fetch_assoc())) $rows[]=$row;
    ob_clean(); echo json_encode(['status'=>'success','total'=>count($rows),'data'=>$rows],JSON_INVALID_UTF8_SUBSTITUTE);
} catch(Throwable $e) { if(http_response_code()<400)http_response_code(500); ob_clean(); echo json_encode(['status'=>'error','message'=>$e->getMessage(),'data'=>[]]); }
