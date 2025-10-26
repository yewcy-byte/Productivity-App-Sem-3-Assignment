<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: index.html");
    exit;
}
include 'topbar.php';
include 'db_connect.php'; 


// Display success/error messages
if (isset($_GET['success'])) {
    echo '<div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 5px; margin: 10px 0; text-align: center;">
            ✅ Goal added successfully!
          </div>';
}
if (isset($_GET['error'])) {
    echo '<div style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 5px; margin: 10px 0; text-align: center;">
            ❌ Error adding goal. Please try again.
          </div>';
}


echo "<script>
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Initial progress calculation...');
        // Wait a bit for DOM to fully render
        setTimeout(() => {
            updateProgress('short');
            updateProgress('long');
        }, 100);
    });
</script>";

$user_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Goals - Productivity App</title>
    <style>
        /* Mobile First Approach */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: Arial, sans-serif;
            padding: 15px;
            background-color: #f5f5f5;
            font-size: 14px;
            line-height: 1.4;
        }

        h1 {
            color: #333;
            margin: 15px 0;
            text-align: center;
            font-size: 1.5rem;
        }

        /* Form Styles */
        .form-container {
            background: #fff;
            margin: 15px auto;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 800px;
        }

        .form-group {
            margin-bottom: 20px;
            width: 100%;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
            font-size: 14px;
        }

        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        input:focus, textarea:focus, select:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
        }

        textarea {
            height: 100px;
            resize: vertical;
            min-height: 80px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            display: inline-block;
            text-decoration: none;
        }

        .btn-primary {
            background: #00b737;
            color: white;
            width: 100%;
        }

        .btn-primary:hover {
            background: #009a2f;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            padding: 8px 15px;
            font-size: 12px;
        }

        .btn-secondary:hover {
            background: #545b62;
        }

        /* Reminder Styles */
        .reminder-container {
            margin: 10px 0;
        }

        .reminder-input-group {
            display: flex;
            gap: 10px;
            margin-bottom: 8px;
            align-items: center;
        }

        .reminder-input-group input {
            flex: 1;
            margin: 0;
        }

        /* Card Styles */
        .card {
            background: #fff;
            margin: 20px auto;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 800px;
        }

        .card h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.3rem;
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 2px solid #007bff;
        }

        /* Progress Bar */
        .progress-container {
            margin: 20px 0;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 12px;
            color: #666;
        }

        .progress-bar {
            width: 100%;
            height: 25px;
            background: #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #ccc;
        }

        .progress {
            height: 100%;
            background: linear-gradient(45deg, #28a745, #20c997);
            text-align: center;
            color: white;
            line-height: 25px;
            font-weight: bold;
            font-size: 12px;
            transition: width 0.5s ease;
        }

        /* Table Styles */
        .table-container {
            width: 100%;
            overflow-x: auto;
            margin-top: 15px;
            -webkit-overflow-scrolling: touch;
        }

        .goal-table {
            width: 100%;
            min-width: 600px;
            border-collapse: collapse;
            border: 2px solid #007bff;
            border-radius: 8px;
            overflow: hidden;
        }

        .goal-table th {
            background-color: #007bff;
            color: white;
            padding: 12px 10px;
            text-align: left;
            font-weight: bold;
            font-size: 12px;
        }

        .goal-table td {
            padding: 12px 10px;
            text-align: left;
            border: 1px solid #ddd;
            background-color: white;
            font-size: 12px;
        }

        .goal-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        .goal-table tr:hover {
            background-color: #e9ecef;
        }

        /* Status Badges */
        .status-completed {
            color: #28a745;
            font-weight: bold;
        }

        .status-pending {
            color: #ffc107;
            font-weight: bold;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            margin: 0;
        }

        .delete-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 6px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 11px;
            transition: background 0.3s;
            white-space: nowrap;
        }

        .delete-btn:hover {
            background: #c82333;
        }

        /* Card View for Mobile */
        .goals-grid {
            display: none;
            grid-template-columns: 1fr;
            gap: 15px;
            margin-top: 15px;
        }

        .goal-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-left: 4px solid #007bff;
        }

        .goal-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .goal-description {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            line-height: 1.4;
        }

        .goal-details {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
            margin: 10px 0;
            font-size: 12px;
        }

        .goal-detail {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
        }

        .detail-label {
            color: #666;
            font-weight: 600;
        }

        .detail-value {
            color: #333;
            text-align: right;
        }

        .goal-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }

        .goal-actions .checkbox-container {
            flex: 1;
        }

        .goal-actions .delete-btn {
            flex: 1;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 30px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Tablet Styles */
        @media (min-width: 768px) {
            body {
                padding: 20px;
                font-size: 15px;
            }
            
            h1 {
                font-size: 2rem;
                margin: 20px 0;
            }
            
            .form-container, .card {
                padding: 25px;
            }
            
            .card h2 {
                font-size: 1.5rem;
            }
            
            .form-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 20px;
            }
            
            .form-group-full {
                grid-column: 1 / -1;
            }
            
            .btn-primary {
                width: auto;
                padding: 15px 30px;
            }
            
            .goal-table {
                min-width: 700px;
            }
            
            .goal-table th,
            .goal-table td {
                font-size: 13px;
                padding: 12px 15px;
            }
            
            .goals-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .goal-details {
                grid-template-columns: 1fr 1fr;
            }
        }

        /* Desktop Styles */
        @media (min-width: 1024px) {
            .form-container, .card {
                padding: 30px;
            }
            
            .goal-table {
                min-width: 800px;
            }
            
            .goal-table th,
            .goal-table td {
                font-size: 14px;
            }
        }

        /* Small Mobile Adjustments */
        @media (max-width: 767px) {
            .table-container {
                display: none;
            }
            
            .goals-grid {
                display: grid;
            }
            
            body {
                padding: 10px;
                font-size: 13px;
            }
            
            .form-container, .card {
                padding: 15px;
                margin: 10px auto;
            }
            
            .card h2 {
                font-size: 1.2rem;
            }
            
            input, textarea, select {
                padding: 10px;
                font-size: 13px;
            }
            
            .progress-bar {
                height: 20px;
            }
            
            .progress {
                font-size: 11px;
                line-height: 20px;
            }
            
            .goal-actions {
                flex-direction: column;
            }
        }

        /* Very Small Screens */
        @media (max-width: 480px) {
            .goals-grid {
                grid-template-columns: 1fr;
            }
            
            .goal-details {
                grid-template-columns: 1fr;
            }
            
            .reminder-input-group {
                flex-direction: column;
                gap: 5px;
            }
            
            .reminder-input-group input {
                width: 100%;
            }
        }

        /* Animation for new elements */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .goal-card, .form-container, .card {
            animation: fadeIn 0.3s ease-out;
        }
    </style>
