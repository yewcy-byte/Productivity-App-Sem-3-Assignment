<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $goal_id = intval($_POST['goal_id']);
    $status = $conn->real_escape_string($_POST['status']);
    $user_id = $_SESSION['user_id'];
    
    // Verify the goal belongs to the user
    $check_stmt = $conn->prepare("SELECT goal_id FROM goals WHERE goal_id = ? AND user_id = ?");
    $check_stmt->bind_param("ii", $goal_id, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $update_stmt = $conn->prepare("UPDATE goals SET status = ? WHERE goal_id = ?");
        $update_stmt->bind_param("si", $status, $goal_id);
        
        if ($update_stmt->execute()) {
            echo "success";
        } else {
            echo "error";
        }
    } else {
        echo "unauthorized";
    }
}
?>