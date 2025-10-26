<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.html");
    exit;
}
include 'admin_topbar.php';
include 'db_connect.php';

// Search functionality
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$where = '';
if (!empty($search)) {
    $where = "WHERE t.task_name LIKE '%$search%' OR p.project_name LIKE '%$search%' OR t.status LIKE '%$search%' OR u.username LIKE '%$search%'";
}

// Delete task
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM tasks WHERE task_id = $delete_id");
    header("Location: admin_tasks.php");
    exit;
}

// Update task
if (isset($_POST['update_task'])) {
    $task_id = intval($_POST['task_id']);
    $task_name = $conn->real_escape_string($_POST['task_name']);
    $project_id = intval($_POST['project_id']);
    $deadline = $conn->real_escape_string($_POST['deadline']);
    $done = intval($_POST['done']);
    $pinned = intval($_POST['pinned']);
    $time_spent = intval($_POST['time_spent']);
    $status = $conn->real_escape_string($_POST['status']);
    
    // Check if project exists
    $project_check = $conn->query("SELECT id FROM projects WHERE id = $project_id");
    if ($project_check->num_rows === 0) {
        $error = "Project ID $project_id does not exist!";
    } else {
        $conn->query("UPDATE tasks SET task_name='$task_name', project_id=$project_id, deadline='$deadline', done=$done, pinned=$pinned, time_spent=$time_spent, status='$status' WHERE task_id=$task_id");
        header("Location: admin_tasks.php");
        exit;
    }
}

