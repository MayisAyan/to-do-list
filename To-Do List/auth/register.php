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
$email = trim($data['email'] ?? '');
$password = trim($data['password'] ?? '');

$missingFields = [];
if ($username === '') $missingFields[] = 'username';
if ($email === '')    $missingFields[] = 'email';
if ($password === '') $missingFields[] = 'password';

if (!empty($missingFields)) {
	http_response_code(400);
	echo json_encode([
		'error' => 'Missing required field(s)',
		'missing_fields' => $missingFields
	]);
	exit;
}

if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid username format']);
	exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid email address']);
	exit;
}

if (strlen($password) < 6) {
	http_response_code(400);
	echo json_encode(['error' => 'Password must be at least 6 characters']);
	exit;
}

$checkStmt = $pdo->prepare("
	SELECT 1 FROM user_meta 
	WHERE (meta_key = 'username' AND meta_value = ?)
	   OR (meta_key = 'email' AND meta_value = ?)
	LIMIT 1
");
$checkStmt->execute([$username, $email]);
if ($checkStmt->fetch()) {
	http_response_code(409);
	echo json_encode(['error' => 'Username or email already exists']);
	exit;
}

if (defined('PASSWORD_ARGON2ID')) {
	$algo = PASSWORD_ARGON2ID;
	$options = ['memory_cost' => 1 << 17, 'time_cost' => 4, 'threads' => 2];
} else {
	$algo = PASSWORD_BCRYPT;
	$options = ['cost' => 12];
}
$hashedPassword = password_hash($password, $algo, $options);

$insertUser = $pdo->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
$insertUser->execute([$username, $hashedPassword]);
$user_id = $pdo->lastInsertId();

$metaInsert = $pdo->prepare("
    INSERT INTO user_meta (user_id, meta_key, meta_value) VALUES (?, ?, ?)
");
$metaInsert->execute([$user_id, 'email', $email]);

echo json_encode([
	'message' => 'Registration successful',
	'user_id' => $user_id
]);
