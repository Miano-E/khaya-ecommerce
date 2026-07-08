<?php
require_once __DIR__ . "/includes/connection.php";
session_start();

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$username = $data['username'] ?? '';
$guestCart = $data['cart'] ?? [];

$cartItems = [];
$userId = null;

if (!empty($username)) {
    $sql = "SELECT id FROM users WHERE username = ?";
    $stmt = $connection->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $userId = $stmt->get_result()->fetch_assoc()['id'] ?? null;

    if ($userId) {
        // DOUBLE JOIN: Links cart to products, and products to products_images
        $sql = "SELECT c.product_id, p.name AS product_name, p.price, pi.image_path AS image, c.quantity 
                FROM cart c
                INNER JOIN products p ON c.product_id = p.id
                LEFT JOIN products_images pi ON p.id = pi.product_id
                WHERE c.user_id = ?
                GROUP BY c.product_id"; 
        $stmt = $connection->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $cartItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
} else if (!empty($guestCart)) {
    $productIds = array_column($guestCart, 'product_id');
    
    if (!empty($productIds)) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        
        $sql = "SELECT p.id AS product_id, p.name AS product_name, p.price, pi.image_path AS image 
                FROM products p
                LEFT JOIN products_images pi ON p.id = pi.product_id
                WHERE p.id IN ($placeholders)
                GROUP BY p.id"; 
        
        $stmt = $connection->prepare($sql);
        $stmt->bind_param(str_repeat('i', count($productIds)), ...$productIds);
        $stmt->execute();
        $productsMaster = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($guestCart as $guestItem) {
            foreach ($productsMaster as $prod) {
                if ($prod['product_id'] == $guestItem['product_id']) {
                    $cartItems[] = [
                        'product_id'   => $prod['product_id'],
                        'product_name' => $prod['product_name'],
                        'price'        => $prod['price'],
                        'image'        => $prod['image'] ?? './images/placeholder.jpg', // Fallback image if empty
                        'quantity'     => intval($guestItem['quantity'])
                    ];
                    break;
                }
            }
        }
    }
}


foreach ($cartItems as &$item) {
    $item['price'] = floatval($item['price']);
    $item['quantity'] = intval($item['quantity']);
    if (empty($item['image'])) {
        $item['image'] = './images/placeholder.jpg';
    }
}

echo json_encode(['cart' => $cartItems]);
exit();
?>