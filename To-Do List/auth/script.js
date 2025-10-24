const token = localStorage.getItem('token')
if (!token) window.location.href = 'login_form.php'

let editingProjectId = null

// ------------------ DASHBOARD ------------------
async function loadDashboard() {
	try {
		const response = await fetch('me.php', {
			headers: { Authorization: 'Bearer ' + token },
		})
		const data = await response.json()

		if (!response.ok) {
			alert(data.error || 'Session expired')
			localStorage.removeItem('token')
			window.location.href = 'login_form.php'
			return
		}

		const usernameEl = document.getElementById('username')
		if (usernameEl) usernameEl.textContent = data.meta.username || 'User'

		const emailEl = document.getElementById('email')
		if (emailEl) emailEl.textContent = data.meta.email || ''

		const container = document.getElementById('projectsContainer')
		if (!container) return
		container.innerHTML = ''

		if (!data.projects || data.projects.length === 0) {
			container.innerHTML = '<p>No projects yet.</p>'
		} else {
			data.projects.forEach(project => {
				const div = document.createElement('div')
				div.classList.add('project-item')
				div.innerHTML = `
					<div>
						<h4>${project.meta.name || 'Untitled Project'}</h4>
						<p>${project.meta.description || ''}</p>
					</div>
					<div>
						<button onclick="openEditSection(${project.id})">Edit Project</button>
						<button onclick="deleteProject(${project.id})">Delete Project</button>
					</div>
					<div class="tasks-container" id="tasks-${project.id}"></div>
				`
				container.appendChild(div)

				const tasksDiv = div.querySelector(`#tasks-${project.id}`)
				if (tasksDiv) {
					if (project.tasks && project.tasks.length > 0) {
						project.tasks.forEach(task => {
							const taskDiv = document.createElement('div')
							taskDiv.classList.add('task-item')
							taskDiv.innerHTML = `
								<strong>Task:</strong> ${task.meta.name || ''}<br>
								<em>Comments:</em> ${
									task.comments && task.comments.length > 0
										? task.comments.map(c => c.meta.content).join('<br>')
										: 'No comments'
								}
							`
							tasksDiv.appendChild(taskDiv)
						})
					} else {
						tasksDiv.innerHTML = '<p>No tasks yet.</p>'
					}
				}
			})
		}
	} catch (err) {
		console.error(err)
		alert('Failed to load dashboard')
	}
}

// ------------------ EDIT PROJECT ------------------
async function openEditSection(projectId) {
	editingProjectId = projectId

	const editSection = document.getElementById('editSection')
	if (editSection) editSection.style.display = 'block'

	const projectTasksDiv = document.getElementById('projectTasks')
	if (!projectTasksDiv) return
	projectTasksDiv.innerHTML = ''

	try {
		const projectResp = await fetch(
			`../projects/ViewProjectDetails.php?id=${projectId}`,
			{
				headers: { Authorization: 'Bearer ' + token },
			}
		)
		const projectData = await projectResp.json()

		document.getElementById('editProjectName').value =
			projectData.meta.name || ''
		document.getElementById('editProjectDesc').value =
			projectData.meta.description || ''

		const tasksResp = await fetch(
			`../tasks/ListTasks.php?project_id=${projectId}`,
			{
				headers: { Authorization: 'Bearer ' + token },
			}
		)
		const tasksData = await tasksResp.json()

		for (let task of tasksData.tasks) {
			const commentsResp = await fetch(
				`../tasks/ListTaskComments.php?id=${task.task_id}`,
				{
					headers: { Authorization: 'Bearer ' + token },
				}
			)
			const commentsData = await commentsResp.json()

			const taskComments = (commentsData.comments || [])
				.map(c => c.meta.content)
				.join('\n')

			const taskDiv = document.createElement('div')
			taskDiv.classList.add('task-item')
			taskDiv.dataset.taskId = task.task_id
			taskDiv.innerHTML = `
				<input type="text" value="${task.meta.name || ''}" placeholder="Task Name">
				<select>
					<option value="open" ${
						task.meta.status === 'open' ? 'selected' : ''
					}>Open</option>
					<option value="in-progress" ${
						task.meta.status === 'in-progress' ? 'selected' : ''
					}>In Progress</option>
					<option value="closed" ${
						task.meta.status === 'closed' ? 'selected' : ''
					}>Closed</option>
				</select>
				<select>
					<option value="low" ${
						task.meta.priority === 'low' ? 'selected' : ''
					}>Low</option>
					<option value="medium" ${
						task.meta.priority === 'medium' ? 'selected' : ''
					}>Medium</option>
					<option value="high" ${
						task.meta.priority === 'high' ? 'selected' : ''
					}>High</option>
				</select>
				<input type="date" value="${task.meta.due_date || ''}">
				<button class="edit-task">Edit</button>
				<button class="delete-task">Delete</button>
			`
			projectTasksDiv.appendChild(taskDiv)
		}
	} catch (err) {
		console.error(err)
		alert('Failed to load project tasks or comments')
	}
}

