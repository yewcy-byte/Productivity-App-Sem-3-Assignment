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
    $user_id = $input['user_id'] ?? null;
    $permission = $input['permission'] ?? 'edit';
    $shared_by = $_SESSION['user_id'];
    
    // Validate inputs
    if (!$task_id || !$user_id) {
        echo json_encode(['success' => false, 'message' => 'Task ID and User ID are required']);
        exit;
    }
    
    // Check if task exists and belongs to the current user
    $checkTask = $conn->prepare("SELECT task_id FROM tasks WHERE task_id = ? AND project_id IN (SELECT id FROM projects WHERE user_id = ?)");
    $checkTask->bind_param("ii", $task_id, $shared_by);
    $checkTask->execute();
    $taskResult = $checkTask->get_result();
    
    if ($taskResult->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => 'Task not found or you do not have permission to share it']);
        exit;
    }
    
    // Check if user exists and get username
    $checkUser = $conn->prepare("SELECT id, username FROM users WHERE id = ?");
    $checkUser->bind_param("i", $user_id);
    $checkUser->execute();
    $userResult = $checkUser->get_result();
    
    if ($userResult->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    $userData = $userResult->fetch_assoc();
    $username = $userData['username'];
    
    // Check if task is already shared with this user
    $checkExisting = $conn->prepare("SELECT id FROM task_collaborators WHERE task_id = ? AND user_id = ?");
    $checkExisting->bind_param("ii", $task_id, $user_id);
    $checkExisting->execute();
    $existingResult = $checkExisting->get_result();
    
    if ($existingResult->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Task is already shared with this user']);
        exit;
    }
    
    // Insert into task_collaborators table
    $stmt = $conn->prepare("INSERT INTO task_collaborators (task_id, user_id, shared_by, permission, status) VALUES (?, ?, ?, ?, 'pending')");
    $stmt->bind_param("iiis", $task_id, $user_id, $shared_by, $permission);
    
    if ($stmt->execute()) {
        // Update the task status to show it's assigned
        $updateStatus = $conn->prepare("UPDATE tasks SET status = ? WHERE task_id = ?");
        $newStatus = "Assigned to: " . $username;
        $updateStatus->bind_param("si", $newStatus, $task_id);
        $updateStatus->execute();
        
        echo json_encode(['success' => true, 'message' => 'Task shared successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>