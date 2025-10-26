<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$project_id = intval($data['project_id']);
$task_name = trim($data['task_name']);
$deadline = !empty($data['deadline']) ? $data['deadline'] : null;

if (!$task_name || !$project_id) {
    echo json_encode(['success' => false, 'message' => 'Missing task name or project id']);
    exit;
}

// Optional: check project ownership
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id FROM projects WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $project_id, $user_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Project not found or not yours']);
    exit;
}
$stmt->close();

// Insert task
if ($deadline) {
    $stmt = $conn->prepare("INSERT INTO tasks (project_id, task_name, deadline, time_spent) VALUES (?, ?, ?, 0)");
    $stmt->bind_param("iss", $project_id, $task_name, $deadline);
} else {
    $stmt = $conn->prepare("INSERT INTO tasks (project_id, task_name, time_spent) VALUES (?, ?, 0)");
    $stmt->bind_param("is", $project_id, $task_name);
}

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'task_id' => $stmt->insert_id
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => $stmt->error
    ]);
}
$stmt->close();
?>