// ------------------ CREATE PROJECT ------------------
const saveNewProjectBtn = document.getElementById('saveNewProjectBtn')
const addProjectSection = document.getElementById('addProjectSection')

if (saveNewProjectBtn) {
	saveNewProjectBtn.addEventListener('click', async () => {
		const name = document.getElementById('newProjectName')?.value.trim()
		const description = document.getElementById('newProjectDesc')?.value.trim()

		if (!name) {
			alert('Project name is required')
			return
		}

		try {
			const resp = await fetch('../projects/CreateProject.php', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					Authorization: 'Bearer ' + token,
				},
				body: JSON.stringify({ name, description }),
			})

			const data = await resp.json()
			if (!resp.ok) throw new Error(data.error || 'Failed to create project')

			// Clear inputs and close modal
			document.getElementById('newProjectName').value = ''
			document.getElementById('newProjectDesc').value = ''
			if (addProjectSection) addProjectSection.style.display = 'none'

			// Refresh sidebar
			await loadSidebarProjects()

			alert('Project created successfully!')
		} catch (err) {
			console.error(err)
			alert(err.message)
		}
	})
}

// ------------------ TASK EDIT/DELETE ------------------
document.getElementById('projectTasks')?.addEventListener('click', async e => {
	const target = e.target
	const taskItem = target.closest('.task-item')
	if (!taskItem) return

	if (target.classList.contains('edit-task')) {
		const input = taskItem.querySelector('input')
		const textarea = taskItem.querySelector('textarea')

		if (target.textContent === 'Edit') {
			input.removeAttribute('readonly')
			textarea.removeAttribute('readonly')
			input.focus()
			target.textContent = 'Save'
		} else {
			input.setAttribute('readonly', true)
			textarea.setAttribute('readonly', true)
			target.textContent = 'Edit'
		}
	}

	if (target.classList.contains('delete-task')) {
		if (!confirm('Are you sure you want to delete this task?')) return

		const taskId = taskItem.dataset.taskId
		if (taskId) {
			try {
				const resp = await fetch(`../tasks/DeleteTask.php?id=${taskId}`, {
					method: 'DELETE',
					headers: { Authorization: 'Bearer ' + token },
				})
				const data = await resp.json()
				if (!resp.ok) throw new Error(data.error || 'Failed to delete task')
			} catch (err) {
				console.error(err)
				alert(err.message)
				return
			}
		}
		taskItem.remove()
	}
})

