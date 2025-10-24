<?php
require_once "../db/db.php";
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
	http_response_code(405);
	echo json_encode(['error' => 'Method Not Allowed, use DELETE']);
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

try {
	$pdo->beginTransaction();
	$deleteStmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
	$deleteStmt->execute([$task_id]);
	$pdo->commit();

	echo json_encode([
		'message' => 'Task deleted successfully',
		'task_id' => $task_id
	], JSON_PRETTY_PRINT);
} catch (Exception $e) {
	$pdo->rollBack();
	http_response_code(500);
	echo json_encode([
		'error' => 'Failed to delete task',
		'details' => $e->getMessage()
	]);
}
