<?php
header("Content-Type: application/json");
require_once "../db/db.php";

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

$stmt = $pdo->prepare("SELECT id FROM projects WHERE user_id = ?");
$stmt->execute([$user_id]);
$projects = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (!$projects) {
	echo json_encode(['projects' => []]);
	exit;
}

$projectMetaStmt = $pdo->prepare("SELECT meta_key, meta_value FROM project_meta WHERE project_id = ?");
$taskStmt = $pdo->prepare("SELECT id FROM tasks WHERE project_id = ?");
$taskMetaStmt = $pdo->prepare("SELECT meta_key, meta_value FROM task_meta WHERE task_id = ?");
$commentStmt = $pdo->prepare("SELECT id, user_id, created_at FROM comments WHERE task_id = ?");
$commentMetaStmt = $pdo->prepare("SELECT meta_key, meta_value FROM comment_meta WHERE comment_id = ?");

$result = [];

foreach ($projects as $project_id) {
	$projectMetaStmt->execute([$project_id]);
	$projectMeta = $projectMetaStmt->fetchAll(PDO::FETCH_KEY_PAIR);

	$taskStmt->execute([$project_id]);
	$tasksIds = $taskStmt->fetchAll(PDO::FETCH_COLUMN);

	$tasks = [];
	foreach ($tasksIds as $task_id) {

		$taskMetaStmt->execute([$task_id]);
		$taskMeta = $taskMetaStmt->fetchAll(PDO::FETCH_KEY_PAIR);

		$commentStmt->execute([$task_id]);
		$commentsData = $commentStmt->fetchAll(PDO::FETCH_ASSOC);

		$comments = [];
		foreach ($commentsData as $comment) {
			$commentMetaStmt->execute([$comment['id']]);
			$commentMeta = $commentMetaStmt->fetchAll(PDO::FETCH_KEY_PAIR);

			$comments[] = [
				'comment_id' => (int)$comment['id'],
				'user_id' => (int)$comment['user_id'],
				'created_at' => $comment['created_at'],
				'meta' => $commentMeta
			];
		}

		$tasks[] = [
			'task_id' => (int)$task_id,
			'meta' => $taskMeta,
			'comments' => $comments
		];
	}

	$result[] = [
		'project_id' => (int)$project_id,
		'meta' => $projectMeta,
		'tasks' => $tasks
	];
}

echo json_encode(['projects' => $result], JSON_PRETTY_PRINT);
