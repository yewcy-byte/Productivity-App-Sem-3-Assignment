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
    $where = "WHERE username LIKE '%$search%' ";
}

// Delete user
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM users WHERE id = $delete_id");
    header("Location: admin_users.php");
    exit;
}

// Update user
if (isset($_POST['update_user'])) {
    $user_id = intval($_POST['user_id']);
    $username = $conn->real_escape_string($_POST['username']);
    $role = $conn->real_escape_string($_POST['role']);
    
    // Handle password update
    $password_update = '';
    if (!empty($_POST['password'])) {
        $password = $_POST['password'];
        if (strlen($password) >= 3) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $password_update = ", password='$hashed_password'";
        }
    }
    
    // Handle file upload
    $profile_img = '';
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        
        // Create uploads directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_name = $_FILES['profile_image']['name'];
        $file_tmp = $_FILES['profile_image']['tmp_name'];
        $file_size = $_FILES['profile_image']['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Allowed file types
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        // Validate file
        if (in_array($file_ext, $allowed_ext) && $file_size <= 5 * 1024 * 1024) {
            // Generate unique filename
            $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
            $file_destination = $upload_dir . $new_file_name;
            
            if (move_uploaded_file($file_tmp, $file_destination)) {
                $profile_img = ", profile_img='$file_destination'";
            }
        }
    }
    
    // Update user in database
    $update_query = "UPDATE users SET username='$username', role='$role' $password_update $profile_img WHERE id=$user_id";
    $conn->query($update_query);
    header("Location: admin_users.php");
    exit;
}

