<?php

include_once __DIR__ . '/../../../imports/need/DB.php';

class dashboard_details_LIST
{
    private $sql_search_data = "";
    private $sql_process_data = "*";
    private $pagination_data_result = "";
    private $ast_state = "1";

    public function filter_by_ast($get_ast)
    {
        $this->ast_state = $get_ast;
        $this->sql_search_data .= " AND ast='" . $this->ast_state . "'";
    }

    public function filter_by_id($get_id)
    {
        $this->sql_search_data .= " AND id='" . (int)$get_id . "'";
    }

    public function filter_by_search($get_search)
    {
        $s = addslashes($get_search);
        $this->sql_search_data .= " AND (dis LIKE '%" . $s . "%')";
    }

    public function get_count_report()
    {
        $this->sql_process_data = "COUNT(id)";
    }

    public function set_data_limits($start_point, $per_page_data_count)
    {
        $this->pagination_data_result = " ORDER BY id DESC LIMIT " . (int)$start_point . ", " . (int)$per_page_data_count;
    }

    public function remove_list()
    {
        $this->ast_state = "0";
    }

    // --- Dynamic KPI Summary purely from Database ---
    public function get_kpi_summary()
    {
        $data_base_obj = new DataBase();

        $stats = [
            'total_employees'   => 0,
            'active_employees'  => 0,
            'inactive_today'    => 0,
            'pending_tasks'     => 0,
            'completed_tasks'   => 0,
            'in_progress_tasks' => 0,
            'pending_leaves'    => 0,
            'total_departments' => 0,
            'total_job_roles'   => 0
        ];

        // 1. Employees Count matching employee list (employee_profiles + employees + employee accounts deduplicated)
        $emp_emails = [];
        $emp_names = [];
        $emp_user_ids = [];
        $total_emp = 0;

        $prof_res = $data_base_obj->get_result("SELECT id, user_id, full_name, email FROM `employee_profiles`");
        if ($prof_res && $prof_res->num_rows > 0) {
            while ($p = $prof_res->fetch_assoc()) {
                $name = trim($p['full_name'] ?? '');
                if (empty($name)) continue;
                $total_emp++;
                if (!empty($p['user_id'])) $emp_user_ids[(int)$p['user_id']] = true;
                if (!empty($p['email'])) $emp_emails[strtolower(trim($p['email']))] = true;
                $emp_names[strtolower($name)] = true;
            }
        }

        $emp_res = $data_base_obj->get_result("SELECT id, main_user_login_id, fullname, email_address FROM `employees`");
        if ($emp_res && $emp_res->num_rows > 0) {
            while ($row = $emp_res->fetch_assoc()) {
                $name = trim($row['fullname'] ?? '');
                $email = trim($row['email_address'] ?? '');
                $uid = (int)($row['main_user_login_id'] ?? 0);
                if (empty($name) && empty($email)) continue;
                if ($uid > 0 && isset($emp_user_ids[$uid])) continue;
                if (!empty($email) && isset($emp_emails[strtolower($email)])) continue;
                if (!empty($name) && isset($emp_names[strtolower($name)])) continue;
                $total_emp++;
                if ($uid > 0) $emp_user_ids[$uid] = true;
                if (!empty($email)) $emp_emails[strtolower($email)] = true;
                if (!empty($name)) $emp_names[strtolower($name)] = true;
            }
        }

        $acc_res = $data_base_obj->get_result("SELECT l.id, l.user_name, l.name_show, l.first_name, l.last_name
            FROM `main_user_login` l
            INNER JOIN `main_user_account_access_level_list` a ON a.id = l.main_user_account_access_level_list_id
            WHERE LOWER(a.type_of_access) = 'employee'");
        if ($acc_res && $acc_res->num_rows > 0) {
            while ($acc = $acc_res->fetch_assoc()) {
                $uid = (int)$acc['id'];
                $name = trim($acc['name_show'] ?? '');
                if ($name === '') $name = trim(($acc['first_name'] ?? '') . ' ' . ($acc['last_name'] ?? ''));
                if ($name === '') $name = trim($acc['user_name'] ?? '');
                $email = trim($acc['user_name'] ?? '');

                if (isset($emp_user_ids[$uid])) continue;
                if (!empty($email) && isset($emp_emails[strtolower($email)])) continue;
                if (!empty($name) && isset($emp_names[strtolower($name)])) continue;

                $total_emp++;
                $emp_user_ids[$uid] = true;
                if (!empty($email)) $emp_emails[strtolower($email)] = true;
                if (!empty($name)) $emp_names[strtolower($name)] = true;
            }
        }
        $stats['total_employees'] = $total_emp;

        // Daily activity is based on presence / work plan activity today
        $daily = $this->get_daily_active_members();
        $stats['active_employees'] = count($daily);
        $stats['inactive_today'] = max(0, $stats['total_employees'] - $stats['active_employees']);

        // 2. Task counts from the normalized project task schema.
        include_once __DIR__ . '/../../../../../../UxUi-Back/Tasks/ProjectTaskStore.php';
        new ProjectTaskStore();
        $res = $data_base_obj->get_result("SELECT
            SUM(CASE WHEN `is_pending` = 1 THEN 1 ELSE 0 END) AS pending_cnt,
            SUM(CASE WHEN `is_completed` = 1 THEN 1 ELSE 0 END) AS completed_cnt,
            SUM(CASE WHEN `is_pending` = 0 AND `is_completed` = 0 THEN 1 ELSE 0 END) AS in_prog_cnt
            FROM `project_tasks`");
        if ($res && $row = $res->fetch_assoc()) {
            $stats['pending_tasks']     = (int)($row['pending_cnt'] ?? 0);
            $stats['completed_tasks']   = (int)($row['completed_cnt'] ?? 0);
            $stats['in_progress_tasks'] = (int)($row['in_prog_cnt'] ?? 0);
        }

        // 3. Leave Requests Count strictly from leave_requests table
        $res = $data_base_obj->get_result("SELECT COUNT(*) AS total FROM `leave_requests` WHERE LOWER(TRIM(status)) = 'pending'");
        if ($res && $row = $res->fetch_assoc()) {
            $stats['pending_leaves'] = (int)($row['total'] ?? 0);
        }

        // 4. Departments Count strictly from departments table
        $res = $data_base_obj->get_result("SELECT COUNT(*) AS total FROM `departments` WHERE ast = '1' OR ast IS NULL");
        if ($res && $row = $res->fetch_assoc()) {
            $stats['total_departments'] = (int)($row['total'] ?? 0);
        }

        // 5. Job Roles Count strictly from job_roles table
        $res = $data_base_obj->get_result("SELECT COUNT(*) AS total FROM `job_roles`");
        if ($res && $row = $res->fetch_assoc()) {
            $stats['total_job_roles'] = (int)($row['total'] ?? 0);
        }

        return $stats;
    }

    public function get_daily_active_members()
    {
        $data_base_obj = new DataBase();
        $members = [];

        // Ensure daily_employee_presence table exists
        $data_base_obj->get_result("CREATE TABLE IF NOT EXISTS `daily_employee_presence` (
            `id` int NOT NULL AUTO_INCREMENT,
            `user_id` int NOT NULL,
            `employee_profile_id` int DEFAULT NULL,
            `presence_date` date NOT NULL,
            `first_seen_at` datetime NOT NULL,
            `last_seen_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_user_presence_date` (`user_id`, `presence_date`),
            KEY `idx_presence_date` (`presence_date`),
            KEY `idx_presence_profile` (`employee_profile_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 1. Auto-sync today's submitted work plans into presence table
        $data_base_obj->get_result("INSERT INTO `daily_employee_presence` (`user_id`, `employee_profile_id`, `presence_date`, `first_seen_at`, `last_seen_at`)
            SELECT 
                COALESCE(w.user_id, p.user_id, e.main_user_login_id, 0),
                COALESCE(p.id, w.employee_profile_id, e.id),
                CURDATE(),
                COALESCE(w.started_at, w.submitted_at, w.updated_at, NOW()),
                COALESCE(w.updated_at, w.submitted_at, NOW())
            FROM `daily_employee_work_plans` w
            LEFT JOIN `employee_profiles` p ON (p.id = w.employee_profile_id OR p.user_id = w.user_id)
            LEFT JOIN `employees` e ON (e.id = w.employee_profile_id OR e.id = w.user_id OR e.main_user_login_id = w.user_id)
            WHERE (w.plan_date = CURDATE() OR DATE(w.updated_at) = CURDATE() OR DATE(w.submitted_at) = CURDATE())
            ON DUPLICATE KEY UPDATE 
                `last_seen_at` = VALUES(`last_seen_at`),
                `employee_profile_id` = VALUES(`employee_profile_id`)");

        // 2. Auto-sync today's active device logins into presence table
        $data_base_obj->get_result("INSERT INTO `daily_employee_presence` (`user_id`, `employee_profile_id`, `presence_date`, `first_seen_at`, `last_seen_at`)
            SELECT 
                d.main_user_login_id,
                COALESCE(p.id, e.id),
                CURDATE(),
                d.last_activity,
                d.last_activity
            FROM `main_user_login_device` d
            INNER JOIN `main_user_login` l ON l.id = d.main_user_login_id AND l.main_user_account_access_level_list_id = 2
            LEFT JOIN `employee_profiles` p ON p.user_id = d.main_user_login_id
            LEFT JOIN `employees` e ON e.main_user_login_id = d.main_user_login_id
            WHERE DATE(d.last_activity) = CURDATE()
            ON DUPLICATE KEY UPDATE 
                `last_seen_at` = VALUES(`last_seen_at`),
                `employee_profile_id` = VALUES(`employee_profile_id`)");

        // 3. Query active members for today using flexible joins
        $query = "SELECT 
                COALESCE(p.id, e.id, d.employee_profile_id, d.user_id) AS profile_id,
                COALESCE(d.user_id, p.user_id, e.main_user_login_id, 0) AS user_id,
                COALESCE(NULLIF(p.full_name, ''), NULLIF(e.fullname, ''), NULLIF(l.name_show, ''), NULLIF(CONCAT_WS(' ', l.first_name, l.last_name), ''), l.user_name, 'Employee') AS full_name,
                COALESCE(NULLIF(p.email, ''), NULLIF(e.email_address, ''), NULLIF(l.user_name, ''), '') AS email,
                COALESCE(NULLIF(p.department, ''), NULLIF(e.departments, ''), '') AS department,
                COALESCE(NULLIF(p.job_title, ''), NULLIF(e.job_roles, ''), '') AS job_title,
                COALESCE(p.profile_pic, '') AS profile_pic,
                COALESCE((SELECT d2.ip_address FROM `main_user_login_device` d2
                    WHERE d2.main_user_login_id = d.user_id AND d2.ast = 1
                    ORDER BY d2.is_active DESC, d2.last_activity DESC LIMIT 1), '') AS ip_address,
                d.first_seen_at,
                d.last_seen_at
            FROM `daily_employee_presence` d
            LEFT JOIN `employee_profiles` p ON (p.id = d.employee_profile_id OR p.user_id = d.user_id)
            LEFT JOIN `employees` e ON (e.id = d.employee_profile_id OR e.id = d.user_id OR e.main_user_login_id = d.user_id)
            LEFT JOIN `main_user_login` l ON (l.id = d.user_id OR l.id = p.user_id OR l.id = e.main_user_login_id)
            WHERE d.presence_date = CURDATE()
            GROUP BY COALESCE(p.id, e.id, d.employee_profile_id, d.user_id)
            ORDER BY d.last_seen_at DESC, full_name ASC";

        $res = $data_base_obj->get_result($query);
        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $members[] = [
                    'profile_id' => (int)$row['profile_id'],
                    'user_id' => (int)$row['user_id'],
                    'name' => $row['full_name'] ?? 'Employee',
                    'email' => $row['email'] ?? '',
                    'department' => $row['department'] ?? '',
                    'role' => $row['job_title'] ?? '',
                    'profile_pic' => $row['profile_pic'] ?? '',
                    'ip_address' => $row['ip_address'] ?? '',
                    'first_seen_at' => $row['first_seen_at'] ?? '',
                    'last_seen_at' => $row['last_seen_at'] ?? ''
                ];
            }
        }
        return $members;
    }

    public function get_daily_work_plans()
    {
        $data_base_obj = new DataBase();
        $plans = [];
        $data_base_obj->get_result("CREATE TABLE IF NOT EXISTS `daily_employee_work_plans` (
            `id` int NOT NULL AUTO_INCREMENT, `user_id` int NOT NULL,
            `employee_profile_id` int DEFAULT NULL,
            `employee_name` varchar(255) DEFAULT NULL,
            `department` varchar(150) DEFAULT NULL,
            `job_title` varchar(150) DEFAULT NULL,
            `plan_date` date NOT NULL,
            `plan_text` text NOT NULL, `status` varchar(30) NOT NULL DEFAULT 'submitted',
            `started_at` datetime DEFAULT NULL, `submitted_at` datetime NOT NULL,
            `updated_at` datetime NOT NULL, PRIMARY KEY (`id`),
            UNIQUE KEY `unique_user_plan_date` (`user_id`, `plan_date`), KEY `idx_work_plan_date` (`plan_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $today = date('Y-m-d');
        $query = "SELECT w.id, w.user_id, w.plan_text, w.status, w.started_at,
            COALESCE((SELECT d.ip_address FROM `main_user_login_device` d
                WHERE d.main_user_login_id = w.user_id AND d.ast = 1
                ORDER BY d.is_active DESC, d.last_activity DESC LIMIT 1), '') AS ip_address,
                w.submitted_at, w.updated_at, w.plan_date,
                COALESCE(NULLIF(w.employee_name, ''), NULLIF(p.full_name, ''), NULLIF(e.fullname, ''), NULLIF(l.name_show, ''),
                    NULLIF(CONCAT_WS(' ', l.first_name, l.last_name), ''), l.user_name, 'Employee') AS full_name,
                COALESCE(NULLIF(w.department, ''), NULLIF(p.department, ''), NULLIF(e.departments, ''), '') AS department,
                COALESCE(NULLIF(w.job_title, ''), NULLIF(p.job_title, ''), NULLIF(e.job_roles, ''), '') AS job_title,
                COALESCE(p.id, e.id, w.employee_profile_id, w.user_id) AS profile_id
            FROM `daily_employee_work_plans` w
            LEFT JOIN `employee_profiles` p ON p.id = COALESCE(
                (SELECT p1.id FROM `employee_profiles` p1 WHERE p1.id = w.employee_profile_id LIMIT 1),
                (SELECT p2.id FROM `employee_profiles` p2 WHERE p2.user_id = w.user_id ORDER BY p2.id DESC LIMIT 1)
            )
            LEFT JOIN `employees` e ON e.id = COALESCE(
                (SELECT e1.id FROM `employees` e1 WHERE e1.id = w.employee_profile_id LIMIT 1),
                (SELECT e2.id FROM `employees` e2 WHERE e2.main_user_login_id = w.user_id LIMIT 1),
                (SELECT e3.id FROM `employees` e3 WHERE e3.id = w.user_id LIMIT 1)
            )
            LEFT JOIN `main_user_login` l ON l.id = w.user_id
            WHERE (w.plan_date = '{$today}' OR w.plan_date = CURDATE() OR DATE(w.updated_at) = '{$today}' OR DATE(w.updated_at) = CURDATE())
              AND NOT EXISTS (
                SELECT 1 FROM `daily_employee_work_plans` newer
                WHERE newer.plan_date = w.plan_date
                  AND (newer.user_id = w.user_id
                    OR (w.employee_profile_id IS NOT NULL AND newer.employee_profile_id = w.employee_profile_id)
                    OR (w.employee_profile_id IS NOT NULL AND newer.user_id = w.employee_profile_id)
                    OR (newer.employee_profile_id IS NOT NULL AND newer.employee_profile_id = w.user_id)
                    OR EXISTS (SELECT 1 FROM `employee_profiles` ep WHERE ep.id = w.employee_profile_id AND ep.user_id = newer.user_id)
                    OR EXISTS (SELECT 1 FROM `employee_profiles` ep WHERE ep.id = newer.employee_profile_id AND ep.user_id = w.user_id))
                  AND (newer.updated_at > w.updated_at OR (newer.updated_at = w.updated_at AND newer.id > w.id))
              )
            ORDER BY w.updated_at DESC, w.id DESC";
        $res = $data_base_obj->get_result($query);
        if (!$res || $res->num_rows === 0) {
                $fallbackQuery = "SELECT w.id, w.user_id, w.plan_text, w.status, w.started_at,
                    COALESCE((SELECT d.ip_address FROM `main_user_login_device` d
                    WHERE d.main_user_login_id = w.user_id AND d.ast = 1
                    ORDER BY d.is_active DESC, d.last_activity DESC LIMIT 1), '') AS ip_address,
                    w.submitted_at, w.updated_at, w.plan_date,
                    COALESCE(NULLIF(w.employee_name, ''), NULLIF(p.full_name, ''), NULLIF(e.fullname, ''), NULLIF(l.name_show, ''),
                        NULLIF(CONCAT_WS(' ', l.first_name, l.last_name), ''), l.user_name, 'Employee') AS full_name,
                    COALESCE(NULLIF(w.department, ''), NULLIF(p.department, ''), NULLIF(e.departments, ''), '') AS department,
                    COALESCE(NULLIF(w.job_title, ''), NULLIF(p.job_title, ''), NULLIF(e.job_roles, ''), '') AS job_title,
                    COALESCE(p.id, e.id, w.employee_profile_id, w.user_id) AS profile_id
                FROM `daily_employee_work_plans` w
                LEFT JOIN `employee_profiles` p ON p.id = COALESCE(
                    (SELECT p1.id FROM `employee_profiles` p1 WHERE p1.id = w.employee_profile_id LIMIT 1),
                    (SELECT p2.id FROM `employee_profiles` p2 WHERE p2.user_id = w.user_id ORDER BY p2.id DESC LIMIT 1)
                )
                LEFT JOIN `employees` e ON e.id = COALESCE(
                    (SELECT e1.id FROM `employees` e1 WHERE e1.id = w.employee_profile_id LIMIT 1),
                    (SELECT e2.id FROM `employees` e2 WHERE e2.main_user_login_id = w.user_id LIMIT 1),
                    (SELECT e3.id FROM `employees` e3 WHERE e3.id = w.user_id LIMIT 1)
                )
                LEFT JOIN `main_user_login` l ON l.id = w.user_id
                WHERE NOT EXISTS (
                    SELECT 1 FROM `daily_employee_work_plans` newer
                    WHERE newer.plan_date = w.plan_date
                      AND (newer.user_id = w.user_id
                        OR (w.employee_profile_id IS NOT NULL AND newer.employee_profile_id = w.employee_profile_id)
                        OR (w.employee_profile_id IS NOT NULL AND newer.user_id = w.employee_profile_id)
                        OR (newer.employee_profile_id IS NOT NULL AND newer.employee_profile_id = w.user_id)
                        OR EXISTS (SELECT 1 FROM `employee_profiles` ep WHERE ep.id = w.employee_profile_id AND ep.user_id = newer.user_id)
                        OR EXISTS (SELECT 1 FROM `employee_profiles` ep WHERE ep.id = newer.employee_profile_id AND ep.user_id = w.user_id))
                      AND (newer.updated_at > w.updated_at OR (newer.updated_at = w.updated_at AND newer.id > w.id))
                )
                ORDER BY w.updated_at DESC, w.id DESC LIMIT 20";
            $res = $data_base_obj->get_result($fallbackQuery);
        }

        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $plans[] = [
                    'id' => (int)$row['id'],
                    'profile_id' => (int)$row['profile_id'],
                    'name' => $row['full_name'] ?? 'Employee',
                    'department' => $row['department'] ?? '',
                    'role' => $row['job_title'] ?? '',
                    'plan_text' => $row['plan_text'] ?? '',
                    'status' => $row['status'] ?? 'submitted',
                    'started_at' => $row['started_at'] ?? '',
                    'ip_address' => $row['ip_address'] ?? '',
                    'submitted_at' => $row['submitted_at'] ?? '',
                    'updated_at' => $row['updated_at'] ?? '',
                    'plan_date' => $row['plan_date'] ?? $today
                ];
            }
        }
        return $plans;
    }

    // --- Task Completion Statistics (12 Calendar Months strictly from database) ---
    public function get_task_completion_statistics($months_count = 12)
    {
        $data_base_obj = new DataBase();
        $monthly_data = [];

        $monthsList = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $currentYear = date('Y');

        include_once __DIR__ . '/../../../../../../UxUi-Back/Tasks/ProjectTaskStore.php';
        new ProjectTaskStore();

        foreach ($monthsList as $idx => $m_str) {
            $m_int = $idx + 1;
            $m_num = str_pad($m_int, 2, '0', STR_PAD_LEFT);

            $query = "SELECT
                COUNT(*) AS total_tasks,
                SUM(CASE WHEN `is_completed` = 1 THEN 1 ELSE 0 END) AS completed_tasks
                FROM `project_tasks`
                WHERE MONTH(`deadline`) = {$m_int} AND YEAR(`deadline`) = {$currentYear}";

            $res = $data_base_obj->get_result($query);

            $light = 0;
            $dark = 0;
            if ($res && $row = $res->fetch_assoc()) {
                $light = (int)($row['total_tasks'] ?? 0);
                $dark = (int)($row['completed_tasks'] ?? 0);
            }

            $monthly_data[] = [
                'm' => $m_str,
                'light' => $light,
                'dark' => $dark
            ];
        }

        return $monthly_data;
    }

    // --- Task Status Distribution purely from database ---
    public function get_task_status_distribution()
    {
        $kpi = $this->get_kpi_summary();

        return [
            ['label' => 'Completed',   'count' => (int)$kpi['completed_tasks'],   'color' => '#12b76a'],
            ['label' => 'In Progress', 'count' => (int)$kpi['in_progress_tasks'], 'color' => '#3b5bdb'],
            ['label' => 'Pending',     'count' => (int)$kpi['pending_tasks'],     'color' => '#f5a623']
        ];
    }

    // --- Department Distribution purely from database tables ---
    public function get_department_distribution()
    {
        $data_base_obj = new DataBase();
        $dept_counts = [];
        $seen_emails = [];
        $seen_names = [];

        // Count from employee_profiles
        $prof_res = $data_base_obj->get_result("SELECT department, full_name, email FROM `employee_profiles`");
        if ($prof_res && $prof_res->num_rows > 0) {
            while ($p = $prof_res->fetch_assoc()) {
                $name = trim($p['full_name'] ?? '');
                if (empty($name)) continue;
                $dept = trim($p['department'] ?? '');
                if (empty($dept)) $dept = 'General';
                $dept_key = strtolower($dept);
                if (!isset($dept_counts[$dept_key])) {
                    $dept_counts[$dept_key] = ['name' => $dept, 'count' => 0];
                }
                $dept_counts[$dept_key]['count']++;
                if (!empty($p['email'])) $seen_emails[strtolower(trim($p['email']))] = true;
                $seen_names[strtolower($name)] = true;
            }
        }

        // Add employees from employees table if not duplicate
        try {
            $col_res = $data_base_obj->get_result("SHOW COLUMNS FROM `employees`");
            $emp_cols = [];
            if ($col_res && $col_res->num_rows > 0) {
                while ($c = $col_res->fetch_assoc()) {
                    $emp_cols[] = strtolower($c['Field']);
                }
            }
            $dept_col = in_array('department', $emp_cols) ? 'department' : (in_array('departments', $emp_cols) ? 'departments' : '');
            if (!empty($dept_col)) {
                $emp_res = $data_base_obj->get_result("SELECT `{$dept_col}` AS departments, fullname, email_address FROM `employees`");
                if ($emp_res && $emp_res->num_rows > 0) {
                    while ($e = $emp_res->fetch_assoc()) {
                        $name = trim($e['fullname'] ?? '');
                        $email = trim($e['email_address'] ?? '');
                        if (empty($name) && empty($email)) continue;
                        if (!empty($email) && isset($seen_emails[strtolower($email)])) continue;
                        if (!empty($name) && isset($seen_names[strtolower($name)])) continue;

                        $dept = trim($e['departments'] ?? 'General');
                        if (empty($dept)) $dept = 'General';
                        $dept_key = strtolower($dept);
                        if (!isset($dept_counts[$dept_key])) {
                            $dept_counts[$dept_key] = ['name' => $dept, 'count' => 0];
                        }
                        $dept_counts[$dept_key]['count']++;
                        if (!empty($email)) $seen_emails[strtolower($email)] = true;
                        if (!empty($name)) $seen_names[strtolower($name)] = true;
                    }
                }
            }
        } catch (\Throwable $e) {}

        // Also ensure all registered departments from `departments` table are included
        $d_res = $data_base_obj->get_result("SELECT name, employees FROM `departments` WHERE ast = '1' OR ast IS NULL ORDER BY id ASC");
        if ($d_res && $d_res->num_rows > 0) {
            while ($d = $d_res->fetch_assoc()) {
                $dname = trim($d['name'] ?? '');
                if (empty($dname)) continue;
                $dkey = strtolower($dname);
                $demp = (int)($d['employees'] ?? 0);
                if (!isset($dept_counts[$dkey])) {
                    $dept_counts[$dkey] = ['name' => $dname, 'count' => $demp];
                } else {
                    $dept_counts[$dkey]['count'] = max($dept_counts[$dkey]['count'], $demp);
                }
            }
        }

        $departments = array_values($dept_counts);
        usort($departments, function ($a, $b) {
            return $b['count'] <=> $a['count'];
        });

        return $departments;
    }

    // --- Live System Activities purely from database tables ---
    public function get_recent_activities($limit = 10)
    {
        $data_base_obj = new DataBase();
        $activities = [];

        // 1. Try system_notifications table
        $res = $data_base_obj->get_result("SELECT id, title, message, type, created_at FROM `system_notifications` ORDER BY id DESC LIMIT " . (int)$limit);
        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $activities[] = [
                    'id'      => (int)$row['id'],
                    'title'   => !empty($row['title']) ? $row['title'] : 'System Notification',
                    'message' => !empty($row['message']) ? $row['message'] : '',
                    'type'    => !empty($row['type']) ? $row['type'] : 'notification',
                    'date'    => !empty($row['created_at']) ? date('M j, H:i', strtotime($row['created_at'])) : date('M j'),
                    'icon'    => 'blue'
                ];
            }
        }

        // 2. Also check audit_trail_report table
        if (count($activities) < $limit) {
            $rem = $limit - count($activities);
            $res_audit = $data_base_obj->get_result("SELECT id, dis, sdt FROM `audit_trail_report` ORDER BY id DESC LIMIT " . (int)$rem);
            if ($res_audit && $res_audit->num_rows > 0) {
                while ($row_a = $res_audit->fetch_assoc()) {
                    $activities[] = [
                        'id'      => (int)$row_a['id'],
                        'title'   => !empty($row_a['dis']) ? $row_a['dis'] : 'Activity Log',
                        'message' => '',
                        'type'    => 'audit',
                        'date'    => !empty($row_a['sdt']) ? date('M j, H:i', strtotime($row_a['sdt'])) : date('M j'),
                        'icon'    => 'blue'
                    ];
                }
            }
        }

        return $activities;
    }

    // --- Full Dashboard Data Payload ---
    public function get_full_dashboard_data()
    {
        return [
            'kpi'           => $this->get_kpi_summary(),
            'active_members'=> $this->get_daily_active_members(),
            'daily_work_plans' => $this->get_daily_work_plans(),
            'monthly_tasks' => $this->get_task_completion_statistics(12),
            'task_status'   => $this->get_task_status_distribution(),
            'departments'   => $this->get_department_distribution(),
            'activities'    => $this->get_recent_activities()
        ];
    }

    public function get_result()
    {
        $data_base_obj = new DataBase();
        $get_sql_query = "SELECT " . $this->sql_process_data .
            " FROM audit_trail_report WHERE 1=1 " .
            $this->sql_search_data .
            $this->pagination_data_result;

        return $data_base_obj->get_result($get_sql_query);
    }
}

// Backward compatibility class aliases
if (!class_exists('dashboard_LIST')) {
    class dashboard_LIST extends dashboard_details_LIST {}
}
?>
