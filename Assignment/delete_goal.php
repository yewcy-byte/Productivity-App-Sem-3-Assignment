<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $goal_id = intval($_POST['goal_id']);
    $user_id = $_SESSION['user_id'];
    
    error_log("Delete goal attempt - Goal ID: $goal_id, User ID: $user_id");
    
    // Verify the goal belongs to the user before deleting
    $check_stmt = $conn->prepare("SELECT goal_id FROM goals WHERE goal_id = ? AND user_id = ?");
    $check_stmt->bind_param("ii", $goal_id, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $delete_stmt = $conn->prepare("DELETE FROM goals WHERE goal_id = ?");
        $delete_stmt->bind_param("i", $goal_id);
        
        if ($delete_stmt->execute()) {
            error_log("Goal deleted successfully");
            echo "success";
        } else {
            error_log("Delete failed: " . $delete_stmt->error);
            echo "error: " . $delete_stmt->error;
        }
    } else {
        error_log("Unauthorized delete attempt");
        echo "unauthorized";
    }
} else {
    error_log("Invalid request method");
    echo "invalid_method";
}
?>