</head>
<body>

<h1>🎯 Set Your Goals</h1>

<div class="form-container">
    <form action="add_goal.php" method="POST">
        <div class="form-group form-group-full">
            <label for="description">Goal Description:</label>
            <textarea name="description" id="description" required placeholder="Describe your goal..."></textarea>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="type">Goal Type:</label>
                <select name="type" id="type" required>
                    <option value="short">Short-Term</option>
                    <option value="long">Long-Term</option>
                </select>
            </div>

            <div class="form-group">
                <label for="due_date">Due Date:</label>
                <input type="date" name="due_date" id="due_date" required>
            </div>

            <div class="form-group">
                <label for="due_time">Due Time:</label>
                <input type="time" name="due_time" id="due_time" required>
            </div>
        </div>

        <div class="form-group form-group-full">
            <label>Reminders (seconds):</label>
            <div id="reminder-container" class="reminder-container">
                <div class="reminder-input-group">
                    <input type="number" name="reminder_seconds[]" min="0" value="5" placeholder="Seconds until reminder">
                    <button type="button" class="btn btn-secondary" id="addReminder">➕ Add</button>
                </div>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="related_task">Link to Task (optional):</label>
                <select name="related_task" id="related_task">
                    <option value="">-- None --</option>
                    <?php
                    $user_id = $_SESSION['user_id'];
                    $sql = "SELECT t.task_id, t.task_name 
                            FROM tasks t
                            JOIN projects p ON t.project_id = p.id
                            WHERE p.user_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    while($row = $result->fetch_assoc()){
                        echo "<option value='{$row['task_id']}'>{$row['task_name']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="related_project">Link to Project (optional):</label>
                <select name="related_project" id="related_project">
                    <option value="">-- None --</option>
                    <?php
                    $projects = $conn->query("SELECT id, project_name FROM projects WHERE user_id = $user_id");
                    while ($row = $projects->fetch_assoc()) {
                        echo "<option value='".$row['id']."'>".$row['project_name']."</option>";
                    }
                    ?>
                </select>
            </div>
        </div>

        <div class="form-group form-group-full" style="text-align: center; margin-top: 25px;">
            <button type="submit" class="btn btn-primary">➕ Add Goal</button>
        </div>
    </form>
</div>

<!-- Short-Term Goals -->
<div class="card">
    <h2>📋 Short-Term Goals</h2>
    <div class="progress-container">
        <div class="progress-label">
            <span>Progress</span>
            <span id="shortProgressText">0%</span>
        </div>
        <div class="progress-bar">
            <div id="shortProgress" class="progress" style="width: 0%">0%</div>
        </div>
    </div>

    <!-- Table View (Desktop/Tablet) -->
    <div class="table-container">
        <table id="shortGoals" class="goal-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Due Date & Time</th>
                    <th>Status</th>
                    <th>Actions</th>
                    <th>Linked Task/Project</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $user_id = $_SESSION['user_id'];
                displayGoals($conn, $user_id, 'short');
                ?>
            </tbody>
        </table>
    </div>

    <!-- Card View (Mobile) -->
    <div id="shortGoalsGrid" class="goals-grid">
        <?php displayGoalCards($conn, $user_id, 'short'); ?>
    </div>
</div>

<!-- Long-Term Goals -->
<div class="card">
    <h2>🎯 Long-Term Goals</h2>
    <div class="progress-container">
        <div class="progress-label">
            <span>Progress</span>
            <span id="longProgressText">0%</span>
        </div>
        <div class="progress-bar">
            <div id="longProgress" class="progress" style="width: 0%">0%</div>
        </div>
    </div>

    <!-- Table View (Desktop/Tablet) -->
    <div class="table-container">
        <table id="longGoals" class="goal-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Due Date & Time</th>
                    <th>Status</th>
                    <th>Actions</th>
                    <th>Linked Task/Project</th>
                </tr>
            </thead>
            <tbody>
                <?php
                displayGoals($conn, $user_id, 'long');
                ?>
            </tbody>
        </table>
    </div>

    <!-- Card View (Mobile) -->
    <div id="longGoalsGrid" class="goals-grid">
        <?php displayGoalCards($conn, $user_id, 'long'); ?>
    </div>
</div>

<?php

function displayGoals($conn, $user_id, $type) {
    $sql = "SELECT * FROM goals WHERE type=? AND user_id=? ORDER BY due_date, due_time";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $type, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $completed = 0; 
    $total = $result->num_rows;
    
    if ($total > 0) {
        while($row = $result->fetch_assoc()){
            $checked = $row['status'] == "completed" ? "checked" : "";
            $status_class = $row['status'] == "completed" ? "status-completed" : "status-pending";
            $linkInfo = getLinkInfo($conn, $row);
            
            echo "<tr>
                    <td>{$row['description']}</td>
                    <td>{$row['due_date']} {$row['due_time']}</td>
                    <td class='{$status_class}'>{$row['status']}</td>
                    <td class='action-buttons'>
                        <div class='checkbox-container'>
                            <input type='checkbox' onclick='completeGoal({$row['goal_id']}, this, \"{$type}\")' {$checked}>
                            <span>Done</span>
                        </div>
<button class='delete-btn' onclick='deleteGoal({$row['goal_id']}, \"{$type}\", event)'>🗑 Delete</button>                    </td>
                    <td>{$linkInfo}</td>
                  </tr>";
            
            if ($row['status'] === 'completed') $completed++;
        }
        
        $percent = $total > 0 ? round(($completed/$total)*100) : 0;
        echo "<script>
                console.log('PHP Progress for {$type}: {$completed}/{$total} = {$percent}%');
                document.getElementById('{$type}Progress').style.width = '{$percent}%';
                document.getElementById('{$type}Progress').innerText = '{$percent}%';
                document.getElementById('{$type}ProgressText').innerText = '{$percent}%';
              </script>";
    } else {
        echo "<tr><td colspan='5' class='empty-state'>
                <div>📝</div>
                <div>No {$type}-term goals found. Add your first goal above!</div>
              </td></tr>";
        echo "<script>
                document.getElementById('{$type}Progress').style.width = '0%';
                document.getElementById('{$type}Progress').innerText = '0%';
                document.getElementById('{$type}ProgressText').innerText = '0%';
              </script>";
    }
}

function displayGoalCards($conn, $user_id, $type) {
    $sql = "SELECT * FROM goals WHERE type=? AND user_id=? ORDER BY due_date, due_time";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $type, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()){
            $checked = $row['status'] == "completed" ? "checked" : "";
            $status_class = $row['status'] == "completed" ? "status-completed" : "status-pending";
            $linkInfo = getLinkInfo($conn, $row);
            
            echo "<div class='goal-card'>
                    <div class='goal-header'>
                        <span class='{$status_class}'>{$row['status']}</span>
                    </div>
                    <div class='goal-description'>{$row['description']}</div>
                    <div class='goal-details'>
                        <div class='goal-detail'>
                            <span class='detail-label'>Due:</span>
                            <span class='detail-value'>{$row['due_date']} {$row['due_time']}</span>
                        </div>
                        " . ($linkInfo ? "<div class='goal-detail'>
                            <span class='detail-label'>Linked to:</span>
                            <span class='detail-value'>{$linkInfo}</span>
                        </div>" : "") . "
                    </div>
                    <div class='goal-actions'>
                        <div class='checkbox-container'>
                            <input type='checkbox' onclick='completeGoal({$row['goal_id']}, this, \"{$type}\")' {$checked}>
                            <span>Mark Done</span>
                        </div>
<button class='delete-btn' onclick='deleteGoal({$row['goal_id']}, \"{$type}\", event)'>🗑 Delete</button>
        </div>
                  </div>";
        }
    } else {
        echo "<div class='empty-state'>
                <div>📝</div>
                <div>No {$type}-term goals found. Add your first goal above!</div>
              </div>";
    }
}




