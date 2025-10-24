<?php
header('Content-Type: application/json');
require_once "../db/db.php";

$data = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid JSON input']);
	exit;
}

$username = trim($data['username'] ?? '');
$password = trim($data['password'] ?? '');

if ($username === '' || $password === '') {
	http_response_code(400);
	echo json_encode(['error' => 'Username and password are required.']);
	exit;
}

if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid username format.']);
	exit;
}

if (strlen($password) < 6) {
	http_response_code(400);
	echo json_encode(['error' => 'Password must be at least 6 characters.']);
	exit;
}

$stmt = $pdo->prepare("SELECT id, password_hash FROM users WHERE username = ? LIMIT 1");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user) {
	http_response_code(401);
	echo json_encode(['error' => 'Invalid credentials']);
	exit;
}

if (!password_verify($password, $user['password_hash'])) {
	http_response_code(401);
	echo json_encode(['error' => 'Invalid credentials']);
	exit;
}

$user_id = $user['id'];

$rawToken = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $rawToken);
$expiresAt = (new DateTime('+7 days'))->format('Y-m-d H:i:s');

$stmt = $pdo->prepare("
    INSERT INTO api_tokens (user_id, token_hash, expires_at)
    VALUES (?, ?, ?)
");
$stmt->execute([$user_id, $tokenHash, $expiresAt]);

echo json_encode([
	'token' => $rawToken,
	'expires_at' => $expiresAt
]);
