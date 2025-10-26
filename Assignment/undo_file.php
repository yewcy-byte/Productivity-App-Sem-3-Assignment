<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    die("Not logged in");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $collab_id = $_POST['id'];
    $user_id = $_SESSION['user_id'];
    
    // Verify user has permission to undo this file submission
    $checkQuery = "SELECT * FROM task_collaborators WHERE id = ? AND user_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("ii", $collab_id, $user_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $collabData = $checkResult->fetch_assoc();
        $task_id = $collabData['task_id'];
        $filePath = $collabData['files_submitted'];
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Update task_collaborators table
            $updateCollabQuery = "UPDATE task_collaborators SET files_submitted = NULL, status = 'pending' WHERE id = ?";
            $updateCollabStmt = $conn->prepare($updateCollabQuery);
            $updateCollabStmt->bind_param("i", $collab_id);
            $updateCollabStmt->execute();
            
            // Update tasks table status back to pending
            $updateTaskQuery = "UPDATE tasks SET status = 'pending', done = 0 WHERE task_id = ?";
            $updateTaskStmt = $conn->prepare($updateTaskQuery);
            $updateTaskStmt->bind_param("i", $task_id);
            $updateTaskStmt->execute();
            
            // Delete the physical file if it exists
            if ($filePath && file_exists($filePath)) {
                unlink($filePath);
            }
            
            // Commit the transaction
            $conn->commit();
            
            echo "File submission undone successfully!";
            
        } catch (Exception $e) {
            // Rollback the transaction on error
            $conn->rollback();
            echo "Error undoing file submission: " . $e->getMessage();
        }
    } else {
        echo "Access denied!";
    }
} else {
    echo "Invalid request!";
}
?>