// Function to get linked task/project information
function getLinkInfo($conn, $row) {
    $linkInfo = "";
    if (!empty($row['related_task'])) {
        $task_sql = "SELECT task_name FROM tasks WHERE task_id=?";
        $task_stmt = $conn->prepare($task_sql);
        $task_stmt->bind_param("i", $row['related_task']);
        $task_stmt->execute();
        $task_result = $task_stmt->get_result();
        if ($task_result->num_rows > 0) {
            $task = $task_result->fetch_assoc();
            $linkInfo .= "📋 " . $task['task_name'];
        }
    }
    
    if (!empty($row['related_project'])) {
        $project_sql = "SELECT project_name FROM projects WHERE id=?";
        $project_stmt = $conn->prepare($project_sql);
        $project_stmt->bind_param("i", $row['related_project']);
        $project_stmt->execute();
        $project_result = $project_stmt->get_result();
        if ($project_result->num_rows > 0) {
            $project = $project_result->fetch_assoc();
            if ($linkInfo) $linkInfo .= " | ";
            $linkInfo .= "📁 " . $project['project_name'];
        }
    }
    
    return $linkInfo;
}
?>

<script>
// Multiple reminders functionality
const addBtn = document.getElementById('addReminder');
const container = document.getElementById('reminder-container');

