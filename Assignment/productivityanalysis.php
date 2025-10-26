<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: index.html");
    exit;
}
include 'topbar.php';
include 'db_connect.php';

$user_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productivity Analysis</title>
    <style>
        /* Your existing CSS remains the same */
        body {
            font-family: Arial, sans-serif;
            background: #f8f9fa;
        }
        .dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .stat-card {
            text-align: center;
            border-left: 4px solid #007bff;
        }
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #007bff;
            margin: 10px 0;
        }
        .stat-label {
            color: #666;
            font-size: 0.9em;
        }
        .progress-bar {
            background: #e9ecef;
            border-radius: 10px;
            height: 20px;
            margin: 10px 0;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: #28a745;
            border-radius: 10px;
            transition: width 0.3s ease;
        }
        .chart-container {
            height: 300px;
            margin: 20px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #007bff;
            color: white;
        }
        .completed { color: #28a745; }
        .pending { color: #ffc107; }
        .overdue { color: #dc3545; }
        .section {
            margin-bottom: 40px;
        }
        .section-title {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .status-done { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-overdue { background: #f8d7da; color: #721c24; }
    </style>
   
</head>
<body>
    <h1>Productivity Analysis Dashboard</h1>

    <?php
    // Helper function to safely calculate time
    function safeTimeFormat($seconds) {
        if (empty($seconds) || $seconds == 0) {
            return "00:00:00";
        }
        return gmdate("H:i:s", $seconds);
    }

    // Helper function to handle NULL values in sums
    function safeSum($value) {
        return $value ?: 0;
    }

    // Get current date for calculations
    $current_date = date('Y-m-d');
    
    // 1. Project Statistics with done/pending/overdue
    $project_stats = $conn->query("
        SELECT 
            COUNT(*) as total_projects,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as done_projects,
            SUM(CASE WHEN status = 'active' AND (deadline IS NULL OR deadline >= '$current_date') THEN 1 ELSE 0 END) as pending_projects,
            SUM(CASE WHEN status = 'active' AND deadline < '$current_date' THEN 1 ELSE 0 END) as overdue_projects
        FROM projects 
        WHERE user_id = $user_id
    ")->fetch_assoc();

    // 2. Task Statistics with done/pending/overdue (OWN TASKS)
    $task_stats_result = $conn->query("
        SELECT 
            COUNT(*) as total_tasks,
            SUM(t.done) as done_tasks,
            SUM(CASE WHEN t.done = 0 AND (t.deadline IS NULL OR t.deadline >= '$current_date') THEN 1 ELSE 0 END) as pending_tasks,
            SUM(CASE WHEN t.done = 0 AND t.deadline < '$current_date' THEN 1 ELSE 0 END) as overdue_tasks,
            COALESCE(SUM(t.time_spent), 0) as total_time_spent
        FROM tasks t
        JOIN projects p ON t.project_id = p.id
        WHERE p.user_id = $user_id
    ");
    
    if ($task_stats_result) {
        $task_stats = $task_stats_result->fetch_assoc();
        // Ensure all values are set
        $task_stats = array_map(function($value) { return $value ?: 0; }, $task_stats);
    } else {
        // Default values if query fails
        $task_stats = [
            'total_tasks' => 0,
            'done_tasks' => 0,
            'pending_tasks' => 0,
            'overdue_tasks' => 0,
            'total_time_spent' => 0
        ];
    }

    // 3. COLLABORATED TASK STATISTICS (Tasks shared with user)
    $collab_task_stats_result = $conn->query("
        SELECT 
            COUNT(*) as total_collab_tasks,
            SUM(CASE WHEN tc.status = 'completed' OR t.done = 1 THEN 1 ELSE 0 END) as done_collab_tasks,
            SUM(CASE WHEN (tc.status = 'pending' OR tc.status IS NULL) AND t.done = 0 AND (t.deadline IS NULL OR t.deadline >= '$current_date') THEN 1 ELSE 0 END) as pending_collab_tasks,
            SUM(CASE WHEN (tc.status = 'pending' OR tc.status IS NULL) AND t.done = 0 AND t.deadline < '$current_date' THEN 1 ELSE 0 END) as overdue_collab_tasks,
            COALESCE(SUM(COALESCE(tc.time_spent, t.time_spent)), 0) as total_collab_time
        FROM task_collaborators tc
        JOIN tasks t ON tc.task_id = t.task_id
        WHERE tc.user_id = $user_id
    ");
    
    if ($collab_task_stats_result) {
        $collab_task_stats = $collab_task_stats_result->fetch_assoc();
        // Ensure all values are set
        $collab_task_stats = array_map(function($value) { return $value ?: 0; }, $collab_task_stats);
    } else {
        // Default values if query fails
        $collab_task_stats = [
            'total_collab_tasks' => 0,
            'done_collab_tasks' => 0,
            'pending_collab_tasks' => 0,
            'overdue_collab_tasks' => 0,
            'total_collab_time' => 0
        ];
    }

    // 4. COMBINED TASK STATISTICS (Own tasks + collaborated tasks)
    $combined_task_stats = [
        'total_tasks' => $task_stats['total_tasks'] + $collab_task_stats['total_collab_tasks'],
        'done_tasks' => $task_stats['done_tasks'] + $collab_task_stats['done_collab_tasks'],
        'pending_tasks' => $task_stats['pending_tasks'] + $collab_task_stats['pending_collab_tasks'],
        'overdue_tasks' => $task_stats['overdue_tasks'] + $collab_task_stats['overdue_collab_tasks'],
        'total_time_spent' => $task_stats['total_time_spent'] + $collab_task_stats['total_collab_time']
    ];

    // Debug information (you can remove this after testing)
    echo "<!-- DEBUG: Own Tasks Time: " . $task_stats['total_time_spent'] . " -->";
    echo "<!-- DEBUG: Collab Tasks Time: " . $collab_task_stats['total_collab_time'] . " -->";
    echo "<!-- DEBUG: Combined Time: " . $combined_task_stats['total_time_spent'] . " -->";

    // 5. Goal Statistics
    $goal_stats = $conn->query("
        SELECT 
            COUNT(*) as total_goals,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as done_goals,
            SUM(CASE WHEN status = 'pending' AND (due_date IS NULL OR due_date >= '$current_date') THEN 1 ELSE 0 END) as pending_goals,
            SUM(CASE WHEN status = 'pending' AND due_date < '$current_date' THEN 1 ELSE 0 END) as overdue_goals
        FROM goals 
        WHERE user_id = $user_id
    ")->fetch_assoc();

    // 6. Collaboration Statistics
    $collab_stats_result = $conn->query("
        SELECT 
            COUNT(*) as total_shared,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as done_shared,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_shared,
            SUM(CASE WHEN shared_by = $user_id THEN 1 ELSE 0 END) as shared_by_me,
            SUM(CASE WHEN user_id = $user_id THEN 1 ELSE 0 END) as shared_with_me
        FROM task_collaborators
        WHERE user_id = $user_id OR shared_by = $user_id
    ");
    
    if ($collab_stats_result) {
        $collab_stats = $collab_stats_result->fetch_assoc();
        $collab_stats = array_map(function($value) { return $value ?: 0; }, $collab_stats);
    } else {
        $collab_stats = [
            'total_shared' => 0,
            'done_shared' => 0,
            'pending_shared' => 0,
            'shared_by_me' => 0,
            'shared_with_me' => 0
        ];
    }

    // 7. Time spent per project (including collaborated tasks)
    $time_per_project = $conn->query("
        SELECT p.project_name, COALESCE(SUM(t.time_spent), 0) as total_time
        FROM tasks t
        JOIN projects p ON t.project_id = p.id
        WHERE p.user_id = $user_id
        GROUP BY p.id, p.project_name
        HAVING total_time > 0
        ORDER BY total_time DESC
        LIMIT 10
    ");

    // 8. Recent overdue tasks (including collaborated tasks)
    $overdue_tasks = $conn->query("
        SELECT t.task_name, p.project_name, t.deadline, 
               CASE WHEN tc.task_id IS NOT NULL THEN 'Collaboration' ELSE 'Own Task' END as task_type
        FROM tasks t
        JOIN projects p ON t.project_id = p.id
        LEFT JOIN task_collaborators tc ON t.task_id = tc.task_id AND tc.user_id = $user_id
        WHERE (p.user_id = $user_id OR tc.user_id = $user_id)
        AND t.done = 0 
        AND t.deadline < '$current_date'
        ORDER BY t.deadline ASC
        LIMIT 10
    ");

    // 9. Recent pending tasks (including collaborated tasks)
    $pending_tasks = $conn->query("
        SELECT t.task_name, p.project_name, t.deadline,
               CASE WHEN tc.task_id IS NOT NULL THEN 'Collaboration' ELSE 'Own Task' END as task_type
        FROM tasks t
        JOIN projects p ON t.project_id = p.id
        LEFT JOIN task_collaborators tc ON t.task_id = tc.task_id AND tc.user_id = $user_id
        WHERE (p.user_id = $user_id OR tc.user_id = $user_id)
        AND t.done = 0 
        AND (t.deadline IS NULL OR t.deadline >= '$current_date')
        ORDER BY t.deadline ASC
        LIMIT 10
    ");
    ?>

    <!-- Overview Statistics -->
    <div class="section">
        <h2 class="section-title">Overview Statistics</h2>
        <div class="dashboard">
            <!-- Projects Card -->
            <div class="card stat-card">
                <div class="stat-label">Total Projects</div>
                <div class="stat-number"><?php echo safeSum($project_stats['total_projects']); ?></div>
                <div>
                    <span class="completed"><?php echo safeSum($project_stats['done_projects']); ?> Done</span><br>
                    <span class="pending"><?php echo safeSum($project_stats['pending_projects']); ?> Pending</span><br>
                    <span class="overdue"><?php echo safeSum($project_stats['overdue_projects']); ?> Overdue</span>
                </div>
                <?php if ($project_stats['total_projects'] > 0): ?>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo ($project_stats['done_projects'] / $project_stats['total_projects']) * 100; ?>%"></div>
                </div>
                <div class="stat-label"><?php echo round(($project_stats['done_projects'] / $project_stats['total_projects']) * 100, 1); ?>% Complete</div>
                <?php endif; ?>
            </div>

            <!-- Combined Tasks Card -->
            <div class="card stat-card">
                <div class="stat-label">Total Tasks (Own + Collaborated)</div>
                <div class="stat-number"><?php echo safeSum($combined_task_stats['total_tasks']); ?></div>
                <div>
                    <span class="completed"><?php echo safeSum($combined_task_stats['done_tasks']); ?> Done</span><br>
                    <span class="pending"><?php echo safeSum($combined_task_stats['pending_tasks']); ?> Pending</span><br>
                    <span class="overdue"><?php echo safeSum($combined_task_stats['overdue_tasks']); ?> Overdue</span>
                </div>
                <?php if ($combined_task_stats['total_tasks'] > 0): ?>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo ($combined_task_stats['done_tasks'] / $combined_task_stats['total_tasks']) * 100; ?>%"></div>
                </div>
                <div class="stat-label"><?php echo round(($combined_task_stats['done_tasks'] / $combined_task_stats['total_tasks']) * 100, 1); ?>% Complete</div>
                <?php endif; ?>
            </div>

            <!-- Goals Card -->
            <div class="card stat-card">
                <div class="stat-label">Goals Progress</div>
                <div class="stat-number"><?php echo safeSum($goal_stats['total_goals']); ?></div>
                <div>
                    <span class="completed"><?php echo safeSum($goal_stats['done_goals']); ?> Done</span><br>
                    <span class="pending"><?php echo safeSum($goal_stats['pending_goals']); ?> Pending</span><br>
                    <span class="overdue"><?php echo safeSum($goal_stats['overdue_goals']); ?> Overdue</span>
                </div>
                <?php if ($goal_stats['total_goals'] > 0): ?>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo ($goal_stats['done_goals'] / $goal_stats['total_goals']) * 100; ?>%"></div>
                </div>
                <div class="stat-label"><?php echo round(($goal_stats['done_goals'] / $goal_stats['total_goals']) * 100, 1); ?>% Achieved</div>
                <?php endif; ?>
            </div>

            <!-- Collaborations Card -->
            <div class="card stat-card">
                <div class="stat-label">Collaborations</div>
                <div class="stat-number"><?php echo safeSum($collab_stats['total_shared']); ?></div>
                <div>
                    <span class="completed">Done: <?php echo safeSum($collab_stats['done_shared']); ?></span><br>
                    <span class="pending">Pending: <?php echo safeSum($collab_stats['pending_shared']); ?></span><br>
                    <span class="completed">Shared By Me: <?php echo safeSum($collab_stats['shared_by_me']); ?></span><br>
                    <span class="pending">Shared With Me: <?php echo safeSum($collab_stats['shared_with_me']); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Time Analysis -->
    <div class="section">
        <h2 class="section-title">Time Analysis</h2>
        <div class="dashboard">
            <div class="card">
                <h3>Total Time Spent</h3>
                <div class="stat-number">
                    <?php 
                    // Check if user has any tasks (own or collaborated)
                    $has_any_tasks = $conn->query("
                        SELECT COUNT(*) as task_count 
                        FROM tasks t 
                        JOIN projects p ON t.project_id = p.id 
                        WHERE p.user_id = $user_id
                        UNION ALL
                        SELECT COUNT(*) 
                        FROM task_collaborators tc 
                        WHERE tc.user_id = $user_id
                    ");
                    
                    $total_task_count = 0;
                    while ($row = $has_any_tasks->fetch_assoc()) {
                        $total_task_count += $row['task_count'];
                    }
                    
                    if ($total_task_count > 0) {
                        echo safeTimeFormat($combined_task_stats['total_time_spent']);
                    } else {
                        echo "00:00:00";
                    }
                    ?>
                </div>
                <div class="stat-label">Across all tasks (Own + Collaborated)</div>
            </div>

            <div class="card">
                <h3>Collaboration Time Breakdown</h3>
                <table>
                    <tr>
                        <th>Task Type</th>
                        <th>Time Spent</th>
                    </tr>
                    <tr>
                        <td>Own Tasks</td>
                        <td>
                            <?php 
                            // Check if user has any own tasks
                            $has_own_tasks = $conn->query("
                                SELECT COUNT(*) as task_count 
                                FROM tasks t 
                                JOIN projects p ON t.project_id = p.id 
                                WHERE p.user_id = $user_id
                            ")->fetch_assoc();
                            
                            if ($has_own_tasks['task_count'] > 0) {
                                echo safeTimeFormat($task_stats['total_time_spent']);
                            } else {
                                echo "00:00:00";
                            }
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Collaborated Tasks</td>
                        <td>
                            <?php 
                            // Check if user has any collaborated tasks
                            $has_collab_tasks = $conn->query("
                                SELECT COUNT(*) as task_count 
                                FROM task_collaborators tc 
                                WHERE tc.user_id = $user_id
                            ")->fetch_assoc();
                            
                            if ($has_collab_tasks['task_count'] > 0) {
                                echo safeTimeFormat($collab_task_stats['total_collab_time']);
                            } else {
                                echo "00:00:00";
                            }
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Total</strong></td>
                        <td><strong>
                            <?php 
                            if ($total_task_count > 0) {
                                echo safeTimeFormat($combined_task_stats['total_time_spent']);
                            } else {
                                echo "00:00:00";
                            }
                            ?>
                        </strong></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Rest of your HTML remains the same -->
    <!-- Task Details -->
    <div class="section">
        <h2 class="section-title">Task Details</h2>
        <div class="dashboard">
            <!-- Overdue Tasks -->
            <div class="card">
                <h3 class="overdue">🚨 Overdue Tasks</h3>
                <table>
                    <tr>
                        <th>Task</th>
                        <th>Project</th>
                        <th>Type</th>
                        <th>Deadline</th>
                    </tr>
                    <?php while ($row = $overdue_tasks->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['task_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['project_name']); ?></td>
                        <td><span class="status-badge <?php echo $row['task_type'] === 'Collaboration' ? 'status-pending' : 'status-done'; ?>"><?php echo $row['task_type']; ?></span></td>
                        <td class="overdue"><?php echo $row['deadline']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($overdue_tasks->num_rows == 0): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #28a745;">No overdue tasks! 🎉</td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>

            <!-- Pending Tasks -->
            <div class="card">
                <h3 class="pending">📝 Pending Tasks</h3>
                <table>
                    <tr>
                        <th>Task</th>
                        <th>Project</th>
                        <th>Type</th>
                        <th>Deadline</th>
                    </tr>
                    <?php while ($row = $pending_tasks->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['task_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['project_name']); ?></td>
                        <td><span class="status-badge <?php echo $row['task_type'] === 'Collaboration' ? 'status-pending' : 'status-done'; ?>"><?php echo $row['task_type']; ?></span></td>
                        <td class="pending"><?php echo $row['deadline'] ?: 'No deadline'; ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($pending_tasks->num_rows == 0): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #28a745;">No pending tasks! 🎉</td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <!-- Productivity Tips -->
    <div class="section">
        <h2 class="section-title">Productivity Insights</h2>
        <div class="dashboard">
            <div class="card">
                <h3>📊 Performance Metrics</h3>
                <ul>
                    <li>Task Completion Rate: <strong><?php echo $combined_task_stats['total_tasks'] > 0 ? round(($combined_task_stats['done_tasks'] / $combined_task_stats['total_tasks']) * 100, 1) : 0; ?>%</strong></li>
                    <li>Project Completion Rate: <strong><?php echo $project_stats['total_projects'] > 0 ? round(($project_stats['done_projects'] / $project_stats['total_projects']) * 100, 1) : 0; ?>%</strong></li>
                    <li>Goal Achievement Rate: <strong><?php echo $goal_stats['total_goals'] > 0 ? round(($goal_stats['done_goals'] / $goal_stats['total_goals']) * 100, 1) : 0; ?>%</strong></li>
                    <li>Average Time per Task: <strong><?php echo $combined_task_stats['done_tasks'] > 0 ? safeTimeFormat($combined_task_stats['total_time_spent'] / $combined_task_stats['done_tasks']) : 'N/A'; ?></strong></li>
                    <li>Collaboration Rate: <strong><?php echo $combined_task_stats['total_tasks'] > 0 ? round(($collab_task_stats['total_collab_tasks'] / $combined_task_stats['total_tasks']) * 100, 1) : 0; ?>%</strong></li>
                </ul>
            </div>

            <div class="card">
                <h3>💡 Suggestions</h3>
                <ul>
                    <?php if ($combined_task_stats['overdue_tasks'] > 0): ?>
                    <li>You have <strong><?php echo $combined_task_stats['overdue_tasks']; ?> overdue tasks</strong> - prioritize these immediately!</li>
                    <?php endif; ?>
                    <?php if ($project_stats['overdue_projects'] > 0): ?>
                    <li>You have <strong><?php echo $project_stats['overdue_projects']; ?> overdue projects</strong> - review deadlines</li>
                    <?php endif; ?>
                    <?php if ($combined_task_stats['pending_tasks'] > 0): ?>
                    <li>You have <strong><?php echo $combined_task_stats['pending_tasks']; ?> pending tasks</strong> - plan your schedule</li>
                    <?php endif; ?>
                    <?php if ($collab_task_stats['total_collab_tasks'] > 0): ?>
                    <li>You have <strong><?php echo $collab_task_stats['total_collab_tasks']; ?> collaborative tasks</strong> - coordinate with team</li>
                    <?php endif; ?>
                    <?php if ($combined_task_stats['done_tasks'] / max($combined_task_stats['total_tasks'], 1) > 0.8): ?>
                    <li>Excellent completion rate! Keep up the great work! 🎉</li>
                    <?php endif; ?>
                    <?php if ($combined_task_stats['overdue_tasks'] == 0 && $combined_task_stats['pending_tasks'] == 0): ?>
                    <li>All caught up! Amazing productivity! 🌟</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>