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
    $where = "WHERE tc.comment_text LIKE '%$search%' OR t.task_name LIKE '%$search%' OR u.username LIKE '%$search%'";
}

// Delete comment
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM task_comments WHERE comment_id = $delete_id");
    header("Location: admin_comments.php");
    exit;
}

// Update comment
if (isset($_POST['update_comment'])) {
    $comment_id = intval($_POST['comment_id']);
    $comment_text = $conn->real_escape_string($_POST['comment_text']);
    
    $conn->query("UPDATE task_comments SET comment_text='$comment_text' WHERE comment_id=$comment_id");
    header("Location: admin_comments.php");
    exit;
}

$comments = $conn->query("
    SELECT 
        tc.*,
        t.task_name,
        u.username
    FROM task_comments tc
    JOIN tasks t ON tc.task_id = t.task_id
    JOIN users u ON tc.user_id = u.id
    $where 
    ORDER BY tc.comment_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Comments - Admin</title>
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
        
        /* Comment Text Styles */
        .comment-text {
            max-width: 300px;
            word-wrap: break-word;
            line-height: 1.4;
        }
        
        /* Card View for Mobile */
        .comments-grid {
            display: none;
            grid-template-columns: 1fr;
            gap: 15px;
            margin: 15px 0;
        }
        
        .comment-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .comment-id {
            font-weight: bold;
            color: #007bff;
            font-size: 14px;
        }
        
        .comment-date {
            color: #666;
            font-size: 11px;
            text-align: right;
        }
        
        .comment-task {
            font-size: 15px;
            font-weight: 600;
            margin: 8px 0;
            color: #333;
            line-height: 1.3;
        }
        
        .comment-user {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 8px 0;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 8px;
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
        
        .comment-content {
            margin: 12px 0;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #007bff;
        }
        
        .comment-text-mobile {
            line-height: 1.5;
            color: #333;
            word-wrap: break-word;
            font-size: 13px;
        }
        
        .comment-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }
        
        .comment-actions .btn {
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
        
        /* Form Styles */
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
        
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 14px;
            font-family: Arial, sans-serif;
            resize: vertical;
            min-height: 120px;
            line-height: 1.4;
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

        /* Character Count */
        .char-count {
            text-align: right;
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .char-count.warning {
            color: #ffc107;
        }
        
        .char-count.danger {
            color: #dc3545;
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
            
            th, td {
                padding: 12px;
                font-size: 14px;
            }
            
            .btn {
                padding: 8px 12px;
                font-size: 13px;
            }
            
            .comment-text {
                max-width: 400px;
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
            
            .comments-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            textarea {
                min-height: 150px;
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
            
            .comment-text {
                max-width: 500px;
            }
            
            .modal-content {
                width: 70%;
                margin: 2% auto;
            }
            
            .comments-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Small Mobile Adjustments */
        @media (max-width: 767px) {
            .table-container {
                display: none;
            }
            
            .comments-grid {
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
            
            .comment-card {
                padding: 12px;
            }
            
            .comment-actions {
                flex-direction: column;
            }
            
            .comment-actions .btn {
                width: 100%;
            }
            
            .modal-content {
                padding: 15px;
                margin: 10% auto;
            }
            
            textarea {
                min-height: 100px;
                font-size: 13px;
            }
        }

        /* Medium Mobile */
        @media (max-width: 480px) {
            .comments-grid {
                grid-template-columns: 1fr;
            }
            
            .comment-header {
                flex-direction: column;
                gap: 5px;
            }
            
            .comment-date {
                text-align: left;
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
            
            .comment-text {
                max-width: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>💬 Manage Comments</h1>
        
        <div class="search-box">
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Search Tasks Name..." value="<?php echo htmlspecialchars($search); ?>">
                <div class="button-group">
                    <button type="submit">Search</button>
                    <a href="admin_comments.php" class="btn-clear">Clear</a>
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
                        <th>User</th>
                        <th>Comment</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($comment = $comments->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $comment['comment_id']; ?></td>
                        <td><?php echo htmlspecialchars($comment['task_name']); ?></td>
                        <td><?php echo htmlspecialchars($comment['username']); ?></td>
                        <td class="comment-text"><?php echo htmlspecialchars($comment['comment_text']); ?></td>
                        <td><?php echo $comment['created_at']; ?></td>
                        <td>
                            <button class="btn btn-edit" onclick="openEditModal(<?php echo $comment['comment_id']; ?>, '<?php echo addslashes($comment['comment_text']); ?>')">Edit</button>
                            <button class="btn btn-delete" onclick="deleteComment(<?php echo $comment['comment_id']; ?>)">Delete</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Card View (Mobile) -->
        <div class="comments-grid">
            <?php 
            // Reset pointer for comments result
            $comments->data_seek(0);
            while($comment = $comments->fetch_assoc()): 
            ?>
            <div class="comment-card">
                <div class="comment-header">
                    <span class="comment-id">#<?php echo $comment['comment_id']; ?></span>
                    <span class="comment-date"><?php echo $comment['created_at']; ?></span>
                </div>
                
                <div class="comment-task">
                    <?php echo htmlspecialchars($comment['task_name']); ?>
                </div>
                
                <div class="comment-user">
                    <span class="user-label">By:</span>
                    <span class="user-name"><?php echo htmlspecialchars($comment['username']); ?></span>
                </div>
                
                <div class="comment-content">
                    <div class="comment-text-mobile">
                        <?php echo htmlspecialchars($comment['comment_text']); ?>
                    </div>
                </div>
                
                <div class="comment-actions">
                    <button class="btn btn-edit" onclick="openEditModal(<?php echo $comment['comment_id']; ?>, '<?php echo addslashes($comment['comment_text']); ?>')">Edit</button>
                    <button class="btn btn-delete" onclick="deleteComment(<?php echo $comment['comment_id']; ?>)">Delete</button>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <a href="admin_dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2>Edit Comment</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="comment_id" id="edit_comment_id">
                <div class="form-group">
                    <label for="edit_comment_text">Comment Text:</label>
                    <textarea name="comment_text" id="edit_comment_text" required 
                              placeholder="Enter comment text..."
                              oninput="updateCharCount(this)"></textarea>
                    <div id="charCount" class="char-count">0 characters</div>
                </div>
                <div class="modal-actions">
                    <button type="submit" name="update_comment" class="btn-update">Update Comment</button>
                    <button type="button" onclick="closeEditModal()" class="btn-cancel">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, comment_text) {
            document.getElementById('edit_comment_id').value = id;
            document.getElementById('edit_comment_text').value = comment_text;
            updateCharCount(document.getElementById('edit_comment_text'));
            document.getElementById('editModal').style.display = 'block';
            
            // Focus on textarea
            setTimeout(() => {
                document.getElementById('edit_comment_text').focus();
            }, 100);
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteComment(id) {
            if (confirm('Are you sure you want to delete this comment?')) {
                window.location.href = 'admin_comments.php?delete_id=' + id;
            }
        }

        function updateCharCount(textarea) {
            const charCount = document.getElementById('charCount');
            const length = textarea.value.length;
            charCount.textContent = length + ' characters';
            
            // Add warning classes based on length
            charCount.className = 'char-count';
            if (length > 500) {
                charCount.classList.add('danger');
            } else if (length > 300) {
                charCount.classList.add('warning');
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

        // Prevent form submission if comment is too long
        document.getElementById('editForm').addEventListener('submit', function(e) {
            const commentText = document.getElementById('edit_comment_text').value;
            if (commentText.length > 1000) {
                e.preventDefault();
                alert('Comment is too long! Maximum 1000 characters allowed.');
            }
        });
    </script>
</body>
</html>