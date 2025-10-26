<?php
session_start();
include 'db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);

$task_id = intval($data['task_id']);
$time_spent = intval($data['time_spent']); // in seconds

$stmt = $conn->prepare("UPDATE tasks SET time_spent = ? WHERE task_id = ?");
$stmt->bind_param("ii", $time_spent, $task_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'time_spent' => $time_spent]);
} else {
    echo json_encode(['success' => false, 'message' => $stmt->error]);
}
?>
