<?php
require_once __DIR__ . '/../../../../imports/need/DB.php';
class daily_work_activity_LIST
{
    private DataBase $database;
    public function __construct(){ $this->database=new DataBase(); }
    public function get_result(): mysqli_result|false
    {
        $db=$this->database->get_data_base_connction();
        $db->query("ALTER TABLE daily_employee_work_plans ADD COLUMN IF NOT EXISTS assigned_task_id INT DEFAULT NULL");
        return $db->query("SELECT w.id,w.employee_name,COALESCE(w.department,p.department,'') AS department,
            COALESCE(w.job_title,p.job_title,'') AS job_title,w.plan_date,w.plan_text,w.status,w.started_at,
            w.shift_ended_at,w.evening_update,w.task_status,w.task_id,w.assigned_task_id,
            t.title AS assigned_task_title,w.submitted_at FROM daily_employee_work_plans w
            LEFT JOIN employee_profiles p ON p.user_id=w.user_id LEFT JOIN project_tasks t ON t.id=w.assigned_task_id
            ORDER BY w.plan_date DESC,w.id DESC");
    }
}
