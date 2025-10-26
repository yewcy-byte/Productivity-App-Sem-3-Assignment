<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include "db_connect.php";

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $uname = $_POST['username'];
    $pass  = $_POST['password']; // raw password entered by user

    $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
    $stmt->bind_param("s", $uname);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();

        // ✅ Compare raw password directly (no hashing)
        if ($pass === $row['password']) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['profile_img'] = $row['profile_img']; // save image path
                
            if ($row['role'] == "admin") {
                header("Location: admin_users.php");
            } else {
                header("Location: user.php");
            }
            exit;
        } else {
            $error_message = "Invalid password.";
        }
    } else {
        $error_message = "User not found.";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Page</title>
  <style>
    .register-btn {
      display: inline-block;
      padding: 10px 15px;
      margin-top: 10px;
      background: #b3b3b3;
      color: rgb(0, 0, 0);
      text-decoration: none;
      border-radius: 5px;
      text-align: center;
    }

    .register-btn:hover {
      background: #0056b3;
    }

    body {
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      background: #f0f0f0;
    }
    .login-box {
      background: #fff;
      padding: 40px;
      border-radius: 8px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.2);
      width: 300px;
      text-align: center;
    }
    input, button {
      width: 100%;
      margin: 5px 0;
      padding: 8px;
    }

    /* Modal Styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0,0,0,0.5);
    }
    .modal-content {
      background-color: #fefefe;
      margin: 15% auto;
      padding: 20px;
      border: 1px solid #888;
      border-radius: 10px;
      width: 300px;
      text-align: center;
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }
    .close {
      color: #aaa;
      float: right;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
    }
    .close:hover {
      color: black;
    }
    .error-message {
      color: #d32f2f;
      font-weight: bold;
      margin: 15px 0;
    }
    .ok-btn {
      background-color: #007bff;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
    }
    .ok-btn:hover {
      background-color: #0056b3;
    }
  </style>
</head>
<body>
  <div class="login-box">
    <h1>Welcome to Utilis</h1>

    <!-- ✅ Proper login form -->
    <form method="POST" action="">
      <input type="text" name="username" placeholder="Enter Username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
      <input type="password" name="password" placeholder="Enter Password" required>
      <button type="submit">Login</button>
    </form>

    <a href="register.html" class="register-btn">Register Here</a>
  </div>

  <!-- Error Modal -->
  <div id="errorModal" class="modal" style="<?php echo $error_message ? 'display: block;' : 'display: none;'; ?>">
    <div class="modal-content">
      <span class="close" onclick="closeModal()">&times;</span>
      <div class="error-message"><?php echo $error_message; ?></div>
      <button class="ok-btn" onclick="closeModal()">OK</button>
    </div>
  </div>

  <script>
    function closeModal() {
      document.getElementById('errorModal').style.display = 'none';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
      var modal = document.getElementById('errorModal');
      if (event.target == modal) {
        closeModal();
      }
    }

    // Close modal with Escape key
    document.addEventListener('keydown', function(event) {
      if (event.key === 'Escape') {
        closeModal();
      }
    });
  </script>
</body>
</html>