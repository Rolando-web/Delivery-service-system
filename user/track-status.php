<?php
require_once '../config/config.php';
require_once '../config/database.php';
header('Content-Type: application/json');

if (!isLoggedIn() || isAdmin()) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();
$delivery_id = $_GET['id'] ?? 0;

$query = "SELECT id, status, courier_name, courier_phone, created_at, updated_at FROM deliveries WHERE id = :id AND user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $delivery_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    http_response_code(404);
    echo json_encode(['error' => 'not_found']);
    exit;
}
$row = $stmt->fetch();

// Simple status mapping for front-end progress
$statusOrder = ['pending', 'approved', 'paid'];
$currentIndex = array_search($row['status'], $statusOrder);
if ($currentIndex === false) { $currentIndex = 0; }

$response = [
    'id' => (int)$row['id'],
    'status' => $row['status'],
    'courier_name' => $row['courier_name'],
    'courier_phone' => $row['courier_phone'],
    'created_at' => $row['created_at'],
    'updated_at' => $row['updated_at'],
    'progress' => [
        ['key' => 'pending', 'label' => 'Pending', 'done' => $currentIndex >= 0],
        ['key' => 'approved', 'label' => 'Approved', 'done' => $currentIndex >= 1],
        ['key' => 'paid', 'label' => 'Paid', 'done' => $currentIndex >= 2]
    ]
];

echo json_encode($response);