addBtn.addEventListener('click', () => {
    const newGroup = document.createElement('div');
    newGroup.className = 'reminder-input-group';
    
    const newInput = document.createElement('input');
    newInput.type = 'number';
    newInput.name = 'reminder_seconds[]';
    newInput.min = '0';
    newInput.value = '5';
    newInput.placeholder = 'Seconds until reminder';
    
    const removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.className = 'btn btn-secondary';
    removeBtn.textContent = '❌ Remove';
    
    removeBtn.addEventListener('click', function() {
        container.removeChild(newGroup);
    });
    
    newGroup.appendChild(newInput);
    newGroup.appendChild(removeBtn);
    container.appendChild(newGroup);
});


// Store multiple reminders in localStorage before form submission with goal context
document.querySelector('form').addEventListener('submit', function(e) {
    const reminderInputs = document.querySelectorAll('input[name="reminder_seconds[]"]');
    const reminders = [];
    
    reminderInputs.forEach(input => {
        const seconds = parseInt(input.value);
        if (!isNaN(seconds) && seconds > 0) {
            const reminderTime = Date.now() + (seconds * 1000);
            // Store reminder with timestamp only (we'll clear all when any goal is deleted)
            reminders.push(reminderTime);
        }
    });
    
    if (reminders.length > 0) {
        localStorage.setItem('goalReminders', JSON.stringify(reminders));
        console.log('Stored reminders for new goal:', reminders);
    }
});

// Check for reminders when page loads
document.addEventListener('DOMContentLoaded', function() {
    checkStoredReminders();
});