$tasks = $conn->query("
    SELECT t.*, p.project_name, p.id as project_id, u.username 
    FROM tasks t 
    JOIN projects p ON t.project_id = p.id 
    LEFT JOIN users u ON p.user_id = u.id 
    $where 
    ORDER BY t.task_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tasks - Admin</title>
    <style>
        /* Mobile First Approach */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body { 
            font-family: Arial, sans-serif; 
            padding: 15px;
            background: #f8f9fa; 
            font-size: 14px;
            line-height: 1.4;
        }
        
        .container { 
            max-width: 1600px; 
            margin: 0 auto;
            width: 100%;
        }
        
        h1 {
            font-size: 1.5rem;
            margin: 15px 0;
            color: #333;
            text-align: center;
        }
        
        .alert { 
            padding: 12px 15px; 
            border-radius: 5px; 
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .alert-error { 
            background: #f8d7da; 
            color: #721c24; 
            border: 1px solid #f5c6cb;
        }
        
        .search-box { 
            margin: 15px 0; 
            padding: 15px; 
            background: white; 
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .search-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .search-box input { 
            padding: 12px;
            width: 100%;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .button-group {
            display: flex;
            gap: 10px;
        }
        
        .search-box button,
        .btn-clear { 
            padding: 12px 15px;
            border: none;
            border-radius: 5px;
            background: #007bff;
            color: white;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            text-align: center;
            flex: 1;
        }
        
        .btn-clear {
            background: #6c757d;
        }
        
        /* Responsive Table */
        .table-container {
            width: 100%;
            overflow-x: auto;
            margin: 15px 0;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            -webkit-overflow-scrolling: touch;
        }
        
        table { 
            width: 100%;
            min-width: 1000px;
            background: white; 
            border-collapse: collapse;
            margin: 0;
        }
        
        th, td { 
            padding: 10px 8px; 
            text-align: left; 
            border-bottom: 1px solid #ddd; 
            font-size: 13px;
        }
        
        th { 
            background: #007bff; 
            color: white;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .btn { 
            padding: 6px 10px; 
            margin: 2px 1px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-size: 12px;
            white-space: nowrap;
        }
        
        .btn-edit { background: #ffc107; color: black; }
        .btn-delete { background: #dc3545; color: white; }
        
        /* Status Badges */
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-align: center;
            display: inline-block;
            min-width: 80px;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-in-progress { background: #cce7ff; color: #004085; }
        
        /* Boolean Badges */
        .bool-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-align: center;
            display: inline-block;
            min-width: 50px;
        }
        
        .bool-yes { background: #d4edda; color: #155724; }
        .bool-no { background: #f8d7da; color: #721c24; }
        
        /* Project Info Styles */
        .project-info {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .project-id {
            font-weight: bold;
            color: #007bff;
            font-size: 12px;
        }
        
        .project-name {
            color: #666;
            font-style: italic;
            font-size: 11px;
        }
        
        .project-not-found {
            color: #dc3545;
            font-weight: bold;
            font-size: 11px;
        }
        
        /* Time Display */
        .time-display {
            font-family: monospace;
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 11px;
        }
        
        /* Card View for Mobile */
        .tasks-grid {
            display: none;
            grid-template-columns: 1fr;
            gap: 15px;
            margin: 15px 0;
        }
        
        .task-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .task-id {
            font-weight: bold;
            color: #007bff;
            font-size: 14px;
        }
        
        .task-status {
            font-size: 11px;
        }
        
        .task-name {
            font-size: 16px;
            font-weight: 600;
            margin: 8px 0;
            color: #333;
            line-height: 1.3;
        }
        
        .task-project {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 8px 0;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .project-label {
            color: #666;
            font-weight: 600;
            font-size: 12px;
        }
        
        .project-value {
            color: #333;
            font-weight: 500;
            font-size: 12px;
        }
        
        .task-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 12px 0;
            font-size: 12px;
        }
        
        .task-detail {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        
        .detail-label {
            color: #666;
            font-weight: 600;
        }
        
        .detail-value {
            color: #333;
        }
        
        .task-user {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 8px 0;
            padding: 6px;
            background: #e7f3ff;
            border-radius: 6px;
        }
        
        .user-label {
            color: #0066cc;
            font-weight: 600;
            font-size: 11px;
        }
        
        .user-name {
            color: #004085;
            font-weight: 500;
            font-size: 11px;
        }
        
        .task-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }
        
        .task-actions .btn {
            flex: 1;
            padding: 8px 12px;
            font-size: 12px;
        }
        
        /* Modal Responsive */
        .modal { 
            display: none; 
            position: fixed; 
            z-index: 1000; 
            left: 0; 
            top: 0; 
            width: 100%; 
            height: 100%; 
            background: rgba(0,0,0,0.5); 
            padding: 10px;
        }
        
        .modal-content { 
            background: white; 
            margin: 5% auto; 
            padding: 20px; 
            width: 95%;
            max-width: 600px;
            border-radius: 10px; 
            max-height: 90vh; 
            overflow-y: auto;
        }
        
        .modal h2 {
            font-size: 1.3rem;
            margin-bottom: 20px;
            text-align: center;
            color: #333;
        }
        
        .project-check {
            margin-top: 5px;
            font-size: 0.8em;
        }
        
        .project-valid { color: #28a745; }
        .project-invalid { color: #dc3545; }
        
        /* Form Styles */
        .form-grid {
            display: block;
            gap: 12px;
        }
        
        .form-group {
            margin-bottom: 15px;
            width: 100%;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
            font-size: 13px;
        }
        
        input[type="text"],
        input[type="number"],
        input[type="date"],
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 14px;
        }
        
        .modal-actions {
            margin: 20px 0;
            text-align: center;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .btn-update, .btn-cancel {
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
        }
        
        .btn-update {
            background: #28a745;
            color: white;
        }
        
        .btn-update:disabled {
            background: #6c757d;
            cursor: not-allowed;
        }
        
        .btn-cancel {
            background: #6c757d;
            color: white;
        }
        
        .back-link {
            display: inline-block;
            padding: 12px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 0;
            text-align: center;
            width: 100%;
        }

        /* Tablet Styles */
        @media (min-width: 768px) {
            body {
                padding: 20px;
                font-size: 15px;
            }
            
            h1 {
                font-size: 2rem;
                text-align: left;
            }
            
            .alert {
                padding: 15px;
            }
            
            .search-form {
                flex-direction: row;
                align-items: center;
            }
            
            .search-box input {
                width: 300px;
                margin-right: 10px;
            }
            
            .button-group {
                flex: 0 0 auto;
            }
            
            .search-box button,
            .btn-clear {
                flex: none;
                padding: 12px 20px;
            }
            
            .form-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 15px;
            }
            
            th, td {
                padding: 12px;
                font-size: 14px;
            }
            
            .btn {
                padding: 8px 12px;
                font-size: 13px;
            }
            
            .modal-content {
                width: 90%;
                max-width: 700px;
                padding: 25px;
            }
            
            .modal-actions {
                flex-direction: row;
                justify-content: center;
            }
            
            .btn-update, .btn-cancel {
                width: auto;
                min-width: 120px;
            }
            
            .back-link {
                width: auto;
            }
            
            .tasks-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .task-details {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Desktop Styles */
        @media (min-width: 1024px) {
            body {
                padding: 30px;
            }
            
            .search-box {
                margin: 20px 0;
                padding: 20px;
            }
            
            .table-container {
                margin: 20px 0;
            }
            
            th, td {
                padding: 15px;
                font-size: 15px;
            }
            
            .btn {
                padding: 8px 15px;
                margin: 2px;
                font-size: 14px;
            }
            
            .modal-content {
                width: 80%;
                margin: 2% auto;
            }
            
            .tasks-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Small Mobile Adjustments */
        @media (max-width: 767px) {
            .table-container {
                display: none;
            }
            
            .tasks-grid {
                display: grid;
            }
            
            body {
                padding: 10px;
                font-size: 13px;
            }
            
            h1 {
                font-size: 1.3rem;
                margin: 10px 0;
            }
            
            .search-box {
                padding: 12px;
                margin: 10px 0;
            }
            
            .task-card {
                padding: 12px;
            }
            
            .task-actions {
                flex-direction: column;
            }
            
            .task-actions .btn {
                width: 100%;
            }
            
            .modal-content {
                padding: 15px;
                margin: 10% auto;
            }
        }

        /* Medium Mobile */
        @media (max-width: 480px) {
            .tasks-grid {
                grid-template-columns: 1fr;
            }
            
            .task-details {
                grid-template-columns: 1fr;
            }
        }

        /* Print Styles */
        @media print {
            .search-box, .btn {
                display: none;
            }
            
            body {
                background: white;
                margin: 0;
                padding: 0;
            }
            
            .table-container {
                box-shadow: none;
                overflow: visible;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>✅ Manage Tasks</h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div class="search-box">
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Search tasks..." value="<?php echo htmlspecialchars($search); ?>">
                <div class="button-group">
                    <button type="submit">Search</button>
                    <a href="admin_tasks.php" class="btn-clear">Clear</a>
                </div>
            </form>
        </div>

        <!-- Table View (Desktop/Tablet) -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Task Name</th>
                        <th>Project ID</th>
                        <th>Project Name</th>
                        <th>User</th>
                        <th>Deadline</th>
                        <th>Done</th>
                        <th>Pinned</th>
                        <th>Time Spent</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($task = $tasks->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $task['task_id']; ?></td>
                        <td><?php echo htmlspecialchars($task['task_name']); ?></td>
                        <td>
                            <span class="project-id"><?php echo $task['project_id']; ?></span>
                        </td>
                        <td>
                            <?php if (!empty($task['project_name'])): ?>
                                <span class="project-name"><?php echo htmlspecialchars($task['project_name']); ?></span>
                            <?php else: ?>
                                <span class="project-not-found">Project not found</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($task['username']); ?></td>
                        <td><?php echo $task['deadline'] ?: 'No deadline'; ?></td>
                        <td>
                            <span class="bool-badge bool-<?php echo $task['done'] ? 'yes' : 'no'; ?>">
                                <?php echo $task['done'] ? 'Yes' : 'No'; ?>
                            </span>
                        </td>
                        <td>
                            <span class="bool-badge bool-<?php echo $task['pinned'] ? 'yes' : 'no'; ?>">
                                <?php echo $task['pinned'] ? 'Yes' : 'No'; ?>
                            </span>
                        </td>
                        <td class="time-display"><?php echo gmdate("H:i:s", $task['time_spent']); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo str_replace(' ', '-', strtolower($task['status'])); ?>">
                                <?php echo htmlspecialchars($task['status']); ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-edit" onclick="openEditModal(<?php echo $task['task_id']; ?>, '<?php echo addslashes($task['task_name']); ?>', <?php echo $task['project_id']; ?>, '<?php echo addslashes($task['deadline']); ?>', <?php echo $task['done']; ?>, <?php echo $task['pinned']; ?>, <?php echo $task['time_spent']; ?>, '<?php echo addslashes($task['status']); ?>')">Edit</button>
                            <button class="btn btn-delete" onclick="deleteTask(<?php echo $task['task_id']; ?>)">Delete</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Card View (Mobile) -->
        <div class="tasks-grid">
            <?php 
            // Reset pointer for tasks result
            $tasks->data_seek(0);
            while($task = $tasks->fetch_assoc()): 
            ?>
            <div class="task-card">
                <div class="task-header">
                    <span class="task-id">#<?php echo $task['task_id']; ?></span>
                    <span class="status-badge status-<?php echo str_replace(' ', '-', strtolower($task['status'])); ?> task-status">
                        <?php echo htmlspecialchars($task['status']); ?>
                    </span>
                </div>
                
                <div class="task-name">
                    <?php echo htmlspecialchars($task['task_name']); ?>
                </div>
                
                <div class="task-project">
                    <span class="project-label">Project:</span>
                    <span class="project-value">
                        <?php if (!empty($task['project_name'])): ?>
                            <?php echo htmlspecialchars($task['project_name']); ?> (ID: <?php echo $task['project_id']; ?>)
                        <?php else: ?>
                            <span class="project-not-found">Project not found</span>
                        <?php endif; ?>
                    </span>
                </div>
                
                <?php if (!empty($task['username'])): ?>
                <div class="task-user">
                    <span class="user-label">Assigned to:</span>
                    <span class="user-name"><?php echo htmlspecialchars($task['username']); ?></span>
                </div>
                <?php endif; ?>
                
                <div class="task-details">
                    <div class="task-detail">
                        <span class="detail-label">Deadline:</span>
                        <span class="detail-value"><?php echo $task['deadline'] ?: 'No deadline'; ?></span>
                    </div>
                    <div class="task-detail">
                        <span class="detail-label">Done:</span>
                        <span class="bool-badge bool-<?php echo $task['done'] ? 'yes' : 'no'; ?>">
                            <?php echo $task['done'] ? 'Yes' : 'No'; ?>
                        </span>
                    </div>
                    <div class="task-detail">
                        <span class="detail-label">Pinned:</span>
                        <span class="bool-badge bool-<?php echo $task['pinned'] ? 'yes' : 'no'; ?>">
                            <?php echo $task['pinned'] ? 'Yes' : 'No'; ?>
                        </span>
                    </div>
                    <div class="task-detail">
                        <span class="detail-label">Time Spent:</span>
                        <span class="time-display"><?php echo gmdate("H:i:s", $task['time_spent']); ?></span>
                    </div>
                </div>
                
                <div class="task-actions">
                    <button class="btn btn-edit" onclick="openEditModal(<?php echo $task['task_id']; ?>, '<?php echo addslashes($task['task_name']); ?>', <?php echo $task['project_id']; ?>, '<?php echo addslashes($task['deadline']); ?>', <?php echo $task['done']; ?>, <?php echo $task['pinned']; ?>, <?php echo $task['time_spent']; ?>, '<?php echo addslashes($task['status']); ?>')">Edit</button>
                    <button class="btn btn-delete" onclick="deleteTask(<?php echo $task['task_id']; ?>)">Delete</button>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <a href="admin_dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2>Edit Task</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="task_id" id="edit_task_id">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_task_name">Task Name:</label>
                        <input type="text" name="task_name" id="edit_task_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_project_id">Project ID:</label>
                        <input type="number" name="project_id" id="edit_project_id" required 
                               oninput="checkProjectExists(this.value)">
                        <div id="projectCheck" class="project-check"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_deadline">Deadline:</label>
                        <input type="date" name="deadline" id="edit_deadline">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_done">Done:</label>
                        <select name="done" id="edit_done">
                            <option value="0">No</option>
                            <option value="1">Yes</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_pinned">Pinned:</label>
                        <select name="pinned" id="edit_pinned">
                            <option value="0">No</option>
                            <option value="1">Yes</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_time_spent">Time Spent (seconds):</label>
                        <input type="number" name="time_spent" id="edit_time_spent" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_status">Status:</label>
                        <select name="status" id="edit_status">
                            <option value="pending">Pending</option>
                            <option value="completed">Completed</option>
                            <option value="in progress">In Progress</option>
                        </select>
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button type="submit" name="update_task" id="updateButton" class="btn-update">Update Task</button>
                    <button type="button" onclick="closeEditModal()" class="btn-cancel">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentProjectId = null;
        let projectExists = false;

        function openEditModal(id, task_name, project_id, deadline, done, pinned, time_spent, status) {
            document.getElementById('edit_task_id').value = id;
            document.getElementById('edit_task_name').value = task_name;
            document.getElementById('edit_project_id').value = project_id;
            document.getElementById('edit_deadline').value = deadline;
            document.getElementById('edit_done').value = done;
            document.getElementById('edit_pinned').value = pinned;
            document.getElementById('edit_time_spent').value = time_spent;
            document.getElementById('edit_status').value = status;
            
            currentProjectId = project_id;
            projectExists = true;
            document.getElementById('projectCheck').innerHTML = '<span class="project-valid">✓ Checking project...</span>';
            document.getElementById('updateButton').disabled = false;
            
            checkProjectExists(project_id);
            
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            projectExists = false;
        }

        function deleteTask(id) {
            if (confirm('Are you sure you want to delete this task?')) {
                window.location.href = 'admin_tasks.php?delete_id=' + id;
            }
        }

        function checkProjectExists(projectId) {
            if (!projectId || projectId === '') {
                document.getElementById('projectCheck').innerHTML = '<span class="project-invalid">✗ Please enter a Project ID</span>';
                projectExists = false;
                document.getElementById('updateButton').disabled = true;
                return;
            }

            document.getElementById('projectCheck').innerHTML = '<span>🔍 Checking project...</span>';
            
            fetch('check_project_exists.php?project_id=' + projectId)
                .then(response => response.json())
                .then(data => {
                    if (data.exists) {
                        document.getElementById('projectCheck').innerHTML = 
                            `<span class="project-valid">✓ Project exists: ${data.project_name}</span>`;
                        projectExists = true;
                        document.getElementById('updateButton').disabled = false;
                    } else {
                        document.getElementById('projectCheck').innerHTML = 
                            `<span class="project-invalid">✗ Project ID ${projectId} does not exist</span>`;
                        projectExists = false;
                        document.getElementById('updateButton').disabled = true;
                    }
                })
                .catch(error => {
                    document.getElementById('projectCheck').innerHTML = 
                        '<span class="project-invalid">✗ Error checking project</span>';
                    projectExists = false;
                    document.getElementById('updateButton').disabled = true;
                });
        }

        document.getElementById('editForm').addEventListener('submit', function(e) {
            if (!projectExists) {
                e.preventDefault();
                alert('Cannot update task: Project ID does not exist!');
            }
        });

        window.onclick = function(event) {
            var modal = document.getElementById('editModal');
            if (event.target == modal) {
                closeEditModal();
            }
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeEditModal();
            }
        });
    </script>
</body>
</html>