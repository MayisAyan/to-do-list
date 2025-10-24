<?php
header("Content-Type: application/json");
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

$data = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid JSON input']);
	exit;
}

$name = trim($data['name'] ?? '');
$description = trim($data['description'] ?? '');

if ($name === '') {
	http_response_code(400);
	echo json_encode(['error' => 'Project name is required.']);
	exit;
}

if (strlen($name) > 100) {
	http_response_code(400);
	echo json_encode(['error' => 'Project name is too long (max 100 characters).']);
	exit;
}

if (strlen($description) > 500) {
	http_response_code(400);
	echo json_encode(['error' => 'Project description is too long (max 500 characters).']);
	exit;
}

try {
	$pdo->beginTransaction();

	$stmt = $pdo->prepare("INSERT INTO projects (user_id) VALUES (?)");
	$stmt->execute([$user_id]);
	$project_id = $pdo->lastInsertId();

	$metaInsert = $pdo->prepare("
	    INSERT INTO project_meta (project_id, meta_key, meta_value)
	    VALUES (?, ?, ?)
	");

	$metaInsert->execute([$project_id, 'name', $name]);

	if ($description !== '') {
		$metaInsert->execute([$project_id, 'description', $description]);
	}

	$pdo->commit();

	echo json_encode([
		'message' => 'Project created successfully',
		'project_id' => $project_id,
		'meta' => [
			'name' => $name,
			'description' => $description
		]
	]);
} catch (Exception $e) {
	$pdo->rollBack();
	http_response_code(500);
	echo json_encode(['error' => 'Failed to create project: ' . $e->getMessage()]);
}