function checkStoredReminders() {
    const storedReminders = localStorage.getItem('goalReminders');
    
    if (storedReminders) {
        const reminders = JSON.parse(storedReminders);
        const now = Date.now();
        const remainingReminders = [];
        
        reminders.forEach(reminderTime => {
            if (now >= reminderTime) {
                showReminder();
            } else {
                const timeUntilReminder = reminderTime - now;
                setTimeout(showReminder, timeUntilReminder);
                remainingReminders.push(reminderTime);
            }
        });
        
        if (remainingReminders.length > 0) {
            localStorage.setItem('goalReminders', JSON.stringify(remainingReminders));
        } else {
            localStorage.removeItem('goalReminders');
        }
    }
}

function playReminderSound() {
    // Simple beep sound using Web Audio API
    try {
        const context = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = context.createOscillator();
        const gainNode = context.createGain();
        
        oscillator.connect(gainNode);
        gainNode.connect(context.destination);
        
        oscillator.frequency.value = 800;
        oscillator.type = 'sine';
        
        gainNode.gain.setValueAtTime(0.3, context.currentTime);
        gainNode.gain.exponentialRampToValueAtTime(0.01, context.currentTime + 1);
        
        oscillator.start(context.currentTime);
        oscillator.stop(context.currentTime + 1);
    } catch (e) {
        console.log('Audio not supported');
    }
}

function showReminder() {
    // Check if there are any goals left before showing reminder
    const shortGoalsExist = document.querySelectorAll('#shortGoals tbody tr:not(.empty-state)').length > 0 || 
                           document.querySelectorAll('#shortGoalsGrid .goal-card').length > 0;
    const longGoalsExist = document.querySelectorAll('#longGoals tbody tr:not(.empty-state)').length > 0 || 
                          document.querySelectorAll('#longGoalsGrid .goal-card').length > 0;
    
    // If no goals exist at all, don't show reminder
    if (!shortGoalsExist && !longGoalsExist) {
        console.log('No goals found, cancelling reminder');
        localStorage.removeItem('goalReminders');
        clearAllReminderTimeouts();
        return;
    }
    
    playReminderSound();
    
    // Create a custom notification
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #007bff;
        color: white;
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        z-index: 10000;
        animation: slideIn 0.3s ease-out;
    `;
    notification.innerHTML = '⏰ <strong>Goal Reminder!</strong><br>You have a goal due soon!';
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 5000);
}


function completeGoal(goalId, checkbox, type) {
    let status = checkbox.checked ? "completed" : "pending";

    fetch("update_goal_status.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "goal_id=" + goalId + "&status=" + status
    })
    .then(res => res.text())
    .then(data => {
        console.log("Update response:", data);
        
        // Update status in both table and card views
        const statusElement = checkbox.closest('tr') ? 
            checkbox.closest('tr').querySelector('td:nth-child(3)') :
            checkbox.closest('.goal-card').querySelector('.goal-header span');
        
        if (statusElement) {
            statusElement.textContent = status;
            statusElement.className = status === 'completed' ? 'status-completed' : 'status-pending';
        }
        
        // Update the corresponding checkbox in the other view
        updateOtherViewCheckbox(goalId, checkbox.checked, type);
        
        // Force update progress with a small delay to ensure DOM is updated
        setTimeout(() => {
            updateProgress(type);
        }, 100);
    })
    .catch(error => {
        console.error('Error:', error);
        // Revert checkbox if there was an error
        checkbox.checked = !checkbox.checked;
    });
}

// Helper function to sync checkboxes between table and grid views
function updateOtherViewCheckbox(goalId, checked, type) {
    const tableId = type === 'short' ? 'shortGoals' : 'longGoals';
    const gridId = type === 'short' ? 'shortGoalsGrid' : 'longGoalsGrid';
    
    // Find and update the corresponding checkbox in the other view
    const tableCheckbox = document.querySelector(`#${tableId} input[onclick*=\"${goalId}\"]`);
    const gridCheckbox = document.querySelector(`#${gridId} input[onclick*=\"${goalId}\"]`);
    
    if (tableCheckbox && tableCheckbox.checked !== checked) {
        tableCheckbox.checked = checked;
    }
    if (gridCheckbox && gridCheckbox.checked !== checked) {
        gridCheckbox.checked = checked;
    }
}


