<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: index.html");
    exit;
}
include 'topbar.php';
include 'db_connect.php'; 

$user_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projects - Productivity App</title>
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
            margin-bottom: 15px;
            width: 100%;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
            font-size: 14px;
        }

        input[type="text"],
        input[type="date"],
        input[type="number"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        input:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
        }

        .btn {
            padding: 12px 20px;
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
            background: #007bff;
            color: white;
            width: 100%;
        }

        .btn-primary:hover {
            background: #0056b3;
            transform: translateY(-2px);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-warning {
            background: #ffc107;
            color: black;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-sm {
            padding: 8px 12px;
            font-size: 12px;
        }

        /* Project Styles */
        .projects-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .project {
            background: white;
            border-radius: 12px;
            margin: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .project.completed {
            border-left: 4px solid #28a745;
            background: linear-gradient(135deg, #f8fff9, #e8f5e8);
        }

        .project-header {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
            cursor: pointer;
            position: relative;
        }

        .project-id-banner {
            position: absolute;
            top: 10px;
            right: 10px;
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: bold;
        }

        .project.completed .project-id-banner {
            background: linear-gradient(135deg, #28a745, #1e7e34);
        }

        .project-title-container {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }

        .expand-arrow {
            font-size: 1.2em;
            color: #6c757d;
            transition: transform 0.3s ease;
            min-width: 20px;
        }

        .expand-arrow.expanded {
            transform: rotate(180deg);
            color: #007bff;
        }

        .project-title {
            font-size: 1.2em;
            font-weight: bold;
            color: #333;
            flex: 1;
            margin: 0;
        }

        .project-deadline {
            color: #666;
            font-size: 0.9em;
            padding: 6px 10px;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 3px solid #6c757d;
            margin-left: 30px;
        }

        .project-deadline.overdue {
            color: #dc3545;
            font-weight: bold;
            background: #f8d7da;
            border-left-color: #dc3545;
        }

        .project-actions {
            display: flex;
            gap: 8px;
            margin-top: 12px;
            flex-wrap: wrap;
        }

        .project-actions .btn {
            flex: 1;
            min-width: 120px;
            padding: 8px 12px;
            font-size: 12px;
        }

        /* Project Content */
        .project-content {
            padding: 0 15px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .project-content.expanded {
            padding: 15px;
            max-height: 2000px;
        }

       
        .task-form {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .task-form .form-group {
            margin-bottom: 10px;
            
        }

        .reminder-section {
            background: #fff3cd;
            padding: 10px;
            border-radius: 6px;
            margin: 10px 0;
            border: 1px solid #ffeaa7;
        }

        .reminder-input-group {
            display: flex;
            gap: 8px;
            align-items: center;
            margin-top: 8px;
        }

        .reminder-input-group input {
            flex: 1;
            margin: 0;
        }

        /* Task List */
        .tasks-list {
            margin-top: 15px;
        }

        .task-item {
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }

        .task-item.pinned {
            border-left: 4px solid #ffc107;
            background: #fffbf0;
        }

        .task-item.done-row {
            border-left: 4px solid #28a745;
            background: #f8fff9;
            opacity: 0.8;
        }

        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }

        .task-name {
            font-weight: 600;
            color: #333;
            flex: 1;
            margin-right: 10px;
        }

        .task-name.done {
            text-decoration: line-through;
            color: #6c757d;
        }

        .task-details {
            display: grid;
            grid-template-columns: 1fr;
            gap: 6px;
            margin: 8px 0;
            font-size: 12px;
        }

        .task-detail {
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

        .task-actions {
            display: flex;
            gap: 6px;
            margin-top: 10px;
            flex-wrap: wrap;
        }

        .task-actions .btn {
            flex: 1;
            min-width: 60px;
            padding: 6px 8px;
            font-size: 11px;
        }

        .timer-section {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 6px;
        }

        .timer-display {
            font-family: monospace;
            font-weight: bold;
            font-size: 14px;
            color: #007bff;
        }

        .timer-display.done {
            color: #28a745;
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
            
            .form-container {
                padding: 25px;
            }
            
            .project-header {
                padding: 20px;
            }
            
            .project-title {
                font-size: 1.4em;
            }
            
            .project-actions {
                flex-wrap: nowrap;
            }
            
            .project-actions .btn {
                flex: none;
                min-width: 150px;
            }
            
            .task-form {
                display: grid;
                grid-template-columns: 1fr 1fr auto;
                gap: 10px;
                align-items: end;
            }
            
            .task-form .form-group {
                margin-bottom: 0;
            }
            
            .reminder-section {
                grid-column: 1 / -1;
            }
            
            .task-details {
                grid-template-columns: 1fr 1fr;
            }
            
            .task-actions {
                flex-wrap: nowrap;
            }
        }

        /* Desktop Styles */
        @media (min-width: 1024px) {
            .form-container, .projects-container {
                max-width: 900px;
            }
            
            .project-content.expanded {
                padding: 20px;
            }
        }

        /* Small Mobile Adjustments */
        @media (max-width: 480px) {
            body {
                padding: 10px;
                font-size: 13px;
            }
            
            .form-container {
                padding: 15px;
                margin: 10px auto;
            }
            
            .project-header {
                padding: 12px;
            }
            
            .project-id-banner {
                position: static;
                display: inline-block;
                margin-bottom: 8px;
            }
            
            .project-title-container {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
            
            .project-deadline {
                margin-left: 0;
            }
            
            .project-actions {
                flex-direction: column;
            }
            
            .project-actions .btn {
                width: 100%;
            }
            
            .task-form {
                display: block;
            }
            
            .task-actions {
                flex-direction: column;
            }
            
            .timer-section {
                flex-direction: column;
                align-items: stretch;
            }
        }

        /* Animation for expand/collapse */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .project-content.expanded {
            animation: fadeIn 0.3s ease-out;
        }

        /* Status badges */
        .status-badge {
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-done { background: #d4edda; color: #155724; }
        .status-assigned { background: #cce7ff; color: #004085; }
    </style>
</head>
<body>

<h1>📁 Create New Project</h1>

<div class="form-container">
    <div class="form-group">
        <label for="Project">Project Name:</label>
        <input id="Project" type="text" placeholder="Enter project name">
    </div>
    
    <div class="form-group">
        <label for="Deadline">Deadline:</label>
        <input id="Deadline" type="date">
    </div>
    
    <button class="btn btn-primary" onclick="addproject()">➕ Add Project</button>
</div>

<div id="projectList" class="projects-container"></div>

<script>
    let projects = {};
    let projectStatus = {};

    window.onload = function () {
        fetch("get_projects.php")
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    data.projects.forEach(p => {
                        renderProjectFromDB(p.id, p.project_name, p.deadline, p.status);
                    });
                } else {
                    console.error("❌ Could not load projects:", data.message);
                }
            })
            .catch(err => console.error("❌ Fetch Error:", err));
    };

    function renderProjectFromDB(id, name, deadline, status) {
        projects[id] = [];
        const projectStatusValue = (status === 'completed') ? 'completed' : 'active';
        projectStatus[id] = projectStatusValue === 'completed';

        const currentDate = new Date().toISOString().split('T')[0];
        const isOverdue = deadline && deadline < currentDate && projectStatusValue !== 'completed';

        let projectDiv = document.createElement("div");
        projectDiv.className = "project";
        projectDiv.id = `project-${id}`;
        
        if (projectStatusValue === 'completed') {
            projectDiv.classList.add('completed');
        }

        projectDiv.innerHTML = `
            <div class="project-header" onclick="toggleProject(${id})">
                <div class="project-id-banner">PROJECT #${id}</div>
                <div class="project-title-container">
                    <div class="expand-arrow" id="arrow-${id}">▼</div>
                    <h2 class="project-title">${name}</h2>
                </div>
                <div class="project-deadline ${isOverdue ? 'overdue' : ''}">
                    ${deadline ? `📅 Due: ${formatDate(deadline)} ${isOverdue ? '⏰ OVERDUE' : ''}` : '📅 No deadline set'}
                </div>
                <div class="project-actions">
                    <button class="btn btn-success btn-sm" onclick="event.stopPropagation(); toggleProjectDone(${id})">
                        ${projectStatusValue === 'completed' ? '↶ Mark Incomplete' : '✅ Mark Complete'}
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="event.stopPropagation(); deleteProject(${id})">🗑 Delete</button>
                </div>
            </div>
            <div id="content-${id}" class="project-content">
                <div class="task-form">
                    <div class="form-group">
                        <input id="task-${id}" placeholder="Task name" type="text">
                    </div>
                    <div class="form-group">
                        <label>Deadline:</label>
                        <input id="deadline-${id}" type="date">
                    </div>
                    <button class="btn btn-primary btn-sm" onclick="addTask(${id})">Add Task</button>
                    
                    <div class="reminder-section">
                        <strong>⏰ Set Reminder</strong>
                        <div class="reminder-input-group">
                            <input type="number" id="reminder-seconds-${id}" value="5" min="1" max="3600" placeholder="Seconds">
                            <span>sec</span>
                            <button class="btn btn-warning btn-sm" onclick="setReminder(${id})">Set</button>
                        </div>
                    </div>
                </div>
                
                <div id="tasks-${id}" class="tasks-list">
                    <!-- Tasks will be rendered here -->
                </div>
            </div>
        `;

        document.getElementById("projectList").appendChild(projectDiv);

        fetch(`get_tasks.php?project_id=${id}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    projects[id] = data.tasks.map(t => ({
                        id: t.id,
                        name: t.task_name,
                        deadline: t.deadline || "No deadline",
                        done: t.done == 1,
                        pinned: t.pinned == 1,
                        time: parseInt(t.time_spent) || 0,
                        timerId: null,
                        running: false,
                        assigned_users: t.assigned_users || "",
                        status: t.status
                    }));
                    renderTasks(id);
                }
            })
            .catch(err => console.error(err));
    }

    function renderTasks(projectId) {
        let container = document.getElementById(`tasks-${projectId}`);
        container.innerHTML = "";

        if (projects[projectId].length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div>📝</div>
                    <div>No tasks yet. Add your first task above!</div>
                </div>
            `;
            return;
        }

        let tasks = projects[projectId].map((t, idx) => ({ ...t, originalIndex: idx }));
        tasks.sort((a, b) => b.pinned - a.pinned);

        tasks.forEach((t) => {
            const isShared = t.assigned_users && t.assigned_users !== "";
            let statusDisplay = "";
            let statusClass = "";
            
            if (isShared) {
                statusDisplay = `Assigned to: ${t.assigned_users}`;
                statusClass = "status-assigned";
            } else if (t.done) {
                statusDisplay = 'Done';
                statusClass = "status-done";
            } else {
                statusDisplay = t.status || 'Pending';
                statusClass = "status-pending";
            }

            let taskDiv = document.createElement("div");
            taskDiv.className = `task-item ${t.pinned ? 'pinned' : ''} ${t.done ? 'done-row' : ''}`;
            taskDiv.innerHTML = `
                <div class="task-header">
                    <div class="task-name ${t.done ? 'done' : ''}">${t.name}</div>
                    <span class="status-badge ${statusClass}">${statusDisplay}</span>
                </div>
                
                <div class="task-details">
                    <div class="task-detail">
                        <span class="detail-label">Deadline:</span>
                        <span class="detail-value">${t.deadline}</span>
                    </div>
                    <div class="task-detail">
                        <span class="detail-label">Time Spent:</span>
                        <span class="detail-value timer-display ${t.done ? 'done' : ''}">${formatTime(t.time)}</span>
                    </div>
                </div>
                
                <div class="task-actions">
                    <button class="btn ${t.done ? 'btn-secondary' : 'btn-success'} btn-sm" onclick="toggleDone(${projectId},${t.originalIndex})">
                        ${t.done ? '↶ Undo' : '✓ Done'}
                    </button>
                    <button class="btn btn-warning btn-sm" onclick="togglePin(${projectId},${t.originalIndex})">
                        ${t.pinned ? '📌 Unpin' : '📌 Pin'}
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="shareTask(${projectId},${t.originalIndex})">
                        👥 Share
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="deleteTask(${projectId},${t.originalIndex})">
                        🗑 Delete
                    </button>
                </div>
                
                <div class="timer-section">
                    
                    <button class="btn ${t.running ? 'btn-danger' : 'btn-primary'} btn-sm" onclick="toggleTimer(${projectId},${t.originalIndex})">
                        ${t.running ? "⏹ Stop" : "⏵ Start"}
                    </button>
                </div>
            `;
            container.appendChild(taskDiv);
        });
    }

    // Reminder function
    function setReminder(projectId) {
        const seconds = parseInt(document.getElementById(`reminder-seconds-${projectId}`).value);
        
        if (isNaN(seconds) || seconds <= 0) {
            alert("Please enter a valid number of seconds");
            return;
        }
        
        alert(`Reminder set! You'll get an alert in ${seconds} seconds.`);
        
        setTimeout(() => {
            playReminderSound();
            alert("⏰ Reminder: Check your tasks!");
        }, seconds * 1000);
    }

    function playReminderSound() {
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
        } catch (error) {
            console.log("Audio not supported:", error);
        }
    }

    function formatDate(dateString) {
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return new Date(dateString).toLocaleDateString(undefined, options);
    }

    function addproject() {
        let name = document.getElementById("Project").value;
        let deadline = document.getElementById("Deadline").value;
        if (!name) return;

        fetch("add_project.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ project_name: name, deadline: deadline })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                renderProjectFromDB(data.id, name, deadline, 'active');
                document.getElementById("Project").value = "";
                document.getElementById("Deadline").value = "";
            } else {
                console.error("❌ DB Error:", data.message);
            }
        })
        .catch(err => console.error(err));
    }

    function toggleProjectDone(projectId) {
        const projectDiv = document.getElementById(`project-${projectId}`);
        const isCompleted = projectDiv.classList.contains('completed');
        
        if (isCompleted) {
            projectDiv.classList.remove('completed');
            projectStatus[projectId] = false;
            
            fetch("update_project_status.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ 
                    project_id: projectId,
                    completed: false
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const button = projectDiv.querySelector('.btn-success');
                    button.textContent = '✅ Mark Complete';
                }
            })
            .catch(error => {
                console.error("❌ Fetch ERROR:", error);
                alert("Error updating project: " + error.message);
            });
            
        } else {
            projectDiv.classList.add('completed');
            projectStatus[projectId] = true;
            
            if (projects[projectId]) {
                projects[projectId].forEach((task, index) => {
                    if (!task.done) {
                        toggleDone(projectId, index, true);
                    }
                });
            }
            
            fetch("update_project_status.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ 
                    project_id: projectId,
                    completed: true
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const button = projectDiv.querySelector('.btn-success');
                    button.textContent = '↶ Mark Incomplete';
                }
            })
            .catch(error => {
                console.error("❌ Fetch ERROR:", error);
                alert("Error updating project: " + error.message);
            });
        }
    }

    function deleteProject(projectId) {
        if (confirm("Are you sure you want to delete this project and all its tasks?")) {
            fetch("delete_project.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ project_id: projectId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const projectDiv = document.getElementById(`project-${projectId}`);
                    projectDiv.remove();
                    delete projects[projectId];
                    delete projectStatus[projectId];
                } else {
                    alert("Error deleting project: " + data.message);
                }
            })
            .catch(err => {
                console.error("Error deleting project:", err);
                alert("Error deleting project. Please try again.");
            });
        }
    }

    function addTask(projectId) {
        let taskName = document.getElementById(`task-${projectId}`).value;
        let deadline = document.getElementById(`deadline-${projectId}`).value;
        if (!taskName) return;

        fetch("add_task.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ project_id: projectId, task_name: taskName, deadline: deadline })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                projects[projectId].push({
                    id: data.task_id,
                    name: taskName,
                    deadline: deadline || "No deadline",
                    done: false,
                    pinned: false,
                    time: 0,
                    timerId: null,
                    running: false
                });
                renderTasks(projectId);
                document.getElementById(`task-${projectId}`).value = "";
                document.getElementById(`deadline-${projectId}`).value = "";
            } else alert("Error adding task: " + data.message);
        })
        .catch(err => console.error(err));
    }

    function shareTask(projectId, taskIndex) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        
        const task = projects[projectId][taskIndex];
        const userId = prompt("Enter the User ID you want to share this task with:");
        if (!userId) return false;
        
        const permission = "edit";
        
        fetch("share_task.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ 
                task_id: task.id,
                user_id: userId,
                permission: permission
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert("Task shared successfully!");
                
                const username = "User " + userId;
                if (projects[projectId][taskIndex].assigned_users) {
                    projects[projectId][taskIndex].assigned_users += ", " + username;
                } else {
                    projects[projectId][taskIndex].assigned_users = username;
                }
                
                projects[projectId][taskIndex].status = "Assigned to: " + projects[projectId][taskIndex].assigned_users;
                renderTasks(projectId);
                
            } else {
                alert("Error sharing task: " + data.message);
            }
        })
        .catch(err => {
            console.error("Error sharing task:", err);
            alert("Error sharing task. Please try again.");
        });
        
        return false;
    }

    function toggleDone(projectId, i, silent = false) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        
        const task = projects[projectId][i];
        const newDoneStatus = !task.done;
        projects[projectId][i].done = newDoneStatus;
        
        fetch("update_task_done.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ 
                task_id: task.id,
                done: newDoneStatus ? 1 : 0
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                renderTasks(projectId);
            } else {
                if (!silent) alert("Error updating task: " + data.message);
                projects[projectId][i].done = !newDoneStatus;
                renderTasks(projectId);
            }
        })
        .catch(err => {
            if (!silent) {
                console.error("Error updating task:", err);
                alert("Error updating task. Please try again.");
            }
            projects[projectId][i].done = !newDoneStatus;
            renderTasks(projectId);
        });
        
        return false;
    }

    function togglePin(projectId, i) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        
        projects[projectId][i].pinned = !projects[projectId][i].pinned;
        renderTasks(projectId);
        return false;
    }

  function deleteTask(projectId, i) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }
    
    const task = projects[projectId][i];
    
    if (confirm("Are you sure you want to delete this task?")) {
        fetch("delete_task.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ 
                task_id: task.id
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Remove task from the array
                projects[projectId].splice(i, 1);
                // Re-render tasks
                renderTasks(projectId);
                
                // Show success message
                showNotification('Task deleted successfully!', 'success');
            } else {
                alert("Error deleting task: " + data.message);
            }
        })
        .catch(err => {
            console.error("Error deleting task:", err);
            alert("Error deleting task. Please try again.");
        });
    }
    return false;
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



    function toggleTimer(projectId, taskIndex) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        
        const task = projects[projectId][taskIndex];
        const timerDisplay = document.querySelector(`#tasks-${projectId} .task-item:nth-child(${taskIndex + 1}) .timer-display`);

        if (task.running) {
            clearInterval(task.timerId);
            task.running = false;

            fetch("update_time_main.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ task_id: task.id, time_spent: task.time })
            });
        } else {
            task.running = true;
            task.timerId = setInterval(() => {
                task.time++;
                timerDisplay.textContent = formatTime(task.time);
            }, 1000);
        }

        const btn = document.querySelector(`#tasks-${projectId} .task-item:nth-child(${taskIndex + 1}) .timer-section button`);
        btn.textContent = task.running ? "⏹ Stop" : "⏵ Start";
        btn.className = `btn ${task.running ? 'btn-danger' : 'btn-primary'} btn-sm`;
        
        return false;
    }

    function formatTime(seconds) {
        const h = Math.floor(seconds / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = seconds % 60;
        return `${h.toString().padStart(2,"0")}:${m.toString().padStart(2,"0")}:${s.toString().padStart(2,"0")}`;
    }

    function toggleProject(projectId) {
        let content = document.getElementById("content-" + projectId);
        let arrow = document.getElementById("arrow-" + projectId);
        
        content.classList.toggle("expanded");
        arrow.classList.toggle("expanded");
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