// ------------------ ADD TASK ------------------
document.getElementById('addTaskBtn')?.addEventListener('click', () => {
	const projectTasksDiv = document.getElementById('projectTasks')
	if (!projectTasksDiv) return

	const taskDiv = document.createElement('div')
	taskDiv.classList.add('task-item')
	taskDiv.innerHTML = `
		<input type="text" placeholder="Task Name">
		<select>
			<option value="open">Open</option>
			<option value="in-progress">In Progress</option>
			<option value="closed">Closed</option>
		</select>
		<select>
			<option value="low">Low</option>
			<option value="medium" selected>Medium</option>
			<option value="high">High</option>
		</select>
		<input type="date">
		
		<button class="edit-task">Edit</button>
		<button class="delete-task">Delete</button>
	`
	projectTasksDiv.appendChild(taskDiv)
})
// ---------- ADD TASK AND COMMENTS ------------------
async function addTaskToProject(
	projectId,
	taskName,
	status,
	priority,
	due_date,
	commentsArray
) {
	if (!taskName) return

	try {
		const createResp = await fetch('../tasks/CreateNewTask.php', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				Authorization: 'Bearer ' + token,
			},
			body: JSON.stringify({
				project_id: projectId,
				name: taskName,
				status,
				priority,
				due_date,
			}),
		})
		const createJson = await createResp.json()
		if (!createResp.ok)
			throw new Error(createJson.error || 'Failed to create task')

		const taskId = createJson.task_id

		for (let comment of commentsArray) {
			if (!comment.trim()) continue
			await fetch(`../tasks/AddCommentsToTask.php?id=${taskId}`, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					Authorization: 'Bearer ' + token,
				},
				body: JSON.stringify({ content: comment }),
			})
		}

		await showProjectTasks(projectId)
	} catch (err) {
		console.error(err)
		alert(err.message || 'Failed to add task and comments')
	}
}

// ------------------ CANCEL EDIT ------------------
document.getElementById('cancelEditBtn')?.addEventListener('click', () => {
	document.getElementById('editSection').style.display = 'none'
	editingProjectId = null
})

// ------------------ UPDATE PROJECT ------------------
document
	.getElementById('updateProjectBtn')
	?.addEventListener('click', async () => {
		if (!editingProjectId) return
		const messageEl = document.getElementById('updateMessage')
		const name = document.getElementById('editProjectName')?.value.trim()
		const description = document.getElementById('editProjectDesc')?.value.trim()

		try {
			const projectResp = await fetch(
				`../projects/UpdateProject.php?id=${editingProjectId}`,
				{
					method: 'PATCH',
					headers: {
						'Content-Type': 'application/json',
						Authorization: 'Bearer ' + token,
					},
					body: JSON.stringify({ name, description }),
				}
			)
			const projectJson = await projectResp.json()
			if (!projectResp.ok) {
				if (messageEl) {
					messageEl.style.color = 'red'
					messageEl.textContent =
						projectJson.error || 'Failed to update project'
				}
				return
			}
			const taskDivs = Array.from(
				document.querySelectorAll('#projectTasks .task-item')
			)
			for (let taskDiv of taskDivs) {
				const taskId = taskDiv.dataset.taskId || null
				const taskName = (
					taskDiv.querySelector('input[type="text"]')?.value || ''
				).trim()
				const status =
					taskDiv.querySelector('select:nth-of-type(1)')?.value || ''
				const priority =
					taskDiv.querySelector('select:nth-of-type(2)')?.value || ''
				const due_date =
					taskDiv.querySelector('input[type="date"]')?.value || ''
				const commentsText = (
					taskDiv.querySelector('textarea')?.value || ''
				).trim()
				const comments = commentsText ? commentsText.split(/\r?\n/) : []

				if (taskId) {
					await fetch(`../tasks/UpdateTask.php?id=${taskId}`, {
						method: 'PATCH',
						headers: {
							'Content-Type': 'application/json',
							Authorization: 'Bearer ' + token,
						},
						body: JSON.stringify({
							name: taskName,
							status,
							priority,
							due_date,
						}),
					})

					for (let comment of comments) {
						if (!comment.trim()) continue
						await fetch(`../tasks/AddCommentsToTask.php?id=${taskId}`, {
							method: 'POST',
							headers: {
								'Content-Type': 'application/json',
								Authorization: 'Bearer ' + token,
							},
							body: JSON.stringify({ content: comment }),
						})
					}
				} else if (taskName) {
					const createResp = await fetch('../tasks/CreateNewTask.php', {
						method: 'POST',
						headers: {
							'Content-Type': 'application/json',
							Authorization: 'Bearer ' + token,
						},
						body: JSON.stringify({
							project_id: editingProjectId,
							name: taskName,
							status,
							priority,
							due_date,
						}),
					})
					const createJson = await createResp.json()
					if (createResp.ok && createJson.task_id)
						taskDiv.dataset.taskId = createJson.task_id
				}
			}

			if (messageEl) {
				messageEl.style.color = 'green'
				messageEl.textContent =
					'Project, tasks, and comments updated successfully!'
			}
			document.getElementById('editSection').style.display = 'none'
			loadDashboard()
		} catch (err) {
			console.error(err)
			if (messageEl) {
				messageEl.style.color = 'red'
				messageEl.textContent = 'Failed to update project'
			}
		}
	})

