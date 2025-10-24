<?php
require_once "../db/db.php";
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
	http_response_code(405);
	echo json_encode(['error' => 'Method Not Allowed, use GET']);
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

$task_id = (int) ($_GET['id'] ?? 0);
if ($task_id <= 0) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid task ID']);
	exit;
}

$stmt = $pdo->prepare("
	SELECT t.id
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

$stmt = $pdo->prepare("
	SELECT c.id, c.task_id, c.user_id, c.created_at
	FROM comments c
	WHERE c.task_id = ?
	ORDER BY c.created_at ASC
");
$stmt->execute([$task_id]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($comments)) {
	echo json_encode(['comments' => []], JSON_PRETTY_PRINT);
	exit;
}

$commentIds = array_column($comments, 'id');
$placeholders = implode(',', array_fill(0, count($commentIds), '?'));
$metaStmt = $pdo->prepare("
	SELECT comment_id, meta_key, meta_value
	FROM comment_meta
	WHERE comment_id IN ($placeholders)
");
$metaStmt->execute($commentIds);
$metaRows = $metaStmt->fetchAll(PDO::FETCH_ASSOC);

$metaMap = [];
foreach ($metaRows as $meta) {
	$id = $meta['comment_id'];
	if (!isset($metaMap[$id])) $metaMap[$id] = [];
	$metaMap[$id][$meta['meta_key']] = $meta['meta_value'];
}

foreach ($comments as &$comment) {
	$comment['meta'] = $metaMap[$comment['id']] ?? [];
}

echo json_encode(['comments' => $comments], JSON_PRETTY_PRINT);
