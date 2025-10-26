<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo "Not logged in";
    exit;
}

$user_id = $_SESSION['user_id'];

// Get POST data
$description = $_POST['description'] ?? '';
$type = $_POST['type'] ?? '';
$due_date = $_POST['due_date'] ?? '';
$due_time = $_POST['due_time'] ?? '';
$reminder_days = $_POST['reminder_days'] ?? 1;
$related_task = $_POST['related_task'] ?: null;
$related_project = $_POST['related_project'] ?: null;

// Validate required fields
if (!$description || !$type || !$due_date || !$due_time) {
    die("Please fill in all required fields.");
}

// Insert goal
$stmt = $conn->prepare("INSERT INTO goals 
    (user_id, description, type, due_date, due_time, reminder_days, related_task, related_project)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("issssiss", 
    $user_id, 
    $description, 
    $type, 
    $due_date, 
    $due_time, 
    $reminder_days, 
    $related_task, 
    $related_project
);

if ($stmt->execute()) {
    // Redirect back to goals page
    header("Location: set_goals.php");
    exit;
} else {
    echo "Error adding goal: " . $stmt->error;
}
?>
