<?php
header("Content-Type: application/json");
require_once "../db/db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
	http_response_code(405);
	echo json_encode(['error' => 'Method Not Allowed']);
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
	WHERE token_hash = ? AND expires_at > NOW()
	LIMIT 1
");
$stmt->execute([$token]);
$tokenRow = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tokenRow) {
	http_response_code(401);
	echo json_encode(['error' => 'Invalid or expired token']);
	exit;
}

$user_id = $tokenRow['user_id'];

$status = $_GET['status'] ?? null;
$priority = $_GET['priority'] ?? null;
$due_date = $_GET['due_date'] ?? null;

$whereClauses = ["p.user_id = :user_id"];
$params = [':user_id' => $user_id];
$project_id = $_GET['project_id'] ?? null;

if ($project_id !== null) {
	$whereClauses[] = "t.project_id = :project_id";
	$params[':project_id'] = $project_id;
}


if ($status !== null) {
	$whereClauses[] = "EXISTS (
        SELECT 1 FROM task_meta tm
        WHERE tm.task_id = t.id AND tm.meta_key = 'status' AND tm.meta_value = :status
    )";
	$params[':status'] = $status;
}

if ($priority !== null) {
	$whereClauses[] = "EXISTS (
        SELECT 1 FROM task_meta tm
        WHERE tm.task_id = t.id AND tm.meta_key = 'priority' AND tm.meta_value = :priority
    )";
	$params[':priority'] = $priority;
}

if ($due_date !== null) {
	$whereClauses[] = "EXISTS (
        SELECT 1 FROM task_meta tm
        WHERE tm.task_id = t.id AND tm.meta_key = 'due_date' AND tm.meta_value = :due_date
    )";
	$params[':due_date'] = $due_date;
}

$sql = "
	SELECT t.id AS task_id, t.project_id, t.created_at, t.updated_at
	FROM tasks t
	JOIN projects p ON t.project_id = p.id
	WHERE " . implode(" AND ", $whereClauses) . "
	ORDER BY t.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($tasks) {
	$taskIds = array_column($tasks, 'task_id');
	$placeholders = implode(',', array_fill(0, count($taskIds), '?'));

	$metaStmt = $pdo->prepare("
        SELECT task_id, meta_key, meta_value
        FROM task_meta
        WHERE task_id IN ($placeholders)
    ");
	$metaStmt->execute($taskIds);
	$metaRows = $metaStmt->fetchAll(PDO::FETCH_ASSOC);

	$metaMap = [];
	foreach ($metaRows as $meta) {
		$tid = $meta['task_id'];
		if (!isset($metaMap[$tid])) $metaMap[$tid] = [];
		$metaMap[$tid][$meta['meta_key']] = $meta['meta_value'];
	}

	foreach ($tasks as &$task) {
		$task['meta'] = $metaMap[$task['task_id']] ?? [];
	}
}

echo json_encode(['tasks' => $tasks], JSON_PRETTY_PRINT);
