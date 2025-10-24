<?php
header("Content-Type: application/json");

header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Referrer-Policy: no-referrer");

require_once "../db/db.php";

$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
	http_response_code(401);
	echo json_encode(['error' => 'Authorization token missing or invalid']);
	exit;
}
$token = $matches[1];

if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
	http_response_code(401);
	echo json_encode(['error' => 'Invalid token format']);
	exit;
}

try {
	$stmt = $pdo->prepare("
	    SELECT user_id FROM api_tokens 
	    WHERE token_hash = SHA2(?, 256) AND (expires_at IS NULL OR expires_at > NOW())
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
	if (!$project_id || !filter_var($project_id, FILTER_VALIDATE_INT)) {
		http_response_code(400);
		echo json_encode(['error' => 'Project ID is required and must be an integer']);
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

	$stmt = $pdo->prepare("SELECT meta_key, meta_value FROM project_meta WHERE project_id = ?");
	$stmt->execute([$project_id]);
	$meta = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

	echo json_encode([
		'project_id' => (int)$project_id,
		'meta' => $meta
	]);
} catch (PDOException $e) {
	http_response_code(500);
	echo json_encode(['error' => 'Internal server error']);
	exit;
}
