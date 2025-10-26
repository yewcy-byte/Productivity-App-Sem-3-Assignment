<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

include 'db_connect.php';

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($user_id > 0) {
    $result = $conn->query("SELECT id, username FROM users WHERE id = $user_id");
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo json_encode([
            'exists' => true,
            'username' => $user['username']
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