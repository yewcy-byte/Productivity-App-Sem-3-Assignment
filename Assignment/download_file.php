<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (isset($_GET['collab_id'])) {
    $collab_id = $_GET['collab_id'];
    $user_id = $_SESSION['user_id'];
    
    // Verify the user has permission to download this file
    $query = "
        SELECT files_submitted, shared_by, user_id 
        FROM task_collaborators 
        WHERE id = ? AND (shared_by = ? OR user_id = ?)
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iii", $collab_id, $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $fileName = $row['files_submitted'];
        
        // Debug: Check what's stored in the database
        error_log("File name from DB: " . $fileName);
        
        if (!empty($fileName) && $fileName !== '-') {
            // Check if it's a full path or just a filename
            if (file_exists($fileName)) {
                // It's a full path
                $filePath = $fileName;
                $displayName = basename($fileName);
            } else {
                // It might be just a filename, try the uploads directory
                $filePath = "uploads/collaborations/" . $fileName;
                $displayName = $fileName;
            }
            
            if (file_exists($filePath)) {
                // Set headers for file download
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $displayName . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($filePath));
                flush(); // Flush system output buffer
                readfile($filePath);
                exit;
            } else {
                // File not found - show more detailed error
                error_log("File not found at path: " . $filePath);
                echo "File not found at: " . $filePath;
            }
        } else {
            echo "No file has been submitted for this task.";
        }
    } else {
        echo "Access denied! You don't have permission to download this file.";
    }
} else {
    echo "Invalid request! No collaboration ID specified.";
}
?>