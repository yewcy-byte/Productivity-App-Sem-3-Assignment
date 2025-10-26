<?php
session_start();
include 'db_connect.php'; // your connection file
include 'topbar.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$currentUser = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html>
<head>
  <title>Task Collaborations</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: Arial, sans-serif;
      margin: 0;
     
      background: #f4f4f9;
      
    }

    h1 {
      color: #007bff;
      text-align: center;
      margin: 20px 0 30px;
      font-size: 1.8em;
    }

    h2 {
      color: #007bff;
      margin: 30px 0 15px;
      font-size: 1.4em;
      text-align: center;
    }

    /* Desktop Table Styles */
    .desktop-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
      background: white;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .desktop-table th, 
    .desktop-table td {
      padding: 12px;
      border-bottom: 1px solid #ddd;
      text-align: left;
    }

    .desktop-table th {
      background: #007bff;
      color: white;
      font-weight: 600;
    }

    .desktop-table tr:hover { 
      background: #f1f1f1; 
    }

    /* Mobile Card Styles */
    .mobile-card {
      display: none;
      background: white;
      border-radius: 10px;
      padding: 15px;
      margin: 10px 0;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .card-section {
      margin-bottom: 12px;
      padding-bottom: 10px;
      border-bottom: 1px solid #f0f0f0;
    }

    .card-section:last-child {
      border-bottom: none;
      margin-bottom: 0;
    }

    .card-label {
      font-weight: bold;
      color: #333;
      font-size: 0.9em;
      margin-bottom: 4px;
    }

    .card-value {
      color: #666;
      font-size: 1em;
      word-break: break-word;
    }

    .mobile-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-top: 10px;
    }

    .mobile-actions button {
      flex: 1;
      min-width: 120px;
      padding: 10px 8px;
      border: none;
      border-radius: 6px;
      background: #007bff;
      color: white;
      cursor: pointer;
      font-size: 14px;
      text-align: center;
    }

    /* Button Styles */
    .action-btn {
      padding: 8px 12px;
      margin: 2px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
      transition: background 0.3s;
    }

    .upload-btn { background: #28a745; color: white; }
    .comment-btn { background: #17a2b8; color: white; }
    .timer-btn { background: #ffc107; color: black; }
    .undo-btn { background: #6c757d; color: white; }
    .download-btn { background: #6610f2; color: white; }

    .upload-btn:hover { background: #218838; }
    .comment-btn:hover { background: #138496; }
    .timer-btn:hover { background: #e0a800; }
    .undo-btn:hover { background: #5a6268; }
    .download-btn:hover { background: #560bd8; }

    /* Comments Section */
    .comments-section {
      margin-top: 15px;
      padding: 15px;
      background: #f8f9fa;
      border-radius: 8px;
      border-left: 4px solid #007bff;
    }

    .comment-item {
      margin: 10px 0;
      padding: 10px;
      background: white;
      border-radius: 5px;
      border-left: 3px solid #28a745;
      font-size: 0.9em;
    }

    .comment-author {
      font-weight: bold;
      color: #333;
    }

    .comment-time {
      font-size: 0.8em;
      color: #666;
      margin-left: 8px;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      body {
        padding: 60px 10px 10px;
      }

      h1 {
        font-size: 1.6em;
        margin: 15px 0 20px;
      }

      h2 {
        font-size: 1.3em;
        margin: 25px 0 12px;
      }

      /* Hide desktop table on mobile */
      .desktop-table {
        display: none;
      }

      /* Show mobile cards on mobile */
      .mobile-card {
        display: block;
      }

      .mobile-actions button {
        padding: 12px 8px;
        font-size: 13px;
        min-width: 110px;
      }
    }

    @media (max-width: 480px) {
      body {
        padding: 60px 8px 8px;
      }

      h1 {
        font-size: 1.4em;
      }

      h2 {
        font-size: 1.2em;
      }

      .mobile-card {
        padding: 12px;
        margin: 8px 0;
      }

      .card-section {
        margin-bottom: 10px;
        padding-bottom: 8px;
      }

      .card-label {
        font-size: 0.85em;
      }

      .card-value {
        font-size: 0.95em;
      }

      .mobile-actions {
        flex-direction: column;
        gap: 6px;
      }

      .mobile-actions button {
        width: 100%;
        min-width: auto;
        padding: 10px;
      }

      .comments-section {
        padding: 12px;
        font-size: 0.9em;
      }

      .comment-item {
        padding: 8px;
        font-size: 0.85em;
      }
    }

    @media (max-width: 360px) {
      body {
        padding: 55px 5px 5px;
      }

      h1 {
        font-size: 1.3em;
      }

      h2 {
        font-size: 1.1em;
      }

      .mobile-card {
        padding: 10px;
      }

      .card-label {
        font-size: 0.8em;
      }

      .card-value {
        font-size: 0.9em;
      }
    }

    /* No hover effects on touch devices */
    @media (hover: none) {
      .desktop-table tr:hover { 
        background: inherit; 
      }
    }
  </style>
</head>
<body>
  <h1>Collaboration Dashboard</h1>

  <!-- Tasks YOU shared -->
  <h2>Tasks You Shared</h2>
  
  <!-- Desktop Table -->
  <table class="desktop-table">
    <tr>
      <th>Task Name</th>
      <th>Shared With</th>
      <th>Status</th>
      <th>Time Spent</th>
      <th>Files Submitted</th>
      <th>Shared At</th>
      <th>Download</th>
    </tr>
    <?php
    $query1 = "
      SELECT t.task_name, c.user_id, c.status, c.time_spent, c.files_submitted, c.shared_at, c.id as collab_id, c.task_id, t.status as task_status
      FROM task_collaborators c
      JOIN tasks t ON c.task_id = t.task_id
      WHERE c.shared_by = ?
    ";
    $stmt1 = $conn->prepare($query1);
    $stmt1->bind_param("i", $currentUser);
    $stmt1->execute();
    $result1 = $stmt1->get_result();

    if ($result1->num_rows > 0) {
        while ($row = $result1->fetch_assoc()) {
            $fileCell = "-";
            $downloadCell = "-";
            
            // Check if task is completed
            $status = ($row['task_status'] == 'completed' || $row['files_submitted']) ? 'Done ✅' : $row['status'];
            
            if ($row['files_submitted']) {
                $fileCell = $row['files_submitted'];
                $downloadCell = "<button class='action-btn download-btn' onclick=\"downloadFile({$row['collab_id']})\">📥 Download</button>";
            }
            
            echo "<tr>
                    <td>{$row['task_name']}</td>
                    <td>{$row['user_id']}</td>
                    <td>{$status}</td>
                    <td>" . gmdate("i:s", max(0, intval($row['time_spent']))) . "</td>
                    <td>{$fileCell}</td>
                    <td>{$row['shared_at']}</td>
                    <td>{$downloadCell}</td>
                  </tr>";

            // Comments section
            displayComments($row['task_id'], $conn);
        }
    } else {
        echo "<tr><td colspan='7'>No tasks shared yet.</td></tr>";
    }
    ?>
  </table>

  <!-- Mobile Cards for Tasks You Shared -->
  <div class="mobile-cards-container">
    <?php
    $result1->data_seek(0); // Reset result pointer
    if ($result1->num_rows > 0) {
        while ($row = $result1->fetch_assoc()) {
            $status = ($row['task_status'] == 'completed' || $row['files_submitted']) ? 'Done ✅' : $row['status'];
            $fileCell = $row['files_submitted'] ?: '-';
            
            echo "<div class='mobile-card'>
                    <div class='card-section'>
                        <div class='card-label'>Task Name</div>
                        <div class='card-value'>{$row['task_name']}</div>
                    </div>
                    <div class='card-section'>
                        <div class='card-label'>Shared With</div>
                        <div class='card-value'>{$row['user_id']}</div>
                    </div>
                    <div class='card-section'>
                        <div class='card-label'>Status</div>
                        <div class='card-value'>{$status}</div>
                    </div>
                    <div class='card-section'>
                        <div class='card-label'>Time Spent</div>
                        <div class='card-value'>" . gmdate("i:s", max(0, intval($row['time_spent']))) . "</div>
                    </div>
                    <div class='card-section'>
                        <div class='card-label'>Files Submitted</div>
                        <div class='card-value'>{$fileCell}</div>
                    </div>
                    <div class='card-section'>
                        <div class='card-label'>Shared At</div>
                        <div class='card-value'>{$row['shared_at']}</div>
                    </div>";
            
            if ($row['files_submitted']) {
                echo "<div class='mobile-actions'>
                        <button class='download-btn' onclick=\"downloadFile({$row['collab_id']})\">📥 Download File</button>
                      </div>";
            }
            
            // Comments for mobile
            displayMobileComments($row['task_id'], $conn);
            
            echo "</div>";
        }
    } else {
        echo "<div class='mobile-card' style='text-align: center; padding: 30px;'>No tasks shared yet.</div>";
    }
    ?>
  </div>

  <!-- Tasks SHARED WITH YOU -->
  <h2>Tasks Shared With You</h2>
  
  <!-- Desktop Table -->
  <table class="desktop-table">
    <tr>
      <th>Task Name</th>
      <th>Shared By</th>
      <th>Status</th>
      <th>Time Spent</th>
      <th>Files Submitted</th>
      <th>Shared At</th>
      <th>Action</th>
    </tr>
    <?php
    $query2 = "
      SELECT t.task_name, c.id AS collab_id, c.shared_by, c.status, c.time_spent, 
             c.files_submitted, c.shared_at, c.task_id, t.status as task_status
      FROM task_collaborators c
      JOIN tasks t ON c.task_id = t.task_id
      WHERE c.user_id = ?
    ";
    $stmt2 = $conn->prepare($query2);
    $stmt2->bind_param("i", $currentUser);
    $stmt2->execute();
    $result2 = $stmt2->get_result();

    if ($result2->num_rows > 0) {
        while ($row = $result2->fetch_assoc()) {
            $status = ($row['task_status'] == 'completed' || $row['files_submitted']) ? 'Done ✅' : $row['status'];
            $fileSubmitted = $row['files_submitted'] ?: '-';
            
            echo "<tr>
                    <td>{$row['task_name']}</td>
                    <td>{$row['shared_by']}</td>
                    <td>{$status}</td>
                    <td id='timeSpent{$row['collab_id']}'>" . gmdate("i:s", max(0, intval($row['time_spent']))) . "</td>
                    <td id='fileSubmitted{$row['collab_id']}'>{$fileSubmitted}</td>
                    <td>{$row['shared_at']}</td>
                    <td>
                      <button class='action-btn upload-btn' onclick=\"uploadFile({$row['collab_id']})\">📁 Add File</button>
                      <button class='action-btn comment-btn' onclick=\"addComment({$row['collab_id']})\">💬 Comment</button>
                      <button class='action-btn timer-btn' onclick=\"toggleTimer({$row['collab_id']})\" id=\"timerBtn{$row['collab_id']}\">⏱ Start</button>
                      " . (($row['task_status'] == 'completed' || $row['files_submitted']) ? "<button class='action-btn undo-btn' onclick=\"undoFile({$row['collab_id']})\">↩️ Undo</button>" : "") . "
                    </td>
                  </tr>";

            // Comments section
            displayComments($row['task_id'], $conn);
        }
    } else {
        echo "<tr><td colspan='7'>No tasks shared with you yet.</td></tr>";
    }
    ?>
  </table>

  <!-- Mobile Cards for Tasks Shared With You -->
  <div class="mobile-cards-container">
    <?php
    $result2->data_seek(0); // Reset result pointer
    if ($result2->num_rows > 0) {
        while ($row = $result2->fetch_assoc()) {
            $status = ($row['task_status'] == 'completed' || $row['files_submitted']) ? 'Done ✅' : $row['status'];
            $fileSubmitted = $row['files_submitted'] ?: '-';
            
            echo "<div class='mobile-card'>
                    <div class='card-section'>
                        <div class='card-label'>Task Name</div>
                        <div class='card-value'>{$row['task_name']}</div>
                    </div>
                    <div class='card-section'>
                        <div class='card-label'>Shared By</div>
                        <div class='card-value'>{$row['shared_by']}</div>
                    </div>
                    <div class='card-section'>
                        <div class='card-label'>Status</div>
                        <div class='card-value'>{$status}</div>
                    </div>
                    <div class='card-section'>
                        <div class='card-label'>Time Spent</div>
                        <div class='card-value' id='mobileTimeSpent{$row['collab_id']}'>" . gmdate("i:s", max(0, intval($row['time_spent']))) . "</div>
                    </div>
                    <div class='card-section'>
                        <div class='card-label'>Files Submitted</div>
                        <div class='card-value' id='mobileFileSubmitted{$row['collab_id']}'>{$fileSubmitted}</div>
                    </div>
                    <div class='card-section'>
                        <div class='card-label'>Shared At</div>
                        <div class='card-value'>{$row['shared_at']}</div>
                    </div>
                    <div class='mobile-actions'>
                      <button class='upload-btn' onclick=\"uploadFile({$row['collab_id']})\">📁 Add File</button>
                      <button class='comment-btn' onclick=\"addComment({$row['collab_id']})\">💬 Comment</button>
                      <button class='timer-btn' onclick=\"toggleTimer({$row['collab_id']})\" id=\"mobileTimerBtn{$row['collab_id']}\">⏱ Start</button>
                      " . (($row['task_status'] == 'completed' || $row['files_submitted']) ? "<button class='undo-btn' onclick=\"undoFile({$row['collab_id']})\">↩️ Undo</button>" : "") . "
                    </div>";
            
            // Comments for mobile
            displayMobileComments($row['task_id'], $conn);
            
            echo "</div>";
        }
    } else {
        echo "<div class='mobile-card' style='text-align: center; padding: 30px;'>No tasks shared with you yet.</div>";
    }
    ?>
  </div>

<script>
// --- File Upload ---
function uploadFile(id) {
  const fileInput = document.createElement('input');
  fileInput.type = 'file';
  fileInput.onchange = () => {
    const file = fileInput.files[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('file', file);
    formData.append('id', id);

    fetch('upload_file.php', {
      method: 'POST',
      body: formData
    })
    .then(res => res.text())
    .then(data => {
      alert(data);
      // Update both desktop and mobile views
      updateFileSubmitted(id, file.name);
    })
    .catch(err => {
      console.error('Upload error:', err);
      alert('Error uploading file');
    });
  };
  fileInput.click();
}

// --- Update File Submitted Column ---
function updateFileSubmitted(collabId, fileName) {
  // Update desktop view
  const fileCell = document.getElementById(`fileSubmitted${collabId}`);
  const mobileFileCell = document.getElementById(`mobileFileSubmitted${collabId}`);
  
  if (fileCell) fileCell.textContent = fileName;
  if (mobileFileCell) mobileFileCell.textContent = fileName;
  
  // Update status
  updateStatus(collabId, 'Done ✅');
  
  // Refresh page to show undo buttons and updated status
  setTimeout(() => {
    location.reload();
  }, 1000);
}

// --- Update Status ---
function updateStatus(collabId, status) {
  // This would need DOM manipulation based on your structure
  // For simplicity, we reload the page
}

// --- Download File ---
function downloadFile(collabId) {
  window.open(`download_file.php?collab_id=${collabId}`, '_blank');
}

// --- Undo File Submission ---
function undoFile(id) {
  if (confirm("Are you sure you want to remove the submitted file?")) {
    fetch('undo_file.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: `id=${id}`
    })
    .then(res => res.text())
    .then(data => {
      alert(data);
      location.reload();
    })
    .catch(err => {
      console.error('Undo error:', err);
      alert('Error undoing file submission');
    });
  }
}

// --- Add Comment ---
function addComment(id) {
  const comment = prompt("Enter your comment:");
  if (comment) {
    fetch('add_comment.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: `id=${id}&comment=${encodeURIComponent(comment)}`
    })
    .then(res => res.text())
    .then(data => {
      alert(data);
      location.reload();
    })
    .catch(err => {
      console.error('Comment error:', err);
      alert('Error adding comment');
    });
  }
}

// --- Timer (Start/Stop) ---
let timers = {};

function formatTime(seconds) {
  const m = Math.floor(seconds / 60);
  const s = seconds % 60;
  return `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
}

function toggleTimer(id) {
  const btn = document.getElementById(`timerBtn${id}`);
  const mobileBtn = document.getElementById(`mobileTimerBtn${id}`);
  const timeCell = document.getElementById(`timeSpent${id}`);
  const mobileTimeCell = document.getElementById(`mobileTimeSpent${id}`);

  // Get current time in seconds
  let currentText = timeCell ? timeCell.textContent.trim() : mobileTimeCell.textContent.trim();
  let currentSeconds = 0;

  if (currentText.includes(":")) {
    const [m, s] = currentText.split(":").map(Number);
    currentSeconds = m * 60 + s;
  } else {
    currentSeconds = parseInt(currentText) || 0;
  }

  if (!timers[id]) {
    // start timer
    timers[id] = { start: Date.now(), interval: null, baseTime: currentSeconds };

    timers[id].interval = setInterval(() => {
      const elapsed = Math.round((Date.now() - timers[id].start) / 1000);
      const totalSeconds = timers[id].baseTime + elapsed;
      const formattedTime = formatTime(totalSeconds);
      
      if (timeCell) timeCell.textContent = formattedTime;
      if (mobileTimeCell) mobileTimeCell.textContent = formattedTime;
    }, 1000);

    if (btn) btn.textContent = "⏸ Stop";
    if (mobileBtn) mobileBtn.textContent = "⏸ Stop";
  } else {
    // stop timer
    clearInterval(timers[id].interval);
    const totalSeconds = timers[id].baseTime + Math.round((Date.now() - timers[id].start) / 1000);

    fetch('update_time.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `id=${id}&time_spent=${totalSeconds}`
    })
    .then(res => res.text())
    .then(data => {
      const formattedTime = formatTime(totalSeconds);
      if (timeCell) timeCell.textContent = formattedTime;
      if (mobileTimeCell) mobileTimeCell.textContent = formattedTime;
      alert(data);
    })
    .catch(err => {
      console.error('Timer error:', err);
      alert('Error updating time');
    });

    delete timers[id];
    if (btn) btn.textContent = "⏱ Start";
    if (mobileBtn) mobileBtn.textContent = "⏱ Start";
  }
}


// Clear all running timers when page loads or unloads
function clearAllTimers() {
    for (const projectId in projects) {
        if (projects.hasOwnProperty(projectId)) {
            projects[projectId].forEach((task, index) => {
                if (task.running && task.timerId) {
                    clearInterval(task.timerId);
                    task.running = false;
                    task.timerId = null;
                    
                    // Update the UI to show stopped state
                    const btn = document.querySelector(`#tasks-${projectId} .task-item:nth-child(${index + 1}) .timer-section button`);
                    if (btn) {
                        btn.textContent = "⏵ Start";
                        btn.className = 'btn btn-primary btn-sm';
                    }
                }
            });
        }
    }
}

// Clear timers when page loads
document.addEventListener('DOMContentLoaded', function() {
    clearAllTimers();
});

// Clear timers when page is about to unload
window.addEventListener('beforeunload', function() {
    clearAllTimers();
});

</script>

</body>
</html>

<?php
// Function to display comments for desktop
function displayComments($taskId, $conn) {
    $commentQuery = "
      SELECT c.comment_text, u.username, c.created_at 
      FROM task_comments c
      JOIN users u ON c.user_id = u.id
      WHERE c.task_id = ?
      ORDER BY c.created_at DESC
    ";
    $stmt3 = $conn->prepare($commentQuery);
    $stmt3->bind_param("i", $taskId);
    $stmt3->execute();
    $comments = $stmt3->get_result();

    echo "<tr><td colspan='7'>";
    echo "<div class='comments-section'>";
    echo "<strong>💬 Comments:</strong><br>";
    if ($comments->num_rows > 0) {
        while ($comment = $comments->fetch_assoc()) {
            echo "<div class='comment-item'>
                    <span class='comment-author'>{$comment['username']}:</span>
                    <span class='comment-time'>({$comment['created_at']})</span><br>
                    {$comment['comment_text']}
                  </div>";
        }
    } else {
        echo "<i>No comments yet.</i>";
    }
    echo "</div>";
    echo "</td></tr>";
}

// Function to display comments for mobile
function displayMobileComments($taskId, $conn) {
    $commentQuery = "
      SELECT c.comment_text, u.username, c.created_at 
      FROM task_comments c
      JOIN users u ON c.user_id = u.id
      WHERE c.task_id = ?
      ORDER BY c.created_at DESC
    ";
    $stmt3 = $conn->prepare($commentQuery);
    $stmt3->bind_param("i", $taskId);
    $stmt3->execute();
    $comments = $stmt3->get_result();

    echo "<div class='comments-section'>";
    echo "<strong>💬 Comments:</strong><br>";
    if ($comments->num_rows > 0) {
        while ($comment = $comments->fetch_assoc()) {
            echo "<div class='comment-item'>
                    <span class='comment-author'>{$comment['username']}:</span>
                    <span class='comment-time'>({$comment['created_at']})</span><br>
                    {$comment['comment_text']}
                  </div>";
        }
    } else {
        echo "<i>No comments yet.</i>";
    }
    echo "</div>";
}
?>