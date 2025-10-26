<?php
session_start();
include 'db_connect.php';

// --- TEMP: if no login system yet ---
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // temporary user for testing
}

if (isset($_POST['id']) && isset($_POST['comment'])) {
    $collabId = intval($_POST['id']);
    $comment = trim($_POST['comment']);
    $userId = $_SESSION['user_id'];

    // Get task_id from collaborator
    $stmt = $conn->prepare("SELECT task_id FROM task_collaborators WHERE id = ?");
    $stmt->bind_param("i", $collabId);
    $stmt->execute();
    $stmt->bind_result($task_id);
    $stmt->fetch();
    $stmt->close();

    if ($task_id) {
        $stmt = $conn->prepare("INSERT INTO task_comments (task_id, user_id, collaborator_id, comment_text) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $task_id, $userId, $collabId, $comment);
        $stmt->execute();
        echo "Comment added successfully.";
    } else {
        echo "Invalid collaborator.";
    }
}
?>
