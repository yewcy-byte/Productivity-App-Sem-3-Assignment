<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $task_id = $input['task_id'] ?? null;
    
    if ($task_id) {
        // First, delete any task collaborators (if they exist)
        $delete_collaborators = $conn->prepare("DELETE FROM task_collaborators WHERE task_id = ?");
        $delete_collaborators->bind_param("i", $task_id);
        $delete_collaborators->execute();
        
        // Then delete the task
        $stmt = $conn->prepare("DELETE FROM tasks WHERE task_id = ?");
        $stmt->bind_param("i", $task_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Task deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting task: ' . $conn->error]);
        }
        
        $stmt->close();
        $delete_collaborators->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'No task ID provided']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>