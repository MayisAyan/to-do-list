<?php
header("Content-Type: application/json");
require_once "../db/db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed, use DELETE']);
	exit;
}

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

$project_id = (int) ($_GET['id'] ?? 0);
if ($project_id <= 0) {
	http_response_code(400);
	echo json_encode(['error' => 'Project ID is required and must be a positive number']);
	exit;
}

$stmt = $pdo->prepare("SELECT id FROM projects WHERE id = ? AND user_id = ?");
$stmt->execute([$project_id, $user_id]);
$project = $stmt->fetch();
if (!$project) {
	http_response_code(404);
	echo json_encode(['error' => 'Project not found or access denied']);
	exit;
}

try {
	$pdo->beginTransaction();
	$stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
	$stmt->execute([$project_id]);
	$pdo->commit();

	echo json_encode(['message' => 'Project deleted successfully']);
} catch (Exception $e) {
	$pdo->rollBack();
	http_response_code(500);
	echo json_encode(['error' => 'Failed to delete project: ' . $e->getMessage()]);
}
