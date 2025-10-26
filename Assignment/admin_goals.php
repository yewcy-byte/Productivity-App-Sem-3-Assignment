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
    $where = "WHERE g.description LIKE '%$search%' OR g.status LIKE '%$search%' OR u.username LIKE '%$search%'";
}

// Delete goal
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM goals WHERE goal_id = $delete_id");
    header("Location: admin_goals.php");
    exit;
}

// Update goal
if (isset($_POST['update_goal'])) {
    $goal_id = intval($_POST['goal_id']);
    $description = $conn->real_escape_string($_POST['description']);
    $type = $conn->real_escape_string($_POST['type']);
    $due_date = $conn->real_escape_string($_POST['due_date']);
    $due_time = $conn->real_escape_string($_POST['due_time']);
    $status = $conn->real_escape_string($_POST['status']);
    
    $conn->query("UPDATE goals SET description='$description', type='$type', due_date='$due_date', due_time='$due_time', status='$status' WHERE goal_id=$goal_id");
    header("Location: admin_goals.php");
    exit;
}

$goals = $conn->query("
    SELECT g.*, u.username 
    FROM goals g 
    JOIN users u ON g.user_id = u.id 
    $where 
    ORDER BY g.goal_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Goals - Admin</title>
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
            max-width: 1200px; 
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
            min-width: 60px;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-in-progress { background: #cce7ff; color: #004085; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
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
        input[type="date"],
        input[type="time"],
        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 14px;
        }
        
        textarea {
            resize: vertical;
            min-height: 80px;
            font-family: Arial, sans-serif;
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

        /* Card View for Mobile */
        .goals-grid {
            display: none;
            grid-template-columns: 1fr;
            gap: 15px;
            margin: 15px 0;
        }
        
        .goal-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .goal-header {
            display: flex;
            justify-content: between;
            align-items: start;
            margin-bottom: 10px;
        }
        
        .goal-id {
            font-weight: bold;
            color: #007bff;
            font-size: 14px;
        }
        
        .goal-user {
            color: #666;
            font-size: 12px;
            background: #f8f9fa;
            padding: 2px 8px;
            border-radius: 10px;
        }
        
        .goal-description {
            margin: 10px 0;
            line-height: 1.4;
            color: #333;
        }
        
        .goal-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 10px 0;
            font-size: 12px;
        }
        
        .goal-detail {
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
        
        .goal-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }
        
        .goal-actions .btn {
            flex: 1;
            padding: 8px 12px;
            font-size: 12px;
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
            
            .goals-grid {
                grid-template-columns: repeat(2, 1fr);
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
            
            .goals-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Small Mobile Adjustments */
        @media (max-width: 767px) {
            .table-container {
                display: none;
            }
            
            .goals-grid {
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
            
            .goal-card {
                padding: 12px;
            }
            
            .goal-details {
                grid-template-columns: 1fr;
                gap: 8px;
            }
            
            .modal-content {
                padding: 15px;
                margin: 10% auto;
            }
            
            .btn {
                padding: 8px 10px;
                font-size: 11px;
            }
        }

        /* Medium Mobile */
        @media (max-width: 480px) {
            .goals-grid {
                grid-template-columns: 1fr;
            }
            
            .goal-actions {
                flex-direction: column;
            }
            
            .goal-actions .btn {
                width: 100%;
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
        <h1>🎯 Manage Goals</h1>
        
        <div class="search-box">
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Search goals..." value="<?php echo htmlspecialchars($search); ?>">
                <div class="button-group">
                    <button type="submit">Search</button>
                    <a href="admin_goals.php" class="btn-clear">Clear</a>
                </div>
            </form>
        </div>

        <!-- Table View (Desktop/Tablet) -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Description</th>
                        <th>User</th>
                        <th>Type</th>
                        <th>Due Date</th>
                        <th>Due Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($goal = $goals->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $goal['goal_id']; ?></td>
                        <td><?php echo htmlspecialchars($goal['description']); ?></td>
                        <td><?php echo htmlspecialchars($goal['username']); ?></td>
                        <td><?php echo htmlspecialchars($goal['type']); ?></td>
                        <td><?php echo $goal['due_date']; ?></td>
                        <td><?php echo $goal['due_time']; ?></td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $goal['status'])); ?>">
                                <?php echo htmlspecialchars($goal['status']); ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-edit" onclick="openEditModal(<?php echo $goal['goal_id']; ?>, '<?php echo addslashes($goal['description']); ?>', '<?php echo addslashes($goal['type']); ?>', '<?php echo addslashes($goal['due_date']); ?>', '<?php echo addslashes($goal['due_time']); ?>', '<?php echo addslashes($goal['status']); ?>')">Edit</button>
                            <button class="btn btn-delete" onclick="deleteGoal(<?php echo $goal['goal_id']; ?>)">Delete</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Card View (Mobile) -->
        <div class="goals-grid">
            <?php 
            // Reset pointer for goals result
            $goals->data_seek(0);
            while($goal = $goals->fetch_assoc()): 
            ?>
            <div class="goal-card">
                <div class="goal-header">
                    <span class="goal-id">#<?php echo $goal['goal_id']; ?></span>
                    <span class="goal-user"><?php echo htmlspecialchars($goal['username']); ?></span>
                </div>
                
                <div class="goal-description">
                    <?php echo htmlspecialchars($goal['description']); ?>
                </div>
                
                <div class="goal-details">
                    <div class="goal-detail">
                        <span class="detail-label">Type:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($goal['type']); ?></span>
                    </div>
                    <div class="goal-detail">
                        <span class="detail-label">Due Date:</span>
                        <span class="detail-value"><?php echo $goal['due_date']; ?></span>
                    </div>
                    <div class="goal-detail">
                        <span class="detail-label">Due Time:</span>
                        <span class="detail-value"><?php echo $goal['due_time']; ?></span>
                    </div>
                    <div class="goal-detail">
                        <span class="detail-label">Status:</span>
                        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $goal['status'])); ?>">
                            <?php echo htmlspecialchars($goal['status']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="goal-actions">
                    <button class="btn btn-edit" onclick="openEditModal(<?php echo $goal['goal_id']; ?>, '<?php echo addslashes($goal['description']); ?>', '<?php echo addslashes($goal['type']); ?>', '<?php echo addslashes($goal['due_date']); ?>', '<?php echo addslashes($goal['due_time']); ?>', '<?php echo addslashes($goal['status']); ?>')">Edit</button>
                    <button class="btn btn-delete" onclick="deleteGoal(<?php echo $goal['goal_id']; ?>)">Delete</button>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <a href="admin_dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2>Edit Goal</h2>
            <form method="POST">
                <input type="hidden" name="goal_id" id="edit_goal_id">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_description">Description:</label>
                        <textarea name="description" id="edit_description" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_type">Type:</label>
                        <select name="type" id="edit_type">
                            <option value="short">short</option>
                            <option value="long">long</option>
                    
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_due_date">Due Date:</label>
                        <input type="date" name="due_date" id="edit_due_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_due_time">Due Time:</label>
                        <input type="time" name="due_time" id="edit_due_time">
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_status">Status:</label>
                    <select name="status" id="edit_status">
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>

                <div class="modal-actions">
                    <button type="submit" name="update_goal" class="btn-update">Update Goal</button>
                    <button type="button" onclick="closeEditModal()" class="btn-cancel">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, description, type, due_date, due_time, status) {
            document.getElementById('edit_goal_id').value = id;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_type').value = type;
            document.getElementById('edit_due_date').value = due_date;
            document.getElementById('edit_due_time').value = due_time;
            document.getElementById('edit_status').value = status;
            
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteGoal(id) {
            if (confirm('Are you sure you want to delete this goal?')) {
                window.location.href = 'admin_goals.php?delete_id=' + id;
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            var modal = document.getElementById('editModal');
            if (event.target == modal) {
                closeEditModal();
            }
        }

        // Close modal on escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeEditModal();
            }
        });
    </script>
</body>
</html>