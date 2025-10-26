<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $description = $conn->real_escape_string($_POST['description']);
    $type = $conn->real_escape_string($_POST['type']);
    $due_date = $conn->real_escape_string($_POST['due_date']);
    $due_time = $conn->real_escape_string($_POST['due_time']);
    $related_task = !empty($_POST['related_task']) ? intval($_POST['related_task']) : NULL;
    $related_project = !empty($_POST['related_project']) ? intval($_POST['related_project']) : NULL;
    
    // Insert goal
    $sql = "INSERT INTO goals (user_id, description, type, due_date, due_time, related_task, related_project, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssii", $user_id, $description, $type, $due_date, $due_time, $related_task, $related_project);
    
    if ($stmt->execute()) {
        $goal_id = $conn->insert_id;
        
        // Get linked task/project info for response
        $link_info = "";
        if ($related_task) {
            $task_sql = "SELECT task_name FROM tasks WHERE task_id = ?";
            $task_stmt = $conn->prepare($task_sql);
            $task_stmt->bind_param("i", $related_task);
            $task_stmt->execute();
            $task_result = $task_stmt->get_result();
            if ($task_result->num_rows > 0) {
                $task = $task_result->fetch_assoc();
                $link_info = "Task: " . $task['task_name'];
            }
        }
        
        if ($related_project) {
            $project_sql = "SELECT project_name FROM projects WHERE id = ?";
            $project_stmt = $conn->prepare($project_sql);
            $project_stmt->bind_param("i", $related_project);
            $project_stmt->execute();
            $project_result = $project_stmt->get_result();
            if ($project_result->num_rows > 0) {
                $project = $project_result->fetch_assoc();
                if ($link_info) $link_info .= " | ";
                $link_info .= "Project: " . $project['project_name'];
            }
        }
        
        // Prepare response
        $response = [
            'success' => true,
            'goal' => [
                'goal_id' => $goal_id,
                'description' => $description,
                'type' => $type,
                'due_date' => $due_date,
                'due_time' => $due_time,
                'status' => 'pending',
                'link_info' => $link_info
            ]
        ];
        
        echo json_encode($response);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>