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
    $where = "WHERE t.task_name LIKE '%$search%' OR u1.username LIKE '%$search%' OR u2.username LIKE '%$search%' OR tc.status LIKE '%$search%'";
}

// Delete collaborator
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM task_collaborators WHERE id = $delete_id");
    header("Location: admin_collaborators.php");
    exit;
}

// Update collaborator
if (isset($_POST['update_collaborator'])) {
    $collab_id = intval($_POST['collab_id']);
    $user_id = intval($_POST['user_id']);
    $shared_by = intval($_POST['shared_by']);
    
    $conn->query("UPDATE task_collaborators SET user_id='$user_id', shared_by='$shared_by' WHERE id=$collab_id");
    header("Location: admin_collaborators.php");
    exit;
}

// Get all users for dropdowns
$users_result = $conn->query("SELECT id, username FROM users ORDER BY username");

$collaborators = $conn->query("
    SELECT 
        tc.*,
        t.task_name,
        u1.username as shared_with_username,
        u1.id as shared_with_id,
        u2.username as shared_by_username,
        u2.id as shared_by_id
    FROM task_collaborators tc
    JOIN tasks t ON tc.task_id = t.task_id
    JOIN users u1 ON tc.user_id = u1.id
    JOIN users u2 ON tc.shared_by = u2.id
    $where 
    ORDER BY tc.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Collaborators - Admin</title>
    <style>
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
            min-width: 800px;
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
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-accepted { background: #cce7ff; color: #004085; }
        .status-completed { background: #d4edda; color: #155724; }
        
        /* Permission Badges */
        .permission-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-align: center;
            display: inline-block;
            min-width: 50px;
        }
        
        .permission-view { background: #e2e3e5; color: #383d41; }
        .permission-edit { background: #d1ecf1; color: #0c5460; }
        
        /* Card View for Mobile */
        .collaborators-grid {
            display: none;
            grid-template-columns: 1fr;
            gap: 15px;
            margin: 15px 0;
        }
        
        .collab-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .collab-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .collab-id {
            font-weight: bold;
            color: #007bff;
            font-size: 14px;
        }
        
        .collab-status {
            font-size: 11px;
        }
        
        .collab-task {
            font-size: 16px;
            font-weight: 600;
            margin: 8px 0;
            color: #333;
            line-height: 1.3;
        }
        
        .collab-users {
            display: flex;
            flex-direction: column;
            gap: 5px;
            margin: 10px 0;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .user-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 4px 0;
        }
        
        .user-label {
            color: #666;
            font-weight: 600;
            font-size: 12px;
        }
        
        .user-name {
            color: #333;
            font-weight: 500;
            font-size: 12px;
        }
        
        .collab-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 12px 0;
            font-size: 12px;
        }
        
        .collab-detail {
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
        
        .collab-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }
        
        .collab-actions .btn {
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

        @media (min-width: 768px) {
            body {
                padding: 20px;
                font-size: 15px;
            }
            
            h1 {
                font-size: 2rem;
                text-align: left;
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
            
            .collaborators-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1024px) {
            body {
                padding: 30px;
            }
            
            .collaborators-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 767px) {
            .table-container {
                display: none;
            }
            
            .collaborators-grid {
                display: grid;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🤝 Manage Task Collaborators</h1>
        
        <div class="search-box">
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Search Tasks Name..." value="<?php echo htmlspecialchars($search); ?>">
                <div class="button-group">
                    <button type="submit">Search</button>
                    <a href="admin_collaborators.php" class="btn-clear">Clear</a>
                </div>
            </form>
        </div>

        <!-- Table View (Desktop/Tablet) -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Task</th>
                        <th>Shared With</th>
                        <th>Shared By</th>
                        <th>Permission</th>
                        <th>Status</th>
                        <th>Shared At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($collab = $collaborators->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $collab['id']; ?></td>
                        <td><?php echo htmlspecialchars($collab['task_name']); ?></td>
                        <td><?php echo htmlspecialchars($collab['shared_with_username']); ?></td>
                        <td><?php echo htmlspecialchars($collab['shared_by_username']); ?></td>
                        <td>
                            <span class="permission-badge permission-<?php echo $collab['permission']; ?>">
                                <?php echo htmlspecialchars($collab['permission']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo $collab['status']; ?>">
                                <?php echo htmlspecialchars($collab['status']); ?>
                            </span>
                        </td>
                        <td><?php echo $collab['shared_at']; ?></td>
                        <td>
                            <button class="btn btn-edit" onclick="openEditModal(<?php echo $collab['id']; ?>, <?php echo $collab['shared_with_id']; ?>, <?php echo $collab['shared_by_id']; ?>)">Edit</button>
                            <button class="btn btn-delete" onclick="deleteCollaborator(<?php echo $collab['id']; ?>)">Delete</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Card View (Mobile) -->
        <div class="collaborators-grid">
            <?php 
            $collaborators->data_seek(0);
            while($collab = $collaborators->fetch_assoc()): 
            ?>
            <div class="collab-card">
                <div class="collab-header">
                    <span class="collab-id">#<?php echo $collab['id']; ?></span>
                    <span class="status-badge status-<?php echo $collab['status']; ?> collab-status">
                        <?php echo htmlspecialchars($collab['status']); ?>
                    </span>
                </div>
                
                <div class="collab-task">
                    <?php echo htmlspecialchars($collab['task_name']); ?>
                </div>
                
                <div class="collab-users">
                    <div class="user-row">
                        <span class="user-label">Shared With:</span>
                        <span class="user-name"><?php echo htmlspecialchars($collab['shared_with_username']); ?></span>
                    </div>
                    <div class="user-row">
                        <span class="user-label">Shared By:</span>
                        <span class="user-name"><?php echo htmlspecialchars($collab['shared_by_username']); ?></span>
                    </div>
                </div>
                
                <div class="collab-details">
                    <div class="collab-detail">
                        <span class="detail-label">Permission:</span>
                        <span class="permission-badge permission-<?php echo $collab['permission']; ?>">
                            <?php echo htmlspecialchars($collab['permission']); ?>
                        </span>
                    </div>
                    <div class="collab-detail">
                        <span class="detail-label">Shared At:</span>
                        <span class="detail-value"><?php echo $collab['shared_at']; ?></span>
                    </div>
                </div>
                
                <div class="collab-actions">
                    <button class="btn btn-edit" onclick="openEditModal(<?php echo $collab['id']; ?>, <?php echo $collab['shared_with_id']; ?>, <?php echo $collab['shared_by_id']; ?>)">Edit</button>
                    <button class="btn btn-delete" onclick="deleteCollaborator(<?php echo $collab['id']; ?>)">Delete</button>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <a href="admin_dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2>Edit Collaborator</h2>
            <form method="POST">
                <input type="hidden" name="collab_id" id="edit_collab_id">
                
                <div class="form-group">
                    <label for="edit_user_id">Shared With User:</label>
                    <select name="user_id" id="edit_user_id" required>
                        <option value="">Select User</option>
                        <?php 
                        $users_result->data_seek(0);
                        while($user = $users_result->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $user['id']; ?>">
                            <?php echo htmlspecialchars($user['username']) . " (ID: " . $user['id'] . ")"; ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_shared_by">Shared By User:</label>
                    <select name="shared_by" id="edit_shared_by" required>
                        <option value="">Select User</option>
                        <?php 
                        $users_result->data_seek(0);
                        while($user = $users_result->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $user['id']; ?>">
                            <?php echo htmlspecialchars($user['username']) . " (ID: " . $user['id'] . ")"; ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="modal-actions">
                    <button type="submit" name="update_collaborator" class="btn-update">Update Collaborator</button>
                    <button type="button" onclick="closeEditModal()" class="btn-cancel">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, user_id, shared_by) {
            document.getElementById('edit_collab_id').value = id;
            document.getElementById('edit_user_id').value = user_id;
            document.getElementById('edit_shared_by').value = shared_by;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteCollaborator(id) {
            if (confirm('Are you sure you want to delete this collaboration?')) {
                window.location.href = 'admin_collaborators.php?delete_id=' + id;
            }
        }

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