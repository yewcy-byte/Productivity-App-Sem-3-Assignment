<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    die("Not logged in");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file'])) {
    $collab_id = $_POST['id'];
    $user_id = $_SESSION['user_id'];
    
    // Verify user has permission to upload to this collaboration
    $checkQuery = "SELECT tc.*, t.task_id, t.project_id 
                   FROM task_collaborators tc 
                   JOIN tasks t ON tc.task_id = t.task_id 
                   WHERE tc.id = ? AND tc.user_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("ii", $collab_id, $user_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $collabData = $checkResult->fetch_assoc();
        $task_id = $collabData['task_id'];
        
        $uploadDir = "uploads/collaborations/";
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileName = time() . "_" . basename($_FILES['file']['name']);
        $filePath = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['file']['tmp_name'], $filePath)) {
            // Start transaction to ensure both updates succeed or fail together
            $conn->begin_transaction();
            
            try {
                // Update task_collaborators table
                $updateCollabQuery = "UPDATE task_collaborators SET files_submitted = ?, status = 'completed' WHERE id = ?";
                $updateCollabStmt = $conn->prepare($updateCollabQuery);
                $updateCollabStmt->bind_param("si", $filePath, $collab_id);
                $updateCollabStmt->execute();
                
                // Update tasks table status to 'completed'
                $updateTaskQuery = "UPDATE tasks SET status = 'completed' WHERE task_id = ?";
                $updateTaskStmt = $conn->prepare($updateTaskQuery);
                $updateTaskStmt->bind_param("i", $task_id);
                $updateTaskStmt->execute();
                
                // Also update the 'done' field in tasks table if you want
                $updateDoneQuery = "UPDATE tasks SET done = 1 WHERE task_id = ?";
                $updateDoneStmt = $conn->prepare($updateDoneQuery);
                $updateDoneStmt->bind_param("i", $task_id);
                $updateDoneStmt->execute();
                
                // Commit the transaction
                $conn->commit();
                
                echo "File uploaded successfully and task marked as completed!";
                
            } catch (Exception $e) {
                // Rollback the transaction on error
                $conn->rollback();
                echo "Database update failed: " . $e->getMessage();
            }
        } else {
            echo "File upload failed!";
        }
    } else {
        echo "Access denied!";
    }
} else {
    echo "Invalid request!";
}
?>