<?php
header('Content-Type: application/json');
require_once "../db/db.php";

$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
	http_response_code(401);
	echo json_encode(['error' => 'Authorization token missing or invalid']);
	exit;
}
$token = $matches[1];

$tokenHash = hash('sha256', $token);
$stmt = $pdo->prepare("
    SELECT user_id FROM api_tokens 
    WHERE token_hash = ? AND (expires_at IS NULL OR expires_at > NOW())
    LIMIT 1
");
$stmt->execute([$tokenHash]);
$tokenRow = $stmt->fetch();

if (!$tokenRow) {
	http_response_code(401);
	echo json_encode(['error' => 'Invalid or expired token']);
	exit;
}

$user_id = $tokenRow['user_id'];

$stmt = $pdo->prepare("
    SELECT meta_key, meta_value FROM user_meta
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$userMeta = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$stmt = $pdo->prepare("
    SELECT id FROM projects WHERE user_id = ?
");
$stmt->execute([$user_id]);
$projects = [];

while ($project = $stmt->fetch()) {
	$project_id = $project['id'];

	$pmStmt = $pdo->prepare("
        SELECT meta_key, meta_value FROM project_meta WHERE project_id = ?
    ");
	$pmStmt->execute([$project_id]);
	$projectMeta = $pmStmt->fetchAll(PDO::FETCH_KEY_PAIR);

	$taskStmt = $pdo->prepare("
        SELECT id FROM tasks WHERE project_id = ?
    ");
	$taskStmt->execute([$project_id]);
	$tasks = [];

	while ($task = $taskStmt->fetch()) {
		$task_id = $task['id'];

		$tmStmt = $pdo->prepare("
            SELECT meta_key, meta_value FROM task_meta WHERE task_id = ?
        ");
		$tmStmt->execute([$task_id]);
		$taskMeta = $tmStmt->fetchAll(PDO::FETCH_KEY_PAIR);

		$commentStmt = $pdo->prepare("
            SELECT id, user_id FROM comments WHERE task_id = ?
        ");
		$commentStmt->execute([$task_id]);
		$comments = [];

		while ($comment = $commentStmt->fetch()) {
			$comment_id = $comment['id'];

			$cmStmt = $pdo->prepare("
                SELECT meta_key, meta_value FROM comment_meta WHERE comment_id = ?
            ");
			$cmStmt->execute([$comment_id]);
			$commentMeta = $cmStmt->fetchAll(PDO::FETCH_KEY_PAIR);

			$comments[] = [
				'id' => $comment_id,
				'user_id' => $comment['user_id'],
				'meta' => $commentMeta
			];
		}

		$tasks[] = [
			'id' => $task_id,
			'meta' => $taskMeta,
			'comments' => $comments
		];
	}

	$projects[] = [
		'id' => $project_id,
		'meta' => $projectMeta,
		'tasks' => $tasks
	];
}

echo json_encode([
	'user_id' => $user_id,
	'meta' => $userMeta,
	'projects' => $projects
], JSON_PRETTY_PRINT);
