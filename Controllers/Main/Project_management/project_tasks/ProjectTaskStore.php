<?php

if (!class_exists('DataBase')) {
    require_once __DIR__ . '/../../../../imports/need/DB.php';
}

/** Data access for projects, project membership, employees and assigned tasks. */
class ProjectTaskStore
{
    private DataBase $database;
    private mysqli $db;

    public function __construct()
    {
        $this->database = new DataBase();
        $this->db = $this->database->get_data_base_connction();
        $this->ensureSchema();
    }

    private function ensureSchema(): void
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `project_employee` (
            `id` int NOT NULL AUTO_INCREMENT, `ast` tinyint(1) DEFAULT 1,
            `sdt` timestamp NULL DEFAULT CURRENT_TIMESTAMP, `project_id` int NOT NULL,
            `employees_id` int NOT NULL, PRIMARY KEY (`id`),
            KEY `idx_project_employee_project` (`project_id`), KEY `idx_project_employee_employee` (`employees_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `task_employee` (
            `id` int NOT NULL AUTO_INCREMENT, `ast` tinyint(1) DEFAULT 1,
            `sdt` timestamp NULL DEFAULT CURRENT_TIMESTAMP, `deadline` timestamp NULL DEFAULT NULL,
            `description` varchar(45) DEFAULT NULL, `is_completed` tinyint(1) DEFAULT 0,
            `is_pending` tinyint(1) DEFAULT 1, `employees_id` int DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `idx_task_employee_employee` (`employees_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `project_tasks` (
            `id` int NOT NULL AUTO_INCREMENT, `title` varchar(255) NOT NULL, `description` text,
            `department` varchar(100) DEFAULT '', `assigned_to` varchar(255) DEFAULT '',
            `mode` varchar(50) DEFAULT 'Online', `priority` varchar(50) DEFAULT 'Medium',
            `deadline` date DEFAULT NULL, `progress` int DEFAULT 0,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP, `is_pending` tinyint(1) DEFAULT 1,
            `is_completed` tinyint(1) DEFAULT 0, `project_id` int DEFAULT NULL,
            `task_employee_id` int DEFAULT NULL, PRIMARY KEY (`id`),
            KEY `idx_project_tasks_project` (`project_id`), KEY `idx_project_tasks_employee` (`task_employee_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `task_attachments` (
            `id` int NOT NULL AUTO_INCREMENT, `task_id` int NOT NULL,
            `original_name` varchar(255) NOT NULL, `stored_name` varchar(255) NOT NULL,
            `file_path` varchar(500) NOT NULL, `mime_type` varchar(100) NOT NULL,
            `file_size` int unsigned NOT NULL DEFAULT 0,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_task_attachments_task` (`task_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        foreach ([
            'deadline' => 'timestamp NULL DEFAULT NULL',
            'description' => 'varchar(45) DEFAULT NULL',
            'is_completed' => 'tinyint(1) DEFAULT 0',
            'is_pending' => 'tinyint(1) DEFAULT 1',
        ] as $column => $definition) {
            $check = $this->db->query("SHOW COLUMNS FROM `task_employee` LIKE '{$column}'");
            if ($check && $check->num_rows === 0) {
                $this->db->query("ALTER TABLE `task_employee` ADD COLUMN `{$column}` {$definition}");
            }
        }
    }

    private function rows(mysqli_result|bool $result): array
    {
        if (!$result) return [];
        $rows = [];
        while ($row = $result->fetch_assoc()) $rows[] = $row;
        return $rows;
    }

    private function employeeProfile(int $accountId): ?array
    {
        $stmt = $this->db->prepare("SELECT e.id AS profile_id,
            COALESCE(NULLIF(e.main_user_login_id,0),p.user_id,e.id) AS account_id,
            COALESCE(NULLIF(e.fullname,''),NULLIF(p.full_name,''),NULLIF(l.name_show,''),CONCAT_WS(' ',l.first_name,l.last_name),l.user_name) AS name,
            COALESCE(NULLIF(e.email_address,''),NULLIF(p.email,''),l.user_name,'') AS email,
            COALESCE(p.department,'') AS department FROM employees e
            LEFT JOIN (SELECT user_id,MAX(id) AS id FROM employee_profiles GROUP BY user_id) latest_profile ON latest_profile.user_id=e.main_user_login_id
            LEFT JOIN employee_profiles p ON p.id=latest_profile.id
            LEFT JOIN main_user_login l ON l.id=e.main_user_login_id
            WHERE e.main_user_login_id=? OR p.user_id=? OR e.id=? LIMIT 1");
        $stmt->bind_param('iii', $accountId, $accountId, $accountId);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result ?: null;
    }

    public function getEmployeeAssignment(int $accountId): ?array
    {
        $employee = $this->employeeProfile($accountId);
        if (!$employee) return null;
        return ['account_id' => (int)$employee['account_id'], 'profile_id' => (int)$employee['profile_id'],
            'name' => $employee['name'], 'email' => $employee['email'], 'department' => $employee['department']];
    }

    public function getEmployees(string $search = ''): array
    {
        $like = '%' . $search . '%';
        $stmt = $this->db->prepare("SELECT e.id AS id,
            COALESCE(NULLIF(e.main_user_login_id,0),p.user_id,e.id) AS account_id,
            COALESCE(NULLIF(e.fullname,''),NULLIF(p.full_name,''),NULLIF(l.name_show,''),CONCAT_WS(' ',l.first_name,l.last_name),l.user_name) AS name,
            COALESCE(NULLIF(e.email_address,''),NULLIF(p.email,''),l.user_name,'') AS email,
            COALESCE(p.department,'') AS department FROM employees e
            LEFT JOIN (SELECT user_id,MAX(id) AS id FROM employee_profiles GROUP BY user_id) latest_profile ON latest_profile.user_id=e.main_user_login_id
            LEFT JOIN employee_profiles p ON p.id=latest_profile.id LEFT JOIN main_user_login l ON l.id=e.main_user_login_id
            WHERE (?='' OR e.fullname LIKE ? OR e.email_address LIKE ? OR p.full_name LIKE ? OR p.email LIKE ? OR l.name_show LIKE ? OR l.user_name LIKE ?)
            ORDER BY name");
        $stmt->bind_param('sssssss', $search, $like, $like, $like, $like, $like, $like);
        $stmt->execute();
        return $this->rows($stmt->get_result());
    }

    public function getProjects(): array
    {
        $projects=$this->rows($this->db->query("SELECT p.*, COUNT(DISTINCT CASE WHEN pe.employees_id>0 THEN pe.employees_id END) AS employee_count,
            (SELECT COUNT(*) FROM project_tasks t WHERE t.project_id=p.id) AS task_count
            FROM project p LEFT JOIN project_employee pe ON pe.project_id=p.id AND pe.ast=1
            WHERE p.ast=1 GROUP BY p.id ORDER BY p.id DESC"));
        foreach($projects as &$project){ $project['member_count']=(int)$project['employee_count']; $project['members']=$this->getProjectEmployees((int)$project['id']); }
        unset($project);
        return $projects;
    }

    public function getProject(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM project WHERE id=? AND ast=1 LIMIT 1");
        $stmt->bind_param('i', $id); $stmt->execute();
        $project = $stmt->get_result()->fetch_assoc();
        if (!$project) return null;
        $project['members'] = $this->getProjectEmployees($id);
        $project['tasks'] = $this->getProjectTasks($id);
        return $project;
    }

    public function getProjectTasks(int $projectId): array
    {
        if ($projectId <= 0) return [];
        $stmt = $this->db->prepare("SELECT id, title, description, assigned_to, deadline, progress,
            CASE WHEN is_completed=1 THEN 'Completed' WHEN progress>0 THEN 'In Progress' ELSE 'Pending' END AS status
            FROM project_tasks WHERE project_id=? ORDER BY created_at DESC, id DESC");
        $stmt->bind_param('i', $projectId);
        $stmt->execute();
        return $this->rows($stmt->get_result());
    }

    public function createProject(string $title, string $description = '', ?string $deadline = null): int
    {
        if ($title === '') throw new InvalidArgumentException('Project title is required.');
        $stmt = $this->db->prepare("INSERT INTO project (title,description,deadline,ast) VALUES (?,?,NULLIF(?,''),1)");
        $deadlineValue = $deadline ?? '';
        $stmt->bind_param('sss', $title, $description, $deadlineValue); $stmt->execute();
        return (int)$this->db->insert_id;
    }

    public function updateProject(int $id, string $title, string $description = '', ?string $deadline = null): bool
    {
        if ($id <= 0 || $title === '') throw new InvalidArgumentException('Project and title are required.');
        $deadlineValue = $deadline ?? '';
        $stmt = $this->db->prepare("UPDATE project SET title=?,description=?,deadline=NULLIF(?, '') WHERE id=?");
        $stmt->bind_param('sssi', $title, $description, $deadlineValue, $id); return $stmt->execute();
    }

    public function deleteProject(int $id): bool
    {
        if ($id <= 0) throw new InvalidArgumentException('Project ID is required.');
        $stmt = $this->db->prepare("UPDATE project SET ast=0 WHERE id=?");
        $stmt->bind_param('i', $id); return $stmt->execute();
    }

    public function getProjectEmployees(int $projectId): array
    {
        $stmt = $this->db->prepare("SELECT pe.employees_id AS id, pe.employees_id AS account_id,
            COALESCE(NULLIF(e.fullname,''),NULLIF(p.full_name,''),NULLIF(l.name_show,''),CONCAT_WS(' ',l.first_name,l.last_name),l.user_name) AS name,
            COALESCE(NULLIF(e.email_address,''),NULLIF(p.email,''),l.user_name,'') AS email, COALESCE(p.department,'') AS department
            FROM project_employee pe
            JOIN (SELECT main_user_login_id,MAX(NULLIF(fullname,'')) AS fullname,MAX(NULLIF(email_address,'')) AS email_address
                  FROM employees WHERE main_user_login_id>0 GROUP BY main_user_login_id) e ON e.main_user_login_id=pe.employees_id
            LEFT JOIN (SELECT user_id,MAX(id) AS id FROM employee_profiles GROUP BY user_id) latest_profile ON latest_profile.user_id=e.main_user_login_id
            LEFT JOIN employee_profiles p ON p.id=latest_profile.id LEFT JOIN main_user_login l ON l.id=e.main_user_login_id
            WHERE pe.project_id=? AND pe.ast=1 AND pe.employees_id>0 ORDER BY name");
        $stmt->bind_param('i', $projectId); $stmt->execute(); return $this->rows($stmt->get_result());
    }

    public function saveProjectEmployees(int $projectId, array $accountIds): array
    {
        if ($projectId <= 0) throw new InvalidArgumentException('Project ID is required.');
        $this->db->begin_transaction();
        try {
            $stmt = $this->db->prepare("UPDATE project_employee SET ast=0 WHERE project_id=?");
            $stmt->bind_param('i', $projectId); $stmt->execute();
            $insert = $this->db->prepare("INSERT INTO project_employee (project_id,employees_id,ast) VALUES (?,?,1)");
            $seenAccountIds = [];
            foreach (array_unique(array_filter(array_map('intval', $accountIds))) as $accountId) {
                $employee = $this->employeeProfile($accountId);
                if (!$employee) throw new InvalidArgumentException('One or more selected employees could not be found.');
                $resolvedAccountId = (int)$employee['account_id'];
                if ($resolvedAccountId <= 0 || isset($seenAccountIds[$resolvedAccountId])) continue;
                $seenAccountIds[$resolvedAccountId] = true;
                $insert->bind_param('ii', $projectId, $resolvedAccountId); $insert->execute();
            }
            $this->db->commit();
        } catch (Throwable $error) { $this->db->rollback(); throw $error; }
        return $this->getProjectEmployees($projectId);
    }

    public function addProjectEmployees(int $projectId, array $accountIds): array
    {
        if ($projectId <= 0) throw new InvalidArgumentException('Project ID is required.');
        $seen=[];
        $check=$this->db->prepare("SELECT id FROM project_employee WHERE project_id=? AND employees_id=? AND ast=1 LIMIT 1");
        $insert=$this->db->prepare("INSERT INTO project_employee (project_id,employees_id,ast) VALUES (?,?,1)");
        foreach (array_unique(array_filter(array_map('intval', $accountIds))) as $accountId) {
            $employee=$this->employeeProfile($accountId);
            if(!$employee) throw new InvalidArgumentException('One or more selected employees could not be found.');
            $employeeId=(int)$employee['account_id'];
            if($employeeId<=0) continue;
            if(isset($seen[$employeeId])) continue;
            $seen[$employeeId]=true;
            $check->bind_param('ii',$projectId,$employeeId); $check->execute();
            if($check->get_result()->num_rows===0){$insert->bind_param('ii',$projectId,$employeeId);$insert->execute();}
        }
        return $this->getProjectEmployees($projectId);
    }

    public function saveTask(array $task): int
    {
        $this->db->begin_transaction();
        try {
        $id = (int)($task['id'] ?? 0); $projectId = (int)($task['project_id'] ?? 0);
        $accountId = (int)($task['employee_user_id'] ?? 0);
        $profile = $accountId ? $this->employeeProfile($accountId) : null;
        $title=(string)($task['title'] ?? $task['task_title'] ?? '');
        $description=(string)($task['description'] ?? ''); $department=(string)($task['department'] ?? '');
        $assigned=(string)($task['assigned_to'] ?? ''); $mode=(string)($task['mode'] ?? 'Online');
        $priority=(string)($task['priority'] ?? 'Medium'); $deadline=(string)($task['deadline'] ?? '');
        $status=strtolower(trim((string)($task['status'] ?? 'Pending')));
        $progress=isset($task['progress'])?(int)$task['progress']:($status==='completed'?100:($status==='in progress'?50:0));
        $completed=$status==='completed'?1:0; $pending=in_array($status,['pending','to do','todo'],true)?1:0;
        $taskEmployeeId=0;
        if($profile){
            $employeeId=(int)$profile['profile_id'];
            $employeeDescription=mb_substr($description,0,45);
            if($id>0){
                $lookup=$this->db->prepare("SELECT task_employee_id FROM project_tasks WHERE id=? LIMIT 1");
                $lookup->bind_param('i',$id);$lookup->execute();$old=$lookup->get_result()->fetch_assoc();
                $taskEmployeeId=(int)($old['task_employee_id']??0);
            }
            if($taskEmployeeId>0){
                $updateEmployee=$this->db->prepare("UPDATE task_employee SET ast=1,deadline=NULLIF(?,''),description=?,is_completed=?,is_pending=?,employees_id=? WHERE id=?");
                $updateEmployee->bind_param('ssiiii',$deadline,$employeeDescription,$completed,$pending,$employeeId,$taskEmployeeId);$updateEmployee->execute();
            }else{
                $insertEmployee=$this->db->prepare("INSERT INTO task_employee (ast,deadline,description,is_completed,is_pending,employees_id) VALUES (1,NULLIF(?,''),?,?,?,?)");
                $insertEmployee->bind_param('ssiii',$deadline,$employeeDescription,$completed,$pending,$employeeId);$insertEmployee->execute();
                $taskEmployeeId=(int)$this->db->insert_id;
            }
        }
        if ($id) {
            $stmt=$this->db->prepare("UPDATE project_tasks SET title=?,description=?,department=?,assigned_to=?,mode=?,priority=?,deadline=NULLIF(?,''),progress=?,is_pending=?,is_completed=?,project_id=NULLIF(?,0),task_employee_id=NULLIF(?,0) WHERE id=?");
            $stmt->bind_param('sssssssiiiiii',$title,$description,$department,$assigned,$mode,$priority,$deadline,$progress,$pending,$completed,$projectId,$taskEmployeeId,$id); $stmt->execute();
            $this->db->commit(); return $id;
        }
        $stmt=$this->db->prepare("INSERT INTO project_tasks (title,description,department,assigned_to,mode,priority,deadline,progress,is_pending,is_completed,project_id,task_employee_id) VALUES (?,?,?,?,?, ?,NULLIF(?,''),?,?,?,NULLIF(?,0),NULLIF(?,0))");
        $stmt->bind_param('sssssssiiiii',$title,$description,$department,$assigned,$mode,$priority,$deadline,$progress,$pending,$completed,$projectId,$taskEmployeeId); $stmt->execute();
        $newId=(int)$this->db->insert_id;
        $this->db->commit(); return $newId;
        } catch(Throwable $error) { $this->db->rollback(); throw $error; }
    }

    public function getTask(int $id): ?array
    {
        $stmt=$this->db->prepare("SELECT t.*, p.title AS project_title, e.main_user_login_id AS employee_user_id,
            CASE WHEN t.is_completed=1 THEN 'Completed' WHEN t.progress>0 THEN 'In Progress' ELSE 'Pending' END AS status
            FROM project_tasks t LEFT JOIN project p ON p.id=t.project_id
            LEFT JOIN task_employee te ON te.id=t.task_employee_id LEFT JOIN employees e ON e.id=te.employees_id WHERE t.id=? LIMIT 1");
        $stmt->bind_param('i',$id); $stmt->execute(); $row=$stmt->get_result()->fetch_assoc();
        if ($row) $row['attachments'] = $this->getTaskAttachments($id);
        return $row ?: null;
    }

    public function getTasks(array $filters = []): array
    {
        $sql="SELECT t.*, p.title AS project_title, e.main_user_login_id AS employee_user_id,
            CASE WHEN t.is_completed=1 THEN 'Completed' WHEN t.progress>0 THEN 'In Progress' ELSE 'Pending' END AS status
            FROM project_tasks t LEFT JOIN project p ON p.id=t.project_id LEFT JOIN task_employee te ON te.id=t.task_employee_id LEFT JOIN employees e ON e.id=te.employees_id WHERE 1=1";
        if (!empty($filters['project_id'])) $sql .= ' AND t.project_id='.(int)$filters['project_id'];
        if (!empty($filters['employee_user_id'])) $sql .= ' AND e.main_user_login_id='.(int)$filters['employee_user_id'];
        if (!empty($filters['search'])) { $s=$this->db->real_escape_string((string)$filters['search']); $sql .= " AND (t.title LIKE '%{$s}%' OR t.description LIKE '%{$s}%')"; }
        if (!empty($filters['status']) && strtolower((string)$filters['status'])!=='all') { $s=$this->db->real_escape_string((string)$filters['status']); $sql .= " AND (CASE WHEN t.is_completed=1 THEN 'Completed' WHEN t.progress>0 THEN 'In Progress' ELSE 'Pending' END)='{$s}'"; }
        if (!empty($filters['department']) && strtolower((string)$filters['department'])!=='all') { $s=$this->db->real_escape_string((string)$filters['department']); $sql .= " AND t.department='{$s}'"; }
        $sql .= ' ORDER BY t.created_at DESC,t.id DESC';
        $tasks = $this->rows($this->db->query($sql));
        foreach ($tasks as &$task) $task['attachments'] = $this->getTaskAttachments((int)$task['id']);
        unset($task);
        return $tasks;
    }

    public function addTaskAttachment(int $taskId, string $originalName, string $storedName, string $filePath, string $mimeType, int $fileSize): int
    {
        $stmt = $this->db->prepare('INSERT INTO task_attachments (task_id,original_name,stored_name,file_path,mime_type,file_size) VALUES (?,?,?,?,?,?)');
        $stmt->bind_param('issssi', $taskId, $originalName, $storedName, $filePath, $mimeType, $fileSize);
        $stmt->execute();
        return (int)$this->db->insert_id;
    }

    public function getTaskAttachments(int $taskId): array
    {
        if ($taskId <= 0) return [];
        $stmt = $this->db->prepare('SELECT id,original_name,file_path,mime_type,file_size,created_at FROM task_attachments WHERE task_id=? ORDER BY id DESC');
        $stmt->bind_param('i', $taskId);
        $stmt->execute();
        return $this->rows($stmt->get_result());
    }

    public function updateTaskStatus(int $id, string $status): array
    {
        $task=$this->getTask($id); if (!$task) throw new InvalidArgumentException('Task not found.');
        $task['status']=$status; $task['progress']=strtolower($status)==='completed'?100:(strtolower($status)==='in progress'?50:0);
        $this->saveTask($task); return $this->getTask($id) ?? $task;
    }

    public function deleteTask(int $id): bool
    {
        $stmt=$this->db->prepare("DELETE FROM project_tasks WHERE id=?"); $stmt->bind_param('i',$id); $stmt->execute(); return $stmt->affected_rows>0;
    }

    public function getConnection(): mysqli { return $this->db; }
}
