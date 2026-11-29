<?php
require_once __DIR__ . '/../../../../imports/need/DB.php';
require_once __DIR__ . '/ProjectTaskStore.php';
class daily_plan_task_link
{
    private DataBase $database; private ProjectTaskStore $tasks;
    public function __construct(){ $this->database=new DataBase(); $this->tasks=new ProjectTaskStore(); $this->database->get_result("ALTER TABLE daily_employee_work_plans ADD COLUMN IF NOT EXISTS assigned_task_id INT DEFAULT NULL"); }
    public function get_plan(int $id): mysqli_result|false { return $this->database->get_result("SELECT id,employee_name FROM daily_employee_work_plans WHERE id=".(int)$id." LIMIT 1"); }
    public function get_task(int $id): ?array { return $this->tasks->getTask($id); }
    public function assign(int $planId,int $taskId): mysqli_result|bool { $taskSql=$taskId>0?(string)(int)$taskId:'NULL'; return $this->database->get_result("UPDATE daily_employee_work_plans SET assigned_task_id={$taskSql} WHERE id=".(int)$planId); }
}
