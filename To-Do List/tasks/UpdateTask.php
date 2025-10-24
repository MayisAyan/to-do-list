<?php
header("Content-Type: application/json");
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

$task_id = (int) ($_GET['id'] ?? 0);
if ($task_id <= 0) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid task ID']);
	exit;
}

$stmt = $pdo->prepare("
    SELECT t.id AS task_id, t.project_id
    FROM tasks t
    JOIN projects p ON t.project_id = p.id
    WHERE t.id = :task_id AND p.user_id = :user_id
    LIMIT 1
");
$stmt->execute([
	':task_id' => $task_id,
	':user_id' => $user_id
]);
$task = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$task) {
	http_response_code(404);
	echo json_encode(['error' => 'Task not found or access denied']);
	exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid JSON input']);
	exit;
}

$allowedKeys = ['status', 'priority', 'due_date'];
$updates = [];

foreach ($allowedKeys as $key) {
	if (isset($data[$key])) {
		$value = trim($data[$key]);
		switch ($key) {
			case 'status':
				if (!in_array($value, ['open', 'in-progress', 'closed'])) {
					http_response_code(400);
					echo json_encode(['error' => "Invalid value for 'status'"]);
					exit;
				}
				break;

			case 'priority':
				if (!in_array($value, ['low', 'medium', 'high'])) {
					http_response_code(400);
					echo json_encode(['error' => "Invalid value for 'priority'"]);
					exit;
				}
				break;

			case 'due_date':
				if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) || !strtotime($value)) {
					http_response_code(400);
					echo json_encode(['error' => "Invalid date format for 'due_date'. Expected YYYY-MM-DD"]);
					exit;
				}
				break;
		}
		$updates[$key] = $value;
	}
}

if (empty($updates)) {
	http_response_code(400);
	echo json_encode(['error' => 'No valid fields to update']);
	exit;
}

$checkStmt = $pdo->prepare("SELECT meta_key FROM task_meta WHERE task_id = :task_id AND meta_key = :meta_key");
$insertStmt = $pdo->prepare("INSERT INTO task_meta (task_id, meta_key, meta_value) VALUES (:task_id, :meta_key, :meta_value)");
$updateStmt = $pdo->prepare("UPDATE task_meta SET meta_value = :meta_value WHERE task_id = :task_id AND meta_key = :meta_key");

try {
	$pdo->beginTransaction();

	foreach ($updates as $key => $value) {
		$checkStmt->execute([
			':task_id' => $task_id,
			':meta_key' => $key
		]);
		if ($checkStmt->fetch()) {
			$updateStmt->execute([
				':meta_value' => $value,
				':task_id' => $task_id,
				':meta_key' => $key
			]);
		} else {
			$insertStmt->execute([
				':task_id' => $task_id,
				':meta_key' => $key,
				':meta_value' => $value
			]);
		}
	}

	$pdo->commit();
	error_log("User $user_id updated task $task_id: " . json_encode($updates));

	echo json_encode([
		'message' => 'Task updated successfully',
		'task_id' => $task_id,
		'updated_fields' => $updates
	]);
} catch (Exception $e) {
	$pdo->rollBack();
	http_response_code(500);
	echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
	exit;
}
