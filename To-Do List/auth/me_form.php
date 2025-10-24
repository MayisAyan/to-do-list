<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Dashboard</title>
	<link rel="stylesheet" href="../style.css">
</head>

<body>
	<div class="dashboard-layout">

		<!-- Sidebar -->
		<aside class="sidebar">
			<h3>Your Projects</h3>
			<ul id="projectList"></ul>
			<button id="addProjectBtn">+</button>
		</aside>

		<!-- Central Panel -->
		<main class="tasks-panel">
			<div class="priority-column" id="lowPriority" data-priority="low">
				<h4>Low Priority</h4>
				<div class="tasks-container task-column" id="tasks-low" data-priority="low"></div>
			</div>

			<div class="priority-column" id="mediumPriority" data-priority="medium">
				<h4>Medium Priority</h4>
				<div class="tasks-container task-column" id="tasks-medium" data-priority="medium"></div>
			</div>

			<div class="priority-column" id="highPriority" data-priority="high">
				<h4>High Priority</h4>
				<div class="tasks-container task-column" id="tasks-high" data-priority="high"></div>
			</div>
		</main>


	</div>

	<!-- Modal for editing task -->
	<div id="editTaskModal" class="modal">
		<div class="modal-content">
			<span id="closeTaskModal">&times;</span>
			<h3>Edit Task</h3>
			<input type="hidden" id="editTaskId">
			<input type="text" id="editTaskName" placeholder="Task Name">
			<select id="editTaskStatus">
				<option value="open">Open</option>
				<option value="in-progress">In Progress</option>
				<option value="closed">Closed</option>
			</select>
			<select id="editTaskPriority">
				<option value="low">Low</option>
				<option value="medium">Medium</option>
				<option value="high">High</option>
			</select>
			<input type="date" id="editTaskDueDate">
			<textarea id="editTaskDesc" placeholder="Comments"></textarea>
			<div id="taskCommentsContainer" class="comments-section"></div>

			<button id="saveTaskChangesBtn">Save Changes</button>
		</div>
	</div>


	<!-- Edit Project Section -->
	<div id="editSection" style="display:none;">
		<h3>Edit Project</h3>
		<label>Project Name:</label>
		<input type="text" id="editProjectName" placeholder="Project Name">

		<label>Description:</label>
		<textarea id="editProjectDesc" placeholder="Project Description"></textarea>

		<div id="projectTasks"></div>
		<button id="addTaskBtn">+ Add Task</button>
		<button id="updateProjectBtn">Save Changes</button>
		<button id="cancelEditBtn">Cancel</button>
		<p id="updateMessage"></p>
	</div>

	<!-- Add Project Modal -->
	<div id="addProjectSection" style="display:none;">
		<h3>Add New Project</h3>
		<input type="text" id="newProjectName" placeholder="Project Name">
		<textarea id="newProjectDesc" placeholder="Project Description"></textarea>

		<button id="saveNewProjectBtn">Save Project</button>
		<button id="cancelAddProjectBtn">Cancel</button>
	</div>

	<div class="top-bar">
		<button id="logoutBtn">Logout</button>
	</div>

	<script src="script.js"></script>
</body>

</html>