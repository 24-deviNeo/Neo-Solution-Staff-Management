<?php
require_once __DIR__ . '/ProjectTaskStore.php';
class task_management_SINGLE_DATA
{
    private ?array $data; public function __construct($id){ $this->data=(new ProjectTaskStore())->getTask((int)$id); }
    public function get_state(): bool { return $this->data!==null; }
    public function to_array(): array { if(!$this->data)return []; $row=$this->data; $row['task_title']=$row['title']??''; $row['assigned_employee']=$row['assigned_to']??''; $row['work_mode']=$row['mode']??''; return $row; }
}
