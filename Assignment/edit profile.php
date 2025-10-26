<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];
    $profile_img = $_POST['current_img'];

    if (!empty($_FILES['profile_img']['name'])) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $filename = time() . "_" . basename($_FILES["profile_img"]["name"]);
        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES["profile_img"]["tmp_name"], $target_file)) {
            $profile_img = $target_file;
        }
    }

    if (!empty($password)) {
        if ($password === $confirm) {
            // ✅ Store password as plain text (no hashing)
            $stmt = $conn->prepare("UPDATE users SET username=?, password=?, profile_img=? WHERE id=?");
            $stmt->bind_param("sssi", $username, $password, $profile_img, $user_id);
        } else {
            echo "<script>alert('Passwords do not match.');</script>";
            exit;
        }
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?, profile_img=? WHERE id=?");
        $stmt->bind_param("ssi", $username, $profile_img, $user_id);
    }

    if ($stmt->execute()) {
        $_SESSION['username'] = $username;
        $_SESSION['profile_img'] = $profile_img;
        echo "<script>alert('Profile updated successfully!'); window.location.href='profile.php';</script>";
        exit;
    } else {
        echo "<p style='color:red;'>Error updating profile: " . $conn->error . "</p>";
    }
}

$stmt = $conn->prepare("SELECT id, username, profile_img FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Profile</title>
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
        min-height: 100vh;
    }
    
    .edit-container {
        max-width: 600px;
        margin: 20px auto;
        width: 100%;
    }
    
    .edit-card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .edit-card h2 {
        font-size: 1.5rem;
        margin-bottom: 25px;
        color: #333;
        text-align: center;
        padding-bottom: 15px;
        border-bottom: 2px solid #007bff;
    }
    
    .form-group {
        margin-bottom: 20px;
        width: 100%;
    }
    
    label {
        display: block;
        margin-bottom: 8px;
        font-weight: bold;
        color: #555;
        font-size: 14px;
    }
    
    input[type="text"],
    input[type="password"],
    input[type="file"] {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s ease;
        background: #fff;
    }
    
    input[type="text"]:focus,
    input[type="password"]:focus {
        border-color: #007bff;
        outline: none;
        box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
    }
    
    input[type="text"][readonly] {
        background-color: #f8f9fa;
        color: #6c757d;
        border-color: #dee2e6;
        cursor: not-allowed;
    }
    
    /* Profile Image Section */
    .profile-image-section {
        text-align: center;
        margin: 25px 0;
        padding: 20px;
        background: #f8f9fa;
        border-radius: 12px;
        border: 2px dashed #dee2e6;
    }
    
    .current-profile-image {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid #007bff;
        margin: 0 auto 15px;
        display: block;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .file-input-container {
        position: relative;
        overflow: hidden;
        display: inline-block;
        width: 100%;
        max-width: 300px;
        margin: 10px 0;
    }
    
    .file-input-label {
        display: block;
        padding: 12px 20px;
        background: #007bff;
        color: white;
        border-radius: 8px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        font-weight: 600;
        font-size: 14px;
    }
    
    .file-input-label:hover {
        background: #0056b3;
        transform: translateY(-2px);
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
    
    .file-info {
        margin-top: 10px;
        font-size: 12px;
        color: #666;
        text-align: center;
    }
    
    /* Password Strength Indicator */
    .password-strength {
        margin-top: 8px;
        font-size: 12px;
        padding: 5px 10px;
        border-radius: 5px;
        display: none;
    }
    
    .strength-weak { 
        background: #f8d7da; 
        color: #721c24; 
        display: block;
    }
    .strength-medium { 
        background: #fff3cd; 
        color: #856404; 
        display: block;
    }
    .strength-strong { 
        background: #d1edff; 
        color: #004085; 
        display: block;
    }
    
    /* Button Styles */
    .form-actions {
        margin-top: 30px;
        text-align: center;
    }
    
    .btn-submit {
        padding: 15px 30px;
        background: #28a745;
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        width: 100%;
        max-width: 200px;
    }
    
    .btn-submit:hover {
        background: #218838;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(40,167,69,0.3);
    }
    
    .btn-cancel {
        display: inline-block;
        padding: 12px 25px;
        background: #6c757d;
        color: white;
        text-decoration: none;
        border-radius: 8px;
        margin-top: 15px;
        font-size: 14px;
        transition: all 0.3s ease;
        width: 100%;
        max-width: 150px;
        text-align: center;
    }
    
    .btn-cancel:hover {
        background: #545b62;
        transform: translateY(-2px);
    }
    
    /* Alert Messages */
    .alert {
        padding: 12px 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
    }
    
    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    
    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    
    /* Form Grid for Larger Screens */
    .form-grid {
        display: block;
        gap: 15px;
    }
    
    /* Tablet Styles */
    @media (min-width: 768px) {
        body {
            padding: 30px;
            font-size: 15px;
        }
        
        .edit-container {
            margin: 40px auto;
        }
        
        .edit-card {
            padding: 30px;
        }
        
        .edit-card h2 {
            font-size: 2rem;
            margin-bottom: 30px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .form-group-full {
            grid-column: 1 / -1;
        }
        
        .current-profile-image {
            width: 150px;
            height: 150px;
        }
        
        .file-input-container {
            max-width: 250px;
        }
        
        .btn-submit {
            width: auto;
            padding: 15px 40px;
        }
        
        .btn-cancel {
            width: auto;
            margin-left: 15px;
            margin-top: 0;
        }
        
        .form-actions {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
        }
    }
    
    /* Desktop Styles */
    @media (min-width: 1024px) {
        .edit-container {
            max-width: 700px;
        }
        
        .edit-card {
            padding: 40px;
        }
        
        .current-profile-image {
            width: 180px;
            height: 180px;
        }
    }
    
    /* Small Mobile Adjustments */
    @media (max-width: 480px) {
        body {
            padding: 10px;
            font-size: 13px;
        }
        
        .edit-card {
            padding: 15px;
            border-radius: 12px;
        }
        
        .edit-card h2 {
            font-size: 1.3rem;
            margin-bottom: 20px;
        }
        
        .current-profile-image {
            width: 100px;
            height: 100px;
        }
        
        .profile-image-section {
            padding: 15px;
            margin: 20px 0;
        }
        
        input[type="text"],
        input[type="password"],
        input[type="file"] {
            padding: 10px 12px;
            font-size: 13px;
        }
        
        .btn-submit {
            padding: 12px 20px;
            font-size: 14px;
        }
    }
    
    /* Password Match Indicator */
    .password-match {
        margin-top: 5px;
        font-size: 12px;
        display: none;
    }
    
    .match-valid { 
        color: #28a745; 
        display: block;
    }
    
    .match-invalid { 
        color: #dc3545; 
        display: block;
    }
    
    /* Loading State */
    .btn-submit:disabled {
        background: #6c757d;
        cursor: not-allowed;
        transform: none;
    }
    
    .btn-submit.loading {
        position: relative;
        color: transparent;
    }
    
    .btn-submit.loading::after {
        content: "";
        position: absolute;
        width: 20px;
        height: 20px;
        top: 50%;
        left: 50%;
        margin-left: -10px;
        margin-top: -10px;
        border: 2px solid #ffffff;
        border-radius: 50%;
        border-top-color: transparent;
        animation: spin 1s ease-in-out infinite;
    }
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
  </style>
</head>
<body>
<?php
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    include 'admin_topbar.php';
} else {
    include 'topbar.php';
}
?>

  <div class="edit-container">
    <div class="edit-card">
      <h2>✏️ Edit Profile</h2>
      
      <form method="POST" enctype="multipart/form-data" id="profileForm">
        <div class="form-grid">
          <div class="form-group">
            <label for="user_id">User ID</label>
            <input type="text" id="user_id" value="<?php echo $user['id']; ?>" readonly>
          </div>
          
          <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
          </div>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label for="password">New Password (optional)</label>
            <input type="password" id="password" name="password" placeholder="Enter new password" >
            <div id="passwordStrength" class="password-strength"></div>
          </div>
          
          <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" oninput="checkPasswordMatch()">
            <div id="passwordMatch" class="password-match"></div>
          </div>
        </div>

        <div class="form-group form-group-full">
          <div class="profile-image-section">
            <label>Profile Image</label>
            <img src="<?php echo htmlspecialchars($user['profile_img']); ?>" 
                 alt="Current Profile Image" 
                 class="current-profile-image"
                 onerror="this.src='https://cdn-icons-png.flaticon.com/512/847/847969.png'">
            
            <div class="file-input-container">
              <label class="file-input-label">
                📁 Choose New Image
              </label>
              <input type="file" name="profile_img" accept="image/*" onchange="showFileName(this)">
            </div>
            
            <div id="fileName" class="file-info">
              No file selected
            </div>
            
            <div class="file-info">
              <strong>Supported formats:</strong> JPG, PNG, GIF, WebP<br>
              <strong>Max file size:</strong> 5MB
            </div>
          </div>
        </div>

        <input type="hidden" name="current_img" value="<?php echo htmlspecialchars($user['profile_img']); ?>">

        <div class="form-actions">
          <button type="submit" class="btn-submit" id="submitBtn">💾 Save Changes</button>
          <a href="profile.php" class="btn-cancel">← Cancel</a>
        </div>
      </form>
    </div>
  </div>

  <script>
   
    
    function checkPasswordMatch() {
      const password = document.getElementById('password').value;
      const confirmPassword = document.getElementById('confirm_password').value;
      const matchElement = document.getElementById('passwordMatch');
      
      if (password.length === 0 && confirmPassword.length === 0) {
        matchElement.style.display = 'none';
        return;
      }
      
      if (password === confirmPassword) {
        matchElement.textContent = '✓ Passwords match';
        matchElement.className = 'password-match match-valid';
      } else {
        matchElement.textContent = '✗ Passwords do not match';
        matchElement.className = 'password-match match-invalid';
      }
    }
    
    function showFileName(input) {
      const fileNameElement = document.getElementById('fileName');
      if (input.files && input.files[0]) {
        const file = input.files[0];
        
        // Validate file size (5MB)
        if (file.size > 5 * 1024 * 1024) {
          fileNameElement.innerHTML = '<span style="color: #dc3545;">File too large (max 5MB)</span>';
          input.value = '';
          return;
        }
        
        // Validate file type
        const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!validTypes.includes(file.type)) {
          fileNameElement.innerHTML = '<span style="color: #dc3545;">Invalid file type. Please select an image.</span>';
          input.value = '';
          return;
        }
        
        fileNameElement.textContent = 'Selected: ' + file.name;
      } else {
        fileNameElement.textContent = 'No file selected';
      }
    }
    
    // Form submission handling
    document.getElementById('profileForm').addEventListener('submit', function(e) {
      const password = document.getElementById('password').value;
      const confirmPassword = document.getElementById('confirm_password').value;
      
      // Check if passwords match when both are filled
      if (password && confirmPassword && password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match. Please check and try again.');
        return;
      }
      
      // Show loading state
      const submitBtn = document.getElementById('submitBtn');
      submitBtn.disabled = true;
      submitBtn.classList.add('loading');
      submitBtn.innerHTML = 'Saving...';
    });
    
    // Real-time validation
    document.getElementById('password').addEventListener('input', function() {
    
      checkPasswordMatch();
    });
    
    document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);
  </script>
</body>
</html>