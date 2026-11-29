<?php
require_once __DIR__ . '/ProjectTaskStore.php';
class task_management_ADD_UPDATE
{
    private ProjectTaskStore $store; private int $id=0; private array $task=[]; private bool $delete=false;
    public function __construct(){ $this->store=new ProjectTaskStore(); }
    public function set_data($title,$department,$employee,$mode,$deadline,$priority,$status,$description): void { $this->task=array_merge($this->task,['title'=>$title,'department'=>$department,'assigned_to'=>$employee,'mode'=>$mode,'deadline'=>$deadline,'priority'=>$priority,'status'=>$status,'description'=>$description]); }
    public function set_project_id($id): void { $this->task['project_id']=(int)$id; }
    public function set_employee_user_id($id): void { $this->task['employee_user_id']=(int)$id; }
    public function set_id($id): void { $this->id=(int)$id; $this->task['id']=$this->id; }
    public function process_new_record(): bool { $this->id=$this->store->saveTask($this->task); return $this->id>0; }
    public function process_update(): bool { if ($this->delete) return $this->store->deleteTask($this->id); if (!empty($this->task['id'])) { $this->store->saveTask($this->task); return true; } return false; }
    public function remove(): void { $this->delete=true; }
    public function get_id(): int { return $this->id; }
    public function get_error(): string { return ''; }
}
