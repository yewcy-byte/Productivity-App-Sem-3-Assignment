<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user data from DB
$stmt = $conn->prepare("SELECT id, username, role, profile_img FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("User not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile</title>
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    
    body {
      background: #f4f4f9;
      font-family: Arial, sans-serif;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      margin: 0;
      padding: 0;
    }

    /* Main content wrapper */
    .content-wrapper {
      flex: 1;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 80px 20px 20px; /* Account for topbar */
      width: 100%;
    }

    .edit-card {
      background: #fff;
      padding: 30px 25px;
      border-radius: 15px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.1);
      width: 100%;
      max-width: 400px;
      margin: 0 auto;
    }

    h2 {
      text-align: center;
      color: #333;
      margin-bottom: 25px;
      font-size: 1.8em;
    }

    .profile-info {
      margin-bottom: 25px;
    }

    .info-item {
      margin-bottom: 15px;
      padding: 12px 15px;
      background: #f8f9fa;
      border-radius: 8px;
      border-left: 4px solid #007bff;
    }

    .info-label {
      font-weight: bold;
      color: #333;
      font-size: 0.9em;
      margin-bottom: 5px;
    }

    .info-value {
      color: #666;
      font-size: 1em;
    }

    .profile-image-section {
      text-align: center;
      margin: 20px 0;
      padding: 15px;
      background: #f8f9fa;
      border-radius: 10px;
    }

    .profile-image-section strong {
      display: block;
      margin-bottom: 10px;
      color: #333;
      font-size: 1em;
    }

    .profile-img {
      display: block;
      margin: 0 auto;
      border-radius: 50%;
      width: 120px;
      height: 120px;
      object-fit: cover;
      border: 3px solid #007bff;
      box-shadow: 0 4px 10px rgba(0,123,255,0.3);
    }

    button {
      width: 100%;
      padding: 14px;
      border: none;
      background: #007bff;
      color: white;
      border-radius: 8px;
      font-size: 16px;
      font-weight: bold;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 2px 8px rgba(0,123,255,0.3);
    }

    button:hover {
      background: #0056b3;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0,123,255,0.4);
    }

    button:active {
      transform: translateY(0);
      box-shadow: 0 2px 6px rgba(0,123,255,0.3);
    }

    /* Mobile Styles */
    @media (max-width: 768px) {
      .content-wrapper {
        padding: 70px 15px 15px;
        align-items: flex-start;
      }

      .edit-card {
        padding: 25px 20px;
        border-radius: 12px;
        margin: 10px auto;
        max-width: 100%;
      }

      h2 {
        font-size: 1.6em;
        margin-bottom: 20px;
      }

      .info-item {
        padding: 10px 12px;
        margin-bottom: 12px;
      }

      .info-label {
        font-size: 0.85em;
      }

      .info-value {
        font-size: 0.95em;
      }

      .profile-image-section {
        margin: 15px 0;
        padding: 12px;
      }

      .profile-img {
        width: 100px;
        height: 100px;
        border-width: 2px;
      }

      button {
        padding: 12px;
        font-size: 15px;
      }
    }

    /* Small Mobile Styles */
    @media (max-width: 480px) {
      .content-wrapper {
        padding: 60px 10px 10px;
      }

      .edit-card {
        padding: 20px 15px;
        border-radius: 10px;
        margin: 5px auto;
      }

      h2 {
        font-size: 1.4em;
        margin-bottom: 15px;
      }

      .info-item {
        padding: 8px 10px;
        margin-bottom: 10px;
      }

      .info-label {
        font-size: 0.8em;
      }

      .info-value {
        font-size: 0.9em;
      }

      .profile-image-section {
        margin: 12px 0;
        padding: 10px;
      }

      .profile-img {
        width: 90px;
        height: 90px;
      }

      button {
        padding: 11px;
        font-size: 14px;
      }
    }

    /* Very Small Mobile Styles */
    @media (max-width: 360px) {
      .content-wrapper {
        padding: 55px 8px 8px;
      }

      .edit-card {
        padding: 18px 12px;
      }

      h2 {
        font-size: 1.3em;
      }

      .info-item {
        padding: 6px 8px;
      }

      .profile-img {
        width: 80px;
        height: 80px;
      }
    }

    /* Landscape Mode for Mobile */
    @media (max-height: 500px) and (orientation: landscape) {
      .content-wrapper {
        padding-top: 60px;
        align-items: flex-start;
      }

      .edit-card {
        margin: 10px auto;
        max-width: 90%;
      }
    }

    /* High DPI Screens */
    @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
      .profile-img {
        border-width: 2px;
      }
    }

    /* Reduced motion for accessibility */
    @media (prefers-reduced-motion: reduce) {
      button {
        transition: none;
      }
      
      button:hover {
        transform: none;
      }
    }

    /* Dark mode support */
    @media (prefers-color-scheme: dark) {
      body {
        background: #1a1a1a;
        color: #e0e0e0;
      }

      .edit-card {
        background: #2d2d2d;
        box-shadow: 0 4px 20px rgba(0,0,0,0.3);
      }

      h2 {
        color: #e0e0e0;
      }

      .info-item {
        background: #3d3d3d;
      }

      .info-label {
        color: #e0e0e0;
      }

      .info-value {
        color: #b0b0b0;
      }

      .profile-image-section {
        background: #3d3d3d;
      }

      .profile-image-section strong {
        color: #e0e0e0;
      }
    }

    /* Error handling for broken images */
    .profile-img {
      background: #e9ecef;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #6c757d;
      font-size: 12px;
      text-align: center;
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

  <div class="content-wrapper">
    <div class="edit-card">
      <h2>My Profile</h2>
      
      <div class="profile-info">
        <div class="info-item">
          <div class="info-label">User ID</div>
          <div class="info-value"><?php echo $user['id']; ?></div>
        </div>
        
        <div class="info-item">
          <div class="info-label">Username</div>
          <div class="info-value"><?php echo htmlspecialchars($user['username']); ?></div>
        </div>
        
        <div class="info-item">
          <div class="info-label">Role</div>
          <div class="info-value"><?php echo htmlspecialchars($user['role']); ?></div>
        </div>
      </div>

      <div class="profile-image-section">
        <strong>Profile Image</strong>
        <img src="<?php echo htmlspecialchars($user['profile_img']); ?>" 
             alt="Profile Picture" 
             class="profile-img"
             onerror="this.src='https://cdn-icons-png.flaticon.com/512/847/847969.png'; this.onerror=null;">
      </div>

      <!-- Edit Button -->
      <form action="edit profile.php" method="get">
        <button type="submit">Edit Profile</button>
      </form>
    </div>
  </div>
</body>
</html>