// ------------------ DELETE PROJECT ------------------
async function deleteProject(id) {
	if (!confirm('Are you sure you want to delete this project?')) return
	try {
		const response = await fetch(`../projects/DeleteProject.php?id=${id}`, {
			method: 'DELETE',
			headers: { Authorization: 'Bearer ' + token },
		})
		const data = await response.json()
		if (response.ok) loadDashboard()
		else alert(data.error || 'Failed to delete project')
	} catch (err) {
		console.error(err)
		alert('Failed to delete project')
	}
}

// ------------------ LOGOUT ------------------
document.getElementById('logoutBtn')?.addEventListener('click', () => {
	localStorage.removeItem('token')
	window.location.href = 'login_form.php'
})

// ------------------ SIDEBAR ------------------
async function loadSidebarProjects() {
	const projectList = document.getElementById('projectList')
	if (!projectList) return
	projectList.innerHTML = ''

	try {
		const resp = await fetch('../projects/ListProjects.php', {
			headers: { Authorization: 'Bearer ' + token },
		})
		if (!resp.ok) return

		const data = await resp.json()
		const projects = Array.isArray(data.projects) ? data.projects : []

		projects.forEach(p => {
			if (!p.project_id) return

			const li = document.createElement('li')

			li.innerHTML = `
				<span class="project-name">${p.meta?.name || 'Untitled'}</span>
				<button class="edit-project-btn" data-id="${p.project_id}">+</button>
				<button class="delete-project-btn" data-id="${p.project_id}">-</button>
			`

			// Show tasks when clicking on the project name
			li.querySelector('.project-name').addEventListener('click', () => {
				showProjectTasks(p.project_id)
			})

			// Open edit section when clicking '+'
			li.querySelector('.edit-project-btn').addEventListener('click', e => {
				e.stopPropagation()
				openEditSection(p.project_id)
			})

			// Delete project when clicking '-'
			li.querySelector('.delete-project-btn').addEventListener(
				'click',
				async e => {
					e.stopPropagation()
					if (!confirm('Are you sure you want to delete this project?')) return
					try {
						const response = await fetch(
							`../projects/DeleteProject.php?id=${p.project_id}`,
							{
								method: 'DELETE',
								headers: { Authorization: 'Bearer ' + token },
							}
						)
						const data = await response.json()
						if (response.ok) {
							li.remove() // remove from sidebar immediately
							alert('Project deleted successfully!')
						} else {
							alert(data.error || 'Failed to delete project')
						}
					} catch (err) {
						console.error(err)
						alert('Failed to delete project')
					}
				}
			)

			projectList.appendChild(li)
		})
	} catch (err) {
		console.error(err)
	}
}

