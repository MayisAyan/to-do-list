<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../db/db.php";

if (!empty($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > 10000) {
	http_response_code(413);
	echo json_encode(['error' => 'Payload too large']);
	exit;
}

$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
	http_response_code(401);
	echo json_encode(['error' => 'Authorization token missing or invalid']);
	exit;
}

$token = hash('sha256', $matches[1]);
$stmt = $pdo->prepare("
    SELECT user_id FROM api_tokens 
    WHERE token_hash = ? AND (expires_at IS NULL OR expires_at > NOW())
    LIMIT 1
");
$stmt->execute([$token]);
$tokenRow = $stmt->fetch();

if (!$tokenRow) {
	http_response_code(401);
	echo json_encode(['error' => 'Invalid or expired token']);
	exit;
}

$user_id = $tokenRow['user_id'];

// Read JSON body
$data = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid JSON input']);
	exit;
}

$project_id = (int)($data['project_id'] ?? 0);
if ($project_id <= 0) {
	http_response_code(400);
	echo json_encode(['error' => 'Project ID is required']);
	exit;
}

$task_name = trim($data['name'] ?? '');

$status = trim($data['status'] ?? 'open');
$priority = trim($data['priority'] ?? 'medium');
$due_date = trim($data['due_date'] ?? date('Y-m-d'));

$valid_statuses = ['open', 'in-progress', 'closed'];
$valid_priorities = ['low', 'medium', 'high'];
$errors = [];

if (!in_array($status, $valid_statuses)) $errors[] = 'Invalid status';
if (!in_array($priority, $valid_priorities)) $errors[] = 'Invalid priority';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_date) || !strtotime($due_date)) {
	$errors[] = 'Due date must be in YYYY-MM-DD format';
}

if (!empty($errors)) {
	http_response_code(400);
	echo json_encode(['errors' => $errors]);
	exit;
}

$check = $pdo->prepare("SELECT id FROM projects WHERE id = ? AND user_id = ?");
$check->execute([$project_id, $user_id]);
if (!$check->fetch()) {
	http_response_code(403);
	echo json_encode(['error' => 'You do not have access to this project']);
	exit;
}

try {
	$pdo->beginTransaction();

	$stmt = $pdo->prepare("INSERT INTO tasks (project_id) VALUES (?)");
	$stmt->execute([$project_id]);
	$task_id = $pdo->lastInsertId();

	$metaInsert = $pdo->prepare("INSERT INTO task_meta (task_id, meta_key, meta_value) VALUES (?, ?, ?)");

	if ($task_name) {
		$metaInsert->execute([$task_id, 'name', htmlspecialchars($task_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')]);
	}

	$metaInsert->execute([$task_id, 'status', htmlspecialchars($status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')]);
	$metaInsert->execute([$task_id, 'priority', htmlspecialchars($priority, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')]);
	$metaInsert->execute([$task_id, 'due_date', htmlspecialchars($due_date, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')]);

	$pdo->commit();

	error_log("User $user_id created task $task_id in project $project_id");

	echo json_encode([
		'message' => 'Task created successfully',
		'task_id' => (int)$task_id,
		'meta' => [
			'name' => $task_name,
			'status' => $status,
			'priority' => $priority,
			'due_date' => $due_date
		]
	], JSON_PRETTY_PRINT);
} catch (Exception $e) {
	$pdo->rollBack();
	http_response_code(500);
	echo json_encode([
		'error' => 'Failed to create task',
		'details' => $e->getMessage()
	]);
}
