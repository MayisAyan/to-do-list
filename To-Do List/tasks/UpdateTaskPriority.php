<?php
header("Content-Type: application/json");
require_once "../db/db.php";

$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
	http_response_code(401);
	echo json_encode(['error' => 'Unauthorized']);
	exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$taskId = $data['id'] ?? null;
$newPriority = $data['priority'] ?? null;

if (!$taskId || !$newPriority) {
	http_response_code(400);
	echo json_encode(['error' => 'Missing task id or priority']);
	exit;
}

$stmt = $pdo->prepare("UPDATE tasks SET priority = ? WHERE id = ?");
if ($stmt->execute([$newPriority, $taskId])) {
	echo json_encode(['success' => true]);
} else {
	http_response_code(500);
	echo json_encode(['error' => 'Failed to update task priority']);
}
