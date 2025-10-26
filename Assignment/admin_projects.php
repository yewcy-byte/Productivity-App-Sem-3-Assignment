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
    $where = "WHERE project_name LIKE '%$search%' OR status LIKE '%$search%' OR u.username LIKE '%$search%'";
}

// Delete project
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM projects WHERE id = $delete_id");
    header("Location: admin_projects.php");
    exit;
}

// Update project
if (isset($_POST['update_project'])) {
    $project_id = intval($_POST['project_id']);
    $project_name = $conn->real_escape_string($_POST['project_name']);
    $user_id = intval($_POST['user_id']);
    $deadline = $conn->real_escape_string($_POST['deadline']);
    $status = $conn->real_escape_string($_POST['status']);
    
    // Check if user exists
    $user_check = $conn->query("SELECT id FROM users WHERE id = $user_id");
    if ($user_check->num_rows === 0) {
        $error = "User ID $user_id does not exist!";
    } else {
        $conn->query("UPDATE projects SET project_name='$project_name', user_id=$user_id, deadline='$deadline', status='$status' WHERE id=$project_id");
        header("Location: admin_projects.php");
        exit;
    }
}

$projects = $conn->query("SELECT p.*, u.username FROM projects p LEFT JOIN users u ON p.user_id = u.id $where ORDER BY p.id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Projects - Admin</title>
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
            max-width: 1400px; 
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
            min-width: 700px;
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
            min-width: 70px;
        }
        
        .status-active { background: #d4edda; color: #155724; }
        .status-completed { background: #cce7ff; color: #004085; }
        
        /* User Info Styles */
        .user-info {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .user-id {
            font-weight: bold;
            color: #007bff;
            font-size: 12px;
        }
        
        .username {
            color: #666;
            font-style: italic;
            font-size: 11px;
        }
        
        .user-not-found {
            color: #dc3545;
            font-weight: bold;
            font-size: 11px;
        }
        
        /* Card View for Mobile */
        .projects-grid {
            display: none;
            grid-template-columns: 1fr;
            gap: 15px;
            margin: 15px 0;
        }
        
        .project-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .project-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .project-id {
            font-weight: bold;
            color: #007bff;
            font-size: 14px;
        }
        
        .project-status {
            font-size: 11px;
        }
        
        .project-name {
            font-size: 16px;
            font-weight: 600;
            margin: 8px 0;
            color: #333;
            line-height: 1.3;
        }
        
        .project-details {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
            margin: 12px 0;
            font-size: 12px;
        }
        
        .project-detail {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 4px 0;
        }
        
        .detail-label {
            color: #666;
            font-weight: 600;
        }
        
        .detail-value {
            color: #333;
            text-align: right;
        }
        
        .project-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }
        
        .project-actions .btn {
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
            max-width: 500px;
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
        
        .user-check {
            margin-top: 5px;
            font-size: 0.8em;
        }
        
        .user-valid { color: #28a745; }
        .user-invalid { color: #dc3545; }
        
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
                max-width: 600px;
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
            
            .projects-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .project-details {
                grid-template-columns: 1fr 1fr;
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
                width: 70%;
                margin: 2% auto;
            }
            
            .projects-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Small Mobile Adjustments */
        @media (max-width: 767px) {
            .table-container {
                display: none;
            }
            
            .projects-grid {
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
            
            .project-card {
                padding: 12px;
            }
            
            .project-actions {
                flex-direction: column;
            }
            
            .project-actions .btn {
                width: 100%;
            }
            
            .modal-content {
                padding: 15px;
                margin: 10% auto;
            }
        }

        /* Medium Mobile */
        @media (max-width: 480px) {
            .projects-grid {
                grid-template-columns: 1fr;
            }
            
            .project-details {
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
        <h1>📁 Manage Projects</h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div class="search-box">
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Search projects..." value="<?php echo htmlspecialchars($search); ?>">
                <div class="button-group">
                    <button type="submit">Search</button>
                    <a href="admin_projects.php" class="btn-clear">Clear</a>
                </div>
            </form>
        </div>

        <!-- Table View (Desktop/Tablet) -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Project Name</th>
                        <th>User ID</th>
                        <th>Username</th>
                        <th>Deadline</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($project = $projects->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $project['id']; ?></td>
                        <td><?php echo htmlspecialchars($project['project_name']); ?></td>
                        <td>
                            <span class="user-id"><?php echo $project['user_id']; ?></span>
                        </td>
                        <td>
                            <?php if (!empty($project['username'])): ?>
                                <span class="username"><?php echo htmlspecialchars($project['username']); ?></span>
                            <?php else: ?>
                                <span class="user-not-found">User not found</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $project['deadline'] ?: 'No deadline'; ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $project['status']; ?>">
                                <?php echo htmlspecialchars($project['status']); ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-edit" onclick="openEditModal(<?php echo $project['id']; ?>, '<?php echo addslashes($project['project_name']); ?>', <?php echo $project['user_id']; ?>, '<?php echo addslashes($project['deadline']); ?>', '<?php echo addslashes($project['status']); ?>')">Edit</button>
                            <button class="btn btn-delete" onclick="deleteProject(<?php echo $project['id']; ?>)">Delete</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Card View (Mobile) -->
        <div class="projects-grid">
            <?php 
            // Reset pointer for projects result
            $projects->data_seek(0);
            while($project = $projects->fetch_assoc()): 
            ?>
            <div class="project-card">
                <div class="project-header">
                    <span class="project-id">#<?php echo $project['id']; ?></span>
                    <span class="status-badge status-<?php echo $project['status']; ?> project-status">
                        <?php echo htmlspecialchars($project['status']); ?>
                    </span>
                </div>
                
                <div class="project-name">
                    <?php echo htmlspecialchars($project['project_name']); ?>
                </div>
                
                <div class="project-details">
                    <div class="project-detail">
                        <span class="detail-label">User ID:</span>
                        <span class="detail-value user-id"><?php echo $project['user_id']; ?></span>
                    </div>
                    <div class="project-detail">
                        <span class="detail-label">Username:</span>
                        <span class="detail-value">
                            <?php if (!empty($project['username'])): ?>
                                <span class="username"><?php echo htmlspecialchars($project['username']); ?></span>
                            <?php else: ?>
                                <span class="user-not-found">Not found</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="project-detail">
                        <span class="detail-label">Deadline:</span>
                        <span class="detail-value"><?php echo $project['deadline'] ?: 'No deadline'; ?></span>
                    </div>
                </div>
                
                <div class="project-actions">
                    <button class="btn btn-edit" onclick="openEditModal(<?php echo $project['id']; ?>, '<?php echo addslashes($project['project_name']); ?>', <?php echo $project['user_id']; ?>, '<?php echo addslashes($project['deadline']); ?>', '<?php echo addslashes($project['status']); ?>')">Edit</button>
                    <button class="btn btn-delete" onclick="deleteProject(<?php echo $project['id']; ?>)">Delete</button>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <a href="admin_dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2>Edit Project</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="project_id" id="edit_project_id">
                
                <div class="form-group">
                    <label for="edit_project_name">Project Name:</label>
                    <input type="text" name="project_name" id="edit_project_name" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_user_id">User ID:</label>
                    <input type="number" name="user_id" id="edit_user_id" required 
                           oninput="checkUserExists(this.value)">
                    <div id="userCheck" class="user-check"></div>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_deadline">Deadline:</label>
                        <input type="date" name="deadline" id="edit_deadline">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_status">Status:</label>
                        <select name="status" id="edit_status">
                            <option value="active">Active</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="submit" name="update_project" id="updateButton" class="btn-update">Update Project</button>
                    <button type="button" onclick="closeEditModal()" class="btn-cancel">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentUserId = null;
        let userExists = false;

        function openEditModal(id, project_name, user_id, deadline, status) {
            document.getElementById('edit_project_id').value = id;
            document.getElementById('edit_project_name').value = project_name;
            document.getElementById('edit_user_id').value = user_id;
            document.getElementById('edit_deadline').value = deadline;
            document.getElementById('edit_status').value = status;
            
            currentUserId = user_id;
            userExists = true;
            document.getElementById('userCheck').innerHTML = '<span class="user-valid">✓ Checking user...</span>';
            document.getElementById('updateButton').disabled = false;
            
            checkUserExists(user_id);
            
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            userExists = false;
        }

        function deleteProject(id) {
            if (confirm('Are you sure you want to delete this project and all its tasks?')) {
                window.location.href = 'admin_projects.php?delete_id=' + id;
            }
        }

        function checkUserExists(userId) {
            if (!userId || userId === '') {
                document.getElementById('userCheck').innerHTML = '<span class="user-invalid">✗ Please enter a User ID</span>';
                userExists = false;
                document.getElementById('updateButton').disabled = true;
                return;
            }

            document.getElementById('userCheck').innerHTML = '<span>🔍 Checking user...</span>';
            
            fetch('check_user_exists.php?user_id=' + userId)
                .then(response => response.json())
                .then(data => {
                    if (data.exists) {
                        document.getElementById('userCheck').innerHTML = 
                            `<span class="user-valid">✓ User exists: ${data.username}</span>`;
                        userExists = true;
                        document.getElementById('updateButton').disabled = false;
                    } else {
                        document.getElementById('userCheck').innerHTML = 
                            `<span class="user-invalid">✗ User ID ${userId} does not exist</span>`;
                        userExists = false;
                        document.getElementById('updateButton').disabled = true;
                    }
                })
                .catch(error => {
                    document.getElementById('userCheck').innerHTML = 
                        '<span class="user-invalid">✗ Error checking user</span>';
                    userExists = false;
                    document.getElementById('updateButton').disabled = true;
                });
        }

        document.getElementById('editForm').addEventListener('submit', function(e) {
            if (!userExists) {
                e.preventDefault();
                alert('Cannot update project: User ID does not exist!');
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