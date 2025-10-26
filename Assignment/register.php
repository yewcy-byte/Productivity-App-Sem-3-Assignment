<?php
include "db_connect.php";

// Turn on exception mode for mysqli (to catch SQL errors)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $uname = $_POST['username'];
    $pass  = $_POST['password'];  // ❌ no hashing — store as entered
    $role  = "user"; 

    // ✅ Default profile image
    $profile_img = "https://cdn-icons-png.flaticon.com/512/847/847969.png"; 

    // ✅ Handle file upload if provided
    if (!empty($_FILES["profile_img"]["name"])) {
        $targetDir = "uploads/"; 
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true); // create folder if not exists
        }

        $fileName   = time() . "_" . basename($_FILES["profile_img"]["name"]); 
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES["profile_img"]["tmp_name"], $targetFile)) {
            $profile_img = $targetFile; // Save relative path in DB
        }
    }

    try {
        // ✅ Insert directly without hashing
        $stmt = $conn->prepare("INSERT INTO users (username, password, role, profile_img) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $uname, $pass, $role, $profile_img);
        $stmt->execute();
        $stmt->close();

        // ✅ Success popup + redirect
        echo "<script>
                alert('Registration successful!');
                window.location.href = 'index.html';
              </script>";

    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            // Duplicate username
            echo "<script>
                    alert('Username already exists! Please choose another.');
                    window.history.back();
                  </script>";
        } else {
            echo "<script>
                    alert('Database Error: " . addslashes($e->getMessage()) . "');
                    window.history.back();
                  </script>";
        }
    }
}
$conn->close();
?>
