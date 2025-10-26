<?php
include 'db_connect.php';

if (isset($_POST['id']) && isset($_POST['time_spent'])) {
    $id = intval($_POST['id']);
    $seconds = intval($_POST['time_spent']); // keep in seconds

    // Replace the stored value (total seconds)
    $stmt = $conn->prepare("UPDATE task_collaborators SET time_spent = ? WHERE id = ?");
    $stmt->bind_param("ii", $seconds, $id);
    $stmt->execute();

    // Respond with formatted minutes:seconds
    $formatted = gmdate("i:s", $seconds);
    echo "Time updated: $formatted (MM:SS)";
}
?>
