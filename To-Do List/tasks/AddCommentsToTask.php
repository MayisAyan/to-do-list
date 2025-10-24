<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../db/db.php";

if (!empty($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > 5000) {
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

$data = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid JSON input']);
	exit;
}

$content = trim($data['content'] ?? '');
if ($content === '') {
	http_response_code(400);
	echo json_encode(['error' => 'Comment content is required']);
	exit;
}
if (strlen($content) > 1000) {
	http_response_code(400);
	echo json_encode(['error' => 'Comment content is too long (max 1000 characters)']);
	exit;
}

$safe_content = preg_replace('/[^\P{C}\n\t]/u', '', $content);
$safe_content = htmlspecialchars($safe_content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

try {
	$pdo->beginTransaction();

	$stmt = $pdo->prepare("INSERT INTO comments (task_id, user_id, created_at) VALUES (?, ?, NOW())");
	$stmt->execute([$task_id, $user_id]);
	$comment_id = $pdo->lastInsertId();

	$stmt = $pdo->prepare("INSERT INTO comment_meta (comment_id, meta_key, meta_value) VALUES (?, ?, ?)");
	$stmt->execute([$comment_id, 'content', $safe_content]);

	$pdo->commit();

	error_log("User $user_id added comment $comment_id to task $task_id");

	echo json_encode([
		'message' => 'Comment added successfully',
		'comment' => [
			'id' => (int)$comment_id,
			'task_id' => $task_id,
			'user_id' => $user_id,
			'created_at' => date('Y-m-d H:i:s'),
			'meta' => [
				'content' => $safe_content
			]
		]
	], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Exception $e) {
	$pdo->rollBack();
	http_response_code(500);
	echo json_encode([
		'error' => 'Failed to add comment',
		'details' => $e->getMessage()
	]);
}