// ------- SHOW PROJECT TASKS IN COLUMNS ------------------
async function showProjectTasks(projectId) {
	let projectDescription = ''
	try {
		const projectResp = await fetch(
			`../projects/ViewProjectDetails.php?id=${projectId}`,
			{
				headers: { Authorization: 'Bearer ' + token },
			}
		)
		const projectData = await projectResp.json()
		if (projectResp.ok) {
			projectDescription =
				projectData.meta.description || 'No description provided'
		}
	} catch (err) {
		console.error('Failed to fetch project description', err)
	}

	const columns = {
		low: document.getElementById('tasks-low'),
		medium: document.getElementById('tasks-medium'),
		high: document.getElementById('tasks-high'),
	}
	for (let col of Object.values(columns)) col.innerHTML = ''

	document
		.querySelectorAll('#projectList li')
		.forEach(li => li.classList.remove('active'))
	const currentLi = document
		.querySelector(`#projectList li .edit-project-btn[data-id="${projectId}"]`)
		?.closest('li')
	if (currentLi) currentLi.classList.add('active')

	try {
		const resp = await fetch(`../tasks/ListTasks.php?project_id=${projectId}`, {
			headers: { Authorization: 'Bearer ' + token },
		})
		if (!resp.ok) throw new Error('Failed to load tasks')

		const data = await resp.json()
		const tasks = data.tasks || []

		if (tasks.length === 0) {
			Object.values(columns).forEach(
				col => (col.innerHTML = '<p>No tasks found.</p>')
			)
			return
		}

		for (const task of tasks) {
			const priority = (task.meta.priority || 'low').toLowerCase()
			const col = columns[priority] || columns.low

			let commentsHtml = 'No comments'
			try {
				const commentsResp = await fetch(
					`../tasks/ListTaskComments.php?id=${task.task_id}`,
					{
						headers: { Authorization: 'Bearer ' + token },
					}
				)
				const commentsData = await commentsResp.json()
				if (commentsResp.ok && commentsData.comments?.length) {
					commentsHtml = commentsData.comments
						.map(c => c.meta.content)
						.join('<br>')
				}
			} catch (err) {
				console.error('Failed to load comments for task', task.task_id, err)
			}

			const div = document.createElement('div')
			div.className = 'task-card'
			div.draggable = true
			div.dataset.taskId = task.task_id
			div.dataset.priority = priority
			div.innerHTML = `
				<h4>${task.meta.name || 'Untitled Task'}</h4>
				<p><strong>Status:</strong> ${task.meta.status || '-'}</p>
				<p><strong>Priority:</strong> ${task.meta.priority || '-'}</p>
				<p><strong>Due Date:</strong> ${task.meta.due_date || '-'}</p>
				<p><strong>Description:</strong> ${projectDescription}</p>
				<p><strong>Comments:</strong><br>${commentsHtml}</p>
				<button class="edit-task-btn" data-task-id="${task.task_id}">Edit</button>
			`
			col.appendChild(div)
		}

		// ✅ Enable drag-and-drop after all cards are loaded
		enableTaskDragAndDrop()
	} catch (err) {
		console.error(err)
		alert('Could not load project tasks')
	}
}

// -------- OPEN TASK EDIT MODAL ------------------
document.addEventListener('click', async e => {
	const btn = e.target.closest('.edit-task-btn')
	if (!btn) return

	const taskId = btn.dataset.taskId
	if (!taskId) return

	try {
		const resp = await fetch(`../tasks/GetTaskDetails.php?id=${taskId}`, {
			headers: { Authorization: 'Bearer ' + token },
		})
		const data = await resp.json()
		if (!resp.ok) throw new Error(data.error || 'Failed to fetch task')

		// Fill basic task fields
		document.getElementById('editTaskId').value = taskId
		document.getElementById('editTaskName').value = data.meta.name || ''
		document.getElementById('editTaskStatus').value = data.meta.status || 'open'
		document.getElementById('editTaskPriority').value =
			data.meta.priority || 'low'
		document.getElementById('editTaskDueDate').value = data.meta.due_date || ''
		document.getElementById('editTaskDesc').value = data.meta.description || ''

		// ----- COMMENTS -----
		const commentsContainer = document.getElementById('taskCommentsContainer')
		if (commentsContainer) commentsContainer.innerHTML = '' // clear old

		const commentsResp = await fetch(
			`../tasks/ListTaskComments.php?id=${taskId}`,
			{
				headers: { Authorization: 'Bearer ' + token },
			}
		)
		const commentsData = await commentsResp.json()

		if (commentsResp.ok && commentsData.comments?.length) {
			commentsData.comments.forEach(comment => {
				const input = document.createElement('input')
				input.type = 'text'
				input.value = comment.meta.content || ''
				input.classList.add('comment-input')
				input.dataset.commentId = comment.comment_id
				commentsContainer.appendChild(input)
			})
		} else {
			const noCommentsMsg = document.createElement('p')
			noCommentsMsg.textContent = 'No comments yet.'
			noCommentsMsg.style.fontStyle = 'italic'
			noCommentsMsg.style.color = '#777'
			commentsContainer.appendChild(noCommentsMsg)
		}

		document.getElementById('editTaskModal').style.display = 'flex'
	} catch (err) {
		console.error(err)
		alert('Failed to open task editor')
	}
})

