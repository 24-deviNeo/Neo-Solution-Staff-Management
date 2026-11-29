<?php
require_once __DIR__ . '/ProjectTaskStore.php';
class task_management_details_LIST
{
    private ProjectTaskStore $store; private array $filters=[];
    public function __construct(){ $this->store=new ProjectTaskStore(); }
    public function filter_by_search($value): void { $this->filters['search']=$value; }
    public function filter_by_department($value): void { $this->filters['department']=$value; }
    public function filter_by_status($value): void { $this->filters['status']=$value; }
    public function get_result(): mysqli_result|false
    {
        $db=$this->store->getConnection(); $where=[];
        if (!empty($this->filters['search'])) { $s=$db->real_escape_string((string)$this->filters['search']); $where[]="(t.title LIKE '%{$s}%' OR t.description LIKE '%{$s}%')"; }
        if (!empty($this->filters['department'])) { $s=$db->real_escape_string((string)$this->filters['department']); $where[]="t.department='{$s}'"; }
        if (!empty($this->filters['status'])) { $s=$db->real_escape_string((string)$this->filters['status']); $where[]="(CASE WHEN t.is_completed=1 THEN 'Completed' WHEN t.is_pending=1 THEN 'Pending' ELSE 'In Progress' END)='{$s}'"; }
        $condition=$where ? ' WHERE '.implode(' AND ',$where) : '';
        return $db->query("SELECT t.*,t.title AS task_title,t.assigned_to AS assigned_employee,t.mode AS work_mode,
            p.title AS project_title FROM project_tasks t LEFT JOIN project p ON p.id=t.project_id{$condition} ORDER BY t.created_at DESC,t.id DESC");
    }
}
