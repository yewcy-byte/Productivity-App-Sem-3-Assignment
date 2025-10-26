<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

include 'db_connect.php';

$project_id = isset($_GET['project_id']) ? intval($_GET['project_id']) : 0;

if ($project_id > 0) {
    $result = $conn->query("SELECT id, project_name FROM projects WHERE id = $project_id");
    if ($result->num_rows > 0) {
        $project = $result->fetch_assoc();
        echo json_encode([
            'exists' => true,
            'project_name' => $project['project_name']
        ]);
    } else {
        echo json_encode([
            'exists' => false
        ]);
    }
} else {
    echo json_encode([
        'exists' => false
    ]);
}
?>