// ------------------ MODAL ------------------

document.getElementById('addProjectBtn')?.addEventListener('click', () => {
	if (addProjectSection) addProjectSection.style.display = 'block'
})

document
	.getElementById('cancelAddProjectBtn')
	?.addEventListener('click', () => {
		if (addProjectSection) addProjectSection.style.display = 'none'
	})

window.addEventListener('click', e => {
	if (e.target === addProjectSection) addProjectSection.style.display = 'none'
})

// ------------------ CLOSE TASK MODAL ------------------
function enableTaskDragAndDrop() {
	const token = localStorage.getItem('token')
	const taskColumns = document.querySelectorAll('.tasks-container.task-column')

	// --- Make each task draggable ---
	document.querySelectorAll('.task-card').forEach(card => {
		card.setAttribute('draggable', 'true')

		card.addEventListener('dragstart', e => {
			e.dataTransfer.setData('text/plain', card.dataset.taskId)
			e.dataTransfer.effectAllowed = 'move'
			card.classList.add('dragging')
			setTimeout(() => (card.style.visibility = 'hidden'), 0)
		})

		card.addEventListener('dragend', () => {
			card.classList.remove('dragging')
			card.style.visibility = 'visible'
		})
	})

	// --- Enable drag/drop on each column ---
	taskColumns.forEach(col => {
		col.addEventListener('dragover', e => {
			e.preventDefault() // Required to allow drop
			col.classList.add('drag-over')
		})

		col.addEventListener('dragleave', () => {
			col.classList.remove('drag-over')
		})

		col.addEventListener('drop', async e => {
			e.preventDefault()
			col.classList.remove('drag-over')

			const taskId = e.dataTransfer.getData('text/plain')
			const card = document.querySelector(
				`.task-card[data-task-id="${taskId}"]`
			)
			if (!card) return

			const newPriority = col.dataset.priority

			// Move card in UI
			col.appendChild(card)

			// --- Update priority in DB ---
			try {
				const resp = await fetch(`../tasks/UpdateTaskPriority.php`, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						Authorization: 'Bearer ' + token,
					},
					body: JSON.stringify({
						id: taskId,
						priority: newPriority,
					}),
				})

				const data = await resp.json()
				if (!resp.ok) {
					console.error('Failed to update task priority:', data.error)
					alert('Priority update failed on server')
				} else {
					console.log(`Task ${taskId} priority updated to ${newPriority}`)
				}
			} catch (err) {
				console.error('Error updating task priority:', err)
				alert('Failed to update priority in database')
			}
		})
	})
}

window.addEventListener('click', e => {
	if (e.target === document.getElementById('editTaskModal')) {
		document.getElementById('editTaskModal').style.display = 'none'
	}
})

