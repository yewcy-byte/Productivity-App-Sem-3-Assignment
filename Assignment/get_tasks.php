<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit;
}

if (!isset($_GET['project_id']) || !is_numeric($_GET['project_id'])) {
    echo json_encode(["success" => false, "message" => "Missing project_id"]);
    exit;
}

$project_id = intval($_GET['project_id']);
$user_id = $_SESSION['user_id'];

$sql = "SELECT 
            t.task_id AS id, 
            t.task_name, 
            t.deadline, 
            t.done, 
            t.pinned, 
            t.time_spent,
            t.status,
            GROUP_CONCAT(u.username SEPARATOR ', ') as assigned_users
        FROM tasks t
        JOIN projects p ON t.project_id = p.id
        LEFT JOIN task_collaborators tc ON t.task_id = tc.task_id
        LEFT JOIN users u ON tc.user_id = u.id
        WHERE t.project_id = ? AND p.user_id = ?
        GROUP BY t.task_id, t.task_name, t.deadline, t.done, t.pinned, t.time_spent, t.status
        ORDER BY t.pinned DESC, t.created_at ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $project_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

$tasks = [];
while ($row = $result->fetch_assoc()) {
    $tasks[] = $row;
}

echo json_encode(["success" => true, "tasks" => $tasks]);
?>