function deleteGoal(goalId, type, event) {
    if (!confirm('Are you sure you want to delete this goal?')) {
        return;
    }

    console.log('Deleting goal ID:', goalId, 'Type:', type);

        removeGoalReminders(goalId);


    fetch("delete_goal.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "goal_id=" + goalId
    })
    .then(res => res.text())
    .then(data => {
        if (data.trim() === 'success') {
            // Simply reload the page to refresh everything
            location.reload();
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        location.reload(); // Reload even on error to ensure sync
    });
}


// Function to remove reminders for deleted goals
function removeGoalReminders(goalId) {
    // Get current reminders from localStorage
    const storedReminders = localStorage.getItem('goalReminders');
    
    if (storedReminders) {
        const reminders = JSON.parse(storedReminders);
        
        // Filter out reminders that might be associated with this goal
        // Since we don't store goalId with reminders, we'll clear all reminders
        // when a goal is deleted to be safe
        localStorage.removeItem('goalReminders');
        console.log('Cleared all goal reminders after deletion');
        
        // Also clear any pending timeouts
        clearAllReminderTimeouts();
    }
}

// Function to clear all pending reminder timeouts
let reminderTimeouts = [];

function clearAllReminderTimeouts() {
    reminderTimeouts.forEach(timeoutId => {
        clearTimeout(timeoutId);
    });
    reminderTimeouts = [];
    console.log('Cleared all reminder timeouts');
}

// Update the checkStoredReminders function to track timeouts
// Update the checkStoredReminders function to track timeouts
function checkStoredReminders() {
    const storedReminders = localStorage.getItem('goalReminders');
    
    if (storedReminders) {
        const reminders = JSON.parse(storedReminders);
        const now = Date.now();
        const remainingReminders = [];
        
        reminders.forEach(reminderTime => {
            if (now >= reminderTime) {
                showReminder();
            } else {
                const timeUntilReminder = reminderTime - now;
                const timeoutId = setTimeout(showReminder, timeUntilReminder);
                reminderTimeouts.push(timeoutId);
                remainingReminders.push(reminderTime);
            }
        });
        
        if (remainingReminders.length > 0) {
            localStorage.setItem('goalReminders', JSON.stringify(remainingReminders));
        } else {
            localStorage.removeItem('goalReminders');
        }
    }
}


function updateProgress(type) {
    console.log(`=== Updating progress for ${type} ===`);
    
    const tableId = type === 'short' ? 'shortGoals' : 'longGoals';
    const gridId = type === 'short' ? 'shortGoalsGrid' : 'longGoalsGrid';
    
    // Get all actual goal rows/cards (excluding empty state)
    const tableRows = document.querySelectorAll(`#${tableId} tbody tr:not(.empty-state)`);
    const gridCards = document.querySelectorAll(`#${gridId} .goal-card:not(.empty-state)`);
    
    // Use whichever view has content
    let total = tableRows.length > 0 ? tableRows.length : gridCards.length;
    let completed = 0;
    
    if (tableRows.length > 0) {
        // Count completed goals in table view
        tableRows.forEach(row => {
            const checkbox = row.querySelector('input[type="checkbox"]');
            if (checkbox && checkbox.checked) completed++;
        });
    } else if (gridCards.length > 0) {
        // Count completed goals in grid view
        gridCards.forEach(card => {
            const checkbox = card.querySelector('input[type="checkbox"]');
            if (checkbox && checkbox.checked) completed++;
        });
    }
    
    const percent = total > 0 ? Math.round((completed/total)*100) : 0;
    const bar = document.getElementById(`${type}Progress`);
    const text = document.getElementById(`${type}ProgressText`);
    
    console.log(`Progress calculation - Completed: ${completed}/${total} = ${percent}%`);
    
    if (bar) {
        bar.style.width = percent + '%';
        bar.innerText = percent + '%';
        console.log(`Progress bar updated to: ${percent}%`);
    }
    if (text) {
        text.innerText = percent + '%';
        console.log(`Progress text updated to: ${percent}%`);
    }
    
    // Force a re-render of the progress bar
    if (bar) {
        bar.style.display = 'none';
        bar.offsetHeight; // Trigger reflow
        bar.style.display = 'block';
    }
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    const bgColor = type === 'success' ? '#28a745' : '#dc3545';
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${bgColor};
        color: white;
        padding: 12px 20px;
        border-radius: 6px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        z-index: 10000;
        animation: slideIn 0.3s ease-out;
    `;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease-in';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(style);
</script>

</body>
</html>