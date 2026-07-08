<?php
require_once __DIR__ . "/includes/connection.php";
session_start();

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$cart = $data['cart'] ?? [];
$username = $data['username'] ?? '';

if (empty($username)) {
    echo json_encode(['status' => 'error', 'message' => 'No session user identified']);
    exit();
}

$sql = "SELECT id FROM users WHERE username = ?";
$stmt = $connection->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$user_id = $stmt->get_result()->fetch_assoc()['id'] ?? null;

if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'User account not found']);
    exit();
}

$deleteSql = "DELETE FROM cart WHERE user_id = ?";
$deleteStmt = $connection->prepare($deleteSql);
$deleteStmt->bind_param("i", $user_id);
$deleteStmt->execute();

if (!empty($cart)) {
    $insertSql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
    $insertStmt = $connection->prepare($insertSql);

    foreach ($cart as $item) {
        $p_id = isset($item['product_id']) ? intval($item['product_id']) : null;
        $qty  = isset($item['quantity']) ? intval($item['quantity']) : 1;

        if ($p_id) {
            $insertStmt->bind_param("iii", $user_id, $p_id, $qty);
            $insertStmt->execute();
        }
    }
}

echo json_encode(['status' => 'success', 'message' => 'Cart synchronization complete']);
exit();
?>