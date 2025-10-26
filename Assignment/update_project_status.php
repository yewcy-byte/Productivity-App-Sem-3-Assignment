<?php
session_start();
include 'db_connect.php';

// Debug: log that the script was called
error_log("update_project_status.php called at " . date('Y-m-d H:i:s'));

if (!isset($_SESSION['user_id'])) {
    error_log("User not logged in");
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    error_log("Received input: " . print_r($input, true));
    
    $project_id = $input['project_id'] ?? null;
    $completed = $input['completed'] ?? false;
    
    if (!$project_id) {
        error_log("No project ID provided");
        echo json_encode(['success' => false, 'message' => 'Project ID is required']);
        exit;
    }
    
    error_log("Updating project $project_id to: " . ($completed ? 'completed' : 'active'));
    
    // Verify the project belongs to the current user
    $checkQuery = "SELECT id FROM projects WHERE id = ? AND user_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("ii", $project_id, $_SESSION['user_id']);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows == 0) {
        error_log("Project not found or access denied for user " . $_SESSION['user_id']);
        echo json_encode(['success' => false, 'message' => 'Project not found or access denied']);
        exit;
    }
    
    // Update ONLY the project status in the projects table
    $projectStatus = $completed ? 'completed' : 'active';
    
    $updateQuery = "UPDATE projects SET status = ? WHERE id = ?";
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bind_param("si", $projectStatus, $project_id);
    
    if ($updateStmt->execute()) {
        error_log("SUCCESS: Updated project $project_id to $projectStatus");
        echo json_encode([
            'success' => true, 
            'message' => 'Project status updated successfully',
            'project_status' => $projectStatus
        ]);
    } else {
        error_log("DATABASE ERROR: " . $updateStmt->error);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $updateStmt->error]);
    }
    
    $updateStmt->close();
    $checkStmt->close();
    
} else {
    error_log("Invalid request method: " . $_SERVER['REQUEST_METHOD']);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>