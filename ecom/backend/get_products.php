<?php
require "db.php";

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$stmt = $conn->prepare("SELECT id, name, description, price, image_url FROM products ORDER BY id");
$stmt->execute();
$result = $stmt->get_result();

$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = [
        'id' => $row['id'],
        'name' => $row['name'],
        'description' => $row['description'],
        'price' => $row['price'],
        'image_url' => $row['image_url'] ?: 'images/placeholder.jpg'
    ];
}

echo json_encode([
    'success' => true,
    'products' => $products
]);

