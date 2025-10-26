<?php
header("Content-Type: application/json");
session_start(); 
include "db_connect.php";  

// Get JSON data from frontend
$data = json_decode(file_get_contents("php://input"), true);

// Ensure user is logged in
if (!isset($_SESSION["user_id"])) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit;
}

$user_id = intval($_SESSION["user_id"]);

// Validate inputs
if (empty($data["project_name"])) {
    echo json_encode(["success" => false, "message" => "Project name is required"]);
    exit;
}

$project_name = $conn->real_escape_string($data["project_name"]);
$deadline = !empty($data["deadline"]) ? $conn->real_escape_string($data["deadline"]) : null;

// Insert into database
$sql = "INSERT INTO projects (user_id, project_name, deadline) 
        VALUES ('$user_id', '$project_name', " . ($deadline ? "'$deadline'" : "NULL") . ")";

if ($conn->query($sql) === TRUE) {
    echo json_encode([
        "success" => true, 
        "message" => "Project added successfully",
        "id" => $conn->insert_id,          // ✅ Return inserted project ID
        "project_name" => $project_name,   // ✅ Return name
        "deadline" => $deadline            // ✅ Return deadline
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Error: " . $conn->error]);
}

$conn->close();
?>