// ------------------ DRAG & DROP TASKS ------------------
function enableTaskDragAndDrop() {
	const columns = document.querySelectorAll('.task-column, .tasks-container')

	if (!columns || columns.length === 0) {
		console.warn(
			'enableTaskDragAndDrop: no columns found (.task-column or .tasks-container)'
		)
		return
	}

	document.querySelectorAll('.task-card').forEach(card => {
		if (!card.dataset.taskId) {
			console.warn('task-card missing data-task-id', card)
		}
		card.setAttribute('draggable', 'true')

		card.addEventListener('dragstart', e => {
			e.dataTransfer.setData('text/plain', card.dataset.taskId || '')
			e.dataTransfer.effectAllowed = 'move'
			card.classList.add('dragging')
			setTimeout(() => (card.style.visibility = 'hidden'), 0)
		})

		card.addEventListener('dragend', () => {
			card.classList.remove('dragging')
			card.style.visibility = 'visible'
		})
	})

	columns.forEach(col => {
		col.addEventListener('dragover', e => {
			e.preventDefault()
			col.classList.add('drag-over')
		})

		col.addEventListener('dragleave', () => {
			col.classList.remove('drag-over')
		})

		col.addEventListener('drop', async e => {
			e.preventDefault()
			col.classList.remove('drag-over')
			const taskId =
				(e.dataTransfer && e.dataTransfer.getData('text/plain')) || null
			if (!taskId) {
				console.warn('drop: no task id in dataTransfer')
				return
			}

			const taskCard = document.querySelector(
				`.task-card[data-task-id="${taskId}"]`
			)
			if (!taskCard) {
				console.warn('drop: task element not found for id', taskId)
				return
			}

			col.appendChild(taskCard)
			let newPriority = col.dataset.priority || ''
			if (!newPriority && col.id && col.id.startsWith('tasks-')) {
				newPriority = col.id.replace('tasks-', '')
			}
			newPriority = (newPriority || '').toLowerCase()
			if (!newPriority) {
				console.warn('drop: cannot determine priority for column', col)
				return
			}
			const pList = Array.from(taskCard.querySelectorAll('p'))
			const priorityP = pList.find(p =>
				p.textContent.trim().startsWith('Priority:')
			)
			if (priorityP)
				priorityP.innerHTML = `<strong>Priority:</strong> ${newPriority}`
			taskCard.dataset.priority = newPriority
			try {
				const resp = await fetch(`../tasks/UpdateTask.php?id=${taskId}`, {
					method: 'PATCH',
					headers: {
						'Content-Type': 'application/json',
						Authorization: 'Bearer ' + token,
					},
					body: JSON.stringify({ priority: newPriority }),
				})
				const result = await resp.json()
				if (!resp.ok)
					throw new Error(result.error || 'Failed to update priority')
			} catch (err) {
				console.error('Failed to update priority in DB for task', taskId, err)
				alert('Failed to save task priority. Please try again.')
			}
		})
	})
}

// ------------------ SAVE TASK CHANGES ------------------
document
	.getElementById('saveTaskChangesBtn')
	?.addEventListener('click', async () => {
		const taskId = document.getElementById('editTaskId').value
		const taskName = document.getElementById('editTaskName').value.trim()
		const status = document.getElementById('editTaskStatus').value
		const priority = document.getElementById('editTaskPriority').value
		const due_date = document.getElementById('editTaskDueDate').value
		const commentsText = document.getElementById('editTaskDesc').value.trim()
		try {
			const metaResp = await fetch(`../tasks/UpdateTask.php?id=${taskId}`, {
				method: 'PATCH',
				headers: {
					'Content-Type': 'application/json',
					Authorization: 'Bearer ' + token,
				},
				body: JSON.stringify({ name: taskName, status, priority, due_date }),
			})
			const metaData = await metaResp.json()
			if (!metaResp.ok)
				throw new Error(metaData.error || 'Failed to update task meta')
			const comments = commentsText
				.split(/\r?\n/)
				.map(c => c.trim())
				.filter(c => c.length > 0)
			for (let comment of comments) {
				await fetch(`../tasks/AddCommentsToTask.php?id=${taskId}`, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						Authorization: 'Bearer ' + token,
					},
					body: JSON.stringify({ content: comment }),
				})
			}

			alert('Task metadata and comments updated successfully!')
			document.getElementById('editTaskModal').style.display = 'none'
			const currentProjectId =
				document.querySelector('#projectList li.active')?.dataset.id ||
				editingProjectId
			if (currentProjectId) showProjectTasks(currentProjectId)
		} catch (err) {
			console.error(err)
			alert(err.message || 'Failed to update task')
		}
	})

// ------------------ INITIAL LOAD ------------------
loadDashboard()
loadSidebarProjects()
