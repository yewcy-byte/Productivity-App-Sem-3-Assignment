<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db_connect.php'; // Add database connection

// Make sure profile image is in session after login
$profileImg = $_SESSION['profile_img'] ?? "https://cdn-icons-png.flaticon.com/512/847/847969.png";

// Get count of tasks shared with current user
$collabCount = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $query = "SELECT COUNT(*) as count FROM task_collaborators WHERE user_id = ? AND status != 'completed'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $collabCount = $row['count'];
    }
}
?>
<link rel="stylesheet" href="topbarphone.css">

<div class="topbar">
  <!-- Tabs -->
  <div class="left">
    <span onclick="window.location.href='logout.php'" 
          style="cursor: pointer; font-weight: 600; text-decoration: none;"
          onmouseover="this.style.textDecoration='underline';"
          onmouseout="this.style.textDecoration='none';">
      Log Out
    </span>
  </div>

  <div class="tabs">
    <span onclick="window.location.href='user.php'">Home</span>
    <span class="tab-with-badge" onclick="window.location.href='collab.php'">
      Collab
      <?php if ($collabCount > 0): ?>
        <span class="notification-badge"><?php echo $collabCount; ?></span>
      <?php endif; ?>
    </span>
    <span onclick="window.location.href='productivityanalysis.php'">Productivity Analysis</span>
    <span onclick="window.location.href='set_goals.php'">Set Goals</span>
  </div>

  <!-- Profile icon (redirects to profile page) -->
  <div class="profile-icon"
       onclick="window.location.href='profile.php'"
       style="width:40px; height:40px; border-radius:50%; background-size:cover; background-position:center; border:2px solid white; cursor:pointer;
              background-image: url('<?php echo $profileImg; ?>');">
  </div>
</div>