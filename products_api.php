<?php
header('Content-Type: application/json');
require_once 'db.php';

$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;

if ($category) {
    $sql = "SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id=c.id WHERE p.available=1 AND p.category_id=? ORDER BY p.is_bestseller DESC, p.name";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $category);
} else {
    $sql = "SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id=c.id WHERE p.available=1 ORDER BY p.is_bestseller DESC, p.name";
    $stmt = $conn->prepare($sql);
}

$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$categories_sql = "SELECT * FROM categories";
$cats = $conn->query($categories_sql)->fetch_all(MYSQLI_ASSOC);

echo json_encode(['products' => $products, 'categories' => $cats]);
?>
