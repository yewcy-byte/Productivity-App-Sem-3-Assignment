<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.html");
    exit;
}
include 'admin_topbar.php';
include 'db_connect.php';

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $conn->real_escape_string(trim($_POST['username']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Default profile image
    $profile_img = "https://cdn-icons-png.flaticon.com/512/847/847969.png";
    
    // Validation
    if (empty($username) || empty($password)) {
        $error = 'Username and password are required!';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match!';
    
    } else {
        // Check if username already exists
        $check_user = $conn->query("SELECT id FROM users WHERE username = '$username'");
        if ($check_user->num_rows > 0) {
            $error = 'Username already exists!';
        } else {
            // Handle file upload
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'uploads/';
                
                // Create uploads directory if it doesn't exist
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_name = $_FILES['profile_image']['name'];
                $file_tmp = $_FILES['profile_image']['tmp_name'];
                $file_size = $_FILES['profile_image']['size'];
                $file_error = $_FILES['profile_image']['error'];
                
                // Get file extension
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                // Allowed file types
                $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                // Validate file
                if (in_array($file_ext, $allowed_ext)) {
                    if ($file_error === 0) {
                        if ($file_size <= 5 * 1024 * 1024) { // 5MB limit
                            // Generate unique filename
                            $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
                            $file_destination = $upload_dir . $new_file_name;
                            
                            if (move_uploaded_file($file_tmp, $file_destination)) {
                                $profile_img = $file_destination;
                            } else {
                                $error = 'Failed to upload image. Using default profile picture.';
                            }
                        } else {
                            $error = 'File is too large (max 5MB). Using default profile picture.';
                        }
                    } else {
                        $error = 'File upload error. Using default profile picture.';
                    }
                } else {
                    $error = 'Invalid file type. Please upload JPG, PNG, GIF, or WebP images. Using default profile picture.';
                }
            }
            
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new admin user
            $insert = $conn->query("INSERT INTO users (username, password, role, profile_img) 
                                   VALUES ('$username', '$hashed_password', 'admin', '$profile_img')");
            
            if ($insert) {
                $success = 'Admin user created successfully!' . ($error ? ' Note: ' . $error : '');
                // Clear form fields
                $_POST = array();
                $error = ''; // Clear error if insert was successful despite upload issues
            } else {
                $error = 'Error creating admin user: ' . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Admin User</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 20px; 
            background: #f8f9fa; 
        }
        .container { 
            max-width: 600px; 
            margin: 0 auto; 
            background: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 { 
            color: #333; 
            text-align: center; 
            margin-bottom: 30px;
        }
        .form-group { 
            margin-bottom: 20px; 
        }
        label { 
            display: block; 
            margin-bottom: 5px; 
            font-weight: bold; 
            color: #555;
        }
        input[type="text"],
        input[type="password"],
        input[type="file"] {
            width: 100%; 
            padding: 10px; 
            border: 1px solid #ddd; 
            border-radius: 5px; 
            font-size: 16px;
            box-sizing: border-box;
        }
        input[type="text"]:focus,
        input[type="password"]:focus,
        input[type="file"]:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 5px rgba(0,123,255,0.3);
        }
        .btn { 
            padding: 12px 24px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-size: 16px; 
            margin-right: 10px;
        }
        .btn-primary { 
            background: #007bff; 
            color: white; 
        }
        .btn-secondary { 
            background: #6c757d; 
            color: white; 
        }
        .btn:hover {
            opacity: 0.9;
        }
        .alert { 
            padding: 15px; 
            border-radius: 5px; 
            margin-bottom: 20px; 
        }
        .alert-success { 
            background: #d4edda; 
            color: #155724; 
            border: 1px solid #c3e6cb;
        }
        .alert-error { 
            background: #f8d7da; 
            color: #721c24; 
            border: 1px solid #f5c6cb;
        }
        .image-preview-container {
            text-align: center;
            margin: 15px 0;
        }
        .profile-image-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007bff;
            display: none;
        }
        .default-image-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #ddd;
            margin: 0 auto;
            display: block;
        }
        .no-image-text {
            color: #666;
            font-style: italic;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
        }
        .password-strength {
            margin-top: 5px;
            font-size: 0.9em;
        }
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
        .file-input-container {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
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
            padding: 10px 15px;
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 5px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .file-input-label:hover {
            background: #e9ecef;
            border-color: #007bff;
        }
        .file-name {
            margin-top: 5px;
            font-size: 0.9em;
            color: #666;
        }
        .upload-info {
            background: #e7f3ff;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 0.9em;
            color: #0066cc;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>➕ Add Admin User</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" 
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" 
                       required placeholder="Enter username">
            </div>

            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" 
                       required placeholder="Enter password">
                <div id="passwordStrength" class="password-strength"></div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password:</label>
                <input type="password" id="confirm_password" name="confirm_password" 
                       required placeholder="Confirm password" oninput="checkPasswordMatch()">
                <div id="passwordMatch" class="password-strength"></div>
            </div>

            <div class="form-group">
                <label for="profile_image">Profile Image:</label>
                
                <div class="file-input-container">
                    <label class="file-input-label" for="profile_image">
                        📁 Click to choose profile image (optional)
                    </label>
                    <input type="file" id="profile_image" name="profile_image" 
                           accept=".jpg,.jpeg,.png,.gif,.webp" onchange="handleFileSelect(this)">
                </div>
                <div id="fileName" class="file-name"></div>
                
                <div class="upload-info">
                    <strong>Supported formats:</strong> JPG, PNG, GIF, WebP<br>
                    <strong>Max file size:</strong> 5MB<br>
                    <strong>Default image will be used if no file is selected</strong>
                </div>
                
                <div class="image-preview-container">
                    <img id="imagePreview" src="" alt="Preview" class="profile-image-preview">
                    <img id="defaultPreview" src="https://cdn-icons-png.flaticon.com/512/847/847969.png" 
                         alt="Default Preview" class="default-image-preview">
                    <div id="noImageText" class="no-image-text" style="display: none;">No image selected</div>
                </div>
            </div>

            <div class="form-actions">
                <div>
                    <button type="submit" class="btn btn-primary">Create Admin User</button>
                    <button type="reset" class="btn btn-secondary" onclick="clearForm()">Clear Form</button>
                </div>
                <a href="admin_users.php" class="btn btn-secondary">← Back to Users</a>
            </div>
        </form>
    </div>

    <script>
        function handleFileSelect(input) {
            const fileNameElement = document.getElementById('fileName');
            const preview = document.getElementById('imagePreview');
            const defaultPreview = document.getElementById('defaultPreview');
            const noImageText = document.getElementById('noImageText');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                fileNameElement.textContent = 'Selected: ' + file.name;
                
                // Validate file size
                if (file.size > 5 * 1024 * 1024) {
                    fileNameElement.innerHTML = '<span style="color: #dc3545;">File too large (max 5MB)</span>';
                    input.value = '';
                    resetPreview();
                    return;
                }
                
                // Validate file type
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!validTypes.includes(file.type)) {
                    fileNameElement.innerHTML = '<span style="color: #dc3545;">Invalid file type</span>';
                    input.value = '';
                    resetPreview();
                    return;
                }
                
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    defaultPreview.style.display = 'none';
                    noImageText.style.display = 'none';
                }
                
                reader.readAsDataURL(file);
            } else {
                resetPreview();
            }
        }
        
        function resetPreview() {
            document.getElementById('fileName').textContent = '';
            document.getElementById('imagePreview').style.display = 'none';
            document.getElementById('defaultPreview').style.display = 'block';
            document.getElementById('noImageText').style.display = 'none';
        }
        
       

        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchElement = document.getElementById('passwordMatch');
            
            if (confirmPassword.length === 0) {
                matchElement.textContent = '';
            } else if (password === confirmPassword) {
                matchElement.textContent = '✓ Passwords match';
                matchElement.className = 'password-strength strength-strong';
            } else {
                matchElement.textContent = '✗ Passwords do not match';
                matchElement.className = 'password-strength strength-weak';
            }
        }

        function clearForm() {
            document.getElementById('passwordStrength').textContent = '';
            document.getElementById('passwordMatch').textContent = '';
            resetPreview();
        }

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            checkPasswordMatch();
            checkPasswordStrength(document.getElementById('password').value);
        });
    </script>
</body>
</html>