$users = $conn->query("SELECT * FROM users $where ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin</title>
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
            min-width: 500px;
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
        
        /* Profile Images */
        .profile-image { 
            width: 35px; 
            height: 35px; 
            border-radius: 50%; 
            object-fit: cover; 
            border: 2px solid #ddd;
        }
        
        .image-container {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .file-path {
            font-size: 0.7em;
            color: #666;
            word-break: break-all;
            max-width: 80px;
        }
        
        /* Card View for Mobile */
        .users-grid {
            display: none;
            grid-template-columns: 1fr;
            gap: 15px;
            margin: 15px 0;
        }
        
        .user-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .user-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }
        
        .user-id {
            font-weight: bold;
            color: #007bff;
            font-size: 14px;
        }
        
        .user-role {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-align: center;
            display: inline-block;
        }
        
        .role-user { 
            background: #e2e3e5; 
            color: #383d41; 
        }
        
        .role-admin { 
            background: #d1ecf1; 
            color: #0c5460; 
        }
        
        .user-main {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 10px 0;
        }
        
        .user-profile-image {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007bff;
            flex-shrink: 0;
        }
        
        .user-info {
            flex: 1;
        }
        
        .user-username {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 4px;
        }
        
        .user-profile-path {
            font-size: 11px;
            color: #666;
            word-break: break-all;
        }
        
        .user-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }
        
        .user-actions .btn {
            flex: 1;
            padding: 10px 12px;
            font-size: 13px;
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
        
        .profile-image-preview {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007bff;
            margin: 10px auto;
            display: block;
        }
        
        .file-input-container {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
            margin: 10px 0;
        }
        
        .file-input-container input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-input-label {
            display: block;
            padding: 12px 15px;
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 5px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        
        .file-input-label:hover {
            background: #e9ecef;
            border-color: #007bff;
        }
        
        .file-name {
            margin-top: 5px;
            font-size: 0.8em;
            color: #666;
            text-align: center;
        }
        
        .upload-info {
            background: #e7f3ff;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 0.8em;
            color: #0066cc;
            line-height: 1.4;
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
        input[type="password"],
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 14px;
        }
        
        .password-strength {
            margin-top: 5px;
            font-size: 0.75em;
        }
        
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
        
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
            
            .profile-image {
                width: 45px;
                height: 45px;
            }
            
            .file-path {
                max-width: 120px;
            }
            
            .modal-content {
                width: 90%;
                max-width: 600px;
                padding: 25px;
            }
            
            .profile-image-preview {
                width: 100px;
                height: 100px;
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
            
            .users-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .user-profile-image {
                width: 60px;
                height: 60px;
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
            
            .profile-image {
                width: 50px;
                height: 50px;
            }
            
            .file-path {
                max-width: 150px;
            }
            
            .modal-content {
                width: 70%;
                margin: 2% auto;
            }
            
            .profile-image-preview {
                width: 120px;
                height: 120px;
            }
            
            .users-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Small Mobile Adjustments */
        @media (max-width: 767px) {
            .table-container {
                display: none;
            }
            
            .users-grid {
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
            
            .user-card {
                padding: 12px;
            }
            
            .user-actions {
                flex-direction: column;
            }
            
            .user-actions .btn {
                width: 100%;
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
            .users-grid {
                grid-template-columns: 1fr;
            }
            
            .user-main {
                flex-direction: column;
                text-align: center;
                gap: 8px;
            }
            
            .user-info {
                text-align: center;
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
        <h1>👥 Manage Users</h1>
        
        <div class="search-box">
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                <div class="button-group">
                    <button type="submit">Search</button>
                    <a href="admin_users.php" class="btn-clear">Clear</a>
                </div>
            </form>
        </div>

        <!-- Table View (Desktop/Tablet) -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Profile Image</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($user = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['role']); ?></td>
                        <td>
                            <div class="image-container">
                                <?php if (!empty($user['profile_img'])): ?>
                                    <img src="<?php echo htmlspecialchars($user['profile_img']); ?>" 
                                         alt="Profile" 
                                         class="profile-image"
                                         onerror="this.src='https://cdn-icons-png.flaticon.com/512/847/847969.png'">
                                    <div class="file-path"><?php echo htmlspecialchars(basename($user['profile_img'])); ?></div>
                                <?php else: ?>
                                    <img src="https://cdn-icons-png.flaticon.com/512/847/847969.png" 
                                         alt="Default Profile" 
                                         class="profile-image">
                                    <div class="file-path">Default</div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <button class="btn btn-edit" onclick="openEditModal(<?php echo $user['id']; ?>, '<?php echo addslashes($user['username']); ?>', '<?php echo addslashes($user['role']); ?>', '<?php echo addslashes($user['profile_img']); ?>')">Edit</button>
                            <button class="btn btn-delete" onclick="deleteUser(<?php echo $user['id']; ?>)">Delete</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Card View (Mobile) -->
        <div class="users-grid">
            <?php 
            // Reset pointer for users result
            $users->data_seek(0);
            while($user = $users->fetch_assoc()): 
            ?>
            <div class="user-card">
                <div class="user-header">
                    <span class="user-id">#<?php echo $user['id']; ?></span>
                    <span class="user-role role-<?php echo $user['role']; ?>">
                        <?php echo htmlspecialchars($user['role']); ?>
                    </span>
                </div>
                
                <div class="user-main">
                    <img src="<?php echo !empty($user['profile_img']) ? htmlspecialchars($user['profile_img']) : 'https://cdn-icons-png.flaticon.com/512/847/847969.png'; ?>" 
                         alt="Profile" 
                         class="user-profile-image"
                         onerror="this.src='https://cdn-icons-png.flaticon.com/512/847/847969.png'">
                    
                    <div class="user-info">
                        <div class="user-username">
                            <?php echo htmlspecialchars($user['username']); ?>
                        </div>
                        <div class="user-profile-path">
                            <?php echo !empty($user['profile_img']) ? htmlspecialchars(basename($user['profile_img'])) : 'Default profile image'; ?>
                        </div>
                    </div>
                </div>
                
                <div class="user-actions">
                    <button class="btn btn-edit" onclick="openEditModal(<?php echo $user['id']; ?>, '<?php echo addslashes($user['username']); ?>', '<?php echo addslashes($user['role']); ?>', '<?php echo addslashes($user['profile_img']); ?>')">Edit User</button>
                    <button class="btn btn-delete" onclick="deleteUser(<?php echo $user['id']; ?>)">Delete User</button>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <a href="admin_dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2>Edit User</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="user_id" id="edit_user_id">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_username">Username:</label>
                        <input type="text" name="username" id="edit_username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_role">Role:</label>
                        <select name="role" id="edit_role">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>New Password (leave empty to keep current):</label>
                    <input type="password" name="password" id="edit_password" 
                           placeholder="Enter new password" 
                          >
                    <div id="passwordStrength" class="password-strength"></div>
                </div>

                <div class="form-group">
                    <label>Profile Image:</label>
                    
                    <div class="file-input-container">
                        <label class="file-input-label" for="profile_image">
                            📁 Click to upload new profile image
                        </label>
                        <input type="file" id="profile_image" name="profile_image" 
                               accept=".jpg,.jpeg,.png,.gif,.webp" onchange="handleFileSelect(this)">
                    </div>
                    <div id="fileName" class="file-name"></div>
                    
                    <div class="upload-info">
                        <strong>Supported formats:</strong> JPG, PNG, GIF, WebP<br>
                        <strong>Max file size:</strong> 5MB<br>
                        <strong>Leave empty to keep current image</strong>
                    </div>
                    
                    <div style="text-align: center;">
                        <img id="currentImagePreview" src="" alt="Current Image" class="profile-image-preview">
                        <img id="newImagePreview" src="" alt="New Image" class="profile-image-preview" style="display: none;">
                        <div id="noImageText" style="color: #666; font-style: italic; margin: 10px 0;">No new image selected</div>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="submit" name="update_user" class="btn-update">Update User</button>
                    <button type="button" onclick="closeEditModal()" class="btn-cancel">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, username, role, profile_img) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_role').value = role;
            
            // Show current profile image
            const currentPreview = document.getElementById('currentImagePreview');
            const newPreview = document.getElementById('newImagePreview');
            const noImageText = document.getElementById('noImageText');
            
            if (profile_img && profile_img.trim() !== '') {
                currentPreview.src = profile_img;
                currentPreview.style.display = 'block';
            } else {
                currentPreview.src = 'https://cdn-icons-png.flaticon.com/512/847/847969.png';
                currentPreview.style.display = 'block';
            }
            
            newPreview.style.display = 'none';
            noImageText.style.display = 'block';
            document.getElementById('fileName').textContent = '';
            document.getElementById('edit_password').value = '';
            document.getElementById('passwordStrength').textContent = '';
            
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteUser(id) {
            if (confirm('Are you sure you want to delete this user?')) {
                window.location.href = 'admin_users.php?delete_id=' + id;
            }
        }

        function handleFileSelect(input) {
            const fileNameElement = document.getElementById('fileName');
            const currentPreview = document.getElementById('currentImagePreview');
            const newPreview = document.getElementById('newImagePreview');
            const noImageText = document.getElementById('noImageText');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                fileNameElement.textContent = 'Selected: ' + file.name;
                
                // Validate file size
                if (file.size > 5 * 1024 * 1024) {
                    fileNameElement.innerHTML = '<span style="color: #dc3545;">File too large (max 5MB)</span>';
                    input.value = '';
                    resetFilePreview();
                    return;
                }
                
                // Validate file type
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!validTypes.includes(file.type)) {
                    fileNameElement.innerHTML = '<span style="color: #dc3545;">Invalid file type</span>';
                    input.value = '';
                    resetFilePreview();
                    return;
                }
                
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    newPreview.src = e.target.result;
                    newPreview.style.display = 'block';
                    currentPreview.style.display = 'none';
                    noImageText.style.display = 'none';
                }
                
                reader.readAsDataURL(file);
            } else {
                resetFilePreview();
            }
        }
        
        function resetFilePreview() {
            document.getElementById('fileName').textContent = '';
            document.getElementById('newImagePreview').style.display = 'none';
            document.getElementById('currentImagePreview').style.display = 'block';
            document.getElementById('noImageText').style.display = 'block';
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