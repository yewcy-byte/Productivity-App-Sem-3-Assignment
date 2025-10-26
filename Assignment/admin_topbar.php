<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Default profile image if not set
$profileImg = $_SESSION['profile_img'] ?? "https://cdn-icons-png.flaticon.com/512/847/847969.png";
$adminName = $_SESSION['username'] ?? "Admin";
?>
<link rel="stylesheet" href="topbarphone.css">

<div class="topbar">
  <!-- Left section -->
  <div class="left">
    <span onclick="window.location.href='logout.php'" 
          style="cursor: pointer; font-weight: 600; text-decoration: none;"
          onmouseover="this.style.textDecoration='underline';"
          onmouseout="this.style.textDecoration='none';">
      Log Out
    </span>
  </div>

  <!-- Center section -->
  <div class="tabs">
    <span onclick="window.location.href='admin_users.php'">All Users</span>
    
    <span onclick="window.location.href='admin_projects.php'"> All Projects</span>

  

    <span onclick="window.location.href='admin_tasks.php'">All Tasks</span>

    <span onclick="window.location.href='admin_goals.php'">All Goals</span>
    
    <span onclick="window.location.href='admin_comments.php'">All Comments</span>


    <span onclick="window.location.href='admin_collaborators.php'">All Collabs</span>
    
  </div>



  <!-- Right section: Profile -->

    <div >
    <span onclick="window.location.href='add_admin.php'" 
          style="cursor: pointer; font-weight: 600; text-decoration: none;"
          onmouseover="this.style.textDecoration='underline';"
          onmouseout="this.style.textDecoration='none';">
      Add Admin
    </span>

  </div>
  <div class="admin-info">
    <div class="profile-icon"
         onclick="window.location.href='edit profile.php'"
         style="
            width:40px; height:40px; border-radius:50%;
            background-size:cover; background-position:center;
            border:2px solid white; cursor:pointer;
            margin-left:10px;
            background-image: url('<?php echo htmlspecialchars($profileImg); ?>');
         ">
    </div>
  </div>
</div>

