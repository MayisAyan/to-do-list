<?php
header("Content-Type: application/json");
require_once "../db/db.php"; // make sure this just sets $pdo

if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'PATCH') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed, use PUT or PATCH']);
	exit;
}

$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
	http_response_code(401);
	echo json_encode(['error' => 'Authorization token missing or invalid']);
	exit;
}
$token = hash('sha256', $matches[1]); // hash the token if table stores hash

$stmt = $pdo->prepare("
    SELECT user_id FROM api_tokens
    WHERE token_hash = ? AND expires_at > NOW()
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

$project_id = $_GET['id'] ?? null;
if (!$project_id || !is_numeric($project_id)) {
	http_response_code(400);
	echo json_encode(['error' => 'Project ID is required and must be a number']);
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

$data = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid JSON input']);
	exit;
}

$selectStmt = $pdo->prepare("SELECT id FROM project_meta WHERE project_id = ? AND meta_key = ?");
$updateStmt = $pdo->prepare("UPDATE project_meta SET meta_value = ? WHERE id = ?");
$insertStmt = $pdo->prepare("INSERT INTO project_meta (project_id, meta_key, meta_value) VALUES (?, ?, ?)");

try {
	$pdo->beginTransaction();
	foreach ($data as $meta_key => $meta_value) {
		if (!preg_match('/^[a-zA-Z0-9_]+$/', $meta_key)) {
			http_response_code(400);
			echo json_encode(['error' => "Invalid meta_key: $meta_key"]);
			$pdo->rollBack();
			exit;
		}

		$selectStmt->execute([$project_id, $meta_key]);
		$existing = $selectStmt->fetch();

		if ($existing) {
			$updateStmt->execute([$meta_value, $existing['id']]);
		} else {
			$insertStmt->execute([$project_id, $meta_key, $meta_value]);
		}
	}
	$pdo->commit();

	echo json_encode(['message' => 'Project updated successfully']);
} catch (Exception $e) {
	$pdo->rollBack();
	http_response_code(500);
	echo json_encode(['error' => 'Failed to update project metadata', 'details' => $e->getMessage()]);
}
