<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $task_id = $input['task_id'] ?? null;
    $done = $input['done'] ?? 0;
    
    if (!$task_id) {
        echo json_encode(['success' => false, 'message' => 'Task ID is required']);
        exit;
    }
    
    // Verify the task belongs to the current user
    $checkQuery = "SELECT t.task_id 
                   FROM tasks t 
                   JOIN projects p ON t.project_id = p.id 
                   WHERE t.task_id = ? AND p.user_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("ii", $task_id, $_SESSION['user_id']);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => 'Task not found or access denied']);
        exit;
    }
    
    // Update the task done status and status field
    $updateQuery = "UPDATE tasks SET done = ?, status = ?, updated_at = NOW() WHERE task_id = ?";
    $updateStmt = $conn->prepare($updateQuery);
    
    // Set status based on done value
    $status = $done ? 'completed' : 'pending';
    $updateStmt->bind_param("isi", $done, $status, $task_id);
    
    if ($updateStmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Task updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $updateStmt->error]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>